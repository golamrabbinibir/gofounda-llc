@extends('layouts.admin')
@section('title','New invoice')
@section('content')
<a href="{{ route('admin.invoices.index') }}" class="text-sm text-slate-500 hover:underline">← Invoices</a>
<h1 class="mt-2 text-2xl font-extrabold tracking-tight">New custom invoice</h1>
<p class="mt-1 text-sm text-slate-500">Pick products from your website or type your own item. You can change the name and price of every line.</p>

@if($errors->any())<div class="mt-4 rounded-xl bg-rose-50 p-4 text-sm text-rose-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

<form method="POST" action="{{ route('admin.invoices.store') }}" enctype="multipart/form-data" class="mt-5 space-y-5"
      x-data='invoiceForm(@json($products), @json(old("lines", [])))'>
    @csrf
    <div class="card p-5">
        <label class="label">Client email</label>
        <input name="email" type="email" required value="{{ old('email', $email) }}" placeholder="client@example.com" class="input">
        <p class="mt-1 text-xs text-slate-500">The client must already have an account.</p>
    </div>

    <div class="space-y-3">
        <template x-for="(l, i) in lines" :key="l.key">
            <div class="card p-4 sm:p-5">
                <div class="flex items-center justify-between"><p class="text-sm font-bold text-slate-500" x-text="'Item ' + (i+1)"></p><button type="button" x-show="lines.length>1" @click="remove(i)" class="text-xs font-semibold text-rose-600">Remove</button></div>
                <div class="mt-3 grid gap-3 sm:grid-cols-6">
                    <div class="sm:col-span-6">
                        <label class="label">Product from your website (optional)</label>
                        <select :name="'lines['+i+'][product_id]'" x-model="l.product_id" @change="pick(l)" class="input">
                            <option value="">— Custom item (write your own) —</option>
                            <template x-for="p in products" :key="p.id"><option :value="p.id" x-text="p.title + '  ($' + p.price.toFixed(2) + ')'"></option></template>
                        </select>
                    </div>
                    <div class="sm:col-span-6"><label class="label">Item name (shown to the client)</label><input :name="'lines['+i+'][title]'" x-model="l.title" required maxlength="190" class="input"></div>
                    <div class="sm:col-span-2"><label class="label">Price (USD)</label><input :name="'lines['+i+'][price]'" x-model.number="l.price" type="number" step="0.01" min="0.01" required class="input"></div>
                    <div class="sm:col-span-2"><label class="label">Quantity</label><input :name="'lines['+i+'][qty]'" x-model.number="l.qty" type="number" min="1" max="999" required class="input"></div>
                    <div class="sm:col-span-2"><label class="label">Type</label>
                        <select :name="'lines['+i+'][kind]'" x-model="l.kind" class="input"><option value="service">Service (we work on it)</option><option value="download">Downloadable</option></select></div>
                    <div class="sm:col-span-6" x-show="l.kind==='download'" x-cloak>
                        <label class="label">File for the client to download</label>
                        <input type="file" :name="'lines['+i+'][file]'" class="input !py-1.5">
                        <p class="mt-1 text-xs text-slate-500" x-show="l.product_id && fileCount(l)">Leave empty to give the product's own files.</p>
                    </div>
                </div>
                <p class="mt-3 text-right text-sm text-slate-500">Line total: <b class="text-slate-900" x-text="'$' + ((l.price||0)*(l.qty||0)).toFixed(2)"></b></p>
            </div>
        </template>
        <button type="button" @click="add()" class="btn-outline">+ Add another item</button>
    </div>

    <div class="card p-5 grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="label">Note to the client (optional)</label><textarea name="note" rows="3" maxlength="2000" class="input">{{ old('note') }}</textarea></div>
        <div><label class="label">Due date (optional)</label><input type="date" name="due_at" value="{{ old('due_at') }}" class="input"></div>
        <div class="flex items-end justify-end"><p class="text-lg font-extrabold">Total: <span x-text="'$' + total().toFixed(2)"></span></p></div>
    </div>

    <button class="btn-primary btn-brand">Send invoice to client</button>
</form>

<script>
function invoiceForm(products, old) {
    let k = 0;
    const blank = () => ({ key: ++k, product_id: '', title: '', price: '', qty: 1, kind: 'service' });
    return {
        products,
        lines: (old && old.length) ? old.map(o => ({ key: ++k, product_id: o.product_id || '', title: o.title || '', price: o.price || '', qty: o.qty || 1, kind: o.kind || 'service' })) : [blank()],
        add() { this.lines.push(blank()) },
        remove(i) { this.lines.splice(i, 1) },
        pick(l) { const p = this.products.find(x => String(x.id) === String(l.product_id)); if (p) { l.title = p.title; l.price = p.price; l.kind = p.kind; } },
        fileCount(l) { const p = this.products.find(x => String(x.id) === String(l.product_id)); return p ? p.files : 0 },
        total() { return this.lines.reduce((s, l) => s + (parseFloat(l.price) || 0) * (parseInt(l.qty) || 0), 0) },
    }
}
</script>
@endsection
