<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class OrderPageTest extends ShopTestCase
{
    public function test_confirmation_shows_the_address_items_and_progress(): void
    {
        $order = $this->order($this->product(['name' => 'Alpha Juice']));

        $this->withSession(['my_orders' => [$order->order_number]])->get('/order/'.$order->order_number)->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Alpha Juice')
            ->assertSee('1 Test Street')
            ->assertSee('class="order-track"', false)
            ->assertSee('₹620');
    }

    public function test_tracking_shows_progress_and_items_but_not_the_address(): void
    {
        $order = $this->order($this->product(['name' => 'Alpha Juice']));

        $this->post('/track-order', ['order_number' => $order->order_number, 'phone' => '9000000000'])->assertOk()
            ->assertSee('class="order-track"', false)
            ->assertSee('Alpha Juice')
            ->assertSee('₹620')
            ->assertDontSee('1 Test Street');
    }

    public function test_tracking_keeps_what_was_typed_when_nothing_matches(): void
    {
        $this->post('/track-order', ['order_number' => 'ANV-NOPE', 'phone' => '9111111111'])->assertOk()
            ->assertSee('No order matches')
            ->assertSee('value="ANV-NOPE"', false);
    }

    public function test_cancelled_order_has_no_progress_bar(): void
    {
        $order = $this->order($this->product());
        $order->update(['order_status' => 'cancelled']);

        $this->withSession(['my_orders' => [$order->order_number]])->get('/order/'.$order->order_number)->assertOk()
            ->assertSee('Order cancelled')
            ->assertDontSee('class="order-track"', false);
    }

    public function test_cancelled_order_has_a_red_badge_and_no_pending_payment(): void
    {
        $customer = $this->customer();
        $order = $this->order($this->product(), ["user_id" => $customer->id]);
        $order->update(["order_status" => "cancelled"]);

        $pages = [
            $this->post("/track-order", ["order_number" => $order->order_number, "phone" => "9000000000"]),
            $this->withSession(["my_orders" => [$order->order_number]])->get("/order/".$order->order_number),
            $this->actingAs($customer)->get("/account"),
        ];

        foreach ($pages as $page) {
            $page->assertOk()
                ->assertSee("<span class=\"pill pill-bad\">Cancelled</span>", false)
                ->assertDontSee("Payment: Pending");
        }
    }

    public function test_cancelled_order_that_was_paid_still_says_so(): void
    {
        $order = $this->order($this->product(), ["payment_method" => "razorpay", "payment_status" => "paid"]);
        $order->update(["order_status" => "cancelled"]);

        $this->post("/track-order", ["order_number" => $order->order_number, "phone" => "9000000000"])->assertOk()
            ->assertSee("Payment: Paid");
    }
}
