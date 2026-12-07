{{-- Order summary. Vars: $product, optional $q (cents), $intent --}}
<aside class="card p-5 lg:sticky lg:top-24 h-fit">
    <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Order summary</p>
    <p class="mt-2 text-lg font-extrabold text-slate-900">{{ $product->title }}</p>
    @if(!empty($intent['llc_name']))<p class="mt-0.5 text-sm text-slate-600">{{ $intent['llc_name'] }}</p>@endif
    <dl class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">
        <div class="flex justify-between"><dt class="text-slate-600">{{ $product->title }}</dt><dd class="font-semibold">{{ money($product->price) }}</dd></div>
        @isset($q)
            <div class="flex justify-between"><dt class="text-slate-600">{{ $intent['state'] ?? '' }} state filing fee</dt><dd class="font-semibold">{{ money($q['fee'] / 100) }}</dd></div>
            <div class="flex justify-between border-t border-slate-100 pt-3 text-base"><dt class="font-extrabold">Total</dt><dd class="font-extrabold text-brand-700">{{ money($q['total'] / 100) }}</dd></div>
        @else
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
