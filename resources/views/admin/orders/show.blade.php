@extends('layouts.admin')
@section('title','Order '.$order->order_no)
@section('content')
<x-page-head :title="$order->order_no" :back="['Orders', route('admin.orders.index')]" :sub="'Placed '.$order->created_at->format('M d, Y · H:i').' · '.money($order->total).' · paid with '.$order->paidViaLabel().($order->payment_ref ? ' ('.$order->payment_ref.')' : '')">
    <x-slot:actions><a href="{{ route('admin.orders.invoice',$order->id) }}" target="_blank" class="ibtn !py-2.5">⬇ Download invoice</a><x-badge :status="$order->status"/></x-slot:actions>
</x-page-head>
<div class="mt-6 grid xl:grid-cols-3 gap-6">
<div class="xl:col-span-2 space-y-6">
<div class="card !p-0"><div class="border-b border-slate-100 px-5 py-4 font-bold">Items</div>@foreach($order->items as $it)<div class="px-5 py-3 flex justify-between border-b last:border-0"><div><p class="font-semibold">@if($it->product && auth()->user()->hasPermission('products'))<a href="{{ route('admin.products.edit',$it->product_id) }}" class="hover:text-[#1d4ed8] hover:underline" title="Open this product">{{ $it->title_snapshot }}</a>@else{{ $it->title_snapshot }}@endif @if($it->qty>1) <span class="text-slate-500 font-normal">× {{ $it->qty }}</span>@endif</p>@if($it->plan_label)<p class="text-xs text-slate-500">Plan: <b>{{ $it->plan_label }}</b>@if($it->plan_days && $order->completed_at) · valid until {{ $order->completed_at->copy()->addDays($it->plan_days)->format('M d, Y') }}@endif</p>@endif @foreach($it->addons ?? [] as $a)<p class="text-xs text-slate-500">+ {{ $a['title'] }} ({{ money($a['price']) }})</p>@endforeach</div><p class="font-bold">{{ money($it->price_snapshot * $it->qty) }}</p></div>@endforeach<div class="px-5 py-3 flex justify-between bg-slate-50 font-bold rounded-b-2xl"><span>Total</span><span>{{ money($order->total) }}</span></div></div>

@if($order->responses->count())<div class="card p-5"><h2 class="font-bold">Information submitted by client</h2><dl class="mt-3 grid sm:grid-cols-2 gap-3 text-sm">@foreach($order->responses as $r)<div><dt class="text-xs text-slate-500">{{ $r->label }}</dt><dd class="font-medium">{{ $r->value }}</dd></div>@endforeach</dl></div>@endif

<div class="card !p-0"><div class="border-b border-slate-100 px-5 py-4 font-bold">Documents <span class="text-xs font-normal text-slate-500">({{ $order->documents->count() }})</span></div>
@forelse($order->documents as $d)<div class="px-5 py-3 border-b last:border-0 flex flex-wrap items-center justify-between gap-2"><div><p class="text-sm font-semibold">{{ $d->title }}</p><p class="text-xs text-slate-500">{{ $d->direction==='team' ? '📤 Sent by our team' : '📥 From client' }} · {{ $d->original_name ?? 'Waiting for client' }}</p></div>
<div class="flex items-center gap-2">@if($d->direction!=='team')<x-badge :status="$d->status"/>@endif @if($d->file_path)<a class="text-brand-600 text-sm font-semibold" href="{{ route('admin.orders.documents.download',[$order->id,$d]) }}">Download</a>
@if($d->direction!=='team')<form method="POST" action="{{ route('admin.orders.documents.review',[$order->id,$d]) }}" class="flex gap-1">@csrf<button name="decision" value="approved" class="text-emerald-600 text-xs font-semibold">Approve</button><button name="decision" value="rejected" class="text-rose-600 text-xs font-semibold">Reject</button></form>@endif @endif</div></div>
@empty<p class="px-5 py-4 text-sm text-slate-500">No documents yet.</p>@endforelse
<form method="POST" action="{{ route('admin.orders.documents.request',$order->id) }}" class="px-5 py-4 bg-slate-50 flex gap-2 border-t">@csrf<input name="title" required placeholder="Ask the client for a document (e.g. Passport copy)" class="input"><button class="btn-primary btn-brand whitespace-nowrap">Request</button></form>
<form method="POST" action="{{ route('admin.orders.documents.send',$order->id) }}" enctype="multipart/form-data" class="px-5 py-4 bg-slate-50 rounded-b-2xl flex flex-wrap gap-2 border-t">@csrf<input name="title" required list="docTitles" placeholder="Send a file to the client (title)" class="input flex-1 min-w-[10rem]"><datalist id="docTitles"><option value="Filed Articles"><option value="Statement of the Organizer"><option value="Operating Agreement"><option value="EIN Confirmation Letter (CP 575)"><option value="Banking Resolution"><option value="Certificate of Formation"><option value="Annual Report"><option value="Registered Agent Confirmation"></datalist><input type="file" name="file" required class="input flex-1 min-w-[10rem] !py-1.5"><label class="flex w-full items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="needs_signature" value="1" class="rounded"> Client must sign it and send it back (for example SS-4, bank forms)</label><button class="btn-primary btn-brand whitespace-nowrap">Send file</button></form></div>

