<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class AdminTest extends ShopTestCase
{
    public function test_guests_and_customers_cannot_open_admin(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
    }

    public function test_every_admin_screen_renders(): void
    {
        $product = $this->product();
        $order = $this->order($product);
        $this->actingAs($this->admin());

        foreach (['/admin', '/admin/products', '/admin/products/create', "/admin/products/{$product->id}/edit",
            '/admin/categories', '/admin/orders', "/admin/orders/{$order->id}", '/admin/customers', '/admin/coupons',
            '/admin/reviews', '/admin/contact-messages', '/admin/banners', '/admin/videos', '/admin/pages',
            '/admin/home-sections', '/admin/manage-settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
