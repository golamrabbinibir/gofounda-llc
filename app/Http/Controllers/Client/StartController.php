<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\Gateways;
use App\Services\CheckoutService;
use App\Services\NotificationService;
use App\Services\OtpService;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Step-by-step LLC order: 1 business details -> 2 account -> 3 payment. */
class StartController extends Controller
{
    private function pkg(Product $product): Product
    {
        abort_unless($product->is_active && $product->type === 'llc_package', 404);

        return $product;
    }

    private function intent(Product $product): ?array
    {
        return session('llc_start.'.$product->id);
    }

    /** Hand the wizard answers to the common payment page. */
    private function toPay(Product $product, array $d): void
    {
        session(['pay_intent' => [
            'token' => (string) Str::uuid(), 'product_id' => $product->id, 'title' => $product->title, 'label' => $d['llc_name'],
            'state' => $d['state'], 'qty' => 1, 'addons' => [], 'form' => [], 'coupon' => null, 'plan_id' => null,
            'extra' => ['Preferred LLC name' => $d['llc_name'], 'Business category' => $d['category']],
            'back' => route('llc.start', $product),
        ], 'url.intended' => route('pay')]);
    }

    public function show(Product $product)
    {
        $this->pkg($product);

        return view('llc.start', [
            'product' => $product,
            'states' => config('llc_states', []),
            'categories' => CheckoutService::CATEGORIES,
            'intent' => $this->intent($product) ?? [],
        ]);
    }

    public function details(Request $r, Product $product)
    {
        $this->pkg($product);
        $d = $r->validate([
            'llc_name' => ['required', 'string', 'max:120'],
            'category' => ['required', \Illuminate\Validation\Rule::in(CheckoutService::CATEGORIES)],
            'state' => ['required', \Illuminate\Validation\Rule::in(array_keys(config('llc_states', [])))],
        ]);
        session(['llc_start.'.$product->id => $d + ['product_id' => $product->id, 'slug' => $product->slug]]);

        if (Auth::check()) {
            $this->toPay($product, $d);

            return redirect()->route('pay');
        }

        return redirect()->route('llc.account', $product);
    }

    public function account(Request $r, Product $product)
    {
        $this->pkg($product);
        if (Auth::check() && $this->intent($product)) {
            $this->toPay($product, $this->intent($product));

            return redirect()->route('pay');
        }
        if (! $this->intent($product)) {
            return redirect()->route('llc.start', $product);
        }

        return view('llc.start-account', ['product' => $product, 'intent' => $this->intent($product) + ['label' => $this->intent($product)['llc_name']], 'q' => app(CheckoutService::class)->quote(new User(), ['product_id' => $product->id, 'state' => $this->intent($product)['state']])]);
    }

    public function createAccount(Request $r, Product $product, WalletService $wallet)
    {
        $this->pkg($product);
        abort_unless($this->intent($product), 404);
        $data = $r->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', PasswordRule::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ], ['email.unique' => 'This email already has an account. Please log in instead.']);

        $user = User::create($data);
        $wallet->walletFor($user);
        app(\App\Services\ReferralService::class)->attach($user, $r->session()->pull('ref'));
        try {
            app(\App\Services\EmailService::class)->sendTemplate($user->email, 'welcome', ['name' => $user->name, 'site' => config('app.name')], '/dashboard');
        } catch (\Throwable $e) {
        }

        $keep = $this->intent($product);
        Auth::login($user);
        $r->session()->regenerate();
        $this->toPay($product, $keep);
        $code = app(OtpService::class)->issue($user, 'verify');
        $r->session()->flash('dev_code', app(OtpService::class)->devHint($code));

        return redirect()->route('verification.notice');
    }
}
