<?php

namespace Tests\Feature;

use App\Enums\LegalStatus;
use App\Models\AdminActivity;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    // --- Autorização --------------------------------------------------------------

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/auth');
        $this->post('/admin/categories', ['name' => 'X'])->assertRedirect('/auth');
        $this->assertSame(0, Category::count());
    }

    public function test_users_without_role_are_forbidden(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->post('/admin/categories', ['name' => 'X'])->assertForbidden();
    }

    public function test_editor_cannot_access_admin_only_actions(): void
    {
        $editor = User::factory()->editor()->create();
        $msg = ContactMessage::create(['name' => 'Ana', 'email' => 'a@b.com', 'message' => 'Mensagem de teste']);

        $this->actingAs($editor)->get('/admin')->assertOk();
        $this->actingAs($editor)->delete("/admin/messages/{$msg->id}")->assertForbidden();
        $this->actingAs($editor)->post('/admin/users', ['name' => 'X', 'email' => 'x@x.com', 'password' => 'abc1234567'])->assertForbidden();
        // Abas de administrador não são entregues a editores.
        $this->actingAs($editor)->get('/admin?tab=log')->assertInertia(fn (Assert $p) => $p->where('tab', 'info'));
        $this->assertDatabaseHas('contact_messages', ['id' => $msg->id]);
    }

    public function test_dashboard_loads_only_active_tab_data(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin?tab=cats')
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Dashboard')->has('categories')->missing('products')->missing('messages'));
    }

    // --- Conteúdo ------------------------------------------------------------------

    public function test_staff_updates_settings(): void
    {
        $this->actingAs(User::factory()->editor()->create())->put('/admin/settings', [
            'address' => ' Rua 1, 100 ', 'whatsapp' => '(61) 99999-0000', 'email' => '',
            'hours' => [['day' => 'Seg a Sex', 'open' => '10h às 22h'], ['day' => '', 'open' => 'ignorado']],
        ])->assertSessionHasNoErrors();

        $s = SiteSetting::find(1);
        $this->assertSame('Rua 1, 100', $s->address);
        $this->assertNull($s->email);
        $this->assertSame([['day' => 'Seg a Sex', 'open' => '10h às 22h']], $s->hours);
    }

    public function test_settings_validation(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/settings', ['whatsapp' => '123', 'email' => 'invalido'])
            ->assertSessionHasErrors(['whatsapp', 'email']);
    }

    public function test_category_crud_and_unique_slug(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Narguilés & Cia'])->assertSessionHasNoErrors();
        $cat = Category::sole();
        $this->assertSame('narguiles-cia', $cat->slug);

        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Narguilés & Cia'])->assertSessionHasErrors('slug');

        $product = Product::factory()->create(['category_id' => $cat->id]);
        $this->actingAs($admin)->delete("/admin/categories/{$cat->id}");
        $this->assertNull($product->fresh()->category_id);
    }

    public function test_product_cannot_be_published_without_approval(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post('/admin/products', [
            'name' => 'Piteira', 'legal_status' => 'pending', 'published' => '1',
        ])->assertSessionHasErrors('published');
        $this->assertSame(0, Product::count());
    }

    public function test_model_guard_blocks_publishing_unapproved_products(): void
    {
        $this->expectException(\DomainException::class);
        Product::factory()->create(['legal_status' => LegalStatus::Rejected, 'published' => true]);
    }

    public function test_product_with_image_upload_is_reencoded_and_served_with_access_control(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/products', [
            'name' => 'Seda Premium', 'legal_status' => 'pending', 'published' => '0',
            'image' => UploadedFile::fake()->image('foto.jpg', 2400, 1200),
        ])->assertSessionHasNoErrors();

        $product = Product::sole();
        $this->assertStringEndsWith('.webp', $product->image_path);
        Storage::disk('local')->assertExists($product->image_path);
        [$w] = getimagesizefromstring(Storage::disk('local')->get($product->image_path));
        $this->assertSame(1600, $w);

        // Produto não publicado: imagem invisível ao público, visível à equipe.
        auth()->logout();
        $this->get($product->imageUrl())->assertNotFound();
        $this->actingAs($admin)->get($product->imageUrl())->assertOk();
    }

    public function test_upload_rejects_non_images(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create())->post('/admin/products', [
            'name' => 'X', 'legal_status' => 'pending',
            'image' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('image');
        $this->assertSame(0, Product::count());
    }

    public function test_product_update_replaces_and_removes_image(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->post("/admin/products/{$product->id}", [
            'name' => $product->name, 'slug' => $product->slug, 'legal_status' => 'approved', 'published' => '1',
            'image' => UploadedFile::fake()->image('a.png', 100, 100),
        ])->assertSessionHasNoErrors();
        $first = $product->fresh()->image_path;
        $this->assertTrue($product->fresh()->published);

        $this->actingAs($admin)->post("/admin/products/{$product->id}", [
            'name' => $product->name, 'slug' => $product->slug, 'legal_status' => 'approved', 'remove_image' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->image_path);
        Storage::disk('local')->assertMissing($first);
    }

    public function test_zones_crud_with_fee_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/zones', ['name' => 'Centro', 'fee' => '7,50'])->assertSessionHasNoErrors();
        $zone = DeliveryZone::sole();
        $this->assertEquals(7.5, $zone->fee);

        $this->actingAs($admin)->post('/admin/zones', ['name' => 'X', 'fee' => '-1'])->assertSessionHasErrors('fee');

        $this->actingAs($admin)->put("/admin/zones/{$zone->id}", ['name' => 'Centro', 'fee' => '', 'active' => false]);
        $this->assertNull($zone->fresh()->fee);
        $this->assertFalse($zone->fresh()->active);
    }

    public function test_messages_mark_read_and_admin_delete(): void
    {
        $admin = User::factory()->admin()->create();
        $msg = ContactMessage::create(['name' => 'Ana', 'email' => 'a@b.com', 'message' => 'Mensagem de teste']);

        $this->actingAs($admin)->patch("/admin/messages/{$msg->id}", ['read' => true]);
        $this->assertTrue($msg->fresh()->read);
        $this->actingAs($admin)->delete("/admin/messages/{$msg->id}");
        $this->assertModelMissing($msg);
    }

    // --- Usuários e auditoria --------------------------------------------------------

    public function test_admin_manages_users_and_last_admin_is_protected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Editor', 'email' => 'EDITOR@exemplo.com', 'role' => 'editor', 'password' => 'curta',
        ])->assertSessionHasErrors('password');

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Editor', 'email' => 'EDITOR@exemplo.com', 'role' => 'editor', 'password' => 'SenhaForte123',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'editor@exemplo.com', 'role' => 'editor']);

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'editor'])
            ->assertSessionHasErrors('role');
        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertSessionHasErrors('user');
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_admin_actions_are_audited(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Isqueiros']);
        $cat = Category::sole();
        $this->actingAs($admin)->delete("/admin/categories/{$cat->id}");

        $this->assertSame(['INSERT', 'DELETE'], AdminActivity::orderBy('id')->pluck('action')->all());
        $this->assertSame($admin->id, AdminActivity::first()->user_id);

        $this->actingAs($admin)->get('/admin?tab=log')->assertInertia(fn (Assert $p) => $p->has('activity', 2));
    }
}
