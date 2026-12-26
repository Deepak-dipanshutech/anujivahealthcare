<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>document.documentElement.classList.add('js')</script>
    <title>@yield('title', $siteName.' — Ayurvedic & Herbal Wellness')</title>
    <meta name="description" content="@yield('description', 'Authentic Ayurvedic juices, capsules and wellness products from '.$siteName.'.')">
    @if(\App\Http\Middleware\NoIndexTestHost::applies(request()))<meta name="robots" content="noindex, nofollow">@endif
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mona+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/site.css') }}?v={{ filemtime(public_path('assets/site.css')) }}">
    @stack('head')
    @include('partials.meta-pixel')
</head>
<body>
@include('partials.meta-pixel', ['noscript' => true])
<a class="skip" href="#main">Skip to content</a>
@if($announcement = \App\Models\Setting::get('announcement'))
    <div class="announce">{{ $announcement }}</div>
@endif

<header class="header">
    <div class="wrap header-top">
        <button type="button" class="icon-btn menu-toggle" aria-label="Menu" aria-expanded="false" aria-controls="nav"><x-glyph name="menu" :size="26" /></button>
        <a href="{{ route('home') }}" class="logo">
            @if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $siteName }}">@else<strong>{{ $siteName }}</strong>@endif
        </a>
        <form id="site-search" class="search" action="{{ route('shop') }}" role="search" data-suggest="{{ route('search.suggest') }}" data-hints="{{ json_encode($searchHints) }}">
            <input type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Search products" aria-label="Search products" autocomplete="off">
            <button aria-label="Search"><x-glyph name="search" :size="20" /></button>
        </form>
        <div class="header-actions">
            <button type="button" class="icon-btn search-toggle" aria-label="Open search" aria-expanded="false" aria-controls="site-search"><x-glyph name="search" :size="24" /></button>
            <a class="icon-btn" href="{{ auth()->check() ? route('account') : route('login') }}" aria-label="My account"><x-glyph name="user" /></a>
            <a class="icon-btn" data-cart-open href="{{ route('cart') }}" aria-label="Cart, {{ $cartCount }} items">
                <x-glyph name="cart" />@if($cartCount)<span class="count">{{ $cartCount }}</span>@endif
            </a>
        </div>
    </div>
    <nav id="nav" class="nav" aria-label="Main">
        <div class="nav-head">
            <a href="{{ route('home') }}" class="nav-logo">@if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $siteName }}" width="56" height="56">@else<strong>{{ $siteName }}</strong>@endif</a>
            <button type="button" class="icon-btn nav-close" aria-label="Close menu"><x-glyph name="close" :size="24" /></button>
        </div>
        <ul class="wrap">
            <li><a href="{{ route('home') }}" @class(['on' => request()->routeIs('home')])>Home</a></li>
            <li class="drop">
                <button type="button" aria-expanded="false" aria-haspopup="true">Shop by Category <x-glyph name="down" :size="16" /></button>
                <ul class="drop-panel">
                    @foreach($navCategories as $c)
                        <li><a href="{{ route('category', $c->slug) }}">
                            <span class="drop-icon">@if($c->image)<img src="{{ asset('uploads/'.$c->image) }}" alt="" loading="lazy">@else<x-glyph name="leaf" :size="20" />@endif</span>
                            {{ $c->name }}
                        </a></li>
                    @endforeach
                    @if($navHasCombos)
                        <li><a href="{{ route('combos') }}"><span class="drop-icon drop-combo"><x-glyph name="gift" :size="20" /></span> Combo Packs</a></li>
                    @endif
                    <li class="drop-all"><a href="{{ route('shop') }}">View all products <x-glyph name="arrow" :size="18" /></a></li>
                </ul>
            </li>
            <li><a href="{{ route('shop') }}" @class(['on' => request()->routeIs('shop')])>Shop All</a></li>
            @if($navHasCombos)<li><a href="{{ route('combos') }}" @class(['on' => request()->routeIs('combos')])>Combos <em class="nav-new">New</em></a></li>@endif
            <li><a href="{{ route('consultation') }}" @class(['on' => request()->routeIs('consultation')])>Free Consultation</a></li>
            <li><a href="{{ route('track') }}" @class(['on' => request()->routeIs('track')])>Track Order</a></li>
            <li><a href="{{ route('contact') }}" @class(['on' => request()->routeIs('contact')])>Contact Us</a></li>
        </ul>
    </nav>
    <div class="nav-backdrop"></div>
