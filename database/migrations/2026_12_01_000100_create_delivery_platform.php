<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plataforma de delivery: lojas (multi-tenant), RBAC, clientes, catálogo com preços,
 * carrinho, pedidos, entregas, pagamentos, cupons e auditoria encadeada.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------------- Lojas
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 80)->unique();
            $table->boolean('active')->default(true);
            $table->boolean('is_primary')->default(false)->index();
            $table->boolean('accepts_delivery')->default(true);
            $table->boolean('accepts_pickup')->default(true);
            $table->boolean('is_open')->default(true);
            $table->string('address', 255)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('opening_hours', 255)->nullable();
            $table->unsignedSmallInteger('prep_time_minutes')->default(30);
            $table->string('delivery_time_text', 80)->nullable();
            $table->decimal('min_order_value', 10, 2)->default(0);
            $table->timestamps();
        });
        $storeId = DB::table('stores')->insertGetId([
            'name' => 'ECLIPSE Tabacaria e Acessórios', 'slug' => 'eclipse', 'is_primary' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // ---------------------------------------------------------------- RBAC
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 80);
            $table->unsignedSmallInteger('level');       // hierarquia: maior = mais privilégio
            $table->boolean('is_system')->default(false);
            $table->boolean('store_scoped')->default(true);
            $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('module', 40)->index();
            $table->string('description', 200);
            $table->timestamps();
        });
        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });
        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            // NULL = papel global (Super Admin, Cliente); senão, vínculo com a loja.
            $table->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'role_id', 'store_id']);
            $table->index(['store_id', 'role_id']);
        });
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('effect', 6); // grant | revoke
            $table->timestamps();
            $table->unique(['user_id', 'permission_id', 'store_id']);
        });

        // ---------------------------------------------------------------- Usuários
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->date('birthdate')->nullable()->after('phone');
            $table->string('status', 24)->default('active')->after('birthdate')->index();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('privacy_accepted_at')->nullable();
            $table->timestamp('age_confirmed_at')->nullable();
            $table->text('mfa_secret')->nullable();
            $table->text('mfa_recovery_codes')->nullable();
            $table->timestamp('mfa_enabled_at')->nullable();
            $table->string('status_reason', 255)->nullable();
        });

        // ---------------------------------------------------------------- Catálogo
        foreach (['categories', 'products', 'delivery_zones'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('store_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            });
            DB::table($tableName)->update(['store_id' => $storeId]);
        }
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0)->after('description');
            $table->unsignedInteger('stock')->nullable()->after('price'); // NULL = sem controle de estoque
            $table->index(['store_id', 'published', 'legal_status']);
        });
        Schema::create('product_variations', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('stock')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('product_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // ---------------------------------------------------------------- Clientes
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('delivery_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label', 40)->nullable();
            $table->string('street', 160);
            $table->string('number', 20);
            $table->string('complement', 80)->nullable();
            $table->string('reference', 120)->nullable();
            $table->string('zip', 12)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->nullable()->constrained()->cascadeOnDelete(); // NULL = global
            $table->string('code', 40)->unique();
            $table->string('type', 10); // percent | fixed
            $table->decimal('value', 10, 2);
            $table->decimal('min_subtotal', 10, 2)->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->string('coupon_code', 40)->nullable();
            $table->timestamps();
        });
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('product_variations')->cascadeOnDelete();
            $table->json('addon_ids')->nullable();
            $table->unsignedSmallInteger('quantity');
            $table->string('notes', 200)->nullable();
            $table->timestamps();
        });

        // ---------------------------------------------------------------- Pedidos
        Schema::create('orders', function (Blueprint $table) {
            $table->id(); // número do pedido
            $table->uuid('public_id')->unique(); // usado nas URLs (evita enumeração)
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // cliente
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->index();
            $table->string('fulfillment', 10); // delivery | pickup
            $table->json('address')->nullable();
            $table->foreignUuid('delivery_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('coupon_code', 40)->nullable();
            $table->string('payment_method', 20);
            $table->string('notes', 500)->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();
            $table->index(['store_id', 'status', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variation_id')->nullable()->constrained('product_variations')->nullOnDelete();
            $table->string('product_name', 120);
            $table->string('variation_name', 80)->nullable();
            $table->json('addons')->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->string('notes', 200)->nullable();
        });
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('occurrence', 255)->nullable();
            $table->timestamps();
            $table->index('courier_id');
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('method', 20);
            $table->string('status', 20)->default('pending'); // pending | paid | refunded
            $table->decimal('amount', 10, 2);
            $table->decimal('change_for', 10, 2)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
        Schema::create('order_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 500)->nullable();
            $table->timestamps();
        });

        // ---------------------------------------------------------------- Auditoria
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name', 120)->nullable();
            $table->string('user_role', 120)->nullable();
            $table->foreignId('on_behalf_of_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('module', 40)->index();
            $table->string('entity_type', 60)->nullable();
            $table->string('entity_id', 64)->nullable();
            $table->string('description', 255)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('result', 12)->default('success')->index(); // success | failure | denied
            $table->boolean('critical')->default(false)->index();
            $table->string('reason', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->char('prev_hash', 64)->nullable();
            $table->char('hash', 64);
            $table->timestamp('created_at', 6)->index();
            $table->index(['user_id', 'created_at']);
            $table->index(['store_id', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });

        // Migra papéis antigos (admin/editor) para o RBAC; executado após o seeder de papéis.
        $this->migrateLegacyRoles($storeId);

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
        Schema::dropIfExists('admin_activities');

        $this->appendOnlyTriggers();

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_status_valid CHECK (status IN ('pending_verification','active','suspended','blocked','disabled'))");
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_fulfillment_valid CHECK (fulfillment IN ('delivery','pickup'))");
            DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_totals_valid CHECK (subtotal >= 0 AND discount >= 0 AND delivery_fee >= 0 AND total >= 0)');
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_valid CHECK (price >= 0)');
            DB::statement('ALTER TABLE order_reviews ADD CONSTRAINT order_reviews_rating_valid CHECK (rating BETWEEN 1 AND 5)');
        }
    }

    private function migrateLegacyRoles(int $storeId): void
    {
        (new RolesAndPermissionsSeeder)->run();
        $superAdmin = DB::table('roles')->where('slug', 'super_admin')->value('id');
        $manager = DB::table('roles')->where('slug', 'manager')->value('id');
        foreach (DB::table('users')->whereNotNull('role')->get(['id', 'role']) as $user) {
            DB::table('role_user')->insert([
                'user_id' => $user->id,
                'role_id' => $user->role === 'admin' ? $superAdmin : $manager,
                'store_id' => $user->role === 'admin' ? null : $storeId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** Bloqueia UPDATE/DELETE em audit_logs no próprio banco (append-only). */
    private function appendOnlyTriggers(): void
    {
        $driver = DB::getDriverName();
        try {
            if ($driver === 'sqlite') {
                DB::unprepared("CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit_logs is append-only'); END;");
                DB::unprepared("CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit_logs is append-only'); END;");
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::unprepared("CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only'");
                DB::unprepared("CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only'");
            }
        } catch (Throwable $e) {
            // Sem privilégio TRIGGER: a proteção continua na aplicação e no encadeamento de hashes.
            logger()->warning('audit.triggers_unavailable', ['error' => $e->getMessage()]);
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_delete');
        foreach (['audit_logs', 'order_reviews', 'payments', 'deliveries', 'order_status_histories', 'order_items',
            'orders', 'cart_items', 'carts', 'coupons', 'customer_addresses', 'product_addons', 'product_variations',
            'user_permissions', 'role_user', 'permission_role', 'permissions', 'roles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
