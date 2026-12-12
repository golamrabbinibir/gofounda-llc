@extends('layouts.client')
@section('title','Order '.$order->order_no.' — '.config('app.name'))
@section('client')
<div class="flex flex-wrap items-center justify-between gap-3"><div><a href="{{ route('orders.index') }}" class="text-sm text-slate-500 hover:underline">← Orders</a><h1 class="text-2xl font-extrabold tracking-tight">{{ $order->order_no }}</h1></div><x-badge :status="$order->status"/></div>

@if(! in_array($order->status,['cancelled','refunded']) && ! $order->items->contains(fn ($i) => $i->product?->category?->slug === 'shop-esim'))
<div class="mt-5 card p-5"><div class="flex justify-between text-sm font-semibold"><span>Progress</span><span>{{ $order->progressPercent() }}%</span></div>
<div class="mt-2 h-2.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-violet-500 transition-all" style="width:{{ $order->progressPercent() }}%"></div></div></div>
@endif

@php($feeItem = $order->items->first(fn ($it) => $it->stateFeeDue()))
@if($feeItem && ! in_array($order->status,['cancelled','refunded']))
@php($walletBal = (float) app(\App\Services\WalletService::class)->walletFor(auth()->user())->balance)
<div class="mt-5 overflow-hidden rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-bold uppercase tracking-widest text-amber-700">Next step</p>
            <h2 class="mt-1 text-lg font-extrabold text-slate-900">Pay the {{ $feeItem->state }} state filing fee</h2>
            <p class="mt-1 text-sm text-slate-600">This is the fee charged by the state to register your LLC. After you pay, we continue with your filing.</p>
        </div>
        <div class="text-right"><p class="text-3xl font-extrabold text-slate-900">{{ money($feeItem->state_fee) }}</p><p class="text-xs text-slate-500">Wallet balance: {{ money($walletBal) }}</p></div>
    </div>
    @error('state_fee')<p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    <div class="mt-4 flex flex-wrap items-center gap-3">
        @if($walletBal >= (float) $feeItem->state_fee)
            <form method="POST" action="{{ route('orders.state-fee', $order) }}" onsubmit="return confirm('Pay {{ money($feeItem->state_fee) }} state fee from your wallet?')">@csrf<button class="rounded-full bg-slate-900 px-6 py-2.5 text-sm font-bold text-white hover:bg-slate-700">Pay {{ money($feeItem->state_fee) }} from wallet</button></form>
        @else
            <a href="{{ route('tickets.create') }}" class="rounded-full bg-slate-900 px-6 py-2.5 text-sm font-bold text-white">Contact support to pay the state fee</a>
        @endif
    </div>
</div>
@endif

