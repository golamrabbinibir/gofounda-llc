@extends('layouts.admin')
@section('title', $coupon->exists ? 'Edit coupon' : 'New coupon')
@section('content')
<a href="{{ route('admin.coupons.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← Coupons</a>
<h1 class="mt-1 text-2xl font-extrabold tracking-tight">{{ $coupon->exists ? 'Edit '.$coupon->code : 'New coupon' }}</h1>
<form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update',$coupon) : route('admin.coupons.store') }}" class="mt-5 grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-[minmax(0,1fr)_20rem] items-start" x-data="{ type: @js(old('type',$coupon->type)), scope: @js(old('scope', count(old('products',$selected)) ? 'selected' : 'all')), q: '' }">
    @csrf @if($coupon->exists) @method('PUT') @endif
    <div class="space-y-6">
        <div class="card !p-0">
            <div class="sec-head"><span class="sec-ico"><x-icon name="ticket" class="h-5 w-5"/></span><div><h2>Discount</h2><p>Code and how much it takes off</p></div></div>
            <div class="grid gap-4 p-5 md:grid-cols-2">
                <div><label class="label">Coupon code</label><input name="code" value="{{ old('code',$coupon->code) }}" required class="input font-mono uppercase" placeholder="WELCOME10"></div>
                <div><label class="label">Note <span class="font-normal text-slate-400">(only you see it)</span></label><input name="description" value="{{ old('description',$coupon->description) }}" class="input" placeholder="Launch offer"></div>
                <div><label class="label">Type</label><select name="type" x-model="type" class="input"><option value="percent">Percentage (%)</option><option value="fixed">Fixed amount ($)</option></select></div>
                <div><label class="label"><span x-text="type==='percent' ? 'Percent off' : 'Amount off (USD)'"></span></label><input name="value" type="number" step="0.01" min="0.01" value="{{ old('value',$coupon->value) }}" required class="input"></div>
                <div><label class="label">Minimum order <span class="font-normal text-slate-400">(USD, 0 = none)</span></label><input name="min_order" type="number" step="0.01" min="0" value="{{ old('min_order',$coupon->min_order) }}" class="input"></div>
                <div x-show="type==='percent'"><label class="label">Maximum discount <span class="font-normal text-slate-400">(USD, blank = no cap)</span></label><input name="max_discount" type="number" step="0.01" min="0.01" value="{{ old('max_discount',$coupon->max_discount) }}" class="input"></div>
            </div>
        </div>
        <div class="card !p-0">
            <div class="sec-head"><span class="sec-ico"><x-icon name="cube" class="h-5 w-5"/></span><div><h2>Works on</h2><p>Choose which products this coupon can be used for</p></div></div>
            <div class="space-y-4 p-5">
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4" :class="scope==='all' ? 'border-[#f0782c] bg-[#fdeee3]/60' : 'border-slate-200'"><input type="radio" name="scope" value="all" x-model="scope" class="mt-1"><span><b class="text-sm">All products</b><span class="block text-xs text-slate-500">Works on everything in the store</span></span></label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4" :class="scope==='selected' ? 'border-[#f0782c] bg-[#fdeee3]/60' : 'border-slate-200'"><input type="radio" name="scope" value="selected" x-model="scope" class="mt-1"><span><b class="text-sm">Only selected products</b><span class="block text-xs text-slate-500">Tick the products below</span></span></label>
                </div>
                <div x-show="scope==='selected'" x-cloak>
                    <input type="text" x-model="q" placeholder="Search products..." class="input mb-3">
                    <div class="max-h-80 space-y-4 overflow-y-auto rounded-xl border border-slate-100 p-3">
                        @foreach($products as $cat => $list)
                            <div>
                                <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $cat }}</p>
                                <div class="space-y-1">
                                    @foreach($list as $p)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50" x-show="!q || @js(strtolower($p->title)).includes(q.toLowerCase())">
                                            <input type="checkbox" name="products[]" value="{{ $p->id }}" @checked(in_array($p->id, array_map('intval', (array) old('products',$selected))))>
                                            <span class="min-w-0 flex-1 truncate">{{ $p->title }}</span>
                                            @unless($p->is_active)<span class="text-[10px] font-bold text-slate-400">HIDDEN</span>@endunless
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('products')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
        <div class="card !p-0">
            <div class="sec-head"><span class="sec-ico"><x-icon name="clock" class="h-5 w-5"/></span><div><h2>Limits and dates</h2><p>Leave blank for no limit</p></div></div>
            <div class="grid gap-4 p-5 md:grid-cols-2">
                <div><label class="label">Total uses allowed</label><input name="usage_limit" type="number" min="1" value="{{ old('usage_limit',$coupon->usage_limit) }}" class="input" placeholder="Unlimited"></div>
                <div><label class="label">Uses per client</label><input name="per_user_limit" type="number" min="1" value="{{ old('per_user_limit',$coupon->per_user_limit) }}" class="input" placeholder="Unlimited"></div>
                <div><label class="label">Starts on</label><input name="starts_at" type="date" value="{{ old('starts_at',$coupon->starts_at?->format('Y-m-d')) }}" class="input"></div>
                <div><label class="label">Expires on</label><input name="expires_at" type="date" value="{{ old('expires_at',$coupon->expires_at?->format('Y-m-d')) }}" class="input"></div>
            </div>
        </div>
    </div>
    <div class="space-y-6 xl:sticky xl:top-24">
        <div class="card !p-0">
            <div class="sec-head"><span class="sec-ico"><x-icon name="check" class="h-5 w-5"/></span><div><h2>Status</h2><p>Turn the coupon on or off</p></div></div>
            <div class="space-y-4 p-5">
                <label class="flex items-center justify-between text-sm"><span><b>Active</b><span class="block text-xs text-slate-400">Clients can use it</span></span><input type="checkbox" name="is_active" value="1" class="h-5 w-5" @checked(old('is_active',$coupon->is_active))></label>
                @if($errors->any())<p class="rounded-xl bg-rose-50 p-3 text-sm text-rose-600">{{ $errors->first() }}</p>@endif
                <button class="btn-primary w-full justify-center !rounded-lg">{{ $coupon->exists ? 'Save coupon' : 'Create coupon' }}</button>
            </div>
        </div>
        <div class="card p-5 text-sm text-slate-500">The discount applies to the product price, add-ons and quantity. State fees are not discounted, and an order can never become completely free.</div>
    </div>
</form>
@endsection
