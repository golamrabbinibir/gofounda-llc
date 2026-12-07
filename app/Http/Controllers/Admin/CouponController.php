<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index()
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::with('products:id,title')->withSum('redemptions as saved', 'amount')->latest('id')->get(),
            'stats' => [
                'total' => Coupon::count(),
                'active' => Coupon::get()->filter(fn ($c) => $c->state() === 'active')->count(),
                'used' => CouponRedemption::count(),
                'saved' => (float) CouponRedemption::sum('amount'),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => 'percent', 'is_active' => true, 'min_order' => 0, 'per_user_limit' => 1]), 'products' => $this->productList(), 'selected' => []]);
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.form', ['coupon' => $coupon, 'products' => $this->productList(), 'selected' => $coupon->products()->pluck('products.id')->all()]);
    }

    private function productList()
    {
        return \App\Models\Product::with('category:id,name')->orderBy('title')->get(['id', 'title', 'category_id', 'is_active'])->groupBy(fn ($p) => $p->category?->name ?? 'Other');
    }

    private function syncProducts(Request $r, Coupon $c): void
    {
        $ids = $r->input('scope') === 'selected' ? array_map('intval', (array) $r->input('products', [])) : [];
        $c->products()->sync($ids);
    }

    private function data(Request $r, ?int $id = null): array
    {
        $r->merge(['code' => strtoupper(trim((string) $r->input('code')))]);
        $d = $r->validate([
            'code' => ['required', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($id)],
            'description' => 'nullable|max:190',
            'type' => 'required|in:percent,fixed',
            'value' => 'required|numeric|min:0.01|max:1000000',
            'min_order' => 'nullable|numeric|min:0|max:1000000',
            'max_discount' => 'nullable|numeric|min:0.01|max:1000000',
            'usage_limit' => 'nullable|integer|min:1',
            'per_user_limit' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
            'scope' => 'required|in:all,selected',
            'products' => 'nullable|array',
            'products.*' => 'integer|exists:products,id',
        ], ['code.regex' => 'Use only letters, numbers, - and _ in the code.']);
        if ($d['scope'] === 'selected' && empty($d['products'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['products' => 'Pick at least one product, or choose "All products".']);
        }
        unset($d['scope'], $d['products']);
        if ($d['type'] === 'percent' && (float) $d['value'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['value' => 'A percentage cannot be more than 100.']);
        }
        foreach (['min_order', 'max_discount', 'usage_limit', 'per_user_limit', 'starts_at', 'expires_at'] as $k) {
            if (($d[$k] ?? '') === '') {
                $d[$k] = $k === 'min_order' ? 0 : null;
            }
        }
        $d['is_active'] = $r->boolean('is_active');
        if ($d['expires_at']) {
            $d['expires_at'] = \Illuminate\Support\Carbon::parse($d['expires_at'])->endOfDay();
        }

        return $d;
    }

    public function store(Request $r)
    {
        $c = Coupon::create($this->data($r));
        $this->syncProducts($r, $c);
        Audit::log('coupon.create', 'coupon', $c->id, ['code' => $c->code]);

        return redirect()->route('admin.coupons.index')->with('status', 'Coupon '.$c->code.' created.');
    }

    public function update(Request $r, Coupon $coupon)
    {
        $coupon->update($this->data($r, $coupon->id));
        $this->syncProducts($r, $coupon);
        Audit::log('coupon.update', 'coupon', $coupon->id);

        return redirect()->route('admin.coupons.index')->with('status', 'Coupon '.$coupon->code.' saved.');
    }

    public function toggle(Coupon $coupon)
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('status', $coupon->code.($coupon->is_active ? ' turned on.' : ' turned off.'));
    }

    public function destroy(Coupon $coupon)
    {
        Audit::log('coupon.delete', 'coupon', $coupon->id, ['code' => $coupon->code]);
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('status', 'Coupon deleted.');
    }

    public function generate()
    {
        return response()->json(['code' => strtoupper(Str::random(8))]);
    }
}
