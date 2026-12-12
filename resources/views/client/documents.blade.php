@extends('layouts.client')
@section('title','My LLC — '.config('app.name'))
@section('client')
@php
$info = [
  ['filed articles','A set of formal documents filed with the Secretary of State to legally create your business entity.'],
  ['articles of organization','The formal document filed with the state to legally create your LLC.'],
  ['certificate of formation','The state certificate confirming that your LLC now legally exists.'],
  ['organizer','A document signed by the Organizer which identifies the initial members of the Limited Liability Company.'],
  ['banking resolution','A resolution adopted by the members to authorize opening a bank account and to name who has signature authority.'],
  ['operating agreement','A private agreement between the members of the LLC. It sets out ownership, rights and responsibilities.'],
  ['ein','Your Employer Identification Number letter from the IRS. You need it to open bank accounts and file taxes.'],
  ['annual report','Your yearly report that keeps the company in good standing with the state.'],
  ['registered agent','Confirmation of your registered agent service for the company.'],
  ['dissolution','Filed to properly close a business entity that is no longer doing business.'],
];
$desc = function ($t) use ($info) { foreach ($info as [$k,$d]) { if (str_contains(strtolower($t), $k)) return $d; } return 'A document prepared and delivered by our team for your company.'; };
@endphp
<div class="flex flex-wrap items-end justify-between gap-3">
  <div><h1 class="text-2xl font-extrabold tracking-tight">My LLC</h1>
  <p class="mt-1 text-sm text-slate-500">Your companies and the documents our team has prepared for them.</p></div>
</div>

@if(empty($companies))
<div class="mt-6 card p-10 text-center">
  <div class="text-4xl">📂</div>
  <p class="mt-3 font-semibold text-slate-900">You have no LLC yet</p>
  <p class="mt-1 text-sm text-slate-500">After you order an LLC package, your company and its documents appear here. Each document shows as <b>Processing</b> until it is ready.</p>
  <a href="{{ route('llc') }}" class="btn-primary mt-5 inline-flex">See LLC packages</a>