<div class="card !p-0"><div class="border-b border-slate-100 px-5 py-4 font-bold">Conversation & notes</div>
<form method="POST" action="{{ route('admin.orders.note',$order->id) }}" class="p-5 space-y-3 border-b">@csrf<textarea name="body" rows="3" required class="input" placeholder="Write a note or progress update…"></textarea><div class="flex flex-wrap items-center gap-3"><select name="visibility" class="input !w-auto"><option value="internal">Internal note (staff only)</option><option value="client">Update visible to client</option></select><button class="btn-primary btn-brand">Post</button></div></form>
@foreach($notes as $n)<div class="px-5 py-3 border-b last:border-0 {{ $n->is_internal ? 'bg-amber-50/50' : '' }}"><p class="text-sm whitespace-pre-line">{{ $n->body }}</p><p class="text-xs text-slate-500 mt-1">{{ $n->is_internal ? '🔒 Internal' : ($n->user_id === $order->user_id ? '💬 Message from client' : '👁 Client-visible') }} · {{ $n->user->name ?? '' }} · {{ $n->created_at->diffForHumans() }}</p></div>@endforeach</div>
</div>

<div class="space-y-6">
<div class="card p-5 text-sm"><h2 class="font-bold">Client</h2><p class="mt-2 font-semibold">{{ $order->user->name }}</p><p class="text-slate-500">{{ $order->user->email }}</p>@if(auth()->user()->isAdmin())<a href="{{ route('admin.clients.show',$order->user) }}" class="text-brand-600 font-semibold">View client →</a>@endif</div>

