@extends('layouts.admin')
@section('title','Compliance reminders')
@section('content')
<x-page-head title="Compliance reminders" sub="Yearly deadlines for LLC clients. They are added automatically when an LLC order is completed, and you can add more. Clients are reminded 30, 7 and 1 day before, and on the due date." />

<form method="POST" action="{{ route('admin.compliance.bulk') }}" class="card mt-5 space-y-4 p-5" x-data="{ lines: [{type:'registered_agent',title:'Registered agent renewal',due:'',price:'',action:'bill'}], types: @js($types), add(){ this.lines.push({type:'annual_report',title:'',due:'',price:'',action:'mark_done'}) } }">
    @csrf
    <h2 class="font-bold">Send reminders &amp; bill to a client</h2>
    <p class="-mt-2 text-xs text-slate-500">Add one or more items (for example Registered agent + Business address + Annual report). The client gets ONE notification, sees every item in the Compliance calendar, and gets ONE bill for the items set to "Pay bill". For each item you choose what the client can do: pay our bill, mark it done themselves (when they pay or file it on their own), or just see the reminder.</p>
    <div class="max-w-xs"><label class="label">Order number</label><input name="order_no" value="{{ old('order_no') }}" required class="input"></div>
    <template x-for="(l, n) in lines" :key="n">
      <div class="grid gap-3 rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200 sm:grid-cols-12">
        <div class="sm:col-span-2"><label class="label">Type</label><select :name="`lines[${n}][type]`" x-model="l.type" @change="if(!l.title) l.title = types[l.type]" class="input"><template x-for="(label, k) in types" :key="k"><option :value="k" x-text="label"></option></template></select></div>
        <div class="sm:col-span-3"><label class="label">Title</label><input :name="`lines[${n}][title]`" x-model="l.title" required maxlength="190" class="input"></div>
        <div class="sm:col-span-2"><label class="label">Due date</label><input type="date" :name="`lines[${n}][due_date]`" x-model="l.due" required class="input"></div>
        <div class="sm:col-span-2"><label class="label">Client option</label><select :name="`lines[${n}][action]`" x-model="l.action" class="input"><option value="bill">Pay bill (we bill)</option><option value="mark_done">Mark done (client pays/handles)</option><option value="none">Reminder only</option></select></div>
        <div class="sm:col-span-1" x-show="l.action === 'bill'"><label class="label">Price $</label><input type="number" step="0.01" min="0" :name="`lines[${n}][price]`" x-model="l.price" :required="l.action === 'bill'" class="input"></div>
        <div class="flex items-end sm:col-span-1"><button type="button" @click="lines.length > 1 && lines.splice(n,1)" class="btn-ghost w-full justify-center !px-0" title="Remove">✕</button></div>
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
            <td class="td"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ ['overdue'=>'bg-rose-50 text-rose-600','soon'=>'bg-amber-50 text-amber-600','ok'=>'bg-slate-100 text-slate-500','done'=>'bg-emerald-50 text-emerald-600'][$st] }}">{{ strtoupper($st) }}</span></td>
            <td class="td"><div class="flex justify-end gap-2">
                @if($st !== 'done')<form method="POST" action="{{ route('admin.compliance.done', $i) }}">@csrf<button class="btn-ghost !py-1.5">Done</button></form>@endif
                <form method="POST" action="{{ route('admin.compliance.destroy', $i) }}" onsubmit="return confirm('Delete this reminder?')">@csrf @method('DELETE')<button class="btn-danger !py-1.5">Delete</button></form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="5" class="td py-10 text-center text-slate-400">No reminders yet.</td></tr>
    @endforelse
    </tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