<div class="mt-5 grid xl:grid-cols-3 2xl:grid-cols-[minmax(0,1fr)_24rem] gap-6">
<div class="xl:col-span-2 2xl:col-span-1 space-y-6 min-w-0">
<div class="card"><div class="px-5 py-4 border-b border-slate-100 font-bold">Items</div>
@foreach($order->items as $it)<div class="px-5 py-4 flex justify-between gap-4 border-b border-slate-50 last:border-0"><div><p class="font-semibold">{{ $it->title_snapshot }}@if($it->qty>1) <span class="text-slate-500 font-normal">× {{ $it->qty }}</span>@endif</p>@if($it->plan_label)<p class="text-xs text-slate-500">Plan: <b class="text-slate-700">{{ $it->plan_label }}</b>@if($it->plan_days && $order->completed_at) · valid until <b class="text-slate-700">{{ $order->completed_at->copy()->addDays($it->plan_days)->format('M d, Y') }}</b>@elseif($it->plan_days) · {{ $it->plan_days }} days from delivery @endif</p>@endif @if($it->state)<p class="text-xs text-slate-500">State: {{ $it->state }} (state fee {{ money($it->state_fee) }}{{ $it->stateFeeDue() ? ', to pay after ordering' : ', paid' }})</p>@endif @foreach($it->addons ?? [] as $a)<p class="text-xs text-slate-500">+ {{ $a['title'] }} ({{ money($a['price']) }})</p>@endforeach</div><p class="font-bold">{{ money($it->price_snapshot * $it->qty) }}</p></div>@endforeach
@if($order->discount > 0)<div class="px-5 py-3 flex justify-between text-sm border-t"><span class="text-slate-500">Coupon {{ $order->coupon_code }}</span><span class="font-semibold text-emerald-600">&minus;{{ money($order->discount) }}</span></div>@endif
<div class="px-5 py-4 flex justify-between bg-slate-50 font-bold"><span>Total paid</span><span>{{ money($order->total) }}</span></div>
@php($esimItem = $order->items->first(fn ($i) => $i->product?->category?->slug === 'shop-esim'))
@if($esimItem && $order->paid_via)<div class="border-t border-slate-100 px-5 py-4"><form method="POST" action="{{ route('orders.autorenew', $order) }}" class="flex flex-wrap items-center justify-between gap-3">@csrf
<div><p class="text-sm font-bold">Auto-renew: <span class="{{ $order->auto_renew ? 'text-emerald-600' : 'text-slate-500' }}">{{ $order->auto_renew ? 'ON' : 'OFF' }}</span></p>
<p class="text-xs text-slate-500">@if($order->auto_renew){{ $order->auto_renew_via === 'card' ? 'We remind you by notification before' : 'Your account balance is charged on' }} {{ optional($order->renews_at)->format('M d, Y') }}. Turn it off any time.@else Your number will not renew by itself.@endif</p></div>
@if($order->auto_renew)<button class="btn-outline !py-2" name="on" value="0">Cancel auto-renew</button>@else<div class="flex gap-2"><button class="btn-primary !py-2" name="on" value="1">Turn on (account balance)</button></div><input type="hidden" name="via" value="wallet">@endif
</form></div>@endif
@if($esimItem && $order->status === 'completed')<div class="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4"><p class="text-sm text-slate-600">Need your number for longer?</p><a href="{{ route('shop.esim', ['renew' => $order->order_no]) }}" class="btn-primary !py-2">Renew this number</a></div>@endif
<div class="px-5 py-3 rounded-b-2xl border-t border-slate-100 text-sm text-slate-600 space-y-1"><p class="flex justify-between gap-3"><span>Order number</span><b class="text-slate-900">{{ $order->order_no }}</b></p><p class="flex justify-between gap-3"><span>Paid with</span><b class="text-slate-900">{{ $order->paidViaLabel() }}</b></p>@if($order->payment_ref)<p class="flex justify-between gap-3"><span>{{ $order->paid_via === 'card' ? 'Stripe transaction ID' : 'Crypto TXID' }}</span><b class="break-all text-right font-mono text-xs text-slate-900">{{ $order->payment_ref }}</b></p>@endif</div></div>

@if($order->isLlc() && ! in_array($order->status, ['cancelled','refunded'], true))
<div class="card p-5 sm:p-6"><div class="flex flex-wrap items-center justify-between gap-2"><h2 class="font-bold text-lg">Your LLC progress</h2><a href="{{ route('my-llc.show', $order) }}" class="text-sm font-semibold text-brand-700 hover:underline">Open LLC profile &amp; mailbox →</a>@if($order->llcStep() === 8)<span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">All done</span>@endif</div>
<div class="mt-5">@include('partials.llc-tracker', ['step' => $order->llcStep()])</div></div>
@endif

@if($order->hasMailbox() && ! $order->isLlc() && ! in_array($order->status, ['cancelled','refunded','pending','payment_processing'], true))
<a href="{{ route('mailbox.index') }}" class="card flex items-center justify-between gap-3 p-5 hover:shadow-md transition"><span class="font-bold">📬 Your Premium Mailbox is ready</span><span class="text-sm font-semibold text-brand-700">Open →</span></a>
@endif