</header>

<main id="main">
    @if(session('success'))<div class="wrap"><p class="flash ok" role="status">{{ session('success') }}</p></div>@endif
    @if(session('error'))<div class="wrap"><p class="flash bad" role="alert">{{ session('error') }}</p></div>@endif
    @error('cart')<div class="wrap"><p class="flash bad" role="alert">{{ $message }}</p></div>@enderror
    @yield('content')
</main>

<footer class="footer">
    @if($disclaimer = \App\Models\Setting::get('footer_disclaimer'))
        <div class="disclaimer"><p class="wrap"><strong>Disclaimer:</strong> {{ $disclaimer }}</p></div>
    @endif
    <div class="wrap footer-grid">
        <div>
            @if($logoUrl)
                <a class="footer-logo" href="{{ route('home') }}"><img src="{{ $logoUrl }}" alt="{{ $siteName }}" width="92" height="92" loading="lazy"></a>
            @else
                <h2 class="footer-brand">{{ $siteName }}</h2>
            @endif
            <p>{{ \App\Models\Setting::get('company_description') }}</p>
            @if($about = $footerPages->firstWhere('slug', 'about-us'))
                <a class="footer-more" href="{{ route('page', $about->slug) }}">More about us <x-glyph name="arrow" :size="17" /></a>
            @endif
            <p class="social">
                @foreach(['facebook_url' => ['Facebook', 'facebook'], 'instagram_url' => ['Instagram', 'instagram'], 'youtube_url' => ['YouTube', 'youtube']] as $key => [$label, $icon])
                    @if($url = \App\Models\Setting::get($key))<a href="{{ $url }}" rel="noopener" target="_blank" aria-label="{{ $label }}" title="{{ $label }}"><x-glyph :name="$icon" :size="22" /></a>@endif
                @endforeach
            </p>
        </div>
        <div>
            <h3>Information</h3>
            <ul>@foreach($footerPages as $p)<li><a href="{{ route('page', $p->slug) }}">{{ $p->title }}</a></li>@endforeach</ul>
        </div>
        <div>
            <h3>Quick links</h3>
            <ul>
                <li><a href="{{ route('shop') }}">Shop all</a></li>
                <li><a href="{{ route('track') }}">Track order</a></li>
                <li><a href="{{ route('consultation') }}">Free consultation</a></li>
                <li><a href="{{ route('contact') }}">Contact us</a></li>
                <li><a href="{{ auth()->check() ? route('account') : route('login') }}">My account</a></li>
            </ul>
        </div>
        <div>
            <h3>Contact</h3>
            @if($v = \App\Models\Setting::get('store_address'))<p class="row"><x-glyph name="pin" :size="18" /><span class="lines-as-typed">{{ $v }}</span></p>@endif
            @if($v = \App\Models\Setting::get('contact_phone'))<p class="row"><x-glyph name="phone" :size="18" /><a href="tel:{{ preg_replace('/[^\d+]/', '', $v) }}">{{ $v }}</a></p>@endif
            @if($v = \App\Models\Setting::get('contact_email'))<p class="row"><x-glyph name="mail" :size="18" /><a href="mailto:{{ $v }}">{{ $v }}</a></p>@endif
        </div>
    </div>
    <p class="copy">© {{ date('Y') }} {{ $siteName }}. All rights reserved.</p>
</footer>
@if($wa = preg_replace('/\D/', '', (string) \App\Models\Setting::get('whatsapp_number')))
    <a class="wa-float" href="https://wa.me/{{ $wa }}?text={{ urlencode('Hello, I have a question about your products.') }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp"><x-glyph name="chat" :size="24" /><span>Chat</span></a>
@endif
<dialog class="cart-drawer" data-url="{{ route('cart.drawer') }}" data-add="{{ route('cart.add') }}" aria-labelledby="cart-drawer-title">
    <div class="drawer-head">
        <h2 id="cart-drawer-title">Your cart <span></span></h2>
        <button type="button" class="icon-btn drawer-close" aria-label="Close cart"><x-glyph name="close" :size="24" /></button>
    </div>
    <div class="drawer-body"></div>
</dialog>
<script src="{{ asset('assets/site.js') }}?v={{ filemtime(public_path('assets/site.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
