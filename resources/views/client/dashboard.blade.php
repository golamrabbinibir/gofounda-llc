@extends('layouts.client')
@section('title','Dashboard — '.config('app.name'))
@section('client')
@php
$first = explode(' ', auth()->user()->name)[0];
$pct = $total > 0 ? (int) round($completed / $total * 100) : 0;
$unpaidInv = \Illuminate\Support\Facades\Schema::hasTable('invoices') ? \App\Models\Invoice::where('user_id', auth()->id())->where('status', 'unpaid')->get() : collect();
$mbOrders = \App\Models\Order::mailboxOrdersFor(auth()->id());
$mbUnread = $mbOrders->isEmpty() || ! \Illuminate\Support\Facades\Schema::hasTable('mailbox_items') ? 0 : \App\Models\MailboxItem::whereIn('order_id', $mbOrders->pluck('id'))->whereNull('read_at')->count();
@endphp
@if(\App\Support\Site::isLlc())
{{-- ======================= LLC customer dashboard ======================= --}}
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-[.14em] text-slate-400">{{ now()->format('l, F j') }}</p>
        <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight">Welcome back, {{ $first }}</h1>
        <p class="mt-1 text-sm text-slate-500">Here is where your company stands today.</p>
    </div>
    <a href="{{ route('home') }}#packages" class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-slate-800"><x-icon name="plus" class="h-4 w-4"/>Start another company</a>
</div>

@if($actions->isNotEmpty())
<section class="mt-5 overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
    <div class="flex items-center justify-between border-b border-amber-100 bg-amber-50/70 px-5 py-3">
        <h2 class="text-sm font-bold text-amber-900">Needs your attention</h2>
        <span class="rounded-full bg-amber-500 px-2.5 py-0.5 text-[11px] font-bold text-white">{{ $actions->count() }}</span>
    </div>
    <div class="divide-y divide-slate-100">
        @foreach($actions as $a)
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
            <div class="flex min-w-0 items-center gap-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $a['tone'] === 'rose' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600' }}"><x-icon :name="$a['icon']" class="h-[18px] w-[18px]"/></span>
                <p class="text-sm font-semibold text-slate-800">{{ $a['text'] }}</p>
            </div>
            <a href="{{ $a['url'] }}" class="shrink-0 rounded-lg border border-slate-200 px-3.5 py-1.5 text-xs font-bold text-slate-800 transition hover:border-slate-300 hover:bg-slate-50">{{ $a['cta'] }} →</a>
        </div>
        @endforeach
    </div>
</section>
@else
<div class="mt-5 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 px-5 py-3.5">
    <span class="grid h-8 w-8 place-items-center rounded-full bg-emerald-500 text-white"><x-icon name="check" class="h-4 w-4"/></span>
    <p class="text-sm font-semibold text-emerald-900">You are all caught up. Nothing needs your attention right now.</p>
</div>
@endif

<div class="mt-8 flex items-center justify-between">
    <h2 class="text-lg font-extrabold tracking-tight">My companies</h2>
    @if($companies->count() > 1)<a href="{{ route('my-llc.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>@endif
</div>

<div class="mt-3 grid gap-4 {{ $companies->count() > 1 ? 'xl:grid-cols-2' : '' }}">
@forelse($companies as $c)
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand-50 text-lg font-extrabold text-brand-700">{{ strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <h3 class="truncate text-lg font-extrabold leading-tight text-slate-900">{{ $c->name }}</h3>
                        <p class="mt-0.5 truncate text-xs text-slate-500">USA LLC{{ $c->state ? ' · '.$c->state : '' }} · {{ $c->plan }}</p>
                    </div>
                </div>
                @if(! $c->paid)<span class="shrink-0 rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700 ring-1 ring-amber-200">Awaiting payment</span>
                @elseif($c->step >= 8)<span class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200">● Active</span>
                @else<span class="shrink-0 rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-700 ring-1 ring-brand-200">In progress</span>@endif
            </div>

            <div class="mt-5">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-800">{{ $c->step >= 8 ? 'All steps complete' : 'Step '.$c->step.' of 7 · '.$c->stage }}</span>
                    <span class="font-semibold text-slate-400">{{ $c->pct }}%</span>
                </div>
                <div class="mt-2 grid grid-cols-7 gap-1.5">
                    @for($n = 1; $n <= 7; $n++)
                        <span class="h-2 rounded-full {{ $c->step >= 8 || $n < $c->step ? 'bg-brand-600' : ($n === $c->step ? 'bg-brand-300' : 'bg-slate-200') }}"></span>
                    @endfor
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-3">
            <a href="{{ route('my-llc.show', $c->order) }}" class="rounded-lg bg-brand-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-brand-700">View company</a>
            <a href="{{ route('documents.index') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50">Documents{{ $c->docs ? ' ('.$c->docs.')' : '' }}</a>
            <a href="{{ route('orders.show', $c->order) }}" class="ml-auto text-xs font-semibold text-slate-500 hover:text-slate-800">Order {{ $c->order->order_no }} →</a>
        </div>
    </article>
