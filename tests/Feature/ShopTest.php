<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private function address(User $u, $zone): int
    {
        return $u->addresses()->create(['delivery_zone_id' => $zone->id, 'street' => 'Rua A', 'number' => '10'])->id;
    }

    public function test_delivery_order_recalculates_everything_on_the_server(): void
    {
        $customer = $this->customer();
        $p = $this->product(['price' => 40, 'stock' => 5]);
        $zone = $this->zone(['fee' => 7.5]);
        $addressId = $this->address($customer, $zone);

        // Preço/total manipulados no navegador são ignorados.
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 2, 'price' => 0.01, 'unit_price' => 0.01])->assertSessionHasNoErrors();
        $this->actingAs($customer)->post('/finalizar', [
            'fulfillment' => 'delivery', 'address_id' => $addressId, 'payment_method' => 'pix',
            'total' => 1, 'delivery_fee' => 0, 'user_id' => 999, 'status' => 'delivered',
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame($customer->id, $order->user_id);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertEquals(80.0, (float) $order->subtotal);
        $this->assertEquals(7.5, (float) $order->delivery_fee);
        $this->assertEquals(87.5, (float) $order->total);
        $this->assertSame('Rua A', $order->address['street']);
        $this->assertSame(3, $p->fresh()->stock);
        $this->assertNotNull($order->delivery);
        $this->assertSame('pending', $order->payment->status);
        $this->assertSame(0, $customer->cart->items()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'orders.created', 'entity_id' => (string) $order->id, 'user_id' => $customer->id]);
    }

    public function test_pickup_has_no_delivery_fee(): void
    {
        $customer = $this->customer();
        $p = $this->product(['price' => 30]);
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'cash', 'change_for' => 50])->assertRedirect();
        $order = Order::sole();
        $this->assertSame('pickup', $order->fulfillment->value);
        $this->assertEquals(0.0, (float) $order->delivery_fee);
        $this->assertEquals(30.0, (float) $order->total);
        $this->assertNull($order->delivery);
    }

    public function test_variations_addons_and_coupon_pricing(): void
    {
        $customer = $this->customer();
        $p = $this->product(['price' => 10]);
        $v = $p->variations()->create(['name' => 'Grande', 'price' => 20, 'active' => true]);
        $a = $p->addons()->create(['name' => 'Estojo', 'price' => 5, 'active' => true]);
        Coupon::query()->create(['code' => 'DESC10', 'type' => 'percent', 'value' => 10, 'active' => true]);

        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1])->assertSessionHasErrors('variation_id');
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'variation_id' => $v->id, 'addon_ids' => [$a->id], 'quantity' => 2])->assertSessionHasNoErrors();
        $this->actingAs($customer)->post('/carrinho/cupom', ['code' => 'desc10'])->assertSessionHasNoErrors();
        $this->actingAs($customer)->get('/carrinho')->assertInertia(fn (Assert $page) => $page
            ->where('cart.subtotal', 50)->where('cart.discount', 5)->where('cart.items.0.unit_price', 25));
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix'])->assertRedirect();
        $this->assertEquals(45.0, (float) Order::sole()->total);
        $this->assertSame(1, Coupon::sole()->used_count);
    }

    public function test_stock_is_validated_and_cancel_restores_it(): void
    {
        $customer = $this->customer();
        $p = $this->product(['stock' => 1]);
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 2]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix'])->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());

        $this->actingAs($customer)->patch('/carrinho/'.$customer->cart->items()->first()->id, ['quantity' => 1]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix'])->assertRedirect();
        $this->assertSame(0, $p->fresh()->stock);

        $order = Order::sole();
        $this->actingAs($customer)->post("/meus-pedidos/{$order->public_id}/cancelar")->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $p->fresh()->stock);
        $this->assertDatabaseHas('audit_logs', ['action' => 'orders.cancelled', 'entity_id' => (string) $order->id]);
    }

    public function test_variation_stock_is_enforced(): void
    {
        $customer = $this->customer();
        $p = $this->product(['price' => 10]);
        $v = $p->variations()->create(['name' => 'P', 'price' => 10, 'stock' => 1, 'active' => true]);
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'variation_id' => $v->id, 'quantity' => 3]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix'])->assertSessionHasErrors('cart');
        $this->assertSame(1, ProductVariation::find($v->id)->stock);
    }

    public function test_address_outside_served_area_or_of_other_customer_is_rejected(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $p = $this->product();
        $otherAddress = $this->address($other, $this->zone());
        $inactive = $this->address($customer, $this->zone(['name' => 'Longe', 'active' => false]));
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'delivery', 'address_id' => $otherAddress, 'payment_method' => 'pix'])->assertSessionHasErrors('address_id');
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'delivery', 'address_id' => $inactive, 'payment_method' => 'pix'])->assertSessionHasErrors('address_id');
        $this->assertSame(0, Order::count());
    }

    public function test_customer_cannot_see_or_change_other_customers_orders_or_cart(): void
    {
        $alice = $this->customer();
        $bob = $this->customer();
        $p = $this->product();
        $this->actingAs($alice)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1]);
        $aliceItem = $alice->cart->items()->first();
        $this->actingAs($alice)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix']);
        $order = Order::sole();

        $this->actingAs($bob)->get("/meus-pedidos/{$order->public_id}")->assertNotFound();
        $this->actingAs($bob)->post("/meus-pedidos/{$order->public_id}/cancelar")->assertNotFound();
        $this->actingAs($bob)->get('/meus-pedidos')->assertInertia(fn (Assert $page) => $page->has('orders.data', 0));
        $this->actingAs($bob)->patch("/carrinho/{$aliceItem->id}", ['quantity' => 9])->assertNotFound();
        // Número sequencial não serve como identificador público (anti-enumeração).
        $this->actingAs($alice)->get("/meus-pedidos/{$order->id}")->assertNotFound();
        $this->actingAs($alice)->get("/meus-pedidos/{$order->public_id}")->assertOk();
    }

    public function test_customer_can_only_cancel_pending_orders_and_review_finished_ones(): void
    {
        $customer = $this->customer();
        $p = $this->product();
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix']);
        $order = Order::sole();
        $order->forceFill(['status' => OrderStatus::Confirmed])->save();
        $this->actingAs($customer)->post("/meus-pedidos/{$order->public_id}/cancelar")->assertForbidden();
        $this->actingAs($customer)->post("/meus-pedidos/{$order->public_id}/avaliar", ['rating' => 5])->assertSessionHasErrors('rating');
        $order->forceFill(['status' => OrderStatus::PickedUp])->save();
        $this->actingAs($customer)->post("/meus-pedidos/{$order->public_id}/avaliar", ['rating' => 9])->assertSessionHasErrors('rating');
        $this->actingAs($customer)->post("/meus-pedidos/{$order->public_id}/avaliar", ['rating' => 4, 'comment' => 'Ótimo'])->assertSessionHasNoErrors();
        $this->assertSame(4, $order->review()->first()->rating);
    }

    public function test_closed_store_and_unpublished_products_block_checkout(): void
    {
        $customer = $this->customer();
        $p = $this->product();
        $this->actingAs($customer)->post('/carrinho', ['product_id' => $p->id, 'quantity' => 1]);
        $this->store()->update(['is_open' => false]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix'])->assertSessionHasErrors('cart');
        $this->store()->update(['is_open' => true]);
        $p->update(['published' => false]);
        $this->actingAs($customer)->post('/finalizar', ['fulfillment' => 'pickup', 'payment_method' => 'pix'])->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
    }
}