</div>
@else
<div x-data="{ c: '{{ $companies[0]['order']->id }}' }">
  @if(count($companies) > 1)
  <div class="mt-5 flex flex-wrap gap-2">
    @foreach($companies as $g)
    <button type="button" @click="c='{{ $g['order']->id }}'" :class="c==='{{ $g['order']->id }}' ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'" class="rounded-full border px-4 py-1.5 text-sm font-semibold">{{ $g['name'] }}</button>
    @endforeach
  </div>
  @endif

  @foreach($companies as $g)
  @php($ready = collect($g['slots'])->filter(fn ($x) => $x['doc'])->count())
  <section class="mt-7" x-show="c==='{{ $g['order']->id }}'">
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-2xl bg-gradient-to-r from-brand-700 to-[#e63e66] px-5 py-3 text-white">
      <span class="text-lg">🏢</span>
      <h2 class="font-bold text-base sm:text-lg">{{ $g['name'] }}</h2>
      @if($g['state'])<span class="rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-semibold">{{ $g['state'] }}</span>@endif
      <span class="text-xs text-white/80 sm:ml-auto">Order #{{ $g['order']->order_no }} · {{ $ready }} of {{ count($g['slots']) }} ready</span>
      @if($g['order']->isLlc())<a href="{{ route('my-llc.show', $g['order']) }}" class="rounded-full bg-white px-3 py-1 text-xs font-bold text-brand-700 hover:bg-white/90">Company details &amp; mailbox →</a>@endif
    </div>
    @if($g['todo']->count())
    <div class="mt-4 rounded-2xl border-2 border-amber-300 bg-amber-50 p-5">
      <h3 class="font-bold text-amber-900">Action needed ({{ $g['todo']->count() }})</h3>
      <p class="text-xs text-amber-900/70">Please send us these. If a form needs your signature, download it from the list below, sign it, then upload the signed copy here.</p>
      <div class="mt-3 space-y-3">
        @foreach($g['todo'] as $t)
        <form method="POST" action="{{ route('orders.documents.upload', [$g['order'], $t]) }}" enctype="multipart/form-data" class="rounded-xl bg-white p-3 sm:flex sm:items-center sm:gap-3">@csrf
          <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-900">{{ $t->title }}</p>@if($t->status === 'rejected')<p class="text-xs font-semibold text-rose-600">Please upload again. Our team could not accept the last file.</p>@endif</div>
          <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="input !py-1.5 mt-2 sm:mt-0 sm:w-64">
          <button class="btn-primary !py-2 mt-2 sm:mt-0">Upload</button>
        </form>
        @endforeach
      </div>
    </div>
    @endif
    @php($ra = $g['services']['registered_agent'] ?? null)
    @php($ba = $g['services']['business_address'] ?? null)
    @if($ra || $ba)
    <div class="mt-4 grid gap-5 lg:grid-cols-2">
      @if($ba)
      <div class="card p-5" x-data="{ copied:false }">
        <div class="flex items-start justify-between gap-3"><div class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg></div>
        <span class="inline-flex items-center gap-1.5 rounded-full {{ $ba->state()==='expired' ? 'bg-rose-50 text-rose-700' : ($ba->state()==='soon' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700') }} px-2.5 py-1 text-xs font-semibold">{{ $ba->state()==='expired' ? 'Expired' : ($ba->state()==='soon' ? 'Expires soon' : 'Active') }}</span></div>
        <h3 class="mt-4 font-bold text-slate-900">Business Address</h3>
        <p class="mt-2 whitespace-pre-line rounded-xl bg-slate-50 p-3 text-sm font-medium text-slate-800" x-ref="addr">{{ $ba->details }}</p>
        <p class="mt-3 flex items-center gap-2 text-sm text-slate-600"><svg class="h-[18px] w-[18px] text-slate-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M3 10h18M8 3v4M16 3v4"/></svg>Expires At: <b class="text-slate-900">{{ $ba->renews_at->format('M d, Y') }}</b></p>
        <p class="mt-1 text-xs text-slate-400">Renews automatically with your Registered Agent service.</p>
        <button type="button" @click="navigator.clipboard.writeText($refs.addr.innerText); copied=true; setTimeout(()=>copied=false,1500)" class="mt-3 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" x-text="copied ? 'Copied' : 'Copy address'">Copy address</button>
      </div>
      @endif
      @if($ra)
      @php($open = $ra->openInvoice())
      <div class="card p-5">
        <div class="flex items-start justify-between gap-3"><div class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 6v6c0 4.4 3.1 7.6 8 9 4.9-1.4 8-4.6 8-9V6l-8-3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/></svg></div>
        <span class="inline-flex items-center gap-1.5 rounded-full {{ $ra->state()==='expired' ? 'bg-rose-50 text-rose-700' : ($ra->state()==='soon' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700') }} px-2.5 py-1 text-xs font-semibold">{{ $ra->state()==='expired' ? 'Expired' : ($ra->state()==='soon' ? 'Expires soon' : 'Active') }}</span></div>
        <h3 class="mt-4 font-bold text-slate-900">Registered Agent Service</h3>
        <p class="mt-1 text-sm text-slate-500">We receive legal and state mail for your company{{ $ba ? ' and keep your business address active' : '' }}. Renews every year.</p>
        <p class="mt-3 flex items-center gap-2 text-sm text-slate-600"><svg class="h-[18px] w-[18px] text-slate-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M3 10h18M8 3v4M16 3v4"/></svg>Expires At: <b class="text-slate-900">{{ $ra->renews_at->format('M d, Y') }}</b> <span class="text-xs text-slate-400">({{ $ra->daysLeft() >= 0 ? $ra->daysLeft().' days left' : abs($ra->daysLeft()).' days overdue' }})</span></p>
        @if($open)<a href="{{ route('invoices.show',$open) }}" class="btn-primary mt-4 inline-flex">Pay renewal bill · {{ money($open->total) }}</a>
        @elseif($ra->state()!=='active')<p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Your renewal is coming up. We will send you the renewal bill. Need help? <a href="{{ route('tickets.create') }}" class="font-semibold underline">Contact support</a>.</p>@endif
      </div>
      @endif
    </div>
    @endif
    <h3 class="mt-6 text-sm font-bold uppercase tracking-wider text-slate-400">Documents</h3>
    <div class="mt-3 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    @foreach($g['slots'] as $slot)
    @php($d = $slot['doc'])
    @php($ext = $d ? strtoupper(pathinfo((string) $d->original_name, PATHINFO_EXTENSION) ?: 'FILE') : '')
    <div class="group card p-5 flex flex-col transition duration-200 {{ $d ? 'hover:-translate-y-0.5 hover:shadow-xl' : '' }}">
      <div class="flex items-start justify-between gap-3">
        <div class="h-11 w-11 rounded-xl {{ $d ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-400' }} grid place-items-center">
          <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5"/></svg>
        </div>
        @if($d)
        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Completed</span>
        @else
        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-amber-500"></span>Processing</span>
        @endif
      </div>
      <h3 class="mt-4 font-bold text-slate-900 transition-colors {{ $d ? 'group-hover:text-brand-700' : '' }}">{{ $slot['title'] }}</h3>
      <p class="mt-1 text-sm text-slate-500 leading-relaxed flex-1">{{ $desc($slot['title']) }}</p>
      <p class="mt-3 text-xs text-slate-400">{{ $d ? $g['name'].' · '.optional($d->uploaded_at)->format('M d, Y') : 'We are preparing this document for you.' }}</p>
      <div class="mt-4 flex flex-wrap gap-2">
        @if($d)
          @if(in_array($ext,['PDF','JPG','JPEG','PNG']))
          <a href="{{ route('orders.documents.view',[$d->order,$d]) }}" target="_blank" class="rounded-xl bg-brand-50 px-5 py-2.5 text-sm font-semibold text-brand-700 transition hover:bg-brand-100">View .{{ $ext }}</a>
          @endif
          <a href="{{ route('orders.documents.download',[$d->order,$d]) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14"/></svg>Download</a>
        @else
          <span class="rounded-xl bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-400 cursor-not-allowed">Available soon</span>
        @endif
      </div>
    </div>
    @endforeach
    </div>
  </section>
  @endforeach
</div>
@endif
@endsection
