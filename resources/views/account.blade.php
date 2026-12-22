@extends('layouts.app')

@section('title', 'My account | '.$siteName)

@section('content')
<div class="wrap block account-page">
    <header class="account-head">
        <span class="account-avatar" aria-hidden="true">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
        <div>
            <h1>Hello, {{ $user->name }}</h1>
            <p class="muted">{{ $user->email }}</p>
        </div>
        <div class="account-actions">
            @if($user->isAdmin())<a class="btn btn-dark" href="{{ url('admin') }}">Open admin panel</a>@endif
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn">Log out</button></form>
        </div>
    </header>

    <div class="cart-layout">
        <div class="checkout-main">
            <h2 class="account-title">My orders @if($orders->total())<small>{{ $orders->total() }}</small>@endif</h2>
            @forelse($orders as $order)
                <article class="step-card account-order">
                    <header class="order-head">
                        <div>
                            <h3>{{ $order->order_number }}</h3>
                            <p class="muted">{{ $order->created_at->format('d M Y') }}</p>
                        </div>
                        <p>
                            @include('partials.order-badges')
                        </p>
                    </header>
                    @include('partials.order-progress')
                    @include('partials.order-items')
                    <details>
                        <summary>Price details</summary>
                        @include('partials.order-totals')
                    </details>
                    <footer class="order-foot">
                        <p>Total <strong>₹{{ number_format($order->total_amount) }}</strong></p>
                        <div>
                            <a class="btn" href="{{ route('order.show', $order->order_number) }}">View details</a>
                            <form method="post" action="{{ route('account.reorder', $order->order_number) }}">@csrf<button class="btn btn-green">Order again</button></form>
                        </div>
                    </footer>
                </article>
            @empty
                <div class="step-card account-empty">
                    <span class="pay-icon"><x-glyph name="cart" :size="24" /></span>
                    <p>No orders yet.</p>
                    <a class="btn btn-green" href="{{ route('shop') }}">Start shopping</a>
                </div>
            @endforelse
            {{ $orders->links() }}
        </div>
        <aside class="account-side">
            <form method="post" action="{{ route('account.update') }}" class="form step-card">
                @csrf
                <h2 class="wide"><x-glyph name="user" :size="20" /> Profile</h2>
                <x-field name="name" label="Full name" required wide autocomplete="name" :value="$user->name" />
                <x-field name="phone" label="Mobile number" type="tel" required wide autocomplete="tel-national" inputmode="numeric" maxlength="10" :value="$user->phone" />
                <button class="btn btn-green">Save</button>
            </form>
            <form method="post" action="{{ route('account.password') }}" class="form step-card">
                @csrf
                <h2 class="wide"><x-glyph name="shield" :size="20" /> Change password</h2>
                <x-field name="current_password" label="Current password" type="password" required wide autocomplete="current-password" />
                <x-field name="password" label="New password" type="password" required wide autocomplete="new-password" />
                <x-field name="password_confirmation" label="Repeat new password" type="password" required wide autocomplete="new-password" />
                <button class="btn btn-dark">Change password</button>
            </form>
        </aside>
    </div>
</div>
@endsection
