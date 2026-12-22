<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\HomeSection;
use App\Models\Page;
use App\Models\Product;
use App\Models\Review;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    /** The price a product card shows, in SQL. Keep in step with Product::fromPrice(). */
    private const SHOWN_PRICE = 'COALESCE((SELECT pp.price FROM product_packs pp WHERE pp.product_id = products.id AND pp.is_active = 1 ORDER BY pp.sort_order, pp.units LIMIT 1), CASE WHEN products.sale_price > 0 THEN products.sale_price ELSE products.price END)';

    /** What a product card needs; `variants` is the list of sizes. */
    private const CARD = ['activePacks', 'reviews', 'images', 'variants.activePacks'];

    public function home()
    {
        $with = self::CARD;
        // Every product (and every size of it) once, best sellers with a position first. Best Sellers and (re-sorted below) the "All" tab use it.
        $prioritised = Product::prioritised(Product::active()->with($with)->orderByDesc('is_featured')->orderByDesc('is_combo')->orderBy('id')->get());
        // The "All" tab of Shop our collections: the admin's "Collection position" first, then the rest in the best seller order.
        $catalog = $prioritised->sortBy(fn ($p) => $p->collection_order ?? PHP_INT_MAX)->values();
        $sections = HomeSection::where('is_active', true)->orderBy('sort_order')->get();

        return view('home', [
            'sections' => $sections,
            'banners' => Banner::where('is_active', true)->orderBy('sort_order')->get(),
            'heroProducts' => $this->heroProducts(),
            'categories' => Category::active()->with(['products' => fn ($q) => $q->active()->with($with)])->get()
                ->each(fn ($c) => $c->setRelation('products', Product::forListing($c->products)))
                ->filter(fn ($c) => $c->products->isNotEmpty())->values(),
            // Only what the admin switched on as "Best seller" (is_featured), in the order of its "Best seller position", then the rest; 12 fill three rows.
            'bestsellers' => $prioritised->where('is_featured', true)->take(12)->values(),
            'catalog' => $catalog,
            'newArrivals' => Product::forListing(Product::active()->with($with)->latest()->orderByDesc('id')->get())->take(4),
            'videos' => Video::where('is_active', true)->with('product.activePacks')->orderBy('sort_order')->get(),
            'testimonials' => Review::where('status', 'approved')->where('rating', '>=', 4)->latest()->limit(6)->get(),
        ]);
    }

    /** The products that slide beside the home banner: the active combos only (a combo switched off is skipped). With none, the banner is full width. */
    private function heroProducts()
    {
        return Product::active()->with('activePacks')->where('is_combo', true)->orderBy('id')->get();
    }

    public function index(Request $request, ?Category $category = null)
    {
        abort_if($category && ! $category->is_active, 404);
        $combo = (bool) $request->route('combo');

        // A hand-edited address can send a list (?q[]=1) where one value is expected.
        [$search, $sort] = array_map(fn ($key) => is_string($value = $request->query($key)) ? trim($value) : '', ['q', 'sort']);

        $stock = array_values(array_intersect(['in', 'out'], array_filter((array) $request->query('stock'), 'is_string')));
        [$min, $max] = array_map(fn ($key) => is_numeric($request->query($key)) ? (int) $request->query($key) : null, ['min', 'max']);

        // Everything in this category or search, before the sidebar filters. The sidebar counts come from it.
        $matches = Product::active()
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($combo, fn ($q) => $q->where('is_combo', true))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('short_description', 'like', "%{$search}%")
                ->orWhere('key_ingredients', 'like', "%{$search}%")));
        // Every size matched is its own card (see Product::MERGE_SIZES_IN_LISTS).
        $sizes = $matches->get(['id', 'stock', 'variant_group', 'variant_sort', 'is_featured', 'bestseller_order']);
        $cards = Product::forListing($sizes);
        $counts = ['in' => $cards->where('stock', '>', 0)->count(), 'out' => $cards->where('stock', '<=', 0)->count()];
        $priority = Product::priorityOrderSql($sizes, $cards);
        $matches = Product::active()->whereIn('id', $cards->pluck('id'));
        $highest = (int) ceil((float) (clone $matches)->max(DB::raw(self::SHOWN_PRICE)));

        $products = $matches->with(self::CARD)
            ->when(count($stock) === 1, fn ($q) => $q->where('stock', $stock[0] === 'in' ? '>' : '<=', 0))
            ->when($min !== null, fn ($q) => $q->whereRaw(self::SHOWN_PRICE.' >= ?', [$min]))
            ->when($max !== null, fn ($q) => $q->whereRaw(self::SHOWN_PRICE.' <= ?', [$max]))
            ->when($sort === 'price_low', fn ($q) => $q->orderByRaw(self::SHOWN_PRICE))
            ->when($sort === 'price_high', fn ($q) => $q->orderByRaw(self::SHOWN_PRICE.' desc'))
            ->when($sort === 'new', fn ($q) => $q->latest())
            // Unless the visitor picked a sort: the priority products first (as on the home page), then the rest.
            ->when(! in_array($sort, ['price_low', 'price_high', 'new'], true) && $priority, fn ($q) => $q->orderByRaw($priority))
            ->orderByDesc('is_featured')->orderBy('id')
            ->paginate(12)->withQueryString();

        return view('shop', [
            'products' => $products,
            'category' => $category,
            'combo' => $combo,
            'hasCombos' => Product::active()->where('is_combo', true)->exists(),
            'categories' => Category::active()->get(),
            'search' => $search,
            'sort' => $sort,
            'stock' => $stock,
            'min' => $min,
            'max' => $max,
            'counts' => $counts,
            'highest' => $highest,
        ]);
    }

    /** Matches shown under the search box while typing. */
    public function suggest(Request $request)
    {
        $q = $request->query('q');
        $search = is_string($q) ? mb_substr(trim($q), 0, 60) : '';
        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        return response()->json(Product::active()->with('activePacks')
            ->where('name', 'like', "%{$search}%")
            ->orderByDesc('is_featured')->orderBy('id')->limit(6)->get()
            ->map(fn (Product $p) => [
                'name' => $p->name,
                'url' => $p->url(),
                'price' => '₹'.number_format($p->fromPrice()),
                'image' => $p->image ? asset('uploads/'.$p->image) : null,
            ]));
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->load(['activePacks', 'images', 'faqs', 'category', 'variants', 'comboItems']);
        // Every size shows the reviews of all sizes, as they are one product to the customer.
        $reviews = $product->variantReviews();

        $related = Product::forListing(Product::active()->with(self::CARD)->whereKeyNot($product->id)
            ->when($product->variant_group, fn ($q) => $q->where(fn ($w) => $w->whereNull('variant_group')->orWhere('variant_group', '!=', $product->variant_group)))
            ->orderByRaw('category_id = ? desc', [$product->category_id ?? 0])
            ->orderByDesc('is_featured')->get())->take(4);

        return view('product', compact('product', 'related', 'reviews'));
    }

    public function review(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'title' => 'nullable|string|max:120',
            'comment' => 'required|string|max:1500',
        ]);

        Review::updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $request->user()->id],
            $data + ['name' => $request->user()->name, 'status' => 'pending'],
        );

        return back()->with('success', 'Thank you. Your review will appear after approval.');
    }

    public function page(Page $page)
    {
        abort_unless($page->is_active, 404);

        return view('page', compact('page'));
    }

    public function sitemap()
    {
        return response()->view('sitemap', [
            'products' => Product::active()->get(['slug', 'updated_at']),
            'categories' => Category::active()->get(),
            'pages' => Page::where('is_active', true)->get(['slug', 'updated_at']),
        ])->header('Content-Type', 'application/xml');
    }
}
