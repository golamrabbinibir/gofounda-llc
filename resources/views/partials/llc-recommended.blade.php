@php($recommended = \App\Models\Product::recommendedForLlc())
@if($recommended->count())
<div class="card p-5">
    <h2 class="font-bold">Recommended for your new LLC</h2>
    <p class="text-sm text-slate-500 mt-1">Most LLC owners add these right after formation.</p>
    <div class="mt-4 grid {{ ($compact ?? false) ? 'grid-cols-1' : 'sm:grid-cols-2' }} gap-3">
        @foreach($recommended as $r)
        <a href="{{ route('products.show', $r) }}" class="group flex flex-col rounded-xl border border-slate-200 p-4 transition hover:border-brand-300 hover:shadow-md">
            <p class="font-semibold text-slate-900 group-hover:text-brand-700">{{ $r->title }}</p>
            <p class="mt-1 text-xs text-slate-500 line-clamp-2 flex-1">{{ $r->short_description }}</p>
            <div class="mt-3 flex items-center justify-between"><span class="font-bold">{{ money($r->price) }}</span><span class="text-xs font-semibold text-brand-600">View →</span></div>
        </a>
        @endforeach
    </div>
</div>
@endif