@empty
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <p class="text-lg font-extrabold">You have not started a company yet</p>
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Pick a package and we handle the filing, your EIN and your US address.</p>
        <a href="{{ route('home') }}#packages" class="mt-4 inline-flex rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800">Start my LLC →</a>
    </div>
@endforelse
</div>

<div class="mt-8 grid gap-5 lg:grid-cols-3">
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-extrabold tracking-tight">Upcoming deadlines</h2>
            <a href="{{ route('compliance.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Compliance calendar</a>
        </div>
        <div class="divide-y divide-slate-100">
        @forelse($compliance as $i)
            @php($st = $i->state())
            <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-center leading-none {{ $st === 'overdue' ? 'bg-rose-50 text-rose-700' : ($st === 'soon' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}"><span><span class="block text-[9px] font-bold uppercase">{{ $i->due_date->format('M') }}</span><span class="block text-sm font-extrabold">{{ $i->due_date->format('d') }}</span></span></span>
                    <div class="min-w-0"><p class="truncate text-sm font-semibold text-slate-900">{{ $i->title }}</p><p class="text-xs text-slate-500">{{ \App\Models\ComplianceItem::TYPES[$i->type] ?? $i->type }}</p></div>
                </div>
                <span class="shrink-0 text-xs font-bold {{ ['overdue'=>'text-rose-600','soon'=>'text-amber-600','ok'=>'text-slate-400'][$st] ?? 'text-slate-400' }}">{{ $st === 'overdue' ? abs($i->daysLeft()).' days overdue' : ($i->daysLeft() === 0 ? 'Due today' : $i->daysLeft().' days left') }}</span>
            </div>
        @empty
            <div class="px-5 py-10 text-center">
                <p class="text-sm font-semibold text-slate-700">No deadlines yet</p>
                <p class="mt-1 text-xs text-slate-500">Your yearly filings appear here once your LLC is formed. We remind you before each one.</p>
            </div>
        @endforelse
        </div>
    </section>

    <div class="space-y-5">
        <section class="rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
            @foreach([['Completed Documents','Articles, EIN letter and more','doc',route('documents.index')],['Order History','Receipts and past orders','orders',route('orders.index')],['Balance & payments','Your balance and history','wallet',route('wallet')],['Support & Chat','Talk to our team','chat',route('tickets.index')]] as [$t,$sub,$ic,$url])
            <a href="{{ $url }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-slate-50">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-700"><x-icon :name="$ic" class="h-[18px] w-[18px]"/></span>
                <span class="min-w-0 flex-1"><span class="block text-sm font-bold text-slate-900">{{ $t }}</span><span class="block text-xs text-slate-500">{{ $sub }}</span></span>
                <span class="text-slate-300">›</span>
            </a>
            @endforeach
        </section>
        <section class="rounded-2xl p-5 text-white shadow-sm" style="background:#2b2a33">
            <p class="text-base font-extrabold">Need a hand?</p>
            <p class="mt-1 text-xs leading-relaxed text-white/70">A real person in our team can walk you through any step.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('llc.consult') }}" class="rounded-lg bg-white px-3.5 py-2 text-xs font-bold text-slate-900 hover:bg-slate-100">Book a free call</a>
                <a href="{{ route('tickets.create') }}" class="rounded-lg border border-white/30 px-3.5 py-2 text-xs font-bold text-white hover:bg-white/10">Open a ticket</a>
            </div>
        </section>
    </div>
</div>
@else
<div class="flex flex-wrap items-start justify-between gap-4">
    <div><h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Welcome back, {{ $first }}</h1>
    <p class="mt-1 text-sm text-slate-500">Here's what needs your attention today.</p></div>
    @if($mbOrders->isNotEmpty())
    <a href="{{ route('mailbox.index') }}" class="relative inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-white shadow-md hover:opacity-95" style="background:#b8203f"><x-icon name="mail" class="h-4 w-4"/>Premium Mailbox @if($mbUnread)<span class="ml-1 rounded-full bg-white px-2 py-0.5 text-[11px] font-extrabold text-rose-600">{{ $mbUnread }} new</span>@endif</a>
    @endif
</div>

