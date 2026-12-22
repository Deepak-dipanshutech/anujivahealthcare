<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPack;

/** Meta Pixel events: what was added to the cart and what was bought. Products and amounts only, never who bought. */
class Pixel
{
    public static function addToCart(Product $product, ?ProductPack $pack, int $quantity): array
    {
        $id = (string) $product->id;

        return ['name' => 'AddToCart', 'id' => null, 'data' => [
            'content_type' => 'product',
            'content_ids' => [$id],
            'content_name' => $product->name,
            'contents' => [['id' => $id, 'quantity' => $quantity]],
            'value' => round(($pack ? (float) $pack->price : $product->unitPrice()) * $quantity, 2),
            'currency' => 'INR',
        ]];
    }

    /** The order number goes along as the event id, so Meta counts one order once. The free gift is left out. */
    public static function purchase(Order $order): array
    {
        $paid = $order->items->filter(fn ($item) => $item->product_id && (float) $item->total_price > 0)->values();

        return ['name' => 'Purchase', 'id' => $order->order_number, 'data' => [
            'content_type' => 'product',
            'content_ids' => $paid->map(fn ($item) => (string) $item->product_id)->unique()->values()->all(),
            'contents' => $paid->map(fn ($item) => ['id' => (string) $item->product_id, 'quantity' => (int) $item->quantity])->all(),
            'num_items' => (int) $paid->sum('quantity'),
            'value' => (float) $order->total_amount,
            'currency' => 'INR',
        ]];
    }
}
