<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class PaymentPageTest extends ShopTestCase
{
    public function test_pay_page_shows_the_amount_and_the_ordered_items(): void
    {
        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 'test-secret']);
        $order = $this->order($this->product(), ['payment_method' => 'razorpay', 'order_status' => 'awaiting_payment', 'razorpay_order_id' => 'order_ABC']);

        $this->withSession(['my_orders' => [$order->order_number]])
            ->get(route('payment.show', $order->order_number))
            ->assertOk()
            ->assertSee('Complete your payment')
            ->assertSee('₹'.number_format($order->total_amount))
            ->assertSee($order->items->first()->product_name)
            ->assertSee('order_ABC');
    }
}
