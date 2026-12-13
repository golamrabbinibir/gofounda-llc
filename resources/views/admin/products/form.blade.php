@extends('layouts.admin')
@section('title', $product->exists ? 'Edit product' : 'Add product')
@section('content')
@php($ex = $product->exists)
@php($llc = \App\Support\Site::isLlc())
<div class="flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
        <a href="{{ route('admin.products.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← Products</a>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight">{{ $ex ? $product->title : 'Add product' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $ex ? 'Edit details, stock and delivery for this product.' : ($llc ? 'Fill in the details. Your team delivers it after the client orders.' : 'Fill in the details. You can add stock, files and add-ons right after creating it.') }}</p>
    </div>
    <div class="flex items-center gap-2">
        @if($ex)<a href="{{ route('products.show',$product) }}" target="_blank" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">View on site</a>@endif
        <button form="productForm" class="btn-primary !rounded-lg">{{ $ex ? 'Save changes' : 'Create product' }}</button>
    </div>
</div>

<div class="mt-5 grid grid-cols-[minmax(0,1fr)] xl:grid-cols-[minmax(0,1fr)_21rem] gap-6 items-start" x-data='{ mode: @json(old("sell_mode", $ex ? $product->mode() : ($llc ? "service" : "stock"))), title: @json(old("title",$product->title)), price: @json(old("price",$product->price)), compare: @json(old("compare_price",$product->compare_price)) }'>

{{-- ============ LEFT: main content ============ --}}
<div class="space-y-6 min-w-0">
<form id="productForm" method="POST" enctype="multipart/form-data" action="{{ $ex ? route('admin.products.update',$product) : route('admin.products.store') }}" class="space-y-6">@csrf @if($ex) @method('PUT') @endif

@if($llc)
<input type="hidden" name="sell_mode" :value="mode">
@else
<div class="card !p-0">
    <div class="sec-head"><span class="sec-ico"><x-icon name="bolt" class="h-5 w-5"/></span><div><h2>How is this product sold?</h2><p>Pick one. It decides stock, ordering and delivery</p></div></div>
    <div class="grid gap-3 p-5 sm:grid-cols-2">
        @foreach([
            'stock' => ['Ready stock (Excel)', 'You upload an Excel/CSV of products. Customers get one instantly. Stock count is shown, and it says Out of stock when it runs out.'],
            'preorder' => ['Pre-order', 'Customers can order even with no stock. You upload the product first, then approve the order to deliver it.'],
            'service' => ['Order service', 'No upload and no stock. Customer orders, sends their details, and your team does the work.'],
            'file' => ['File download', 'You upload files. Customer downloads them right after paying.'],
        ] as $k => [$t, $dsc])
        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition" :class="mode==='{{ $k }}' ? 'border-[#2563eb] bg-[#e8f0ff]/60 ring-2 ring-[#2563eb]/15' : 'border-slate-200 hover:border-slate-300'">
            <input type="radio" name="sell_mode" value="{{ $k }}" x-model="mode" class="mt-1 h-4 w-4"><span><b class="text-sm">{{ $t }}</b><span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ $dsc }}</span></span>
        </label>
        @endforeach
    </div>
    @error('sell_mode')<p class="px-5 pb-3 text-sm text-red-600">{{ $message }}</p>@enderror
    @unless($ex)<p x-show="mode==='stock' || mode==='preorder'" x-cloak class="mx-5 mb-5 rounded-lg bg-amber-50 p-3 text-xs text-amber-700">Create the product first, then you will see the box to upload your Excel stock file.</p>@endunless
</div>
@endif

