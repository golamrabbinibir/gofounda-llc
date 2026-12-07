@extends('layouts.admin')
@section('title','Categories')
@section('content')
<x-page-head title="Categories" :sub="$categories->count().' categories · the sort number sets the order. "On site" shows or hides a category everywhere; "Home page" decides if its products appear on the front page.'"/>

<div class="mt-6 grid grid-cols-[minmax(0,1fr)] xl:grid-cols-[minmax(0,1fr)_22rem] gap-6 items-start">
<div class="card overflow-hidden">
    <div class="hidden lg:grid grid-cols-[minmax(0,1fr)_4.5rem_4.5rem_4.5rem_5.5rem_6.5rem_9rem] gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
        <span>Category</span><span>Icon</span><span>Order</span><span>On site</span><span>Home page</span><span>Products</span><span class="text-right">Actions</span>
    </div>
    <div class="divide-y divide-slate-100">
    @foreach($categories as $c)
    <form method="POST" action="{{ route('admin.categories.update',$c) }}" class="grid grid-cols-2 lg:grid-cols-[minmax(0,1fr)_4.5rem_4.5rem_4.5rem_5.5rem_6.5rem_9rem] items-center gap-3 px-5 py-3 transition hover:bg-slate-50/60">@csrf @method('PUT')
        <div class="col-span-2 lg:col-span-1"><input name="name" value="{{ $c->name }}" class="input !py-2 font-semibold" aria-label="Name"></div>
        <input name="icon" value="{{ $c->icon }}" placeholder="🙂" class="input !py-2 text-center" aria-label="Icon">
        <input name="sort_order" type="number" value="{{ $c->sort_order }}" class="input !py-2 text-center" aria-label="Order">
        <label class="relative inline-flex cursor-pointer items-center" title="Show this category on the website at all"><input type="checkbox" name="is_active" value="1" class="peer sr-only" @checked($c->is_active)>
            <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span></label>
        <label class="relative inline-flex cursor-pointer items-center" title="Show this category's products on the home page"><input type="checkbox" name="show_on_home" value="1" class="peer sr-only" @checked($c->show_on_home ?? true)>
            <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span></label>
        <span class="justify-self-start rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $c->products_count }} {{ \Illuminate\Support\Str::plural('product', $c->products_count) }}</span>
        <div class="col-span-2 lg:col-span-1 flex items-center justify-end gap-2">
            <button class="rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Save</button>
            <button form="del{{ $c->id }}" class="rounded-lg border border-rose-200 px-3.5 py-1.5 text-sm font-semibold text-rose-600 hover:bg-rose-50" onclick="return confirm('Delete this category?')">Delete</button>
        </div>
    </form>
    <form id="del{{ $c->id }}" method="POST" action="{{ route('admin.categories.destroy',$c) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
    </div>
</div>

<form method="POST" action="{{ route('admin.categories.store') }}" class="card p-6 space-y-4 xl:sticky xl:top-24">@csrf
    <div><h2 class="font-bold text-lg">Add category</h2><p class="text-xs text-slate-500">Create a new group for products.</p></div>
    <div><label class="label">Name</label><input name="name" required placeholder="e.g. Social Media Services" class="input"></div>
    <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Icon (emoji)</label><input name="icon" placeholder="🙂" class="input"></div>
        <div><label class="label">Sort order</label><input name="sort_order" type="number" placeholder="0" class="input"></div>
    </div>
    <button class="btn-primary w-full justify-center py-3">Add category</button>
</form>
</div>
@endsection
