@extends('layouts.admin')
@section('title','Products & Categories')
@section('content')
@if($browse)
<x-page-head title="Products & Categories" :sub="$totals['all'].' products in '.$categories->count().' categories. Pick a category to see its products.'">
    <x-slot:actions>
        <form method="GET"><div class="searchbox"><x-icon name="doc"/><input name="q" placeholder="Search all products" class="input !w-56"></div></form>
        <a href="{{ route('admin.categories.index') }}" class="ibtn !py-2.5">Manage categories</a>
        <a href="{{ route('admin.products.create') }}" class="btn-primary !rounded-lg">+ Add product</a>
    </x-slot:actions>
</x-page-head>

<div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <a href="{{ route('admin.products.index', ['all' => 1]) }}" class="card group flex items-center gap-4 !p-5 transition hover:-translate-y-0.5 hover:shadow-lg">
        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-slate-900 text-white"><x-icon name="cube" class="h-7 w-7"/></span>
        <div class="min-w-0 flex-1"><p class="font-bold text-slate-900">All products</p><p class="text-xs text-slate-500">{{ $totals['all'] }} products · {{ $totals['active'] }} active</p></div>
        <span class="text-slate-300 transition group-hover:translate-x-1 group-hover:text-[#d9480f]">&rarr;</span>
    </a>
    @foreach($categories as $c)
    <a href="{{ route('admin.products.index', ['category' => $c->id]) }}" class="card group flex items-center gap-4 !p-5 transition hover:-translate-y-0.5 hover:shadow-lg">
        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-[#fdeee3] text-2xl">{{ $c->icon ?: '📦' }}</span>
        <div class="min-w-0 flex-1">
            <p class="truncate font-bold text-slate-900">{{ $c->name }}</p>
            <p class="text-xs text-slate-500">{{ $c->products_count }} {{ \Illuminate\Support\Str::plural('product', $c->products_count) }} · {{ $c->active_count }} active</p>
            @unless($c->is_active)<span class="mt-1 inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-slate-500">Hidden on site</span>@endunless
        </div>
        <span class="text-slate-300 transition group-hover:translate-x-1 group-hover:text-[#d9480f]">&rarr;</span>
    </a>
    @endforeach
</div>
@else
<x-page-head :title="$category ? $category->name : 'Products'" :back="['Categories', route('admin.products.index')]" :sub="$products->total().' '.\Illuminate\Support\Str::plural('product', $products->total()).($category ? ' in this category' : ' found')">
    <x-slot:actions>
        <form method="GET">@if($category)<input type="hidden" name="category" value="{{ $category->id }}">@endif<div class="searchbox"><x-icon name="doc"/><input name="q" value="{{ request('q') }}" placeholder="Search products" class="input !w-56"></div></form>
        <a href="{{ route('admin.products.create', $category ? ['category' => $category->id] : []) }}" class="btn-primary !rounded-lg">+ Add product</a>
    </x-slot:actions>
</x-page-head>

<div class="mt-5 card overflow-x-auto !p-0">
<table class="min-w-full">
    <thead><tr><th class="th">Product</th><th class="th">Sold as</th><th class="th">Price</th><th class="th">Stock</th><th class="th">Status</th><th class="th text-right"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($products as $p)
        <tr>
            <td class="td"><div class="flex items-center gap-3">
                <img src="{{ $p->coverUrl() }}" alt="" class="h-11 w-11 shrink-0 rounded-xl object-cover ring-1 ring-slate-200">
                <div class="min-w-0"><p class="max-w-[19rem] truncate font-semibold text-slate-900">{{ $p->title }}</p><p class="text-xs text-slate-400">{{ $p->category->name ?? '—' }} · {{ $p->typeLabel() }}</p></div></div></td>
            <td class="td"><span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-600">{{ \App\Models\Product::MODES[$p->mode()] }}</span></td>
            <td class="td"><span class="font-bold">{{ money($p->price) }}</span>@if($p->compare_price)<p class="text-xs text-slate-400 line-through">{{ money($p->compare_price) }}</p>@endif</td>
            <td class="td">
                @if(in_array($p->mode(), ['stock','preorder'], true))
                    @php $sc = $p->stockCount(); @endphp
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $sc > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}"><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ $sc > 0 ? $sc.' in stock' : 'Out of stock' }}</span>
                @else<span class="text-slate-300">—</span>@endif
            </td>
            <td class="td"><x-badge :status="$p->is_active ? 'active' : 'suspended'"/></td>
            <td class="td"><div class="flex items-center justify-end gap-2">
                <a href="{{ route('admin.products.edit',$p) }}" class="ibtn">Edit</a>
                <a href="{{ route('products.show',$p) }}" target="_blank" class="ibtn">View</a>
                <form method="POST" action="{{ route('admin.products.destroy',$p) }}" onsubmit="return confirm('Delete this product?')">@csrf @method('DELETE')<button class="ibtn danger">Delete</button></form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">No products yet. Click “Add product” to create the first one.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endif
@endsection
