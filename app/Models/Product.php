<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Product extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'bestseller_order' => 'integer',
        'collection_order' => 'integer',
        'is_combo' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function faqs()
    {
        return $this->hasMany(ProductFaq::class)->orderBy('sort_order')->orderBy('id');
    }

    /** The products this combo is made of, in the order shown on its page. Empty for a normal product. */
    public function comboItems()
    {
        return $this->belongsToMany(self::class, 'combo_items', 'combo_id', 'product_id')->withPivot('sort_order')->orderBy('combo_items.sort_order')->orderBy('products.id');
    }

    public function packs()
    {
        return $this->hasMany(ProductPack::class)->orderBy('sort_order')->orderBy('units');
    }

    public function activePacks()
    {
        return $this->packs()->where('is_active', true);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->where('status', 'approved')->latest();
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    /** Every active size of this product (itself included), smallest first. Empty without a variant_group. */
    public function variants()
    {
        return $this->hasMany(self::class, 'variant_group', 'variant_group')
            ->where('is_active', true)->orderBy('variant_sort')->orderBy('id');
    }

    /** True when the customer can choose between sizes: at least two active ones. */
    public function hasVariants(): bool
    {
        return $this->variant_group !== null && $this->variants->count() > 1;
    }

    /** Approved reviews of this size and of its sibling sizes, newest first. */
    public function variantReviews(): Collection
    {
        $ids = $this->hasVariants() ? $this->variants->pluck('id') : collect([$this->id]);

        return Review::where('status', 'approved')->whereIn('product_id', $ids)->latest()->get();
    }

    /**
     * One product per size group, for lists. The one kept is a size that is in stock, then one named in
     * $prefer (earlier is better), then the smallest. Products without a group all stay, in their original order.
     */
    /**
     * Whether the sizes of one product (500 mL, 1000 mL...) show as one card in lists. The client wants every size
     * listed on its own, so this is off; the product page still lets the customer switch size.
     */
    public const MERGE_SIZES_IN_LISTS = false;

    /** The products of a list, one card per size, or one per product when MERGE_SIZES_IN_LISTS is on. */
    public static function forListing(Collection $products, array $prefer = []): Collection
    {
        return self::MERGE_SIZES_IN_LISTS ? static::collapseVariants($products, $prefer) : $products->values();
    }

    public static function collapseVariants(Collection $products, array $prefer = []): Collection
    {
        $rank = fn ($p) => ($at = array_search($p->id, $prefer, true)) === false ? PHP_INT_MAX : $at;
        $kept = $products->whereNotNull('variant_group')->groupBy('variant_group')
            ->map(fn (Collection $sizes) => $sizes->sort(fn ($a, $b) => [$a->stock <= 0, $rank($a), $a->variant_sort, $a->id] <=> [$b->stock <= 0, $rank($b), $b->variant_sort, $b->id])->first()->id);

        return $products->filter(fn ($p) => $p->variant_group === null || $kept[$p->variant_group] === $p->id)->values();
    }

    /**
     * The home page product list: the best sellers that have a position (admin: "Best seller position") first, in that
     * order, then all the others in the order given.
     */
    public static function prioritised(Collection $products): Collection
    {
        $placeOf = static::placeOf($products);

        return static::forListing($products)->sortBy($placeOf)->values();
    }

    /**
     * SQL for ORDER BY that puts the best sellers with a position first, in their order, and keeps the rest after them
     * (null when none of the $cards is one). $all is every size that matched; $cards is one product per group.
     */
    public static function priorityOrderSql(Collection $all, Collection $cards): ?string
    {
        $placeOf = static::placeOf($all);
        $first = $cards->filter(fn ($p) => $placeOf($p) < PHP_INT_MAX)->sortBy($placeOf)->pluck('id')->values();
        if ($first->isEmpty()) {
            return null;
        }

        return 'CASE products.id '.$first->map(fn ($id, $i) => 'WHEN '.(int) $id.' THEN '.$i)->implode(' ').' ELSE '.$first->count().' END';
    }

    /**
     * The position set in admin (best sellers only; empty = after the numbered ones). Each size has its own place; only
     * when sizes share one card (MERGE_SIZES_IN_LISTS) does the group stand where its best-placed size does.
     */
    private static function placeOf(Collection $products): \Closure
    {
        $place = fn ($p) => $p->is_featured && $p->bestseller_order !== null ? (int) $p->bestseller_order : PHP_INT_MAX;
        if (! self::MERGE_SIZES_IN_LISTS) {
            return $place;
        }
        $groupPlace = $products->whereNotNull('variant_group')->groupBy('variant_group')->map(fn (Collection $sizes) => $sizes->min($place));

        return fn ($p) => $p->variant_group === null ? $place($p) : $groupPlace[$p->variant_group];
    }

    /** Price of a single unit when no pack is chosen. */
    public function unitPrice(): float
    {
        $sale = (float) $this->sale_price;

        return $sale > 0 ? $sale : (float) $this->price;
    }

    /** What the customer pays for the smallest way of buying this product. */
    public function fromPrice(): float
    {
        $pack = $this->activePacks->first();

        return $pack ? (float) $pack->price : $this->unitPrice();
    }

    /** One price, or lowest to highest when the packs differ. Shown on the video cards. */
    public function priceRange(): string
    {
        $prices = $this->activePacks->pluck('price')->map(fn ($price) => (float) $price);

        return $prices->unique()->count() > 1
            ? '₹'.number_format($prices->min()).' – ₹'.number_format($prices->max())
            : '₹'.number_format($this->fromPrice());
    }

    /** Struck-through price shown beside fromPrice(). */
    public function mrp(): float
    {
        $pack = $this->activePacks->first();
        $mrp = (float) $this->price;

        return $pack ? max((float) $pack->regular_price, $pack->units * $mrp) : $mrp;
    }

    public function discountPercent(): int
    {
        $mrp = $this->mrp();

        return $mrp > 0 ? (int) round(($mrp - $this->fromPrice()) / $mrp * 100) : 0;
    }

    /** The card badge: what is saved in rupees, from the smallest saving to the biggest across the packs ('' when nothing is off). */
    public function savingLabel(): string
    {
        $savings = ($this->activePacks->isEmpty() ? collect([$this->mrp() - $this->fromPrice()]) : $this->activePacks->map->savings())
            ->filter(fn ($saving) => $saving > 0);
        if ($savings->isEmpty()) {
            return '';
        }
        [$least, $most] = [$savings->min(), $savings->max()];

        return 'Save ₹'.number_format($least).($most > $least ? ' to ₹'.number_format($most) : '');
    }

    public function inStock(): bool
    {
        return $this->stock > 0;
    }

    public function url(): string
    {
        return route('product', $this->slug);
    }
}
