<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AccountController extends Controller
{
    public function loginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt($credentials + ['status' => 'active'], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email or password is incorrect.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('account'));
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], ['phone.regex' => 'Enter a 10 digit mobile number.']);

        Auth::login(User::create($data));
        $request->session()->regenerate();

        return redirect()->intended(route('account'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function show(Request $request)
    {
        return view('account', ['user' => $request->user(), 'orders' => $request->user()->orders()->with('items.product')->paginate(10)]);
    }

    /** Puts a past order back in the cart, at today's prices. */
    public function reorder(Request $request, Cart $cart, string $number)
    {
        $order = $request->user()->orders()->with('items')->where('order_number', $number)->firstOrFail();

        $missed = [];
        foreach ($order->items as $item) {
            $product = Product::active()->with('activePacks')->find($item->product_id);
            $pack = $product?->activePacks->firstWhere('units', $item->units_per_pack);
            $sameSize = $pack || ($product?->activePacks->isEmpty() && $item->units_per_pack === 1);
            if (! $product || ! $sameSize || $product->stock < $item->units_per_pack) {
                $missed[] = $item->product_name;

                continue;
            }
            $cart->add($product, $pack?->id, $item->quantity);
        }

        $reply = redirect()->route('cart');

        return $missed
            ? $reply->with('error', 'Not available now: '.implode(', ', $missed))
            : $reply->with('success', 'Your items are back in the cart.');
    }

    public function update(Request $request)
    {
        $request->user()->update($request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
        ]));

        return back()->with('success', 'Profile updated.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Password changed.');
    }

    public function forgotForm()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        Password::sendResetLink($request->validate(['email' => 'required|email']));

        // Same answer whether or not the address exists.
        return back()->with('success', 'If that email is registered, a reset link has been sent to it.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => is_string($email = $request->query('email')) ? $email : '']);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, fn (User $user, string $password) => $user->forceFill(['password' => Hash::make($password)])->save());

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Password reset. Please log in.')
            : back()->withErrors(['email' => __($status)]);
    }
}
