@extends('layouts.admin')
@section('title','Compliance reminders')
@section('content')
<x-page-head title="Compliance reminders" sub="Yearly deadlines for LLC clients. They are added automatically when an LLC order is completed, and you can add more. Clients are reminded 30, 7 and 1 day before, and on the due date." />

<form method="POST" action="{{ route('admin.compliance.bulk') }}" class="card mt-5 space-y-4 p-5" x-data="{ lines: [{type:'registered_agent',title:'Registered agent renewal',due:'',price:'',pay:true,mark:false,review:false}], types: @js($types), add(){ this.lines.push({type:'annual_report',title:'',due:'',price:'',pay:true,mark:true,review:true}) } }">
    @csrf
    <h2 class="font-bold">Send reminders &amp; bill to a client</h2>
    <p class="-mt-2 text-xs text-slate-500">Add one or more items (for example Registered agent + Business address + Annual report). The client gets ONE notification, sees every item in the Compliance calendar, and gets ONE bill for the items set to "Pay bill". For each item tick what the client can do. Example: State fee = Pay + Mark done + Processing (client pays us, or pays the state themselves and marks it done; you then complete it and attach the filed document). Registered agent = Pay only (done automatically after payment).</p>
    <div class="max-w-xs"><label class="label">Order number</label><input name="order_no" value="{{ old('order_no') }}" required class="input"></div>
    <template x-for="(l, n) in lines" :key="n">
      <div class="space-y-3 rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200">
        <div class="grid gap-3 sm:grid-cols-12">
          <div class="sm:col-span-3"><label class="label">Type</label><select :name="`lines[${n}][type]`" x-model="l.type" @change="if(!l.title) l.title = types[l.type]" class="input"><template x-for="(label, k) in types" :key="k"><option :value="k" x-text="label"></option></template></select></div>
          <div class="sm:col-span-4"><label class="label">Title</label><input :name="`lines[${n}][title]`" x-model="l.title" required maxlength="190" class="input"></div>
          <div class="sm:col-span-2"><label class="label">Due date</label><input type="date" :name="`lines[${n}][due_date]`" x-model="l.due" required class="input"></div>
          <div class="sm:col-span-2"><label class="label">Price (USD)</label><input type="number" step="0.01" min="0" :name="`lines[${n}][price]`" x-model="l.price" :required="l.pay" :disabled="!l.pay" placeholder="if client pays" class="input disabled:opacity-40"></div>
          <div class="flex items-end sm:col-span-1"><button type="button" @click="lines.length > 1 && lines.splice(n,1)" class="btn-ghost w-full justify-center !px-0" title="Remove">✕</button></div>
        </div>
        <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
          <label class="flex items-center gap-2"><input type="checkbox" value="1" :name="`lines[${n}][allow_pay]`" x-model="l.pay"> <b>Pay</b> option (we bill the client)</label>
          <label class="flex items-center gap-2"><input type="checkbox" value="1" :name="`lines[${n}][allow_mark]`" x-model="l.mark"> <b>Mark done</b> option (client pays or files it themselves)</label>
          <label class="flex items-center gap-2"><input type="checkbox" value="1" :name="`lines[${n}][review]`" x-model="l.review"> After pay / mark done: <b>Processing</b>, I complete it (and can attach a document)</label>
        </div>
      </div>
    </template>
    <button type="button" @click="add()" class="text-sm font-semibold text-brand-700">+ Add another item</button>
    <div><label class="label">Message to client (optional)</label><input name="message" value="{{ old('message') }}" maxlength="500" class="input" placeholder="e.g. Your yearly services are due for renewal."></div>
    @if($errors->any())<p class="text-sm text-rose-600">{{ $errors->first() }}</p>@endif
    <button class="btn-primary justify-center">Send to client</button>
</form>

<div class="card mt-5 overflow-x-auto"><table class="min-w-full">
    <thead><tr class="border-b border-slate-100"><th class="th">Client</th><th class="th">Item</th><th class="th">Due</th><th class="th">Status</th><th class="th text-right">Actions</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @forelse($items as $i)
        @php($st = $i->state())
        <tr>
            <td class="td"><p class="font-medium">{{ $i->user?->name }}</p><p class="text-xs text-slate-400">{{ $i->order?->order_no }}@if($i->order) · {{ $i->order->companyName() }}@endif</p></td>
            <td class="td">{{ $i->title }}<p class="text-xs text-slate-400">{{ $types[$i->type] ?? $i->type }}</p></td>
            <td class="td">{{ $i->due_date->format('M d, Y') }}</td>
            <td class="td"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ ['overdue'=>'bg-rose-50 text-rose-600','soon'=>'bg-amber-50 text-amber-600','ok'=>'bg-slate-100 text-slate-500','done'=>'bg-emerald-50 text-emerald-600','processing'=>'bg-sky-50 text-sky-600'][$st] }}">{{ strtoupper($st) }}</span></td>
            <td class="td"><div class="flex justify-end gap-2">
                @if($st !== 'done')<form method="POST" action="{{ route('admin.compliance.done', $i) }}" enctype="multipart/form-data" class="flex items-center gap-2">@csrf<input type="file" name="file" class="w-40 text-xs" title="Attach a document for the client (optional)"><button class="btn-ghost !py-1.5">Done</button></form>@elseif($i->file_path)<span class="self-center text-xs text-emerald-600">Document sent</span>@endif
                @if($st !== 'done' && $st !== 'processing')<details class="relative"><summary class="btn-ghost !py-1.5 cursor-pointer list-none">Bill / options</summary>
                    <form method="POST" action="{{ route('admin.compliance.bill', $i) }}" class="absolute right-0 z-20 mt-2 w-72 space-y-2 rounded-xl bg-white p-4 text-left shadow-xl ring-1 ring-slate-200">@csrf
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_pay" value="1" @checked($i->allow_pay)> <b>Pay</b> option (we bill the client)</label>
                        <input type="number" step="0.01" min="0" name="price" value="{{ $i->price }}" placeholder="Price (USD)" class="input">
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_mark" value="1" @checked($i->allow_mark)> <b>Mark done</b> option</label>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="review" value="1" @checked($i->review)> After pay / mark done: <b>Processing</b></label>
                        <button class="btn-primary w-full justify-center !py-2">Save &amp; send bill</button>
                    </form></details>@endif
                <form method="POST" action="{{ route('admin.compliance.destroy', $i) }}" onsubmit="return confirm('Delete this reminder?')">@csrf @method('DELETE')<button class="btn-danger !py-1.5">Delete</button></form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="5" class="td py-10 text-center text-slate-400">No reminders yet.</td></tr>
    @endforelse
    </tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