<div class="card !p-0">
    <div class="sec-head"><span class="sec-ico"><x-icon name="cube" class="h-5 w-5"/></span><div><h2>Basic information</h2><p>Name, type and where it appears</p></div></div>
    <div class="grid gap-4 p-5 md:grid-cols-2">
        <div class="md:col-span-2"><label class="label">Title</label><input name="title" x-model="title" value="{{ old('title',$product->title) }}" required class="input"></div>
        <div><label class="label">Type</label><select name="type" class="input">@php($typeList = $llc ? array_intersect_key(\App\Models\Product::TYPES, array_flip(['service','llc_package','esim','subscription'])) : \App\Models\Product::TYPES)@php($typeList += $product->type && isset(\App\Models\Product::TYPES[$product->type]) ? [$product->type => \App\Models\Product::TYPES[$product->type]] : [])@foreach($typeList as $k=>$v)<option value="{{ $k }}" @selected(old('type',$product->type ?: ($llc ? 'service' : null))===$k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="label">Category</label><select name="category_id" class="input">@foreach($categories as $c)<option value="{{ $c->id }}" @selected((int)old('category_id',$product->category_id)===$c->id)>{{ $c->name }}</option>@endforeach</select></div>
    </div>
</div>

<div class="card !p-0">
    <div class="sec-head"><span class="sec-ico"><x-icon name="dollar" class="h-5 w-5"/></span><div><h2>Pricing</h2><p>What customers pay</p></div></div>
    <div class="grid gap-4 p-5 md:grid-cols-2">
        <div><label class="label">Price (USD)</label><div class="relative"><span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">$</span><input name="price" x-model="price" type="number" step="0.01" min="0" value="{{ old('price',$product->price) }}" class="input !pl-8" placeholder="Auto from plans"></div></div>
        <div><label class="label">Compare-at price <span class="font-normal text-slate-400">(optional, shown crossed out)</span></label><div class="relative"><span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">$</span><input name="compare_price" x-model="compare" type="number" step="0.01" min="0" value="{{ old('compare_price',$product->compare_price) }}" class="input !pl-8"></div></div>
    </div>
</div>

<?php
$plansInit = old('plans', ($product->hasPlans() ? $product->plans : collect())->map(function ($pl) { return ['label' => $pl->label, 'days' => $pl->days, 'price' => (float) $pl->price]; })->values()->all());
?>
<div class="card !p-0" x-data='{ plans: @json($plansInit), preset(){ this.plans=[{label:"1 Day",days:1,price:""},{label:"7 Days",days:7,price:""},{label:"1 Month",days:30,price:""}] } }'>
    <div class="sec-head !items-start flex-wrap justify-between">
        <div class="flex items-center gap-3"><span class="sec-ico"><x-icon name="bolt" class="h-5 w-5"/></span><div><h2>Duration plans <span class="font-normal text-slate-400">(optional)</span></h2><p>For subscriptions and eSIM plans: customer picks a duration and sees its price. The cheapest plan becomes the "From" price.</p></div></div>
        <div class="flex gap-2"><button type="button" @click="preset()" x-show="!plans.length" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Use 1 Day / 7 Days / 1 Month</button></div>
    </div>
    <div class="p-5 space-y-3">
        <template x-for="(pl,i) in plans" :key="i">
            <div class="grid grid-cols-12 gap-2 items-end">
                <div class="col-span-12 sm:col-span-5"><label class="label" x-show="i===0">Name</label><input :name="'plans['+i+'][label]'" x-model="pl.label" placeholder="e.g. 7 Days" class="input"></div>
                <div class="col-span-5 sm:col-span-3"><label class="label" x-show="i===0">Valid days</label><input type="number" min="1" :name="'plans['+i+'][days]'" x-model="pl.days" placeholder="7" class="input"></div>
                <div class="col-span-5 sm:col-span-3"><label class="label" x-show="i===0">Price (USD)</label><input type="number" step="0.01" min="0" :name="'plans['+i+'][price]'" x-model="pl.price" placeholder="0.00" class="input"></div>
                <div class="col-span-2 sm:col-span-1"><button type="button" @click="plans.splice(i,1)" class="h-[2.6rem] w-full rounded-xl border border-slate-200 text-slate-400 hover:text-rose-600 hover:bg-rose-50" aria-label="Remove">✕</button></div>
            </div>
        </template>
        <button type="button" @click="plans.push({label:'',days:'',price:''})" class="rounded-lg border border-dashed border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">+ Add a plan</button>
        <p class="text-xs text-slate-400">Leave empty for a normal single-price product. "Valid days" is shown to the customer as an expiry date after delivery.</p>
    </div>
</div>

<div class="card !p-0">
    <div class="sec-head"><span class="sec-ico"><x-icon name="doc" class="h-5 w-5"/></span><div><h2>Description</h2><p>What customers read on the product page</p></div></div>
    <div class="space-y-4 p-5">
        <div><label class="label">Short description</label><input name="short_description" value="{{ old('short_description',$product->short_description) }}" maxlength="400" class="input"></div>
        <div><label class="label">Full description</label><textarea name="description" rows="6" class="input">{{ old('description',$product->description) }}</textarea></div>
        <div><label class="label">Features <span class="font-normal text-slate-400">(one per line)</span></label><textarea name="features_text" rows="4" class="input">{{ old('features_text', implode("\n", $product->features ?? [])) }}</textarea></div>
    </div>
</div>

<div class="card !p-0">
    <div class="sec-head"><span class="sec-ico"><x-icon name="bolt" class="h-5 w-5"/></span><div><h2>Delivery details</h2><p>Delivery and processing notes</p></div></div>
    <div class="grid gap-4 p-5 md:grid-cols-2">
        <div><label class="label">Delivery information</label><input name="delivery_info" value="{{ old('delivery_info',$product->delivery_info) }}" class="input" placeholder="Instant delivery after payment"></div>
        <div><label class="label">Processing time <span class="font-normal text-slate-400">(services)</span></label><input name="processing_time" value="{{ old('processing_time',$product->processing_time) }}" class="input" placeholder="5–7 business days"></div>
        <div><label class="label">Download limit per purchase <span class="font-normal text-slate-400">(blank = unlimited)</span></label><input name="download_limit" type="number" min="1" value="{{ old('download_limit',$product->download_limit) }}" class="input"></div>
    </div>
</div>

<div class="card !p-0">
    <div class="sec-head"><span class="sec-ico"><x-icon name="chart" class="h-5 w-5"/></span><div><h2>Search engine listing</h2><p>Title and snippet for Google</p></div></div>
    <div class="grid gap-4 p-5 md:grid-cols-2">
        <div><label class="label">SEO title</label><input name="meta_title" value="{{ old('meta_title',$product->meta_title) }}" class="input"></div>
        <div><label class="label">SEO description</label><input name="meta_description" value="{{ old('meta_description',$product->meta_description) }}" class="input"></div>
    </div>
</div>
</form>

@if($ex)
<div class="card !p-0" x-show="mode==='stock' || mode==='preorder'" x-cloak>
    <div class="sec-head !items-start flex-wrap justify-between">
        <div class="flex items-center gap-3"><span class="sec-ico"><x-icon name="cube" class="h-5 w-5"/></span><div><h2>Stock</h2><p>Upload an Excel or CSV file. One product per row, the count updates by itself.</p></div></div>
        <div class="flex gap-3 text-center">
            <div class="rounded-xl bg-[#e8f0ff] px-5 py-2"><p class="text-2xl font-extrabold text-[#1d4ed8]">{{ $product->stockItems()->whereNull('order_id')->count() }}</p><p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">In stock</p></div>
            <div class="rounded-xl bg-slate-100 px-5 py-2"><p class="text-2xl font-extrabold text-slate-700">{{ $product->stockItems()->whereNotNull('order_id')->count() }}</p><p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Sold</p></div>
        </div>
    </div>
    <div class="p-5">
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.products.stock.upload',$product) }}" class="flex flex-wrap items-center gap-3">
            @csrf
            <input type="file" name="stock_file" required accept=".xlsx,.csv,.txt" class="input !w-auto flex-1 min-w-[14rem]">
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="has_header" value="1" checked> First row is a heading</label>
            <button class="btn-primary !rounded-lg">Upload &amp; add to stock</button>
        </form>
        @error('stock_file')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        <p class="mt-3 text-xs text-slate-400">Several columns in a row are joined as <i>email | password</i>. <b>IP:</b> <i>ip | port | username | password</i>. <b>eSIM:</b> one row = one eSIM, either the full <i>LPA:1$smdp.address$ACTIVATIONCODE</i> or two columns <i>SM-DP+ address | activation code</i> (QR code is made automatically). Duplicates are skipped. <a href="{{ route('admin.products.stock.template') }}" class="font-semibold text-[#1d4ed8]">Download sample file</a></p>
    </div>
</div>

<div class="card !p-0" x-show="mode==='file'" x-cloak>
    <div class="sec-head"><span class="sec-ico"><x-icon name="download" class="h-5 w-5"/></span><div><h2>Digital files</h2><p>Private files customers can download after purchase</p></div></div>
    <div class="p-5">
        <ul class="divide-y divide-slate-100 text-sm">@forelse($product->files as $f)<li class="flex items-center justify-between gap-2 py-2.5"><span class="truncate">{{ $f->original_name }} <span class="text-xs text-slate-400">{{ number_format($f->size/1048576,2) }} MB</span></span><form method="POST" action="{{ route('admin.products.files.destroy',[$product,$f]) }}">@csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600">Remove</button></form></li>@empty<li class="py-2 text-slate-400">No files uploaded.</li>@endforelse</ul>
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.products.files.store',$product) }}" class="mt-3 flex flex-wrap gap-3">@csrf<input type="file" name="file" required class="input !w-auto flex-1 min-w-[14rem]"><button class="btn-primary !rounded-lg">Upload file</button></form>
    </div>
</div>

<div class="grid gap-6 md:grid-cols-2">
    <div class="card !p-0">
        <div class="sec-head"><span class="sec-ico"><x-icon name="plus" class="h-5 w-5"/></span><div><h2>Add-ons</h2><p>Optional extras customers can add at checkout</p></div></div>
        <div class="p-5">
            <ul class="divide-y divide-slate-100 text-sm">@forelse($product->addons as $a)<li class="flex items-center justify-between py-2.5"><span>{{ $a->title }} — {{ money($a->price) }}</span><form method="POST" action="{{ route('admin.products.addons.destroy',[$product,$a]) }}">@csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600">Remove</button></form></li>@empty<li class="py-2 text-slate-400">None.</li>@endforelse</ul>
            <form method="POST" action="{{ route('admin.products.addons.store',$product) }}" class="mt-3 space-y-2">@csrf<input name="title" placeholder="Registered agent (1 year)" required class="input"><input name="price" type="number" step="0.01" min="0" placeholder="Price" required class="input"><button class="btn-primary w-full justify-center !rounded-lg">Add add-on</button></form>
        </div>
    </div>
    <div class="card !p-0">
        <div class="sec-head"><span class="sec-ico"><x-icon name="doc" class="h-5 w-5"/></span><div><h2>Order form fields</h2><p>Extra details asked after purchase</p></div></div>
        <div class="p-5">
            <ul class="divide-y divide-slate-100 text-sm">@forelse($product->formFields as $f)<li class="flex items-center justify-between py-2.5"><span>{{ $f->label }} <span class="text-xs text-slate-400">({{ $f->type }}{{ $f->is_required ? ', required' : '' }})</span></span><form method="POST" action="{{ route('admin.products.fields.destroy',[$product,$f]) }}">@csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600">Remove</button></form></li>@empty<li class="py-2 text-slate-400">None.</li>@endforelse</ul>
            <form method="POST" action="{{ route('admin.products.fields.store',$product) }}" class="mt-3 space-y-2">@csrf<input name="label" placeholder="Desired company name" required class="input"><select name="type" class="input"><option>text</option><option>textarea</option><option>email</option><option>number</option><option>select</option></select><input name="options_text" placeholder="Select options, comma separated" class="input"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_required" value="1" checked> Required</label><button class="btn-primary w-full justify-center !rounded-lg">Add field</button></form>
        </div>
    </div>
</div>
@endif
</div>

{{-- ============ RIGHT: status, image, delivery mode ============ --}}
<div class="space-y-6 xl:sticky xl:top-24">
    <div class="card !p-0 overflow-hidden">
        <div class="relative h-36 bg-gradient-to-br from-[#6d2689] via-[#9b3dbd] to-[#e63e66]">
            @if($ex && $product->thumbUrl())<img src="{{ $product->thumbUrl() }}" alt="" class="absolute inset-0 h-full w-full object-cover">@endif
            <span class="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-bold {{ ($product->is_active ?? true) ? 'text-emerald-600' : 'text-slate-500' }}">{{ ($product->is_active ?? true) ? 'ACTIVE' : 'HIDDEN' }}</span>
        </div>
        <div class="p-5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Preview</p>
            <p class="mt-1 line-clamp-2 font-bold leading-snug" x-text="title || 'Product title'"></p>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl font-extrabold text-[#1d4ed8]" x-text="'$'+(Number(price)||0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})"></span>
                <span class="text-sm text-slate-400 line-through" x-show="Number(compare)>Number(price)" x-text="'$'+Number(compare).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})"></span>
                <span class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[11px] font-bold text-emerald-600" x-show="Number(compare)>Number(price)" x-text="'-'+Math.round((1-Number(price)/Number(compare))*100)+'%'"></span>
            </div>
        </div>
    </div>

    <div class="card !p-0">
        <div class="sec-head"><span class="sec-ico"><x-icon name="check" class="h-5 w-5"/></span><div><h2>Visibility</h2><p>Control who can see this product</p></div></div>
        <div class="space-y-3 p-5 text-sm">
            <label class="flex items-center justify-between gap-3"><span><b>Active</b><span class="block text-xs text-slate-400">Visible to customers</span></span><input form="productForm" type="checkbox" name="is_active" value="1" class="h-5 w-5" @checked(old('is_active',$product->is_active ?? true))></label>
            <label class="flex items-center justify-between gap-3"><span><b>Featured</b><span class="block text-xs text-slate-400">Show on homepage</span></span><input form="productForm" type="checkbox" name="is_featured" value="1" class="h-5 w-5" @checked(old('is_featured',$product->is_featured))></label>
        </div>
    </div>

    <div class="card !p-0">
        <div class="sec-head"><span class="sec-ico"><x-icon name="folder" class="h-5 w-5"/></span><div><h2>Thumbnail</h2><p>Image shown on cards and the product page</p></div></div>
        <div class="p-5">
            @if($ex && $product->thumbUrl())<img src="{{ $product->thumbUrl() }}" alt="" class="mb-3 h-36 w-full rounded-xl border border-slate-100 object-cover">@endif
            <input form="productForm" type="file" name="thumbnail" accept="image/*" class="input">
        </div>
    </div>

    <button form="productForm" class="btn-primary w-full justify-center !rounded-lg">{{ $ex ? 'Save changes' : 'Create product' }}</button>
</div>

</div>
@endsection
