<?php

namespace Tests;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ShopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

/** Shared fixtures. Tests run on an in-memory SQLite database, never on real data. */
abstract class ShopTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ShopSeeder::class);
    }

    protected function product(array $attributes = [], array $packs = []): Product
    {
        static $n = 0;
        $n++;
        $product = Product::create($attributes + [
            'name' => "Test Juice $n", 'slug' => "test-juice-$n", 'price' => 600, 'sale_price' => 500, 'stock' => 10,
        ]);
        foreach ($packs as $units => $price) {
            $product->packs()->create(['units' => $units, 'label' => "$units Months", 'regular_price' => $units * 600, 'price' => $price]);
        }

        return $product;
    }

    protected function customer(): User
    {
        static $n = 0;
        $n++;

        return User::create(['name' => 'Customer', 'email' => "c$n@example.test", 'phone' => '9000000000', 'password' => 'secret-pass-1'])->refresh();
    }

    protected function admin(): User
    {
        $user = $this->customer();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    protected function order(Product $product, array $attributes = []): Order
    {
        $order = Order::create($attributes + [
            'order_number' => 'ANV-TEST-'.uniqid(), 'customer_name' => 'Test', 'customer_phone' => '9000000000',
            'shipping_address' => '1 Test Street', 'city' => 'Noida', 'state' => 'Uttar Pradesh', 'postal_code' => '201301',
            'subtotal' => 500, 'total_amount' => 620, 'shipping_cost' => 120, 'payment_method' => 'cod',
        ]);
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'unit_price' => 500, 'quantity' => 1, 'total_price' => 500]);

        return $order->refresh();
    }
}
