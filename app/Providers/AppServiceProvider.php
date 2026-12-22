<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Cart;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Cart::class);
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
        Paginator::defaultView('partials.pagination');

        // Page titles are built before the layout runs, so every view needs the name.
        View::composer('*', fn ($view) => $view->with('siteName', Setting::get('site_name', config('app.name'))));

        View::composer('layouts.app', function ($view) {
            $logo = Setting::get('company_logo');
            $view->with([
                'logoUrl' => $logo ? asset('uploads/'.$logo) : null,
                'navHasCombos' => Product::active()->where('is_combo', true)->exists(),
                'navCategories' => Category::active()->whereHas('products', fn ($q) => $q->active())->get(),
                'footerPages' => Page::where('is_active', true)->orderBy('id')->get(['slug', 'title']),
                'cartCount' => app(Cart::class)->count(),
                'searchHints' => $this->searchHints(),
            ]);
        });
    }

    /** Short product names that type themselves into the search box. */
    private function searchHints(): array
    {
        return Product::active()->orderByDesc('is_featured')->orderBy('id')->limit(12)->pluck('name')
            ->map(fn (string $name) => Str::words(Str::squish(preg_replace('/^anujiva(\s+healthcare)?\s+|\(.*?\)|\b(concentrated|premium|herbal|natural)\b|\b\d+\s?ml\b/i', '', $name)), 4, ''))
            ->filter()->unique()->take(8)->values()->all();
    }
}