@if($stockProduct)
<div class="card p-5"><h2 class="font-bold">Pre-order approval</h2>
<p class="mt-1 text-xs text-slate-500">This order is for a stock product. Upload the product first, then approve. The client receives it instantly.</p>
<div class="mt-3 flex items-center justify-between rounded-xl {{ $stockHave >= $stockNeeded ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }} px-4 py-3 text-sm"><span>Needed <b>{{ $stockNeeded }}</b> · In stock <b>{{ $stockHave }}</b></span><b>{{ $stockHave >= $stockNeeded ? 'Ready' : 'Upload stock' }}</b></div>
@if($stockHave >= $stockNeeded)
<form method="POST" action="{{ route('admin.orders.approve-stock',$order->id) }}" class="mt-3">@csrf<button class="btn-primary btn-brand w-full justify-center">Approve &amp; deliver from stock</button></form>
@else
@if(auth()->user()->hasPermission('products'))<a href="{{ route('admin.products.edit',$stockProduct) }}" class="mt-3 flex w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Upload stock to “{{ $stockProduct->title }}” →</a>@else<p class="mt-3 text-sm text-slate-500">Ask an admin to upload stock for “{{ $stockProduct->title }}”.</p>@endif
<button type="button" disabled class="btn-primary mt-2 w-full cursor-not-allowed justify-center opacity-50">Approve &amp; deliver from stock</button>
@endif
</div>
@elseif($order->items->contains(fn ($i) => $i->product?->category?->slug === 'shop-esim'))
<div class="card p-5"><h2 class="font-bold">Approve &amp; send SIM details</h2>
<p class="text-xs text-slate-500 mt-1">Fill the number and activation details (or upload the QR image). Saving completes the order. The client then sees the number, QR code and details.</p>
@if($errors->any())<p class="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $errors->first() }}</p>@endif
<form method="POST" action="{{ route('admin.orders.deliver-esim',$order->id) }}" enctype="multipart/form-data" class="mt-3 space-y-3">@csrf
<div><label class="label">Phone number</label><input name="esim_number" value="{{ old('esim_number', $order->esim_number) }}" required class="input" placeholder="+1 555 123 4567"></div>
<div><label class="label">SM-DP+ address</label><input name="smdp" value="{{ old('smdp') }}" class="input" placeholder="smdp.example.com"></div>
<div><label class="label">Activation code</label><input name="code" value="{{ old('code') }}" class="input"></div>
<div><label class="label">or full LPA string (optional)</label><input name="lpa" value="{{ old('lpa') }}" class="input" placeholder="LPA:1$smdp.example.com$CODE"></div>
<div><label class="label">QR image (optional, if you have it from the carrier)</label><input type="file" name="qr" accept="image/*" class="input !py-1.5"></div>
<div><label class="label">Notes for the client (optional)</label><textarea name="notes" rows="3" class="input"></textarea></div>
<button class="btn-primary btn-brand w-full justify-center">{{ $order->status === 'completed' ? 'Update SIM details' : 'Approve & send to client' }}</button></form></div>
@else
<div class="card p-5"><h2 class="font-bold">Deliver order</h2>
<p class="text-xs text-slate-500 mt-1">Write the delivery details (login info, link, instructions). Saving completes the order and notifies the client.</p>
<form method="POST" action="{{ route('admin.orders.deliver',$order->id) }}" class="mt-3 space-y-3">@csrf<textarea name="content" rows="5" required class="input" placeholder="Delivery details…">{{ $order->delivery_content }}</textarea><button class="btn-primary btn-brand w-full justify-center">{{ $order->delivery_content ? 'Update delivery' : 'Deliver & complete' }}</button></form></div>
@endif
@if($order->isLlc() && ! in_array($order->status, ['cancelled','refunded'], true))
@php($ra = $order->llcServices->firstWhere('type','registered_agent'))
@php($ba = $order->llcServices->firstWhere('type','business_address'))
<div class="card p-5"><h2 class="font-bold">Registered agent &amp; business address</h2>
<p class="mt-1 text-xs text-slate-500">Yearly services. The business address renews together with the registered agent. The client sees both on My LLC.</p>
@if($ra)<p class="mt-2 text-sm">Status: <b>{{ ucfirst($ra->state()) }}</b> · renews {{ $ra->renews_at->format('M d, Y') }} ({{ $ra->daysLeft() }} days)@if($ra->openInvoice()) · <a class="text-brand-600 font-semibold" href="{{ route('admin.invoices.show',$ra->openInvoice()) }}">open renewal bill</a>@endif</p>@endif
<form method="POST" action="{{ route('admin.orders.services',$order->id) }}" class="mt-3 space-y-3">@csrf
<textarea name="address" rows="3" maxlength="1000" placeholder="Business address (text only). Leave empty if the package has no address." class="input">{{ old('address', $ba->details ?? '') }}</textarea>
<div class="grid grid-cols-2 gap-3"><label class="text-xs font-semibold text-slate-500">Start date<input type="date" name="started_at" value="{{ old('started_at', optional($ra?->started_at ?? $order->completed_at ?? now())->format('Y-m-d')) }}" required class="input mt-1"></label>
<label class="text-xs font-semibold text-slate-500">Renewal date<input type="date" name="renews_at" value="{{ old('renews_at', optional($ra?->renews_at ?? ($order->completed_at ?? now())->copy()->addYear())->format('Y-m-d')) }}" required class="input mt-1"></label></div>
<label class="block text-xs font-semibold text-slate-500">Yearly renewal price (USD)<input type="number" step="0.01" min="0" name="renewal_price" value="{{ old('renewal_price', $ra->renewal_price ?? '') }}" placeholder="e.g. 99" class="input mt-1"></label>
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="send_bill" value="1"> Send renewal bill to the client now</label>
<button class="btn-primary btn-brand w-full justify-center">Save</button></form>
<p class="mt-2 text-xs text-slate-400">A renewal bill is also sent automatically 30 days before the renewal date (needs a renewal price).</p></div>
@endif
@if($order->hasMailbox() && ! in_array($order->status, ['cancelled','refunded'], true))
<div class="card p-5"><h2 class="font-bold">Premium mailbox</h2>
<p class="mt-1 text-xs text-slate-500">Add mail that arrived at the client's US address. They are notified and can open the scan in their LLC profile.</p>
<form method="POST" action="{{ route('admin.orders.mailbox.send',$order->id) }}" enctype="multipart/form-data" class="mt-3 space-y-3">@csrf
<input name="title" required maxlength="190" placeholder="e.g. IRS letter, Bank statement" class="input">
<input name="sender" maxlength="190" placeholder="From (sender)" class="input">
<input name="received_at" type="date" class="input" value="{{ now()->format('Y-m-d') }}">
<textarea name="note" rows="2" maxlength="1000" placeholder="Note to the client (optional)" class="input"></textarea>
<input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" class="input !py-1.5">
<button class="btn-primary btn-brand w-full justify-center">Add to mailbox</button></form>
@if($order->mailbox->count())<div class="mt-4 divide-y divide-slate-100 text-sm">@foreach($order->mailbox as $m)<div class="flex items-center justify-between gap-2 py-2"><div class="min-w-0"><p class="truncate font-medium">{{ $m->title }}</p><p class="text-xs text-slate-500">{{ optional($m->received_at)->format('M d, Y') }} · {{ $m->read_at ? 'Read' : 'Unread' }}</p></div>@if($m->file_path)<a href="{{ route('admin.orders.mailbox.download',[$order->id,$m->id]) }}" class="text-brand-600 text-xs font-semibold">File</a>@endif</div>@endforeach</div>@endif</div>
@endif
@if($order->isLlc() && ! in_array($order->status, ['completed','cancelled','refunded'], true))
<div class="card p-5"><h2 class="font-bold">LLC progress</h2>
<p class="mt-1 text-xs text-slate-500">Move the formation step forward. The client sees it on their tracker and is notified. Upload the LLC documents with "Send document", then complete the order.</p>
<p class="mt-3 text-sm">Now: <b>{{ \App\Models\Order::LLC_STAGES[min($order->llcStep(), 7)][0] }}</b>@if(! $order->info_submitted_at) <span class="text-amber-600">(waiting for the client's details)</span>@endif</p>
<form method="POST" action="{{ route('admin.orders.llc-stage',$order->id) }}" class="mt-3 space-y-3">@csrf
<select name="stage" class="input">@foreach(\App\Models\Order::LLC_STAGES as $k => $st)@continue($k < 3 || $k > 6)<option value="{{ $k }}" @selected($order->llcStep() === $k)>{{ $k }}. {{ $st[0] }}</option>@endforeach</select>
<input name="note" maxlength="300" placeholder="Optional message to the client" class="input">
<button class="btn-primary btn-brand w-full justify-center">Update LLC step</button></form></div>
@endif
@php($feeItem = $order->items->first(fn ($it) => $it->stateFeeDue()))
@if($feeItem)<div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><b>State fee not paid yet.</b> The customer must pay {{ money($feeItem->state_fee) }} ({{ $feeItem->state }}) before you file. Status and LLC steps are locked until then.</div>@elseif($order->isLlc() && $order->items->first(fn ($it) => (float) $it->state_fee > 0))<div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">State fee paid. You can file.</div>@endif
<div class="card p-5"><h2 class="font-bold">Update status</h2>
@if(count($transitions))<form method="POST" action="{{ route('admin.orders.status',$order->id) }}" class="mt-3 space-y-3">@csrf<select name="status" class="input">@foreach($transitions as $t)@continue($stockProduct && $t==='completed')<option value="{{ $t }}">{{ \App\Models\Order::STATUSES[$t] }}</option>@endforeach</select><input name="note" placeholder="Note shown to client (optional)" class="input"><button class="btn-primary btn-brand w-full justify-center">Update & notify client</button></form>@else<p class="mt-2 text-sm text-slate-500">No further transitions from “{{ $order->statusLabel() }}”.</p>@endif</div>

@if(auth()->user()->isAdmin())
<div class="card p-5"><h2 class="font-bold">Assign to staff</h2><form method="POST" action="{{ route('admin.orders.assign',$order) }}" class="mt-3 space-y-3">@csrf<select name="staff_id" class="input"><option value="">Unassigned</option>@foreach($staff as $s)<option value="{{ $s->id }}" @selected($order->assigned_staff_id===$s->id)>{{ $s->name }} ({{ $s->role }})</option>@endforeach</select><button class="btn-ghost w-full justify-center">Assign</button></form></div>
@if(! in_array($order->status,['refunded']) && $order->payment_method==='wallet')
<div class="card p-5"><h2 class="font-bold">Refund</h2><p class="text-xs text-slate-500 mt-1">Returns {{ money($order->total) }} to the client wallet and revokes downloads. Cannot be repeated.</p><form method="POST" action="{{ route('admin.orders.refund',$order) }}" class="mt-3 space-y-3" onsubmit="return confirm('Refund this order to the wallet?')">@csrf<input name="reason" placeholder="Reason" class="input"><button class="btn-danger w-full justify-center">Issue refund</button></form></div>@endif
@endif

<div class="card p-5"><h2 class="font-bold">History</h2><ol class="mt-3 space-y-3 text-sm">@foreach($order->history as $h)<li><p class="font-semibold">{{ \App\Models\Order::STATUSES[$h->to_status] ?? $h->to_status }}</p><p class="text-xs text-slate-500">{{ $h->created_at->format('M d, H:i') }} · {{ $h->user->name ?? 'System' }}@if($h->note) · {{ $h->note }}@endif</p></li>@endforeach</ol></div>
</div></div>
@endsection
