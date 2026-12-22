<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class AccountPageTest extends ShopTestCase
{
    public function test_account_lists_orders_with_their_items_and_keeps_both_forms(): void
    {
        $user = $this->customer();
        $order = $this->order($this->product(['name' => 'Alpha Juice']), ['user_id' => $user->id]);

        $response = $this->actingAs($user)->get('/account')->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Alpha Juice')
            ->assertSee('/order/'.$order->order_number, false)
            ->assertSee('class="order-track"', false)
            ->assertSee('Order again');
        foreach (['name', 'phone', 'current_password', 'password', 'password_confirmation'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }
    }

    public function test_account_without_orders_invites_to_shop(): void
    {
        $this->actingAs($this->customer())->get('/account')->assertOk()->assertSee('No orders yet.');
    }
}
