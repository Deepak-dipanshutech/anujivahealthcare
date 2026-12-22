<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\Cart;
use App\Support\Pixel;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function show()
    {
        $lines = $this->cart->lines();

        return view('cart', [
            'lines' => $lines,
            'totals' => $this->cart->totals(),
            'coupon' => $this->cart->coupon(),
            'bestsellers' => $lines->isEmpty() ? $this->bestsellers() : collect(),
        ]);
    }

    /** Suggestions for an empty cart. */
    private function bestsellers()
    {
        return Product::active()->with(['activePacks', 'reviews', 'images'])
            ->where('is_featured', true)->orderByDesc('is_combo')->limit(8)->get()
            ->filter(fn (Product $product) => $product->inStock())->take(4);
    }

    public function drawer()
    {
        return $this->fragment();
    }

    /** The inside of the cart drawer, also the answer to changes made from it. */
    private function fragment(?string $error = null, ?array $event = null)
    {
        $lines = $this->cart->lines();

        return view('partials.cart-drawer', [
            'lines' => $lines,
            'count' => $this->cart->count(),
            'totals' => $this->cart->totals(),
            'free' => (float) Setting::get('free_shipping_threshold'),
            'error' => $error,
            'event' => $event,
            'bestsellers' => $lines->isEmpty() ? $this->bestsellers() : collect(),
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'pack_id' => 'nullable|integer',
            'quantity' => 'nullable|integer|min:1|max:'.Cart::MAX_QTY,
        ]);
        $product = Product::active()->with('activePacks')->findOrFail($data['product_id']);

        // A product with packs is always bought as a pack; default to the smallest.
        $pack = null;
        if ($product->activePacks->isNotEmpty()) {
            $pack = empty($data['pack_id'])
                ? $product->activePacks->first()
                : $product->activePacks->firstWhere('id', $data['pack_id']);
            abort_unless((bool) $pack, 422, 'That pack is not available.');
        }

        $quantity = (int) ($data['quantity'] ?? 1);
        if ($product->stock < ($pack?->units ?? 1) * $quantity) {
            $error = "{$product->name} does not have enough stock.";

            return $request->boolean('drawer') ? $this->fragment($error) : back()->with('error', $error);
        }

        $this->cart->add($product, $pack?->id, $quantity);

        $event = Pixel::addToCart($product, $pack, $quantity);
        if ($request->boolean('drawer')) {
            return $this->fragment(event: $event);
        }

        // The next page reports it to Meta.
        return ($request->boolean('buy_now')
            ? redirect()->route('checkout')
            : redirect()->route('cart')->with('success', 'Added to your cart.'))->with('pixel_event', $event);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['key' => 'required|string|max:30', 'quantity' => 'required|integer|min:0']);
        $this->cart->update($data['key'], (int) $data['quantity']);

        return $request->boolean('drawer') ? $this->fragment() : redirect()->route('cart');
    }

    public function coupon(Request $request)
    {
        $code = strtoupper(trim((string) $request->validate(['code' => 'nullable|string|max:40'])['code'] ?? ''));
        if ($code === '') {
            $this->cart->setCoupon(null);

            return redirect()->route('cart');
        }

        $this->cart->setCoupon($code);
        $problem = $this->cart->coupon()?->problemFor($this->cart->subtotal(), $this->cart->buyer()) ?? ($this->cart->coupon() ? null : 'Invalid coupon code.');
        if ($problem) {
            $this->cart->setCoupon(null);

            return redirect()->route('cart')->with('error', $problem);
        }

        return redirect()->route('cart')->with('success', 'Coupon applied.');
    }
}
