{{-- Order summary. Vars: $product; $q = CheckoutService::quote() (cents) once known, otherwise live Alpine totals (step 1) --}}
<aside class="card p-5 lg:sticky lg:top-24 h-fit">
    <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Order summary</p>
    <p class="mt-2 text-lg font-extrabold text-slate-900">{{ $product->title }}</p>
    @if(!empty($intent['label']))<p class="mt-0.5 text-sm text-slate-600">{{ $intent['label'] }}</p>@endif
    <dl class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">
    @isset($q['total'])
        <div class="flex justify-between"><dt class="text-slate-600">{{ $product->title }}{{ $q['plan'] ? ' ('.$q['plan']->label.')' : '' }}{{ $q['qty'] > 1 ? ' × '.$q['qty'] : '' }}</dt><dd class="font-semibold">{{ money(($q['unit'] * $q['qty']) / 100) }}</dd></div>
        @foreach($q['addons'] as $a)<div class="flex justify-between"><dt class="text-slate-600">+ {{ $a->title }}</dt><dd class="font-semibold">{{ money(\App\Support\Money::toCents($a->price) * $q['qty'] / 100) }}</dd></div>@endforeach
        @if($q['discount'] > 0)<div class="flex justify-between"><dt class="text-slate-600">Coupon discount</dt><dd class="font-semibold text-emerald-600">−{{ money($q['discount'] / 100) }}</dd></div>@endif
        @if($q['fee'] > 0)<div class="flex justify-between"><dt class="text-slate-600">{{ $intent['state'] ?? '' }} state filing fee</dt><dd class="font-semibold">{{ money($q['fee'] / 100) }}</dd></div>@endif
        <div class="flex justify-between border-t border-slate-100 pt-3 text-base"><dt class="font-extrabold">Total</dt><dd class="font-extrabold text-brand-700">{{ money($q['total'] / 100) }}</dd></div>
    @else
        <div class="flex justify-between"><dt class="text-slate-600">{{ $product->title }}</dt><dd class="font-semibold">{{ money($product->price) }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-600">State filing fee</dt><dd class="font-semibold" x-text="fee === null ? 'Pick a state' : '$' + fee"></dd></div>
        <div class="flex justify-between border-t border-slate-100 pt-3 text-base"><dt class="font-extrabold">Total</dt><dd class="font-extrabold text-brand-700" x-text="fee === null ? '$' + price : '$' + (price + fee)"></dd></div>
    @endisset
    </dl>
    @if($product->features)
    <ul class="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-xs text-slate-600">
        @foreach(array_slice($product->features, 0, 5) as $f)<li class="flex gap-2"><span class="font-bold text-brand-600">✓</span>{{ $f }}</li>@endforeach
    </ul>
    @endif
</aside>