@if($unpaidInv->isNotEmpty())
<a href="{{ $unpaidInv->count() === 1 ? route('invoices.show', $unpaidInv->first()) : route('invoices.index') }}" class="mt-4 flex items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3.5 hover:bg-amber-100 transition">
    <span class="text-sm font-semibold text-amber-900">🧾 You have {{ $unpaidInv->count() }} unpaid invoice{{ $unpaidInv->count() > 1 ? 's' : '' }} ({{ money($unpaidInv->sum('total')) }})</span>
    <span class="text-sm font-bold text-amber-800">View &amp; pay →</span>
</a>
@endif

@unless(\App\Support\Site::isLlc())
<div class="mt-4 relative overflow-hidden rounded-2xl px-5 py-4 text-white shadow-lg shadow-brand-900/10" style="background:linear-gradient(120deg,#6d2689 0%,#9b3dbd 55%,#e63e66 100%)">
    <div class="relative flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
        <div class="flex items-center gap-4 min-w-0">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/15"><x-icon name="wallet" class="h-6 w-6"/></span>
            <div class="min-w-0"><p class="text-xs text-white/70">Wallet balance</p><p class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">{{ money($balance) }}</p></div>
        </div>
        <div class="hidden md:block w-56"><div class="flex justify-between text-[11px] text-white/80"><span>Orders completed</span><span>{{ $completed }}/{{ $total }}</span></div>
        <div class="mt-1 h-1.5 rounded-full bg-white/20 overflow-hidden"><div class="h-full rounded-full bg-emerald-400" style="width:{{ $pct }}%"></div></div></div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('wallet') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3.5 py-2 text-sm font-bold text-brand-800 hover:bg-slate-100"><x-icon name="plus" class="h-4 w-4"/>Add balance</a>
        </div>
    </div>
</div>
@endunless

<div class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
@foreach([['Total orders',$total,'orders','All time','text-brand-600 bg-brand-50'],['Pending',$pending,'clock',$pending ? 'In progress' : 'All clear','text-amber-600 bg-amber-50'],['Completed',$completed,'check','Done','text-emerald-600 bg-emerald-50'],['Active services',$active,'bolt',$active ? 'Running' : 'None yet','text-violet-600 bg-violet-50']] as [$l,$v,$ic,$cap,$tone])
<div class="card p-4 "><div class="flex items-start justify-between"><span class="grid h-10 w-10 place-items-center rounded-full {{ $tone }}"><x-icon :name="$ic" class="h-5 w-5"/></span><span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ $cap }}</span></div>
<p class="mt-3 text-2xl sm:text-3xl font-extrabold">{{ $v }}</p><p class="text-xs text-slate-500">{{ $l }}</p></div>@endforeach
</div>
<div class="mt-6 grid grid-cols-[minmax(0,1fr)] xl:grid-cols-2 gap-6">
<div class="card"><div class="flex justify-between px-5 py-4 border-b border-slate-100"><h2 class="font-bold">Recent orders</h2><a href="{{ route('orders.index') }}" class="text-sm text-brand-600 font-semibold">All</a></div>
<div class="divide-y divide-slate-100">@forelse($recent as $o)
<a href="{{ route('orders.show',$o) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><div class="min-w-0"><p class="text-sm font-semibold truncate">{{ $o->items->first()->title_snapshot ?? $o->order_no }}</p><p class="text-xs text-slate-500">{{ $o->order_no }} · {{ $o->created_at->format('M d') }}</p></div><div class="text-right"><p class="text-sm font-bold">{{ money($o->total) }}</p><x-badge :status="$o->status"/></div></a>
@empty<p class="px-5 py-8 text-center text-sm text-slate-500">No orders yet. <a class="text-brand-600 font-semibold" href="{{ route('products.index') }}">Browse the marketplace</a></p>@endforelse</div></div>
<div class="card"><div class="flex justify-between px-5 py-4 border-b border-slate-100"><h2 class="font-bold">Recent transactions</h2><a href="{{ route('wallet') }}" class="text-sm text-brand-600 font-semibold">All</a></div>
<div class="divide-y divide-slate-100">@forelse($transactions as $t)
<div class="flex items-center justify-between gap-3 px-5 py-3"><div><p class="text-sm font-semibold capitalize">{{ str_replace('_',' ',$t->type) }}</p><p class="text-xs text-slate-500">{{ $t->txn_id }}</p></div><p class="text-sm font-bold {{ $t->direction==='credit' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $t->direction==='credit' ? '+' : '−' }}{{ money($t->amount) }}</p></div>
@empty<p class="px-5 py-8 text-center text-sm text-slate-500">No transactions yet.</p>@endforelse</div></div>
</div>
@endif
@endsection
