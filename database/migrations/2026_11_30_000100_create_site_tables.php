<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Esquema de conteúdo do site (equivalente ao esquema Supabase original).
 * IDs em UUID preservam os identificadores durante a importação dos dados antigos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            // Tabela de linha única (id = 1).
            $table->unsignedTinyInteger('id')->primary();
            $table->string('address', 200)->nullable();
            $table->string('neighborhood', 100)->nullable();
            $table->string('zip', 12)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('instagram', 60)->nullable();
            $table->json('hours')->nullable();
            $table->string('about_title', 120)->nullable();
            $table->text('about_text')->nullable();
            $table->string('mission_text', 500)->nullable();
            $table->text('service_area_text')->nullable();
            $table->text('delivery_notes')->nullable();
            $table->string('maps_query', 300)->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->string('description', 500)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['sort_order', 'name']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('short_description', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('legal_status', 20)->default('pending');
            $table->boolean('published')->default(false);
            $table->timestamps();
            // Consulta pública: published + legal_status, ordenada por created_at.
            $table->index(['published', 'legal_status', 'created_at']);
        });

        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->decimal('fee', 10, 2)->nullable();
            $table->string('eta', 80)->nullable();
            $table->string('notes', 300)->nullable();
            $table->boolean('active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['active', 'sort_order']);
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 100);
            $table->string('email', 255);
            $table->string('phone', 20)->nullable();
            $table->text('message');
            $table->boolean('read')->default(false);
            $table->timestamps();
            $table->index(['read', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('admin_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('table_name', 60);
            $table->string('action', 10);
            $table->string('record_id', 64)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Regras de integridade no próprio banco (MySQL 8.0.16+ / MariaDB 10.2+).
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE products ADD CONSTRAINT products_publish_requires_approval CHECK (published = 0 OR legal_status = 'approved')");
            DB::statement("ALTER TABLE products ADD CONSTRAINT products_legal_status_valid CHECK (legal_status IN ('pending','approved','rejected'))");
            DB::statement('ALTER TABLE delivery_zones ADD CONSTRAINT delivery_zones_fee_positive CHECK (fee IS NULL OR fee >= 0)');
            DB::statement('ALTER TABLE site_settings ADD CONSTRAINT site_settings_single_row CHECK (id = 1)');
        }

        DB::table('site_settings')->insert(['id' => 1, 'hours' => '[]', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activities');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('delivery_zones');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('site_settings');
    }
};
