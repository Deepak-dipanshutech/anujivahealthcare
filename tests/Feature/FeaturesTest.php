<?php

namespace Tests\Feature;

use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Mail\OrderStatusChanged;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\ShopTestCase;

class FeaturesTest extends ShopTestCase
{
    public function test_search_suggestions_show_only_active_matches(): void
    {
        $shown = $this->product(['name' => 'Neem Juice', 'slug' => 'neem-juice']);
        $this->product(['name' => 'Neem Hidden', 'slug' => 'neem-hidden', 'is_active' => false]);

        $this->getJson('/search/suggest?q=neem')->assertOk()->assertJsonCount(1)->assertJsonFragment(['name' => $shown->name]);
        $this->getJson('/search/suggest?q=n')->assertExactJson([]);
    }

    public function test_order_again_is_only_for_the_owner(): void
    {
        $owner = $this->customer();
        $product = $this->product();
        $order = $this->order($product, ['user_id' => $owner->id]);

        $this->actingAs($this->customer())->post("/account/orders/{$order->order_number}/reorder")->assertNotFound();
        $this->actingAs($owner)->post("/account/orders/{$order->order_number}/reorder")->assertRedirect('/cart');
        $this->actingAs($owner)->get('/cart')->assertSee($product->name)->assertSee('free shipping');
    }

    public function test_stock_and_mail_follow_admin_status_changes(): void
    {
        Mail::fake();
        $product = $this->product(['stock' => 5]);
        $order = $this->order($product, ['customer_email' => 'asha@example.test']);
        $order->takeStock();
        $taken = $product->fresh()->stock;

        $order->update(['order_status' => 'cancelled']);
        $this->assertSame(5, $product->fresh()->stock);

        $order->update(['order_status' => 'confirmed']);
        $this->assertSame($taken, $product->fresh()->stock, 'un-cancelling takes the stock again');

        $order->update(['order_status' => 'shipped']);
        $this->assertSame($taken, $product->fresh()->stock);

        $this->app->terminate();
        Mail::assertSent(OrderStatusChanged::class, fn ($mail) => $mail->hasTo('asha@example.test'));
    }

    public function test_order_export_does_not_let_customer_text_become_a_formula(): void
    {
        $order = $this->order($this->product(), ['customer_name' => '=HYPERLINK("x")']);

        ob_start();
        ListOrders::csv([$order->load('items')]);
        $csv = ob_get_clean();

        $this->assertStringContainsString($order->order_number, $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $this->actingAs($this->admin());
        Livewire::test(ListOrders::class)->callAction('export')->assertFileDownloaded();
    }

    public function test_payment_for_a_cancelled_order_is_recorded_but_takes_no_stock(): void
    {
        $product = $this->product(["stock" => 5]);
        $order = $this->order($product, ["payment_method" => "razorpay", "order_status" => "cancelled"]);

        app(\App\Services\Orders::class)->markPaid($order, "pay_late");

        $this->assertSame("paid", $order->fresh()->payment_status);
        $this->assertSame("cancelled", $order->fresh()->order_status);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_limited_coupon_is_held_while_a_payment_is_open(): void
    {
        $coupon = \App\Models\Coupon::create(["code" => "ONCE", "type" => "flat", "value" => 50, "usage_limit" => 1]);
        $this->assertNull($coupon->fresh()->problemFor(500));

        $this->order($this->product(), ["coupon_code" => "ONCE", "order_status" => "awaiting_payment", "payment_method" => "razorpay"]);

        $this->assertSame("This coupon has been fully used.", $coupon->fresh()->problemFor(500));
    }

    public function test_admin_can_open_their_profile_to_change_the_password(): void
    {
        $this->actingAs($this->admin())->get('/admin/profile')->assertOk()->assertSee('New password');
    }
}