@if($order->requires_info && ! $order->info_submitted_at && $order->status==='awaiting_documents')
<div class="card p-5 ring-2 ring-brand-300"><h2 class="font-bold">Please send your details</h2><p class="text-sm text-slate-500 mt-1">We need these to start your order.</p>
<form method="POST" action="{{ route('orders.info',$order) }}" enctype="multipart/form-data" class="mt-4 grid sm:grid-cols-2 gap-4">@csrf
@foreach(\App\Http\Controllers\Client\OrderController::infoFields($order) as $key => $def)
@php($label = $def[0])
@php($req = $def[1])
@php($type = $def[2])
@php($opts = $def[3] ?? [])
<div class="{{ $type==='textarea' ? 'sm:col-span-2' : '' }}"><label class="label">{{ $label }} @if($req)<span class="text-rose-500">*</span>@endif</label>
@if($type==='textarea')<textarea name="info[{{ $key }}]" rows="3" class="input" @required($req)>{{ old('info.'.$key) }}</textarea>@elseif($type==='state')<select name="info[{{ $key }}]" class="input" required><option value="">Select a state…</option>@foreach(config('llc_states') as $st => $fee)<option value="{{ $st }}" @selected(old('info.'.$key)===$st)>{{ $st }} — ${{ number_format($fee) }} state fee</option>@endforeach</select>@elseif($type==='select')<select name="info[{{ $key }}]" class="input" @required($req)><option value="">Select…</option>@foreach($opts as $o)<option value="{{ $o }}" @selected(old('info.'.$key)===$o)>{{ $o }}</option>@endforeach</select>@else<input name="info[{{ $key }}]" value="{{ old('info.'.$key) }}" class="input" @required($req)>@endif
@error('info.'.$key)<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror</div>
@endforeach
<div class="sm:col-span-2 border-t border-slate-100 pt-4"><p class="font-bold text-sm">Documents</p><p class="text-xs text-slate-500">Upload clear copies (PDF, JPG or PNG, up to 10 MB each). Your files are private and only our team can see them.</p></div>
@foreach(\App\Http\Controllers\Client\OrderController::docFields($order) as $dk => [$dl,$dr,$dh])
<div class="sm:col-span-2 rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 p-4"><label class="label">{{ $dl }} @if($dr)<span class="text-rose-500">*</span>@endif</label><p class="text-xs text-slate-500 mb-2">{{ $dh }}</p>
<input type="file" name="docs[{{ $dk }}]" accept=".pdf,.jpg,.jpeg,.png" class="input !py-1.5" @required($dr)>
@error('docs.'.$dk)<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror</div>
@endforeach
<div class="sm:col-span-2"><button class="btn-primary w-full justify-center sm:w-auto">Submit details</button></div></form></div>
@endif

@if($order->status==='pending' && ! $order->requires_info)
<div class="card p-5 bg-amber-50 border-amber-200 text-sm text-amber-900"><b>Pre-order received.</b> Your order is pending. We will prepare it and deliver the details here as soon as it is approved.</div>
@endif

@php($isEsim = $order->items->contains(fn ($i) => $i->product?->category?->slug === 'shop-esim'))
@if($isEsim && $order->status !== 'completed' && ! in_array($order->status, ['cancelled','refunded','failed'], true))
<div class="card p-6 text-center"><div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-amber-100 text-2xl">⏳</div>
<h2 class="mt-3 text-xl font-extrabold">Processing</h2>
<p class="mx-auto mt-1 max-w-md text-sm text-slate-500">We received your payment and we are preparing your US number. When we approve your order, your <b>number, QR code and activation details</b> will appear right here.</p></div>
@endif
@if($isEsim && $order->status === 'completed' && ($order->esim_number || $order->delivery_qr || $order->delivery_content))
<div class="card overflow-hidden"><div class="bg-emerald-600 px-5 py-4 text-white"><p class="text-xs font-bold uppercase tracking-wider opacity-80">Your eSIM is ready</p>@if($order->esim_number)<p class="mt-1 text-3xl font-extrabold tracking-tight">{{ $order->esim_number }}</p>@endif</div>
<div class="grid gap-6 p-5 sm:grid-cols-[auto_1fr]">
@if($order->delivery_qr)<div><img src="{{ route('orders.qr', $order) }}" alt="eSIM QR code" class="h-48 w-48 rounded-xl border border-slate-200 bg-white p-2"><p class="mt-1 text-center text-xs text-slate-400">Scan to install</p></div>@endif
<div class="min-w-0">@if($order->delivery_content)@include('partials.delivery', ['content' => $order->delivery_content])@endif
<ol class="mt-4 list-decimal space-y-1 pl-5 text-sm text-slate-600"><li>Open Settings → Mobile / Cellular → Add eSIM on your phone.</li><li>Scan the QR code (or enter the details above).</li><li>Turn on the new line and use your US number.</li></ol></div></div></div>
@elseif($order->delivery_content && ! $isEsim)
<div class="card"><div class="px-5 py-4 border-b border-slate-100 font-bold">Your delivery</div><div class="px-5 py-4">@include('partials.delivery', ['content' => $order->delivery_content])</div></div>
@endif

@if($order->grants->count())
<div class="card"><div class="px-5 py-4 border-b border-slate-100 font-bold">Your downloads</div>
@foreach($order->grants as $g)<div class="flex items-center justify-between gap-3 px-5 py-3 border-b border-slate-50 last:border-0"><div class="min-w-0"><p class="text-sm font-semibold truncate">{{ $g->file->original_name }}</p><p class="text-xs text-slate-500">{{ $g->downloads_used }}{{ $g->max_downloads ? '/'.$g->max_downloads : '' }} used @if($g->expires_at)· expires {{ $g->expires_at->format('M d, Y') }}@endif</p></div>
@if($g->isUsable())<a href="{{ route('downloads.get',$g) }}" class="btn-primary !py-2">Download</a>@else<span class="text-xs font-semibold text-rose-600">Unavailable</span>@endif</div>@endforeach</div>
@endif

@php($reqDocs = $order->documents->where('direction','!=','team'))
@php($teamDocs = $order->documents->where('direction','team'))
@if($teamDocs->count() && ! $isEsim)
<div class="card"><div class="px-5 py-4 border-b border-slate-100 font-bold">Files from our team</div>
@foreach($teamDocs as $d)<div class="px-5 py-3 flex items-center justify-between gap-3 border-b border-slate-50 last:border-0"><div class="min-w-0"><p class="text-sm font-semibold">{{ $d->title }}</p><p class="text-xs text-slate-500 truncate">{{ $d->original_name }}</p></div><a href="{{ route('orders.documents.download',[$order,$d]) }}" class="btn-primary !py-2">Download</a></div>@endforeach</div>
@endif

@if($reqDocs->count() && ! $isEsim)
<div class="card"><div class="px-5 py-4 border-b border-slate-100 font-bold">Documents we asked for</div>
@foreach($reqDocs as $d)<div class="px-5 py-4 border-b border-slate-50 last:border-0"><div class="flex items-center justify-between gap-3"><div><p class="text-sm font-semibold">{{ $d->title }}</p>@if($d->original_name)<p class="text-xs text-slate-500">{{ $d->original_name }}</p>@endif</div><x-badge :status="$d->status"/></div>
@if(in_array($d->status,['requested','rejected','uploaded']))<form method="POST" action="{{ route('orders.documents.upload',[$order,$d]) }}" enctype="multipart/form-data" class="mt-3 flex flex-col sm:flex-row gap-2">@csrf<input type="file" name="file" required class="input !py-1.5"><button class="btn-primary !py-2">{{ $d->status==='uploaded' ? 'Replace' : 'Upload' }}</button></form>@endif</div>@endforeach</div>
@endif

</div>

<div class="space-y-6">
@if($order->items->first()?->type_snapshot === 'llc_package')
@include('partials.llc-recommended', ['compact' => true])
@endif

<div class="card p-5"><h2 class="font-bold">Timeline</h2><ol class="mt-4 space-y-4 border-l-2 border-slate-100 pl-4">
@foreach($order->history as $h)<li class="relative"><span class="absolute -left-[1.4rem] top-1 h-3 w-3 rounded-full bg-brand-500 ring-4 ring-white"></span><p class="text-sm font-semibold">{{ \App\Models\Order::STATUSES[$h->to_status] ?? $h->to_status }}</p><p class="text-xs text-slate-500">{{ $h->created_at->format('M d, H:i') }}</p>@if($h->note)<p class="text-xs text-slate-600 mt-0.5">{{ $h->note }}</p>@endif</li>@endforeach</ol></div>
@if($order->responses->count())<div class="card p-5"><h2 class="font-bold">Information you submitted</h2><dl class="mt-3 space-y-2 text-sm">@foreach($order->responses as $r)<div><dt class="text-xs text-slate-500">{{ $r->label }}</dt><dd class="font-medium">{{ $r->value }}</dd></div>@endforeach</dl></div>@endif
<a href="{{ route('tickets.create') }}?order={{ $order->id }}" class="btn-outline w-full justify-center">Need help with this order?</a>
</div></div>
@endsection
