@extends('layouts.app')
@section('hide_footer', '1')
@section('content')
@php
$groups = [
  'Workspace' => array_values(array_filter([['dashboard','Dashboard','home',['dashboard']],['orders.index',(\App\Support\Site::isLlc() ? 'Order History' : 'My Orders'),'orders',['orders.*']],\App\Support\Site::hasLlc() ? ['my-llc.index','My LLC','building',['my-llc.*']] : null,\App\Support\Site::hasLlc() ? ['documents.index','Completed Documents','doc',['documents.*']] : null,\App\Support\Site::hasLlc() ? ['compliance.index','Compliance','doc',['compliance.*']] : null,['invoices.index','Invoices','doc',['invoices.*']]])),
  'Services' => array_values(array_filter([\App\Support\Site::hasAds() ? ['business','Business Services','briefcase',['business']] : null,\App\Support\Site::hasLlc() ? ['llc','LLC Formation','building',['llc']] : null,\App\Support\Site::hasAds() ? ['digital','Digital Products','cube',['digital']] : null])),
  'Billing' => array_values(array_filter([['wallet','Wallet & Deposits','wallet',['wallet','wallet.*']],\App\Support\Site::isLlc() ? ['referrals.index','Refer & Earn','users',['referrals.*']] : null])),
  'Support' => [['tickets.index','Support & Chat','chat',['tickets.*']],['notifications','Notifications','bell',['notifications']]],
  'Account' => [['profile','My Profile','user',['profile','profile.*']]],
];
$more = [];
if (\App\Support\Site::isLlc()) {
    $groups = ['' => [['dashboard','Dashboard','home',['dashboard']],['my-llc.index','My LLC','building',['my-llc.*']],['documents.index','Completed Documents','doc',['documents.*']],['orders.index','Order History','orders',['orders.*']],['compliance.index','Compliance','doc',['compliance.*']],['tickets.index','Support & Chat','chat',['tickets.*']]]];
    $more = [['llc','Order a service','building',['llc']],['invoices.index','Invoices','doc',['invoices.*']],['referrals.index','Refer & Earn','users',['referrals.*']],['notifications','Notifications','bell',['notifications']],['profile','My Profile','user',['profile','profile.*']]];
}
$unread = auth()->user()->unreadNotificationCount();
if (\App\Support\Site::hasLlc() && \App\Models\Order::mailboxOrdersFor(auth()->id())->isNotEmpty()) {
    if (\App\Support\Site::isLlc()) { array_unshift($more, ['mailbox.index', 'Premium Mailbox', 'mail', ['mailbox.*']]); } else { $groups['Workspace'][] = ['mailbox.index', 'Premium Mailbox', 'mail', ['mailbox.*']]; }
}
$mobile = [['dashboard','Home','home',['dashboard']],['my-llc.index','My LLC','building',['my-llc.*']],['orders.index','Orders','orders',['orders.*']],['products.index','Shop','store',['products.*']],['tickets.index','Support','chat',['tickets.*']],['profile','Profile','user',['profile','profile.*']]];
@endphp
<style>@if(\App\Support\Site::isLlc())
body.bg-slate-50{background-color:#f3f1ec !important}
.client-area .text-brand-500,.client-area .text-brand-600,.client-area .text-brand-700,.client-area .text-brand-800,.client-area .hover\:text-brand-700:hover,.client-area .group:hover .group-hover\:text-brand-700{color:#b8203f !important}
.client-area .bg-brand-50,.client-area .hover\:bg-brand-50:hover{background-color:#fbe9ed !important}
.client-area .bg-brand-100,.client-area .hover\:bg-brand-100:hover{background-color:#f6d3db !important}
.client-area .bg-brand-600,.client-area .bg-brand-700{background-color:#b8203f !important}
.client-area .hover\:bg-brand-800:hover{background-color:#9c1a35 !important}
.client-area .border-brand-200,.client-area .ring-brand-200{border-color:#efc3cd !important}
.client-area .btn-primary{background:#b8203f !important;background-image:none !important;box-shadow:none !important}
.client-area .btn-primary:hover{background:#9c1a35 !important}
.client-area [class*="from-brand-"],.client-area [class*="from-violet-"]{background-image:none !important;background-color:#2b2a33 !important}
.client-area [style*="#6d2689"]{background:#b8203f !important}
.client-area .font-extrabold.text-brand-700,.client-area a .text-brand-700{color:#b8203f !important}
@endif
@media(max-width:1023px){[x-data^="chatWidget"]{bottom:5rem!important}}</style>
@if(\App\Support\Site::isLlc())
<div class="client-area w-full min-h-screen pb-28 lg:pb-0 lg:grid lg:grid-cols-[16.5rem_minmax(0,1fr)]">
    <aside class="hidden lg:block border-r border-slate-200 bg-white">
        <div class="lg:sticky lg:top-0 h-screen flex flex-col">
            @include('partials.client-nav', ['groups' => $groups, 'unread' => $unread, 'more' => $more])
        </div>
    </aside>
    <div class="min-w-0">
        @php($tbBalance = (float) app(\App\Services\WalletService::class)->walletFor(auth()->user())->balance)
        <div class="sticky top-0 z-30 hidden items-center justify-end gap-3 border-b border-slate-200 bg-white/95 px-6 py-3 backdrop-blur lg:flex lg:px-10">
            <a href="{{ config('app.self_topup') ? route('wallet.add') : route('wallet') }}" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm hover:bg-slate-50" title="{{ config('app.self_topup') ? 'Add funds' : 'Balance and payments' }}">
                <x-icon name="wallet" class="h-[18px] w-[18px] text-slate-500"/>
                <span class="text-slate-500">Balance</span><b class="text-slate-900">{{ money($tbBalance) }}</b>
                @if(config('app.self_topup'))<span class="ml-1 rounded-md bg-brand-50 px-1.5 text-base font-bold leading-6 text-brand-700">+</span>@endif
            </a>
            <div x-data="{ o:false }" class="relative" @keydown.escape.window="o=false" @click.outside="o=false">
                <button type="button" @click="o=!o" class="flex items-center gap-3 rounded-xl px-2 py-1.5 hover:bg-slate-50">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}{{ strtoupper(mb_substr(trim(strstr(auth()->user()->name, ' ') ?: ''), 1, 1)) }}</span>
                    <span class="text-left leading-tight"><b class="block max-w-[11rem] truncate text-sm text-slate-900">{{ auth()->user()->name }}</b><span class="block max-w-[11rem] truncate text-xs text-slate-500">{{ auth()->user()->email }}</span></span>
                    <svg class="h-4 w-4 text-slate-400 transition" :class="o && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7"/></svg>
                </button>
                <div x-show="o" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1 shadow-xl">
                    <a href="{{ route('profile') }}" class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50">My Profile</a>
                    <a href="{{ route('wallet') }}" class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50">Wallet &amp; Deposits</a>
                    <a href="{{ route('notifications') }}" class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50">Notifications @if($unread)<span class="ml-1 rounded-full bg-rose-500 px-1.5 text-[10px] font-bold text-white">{{ $unread }}</span>@endif</a>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">@csrf<button class="block w-full px-4 py-2.5 text-left text-sm font-semibold text-rose-600 hover:bg-rose-50">Sign out</button></form>
                </div>
            </div>
        </div>
        <section class="min-w-0 px-4 py-5 sm:px-6 lg:px-10 lg:py-8">@yield('client')</section>
    </div>
</div>
@else
<div class="max-w-7xl 2xl:max-w-[96rem] mx-auto px-4 sm:px-6 py-5 sm:py-8 pb-28 lg:pb-8 grid grid-cols-[minmax(0,1fr)] lg:grid-cols-[17rem_minmax(0,1fr)] gap-6 lg:gap-8">
    <aside class="hidden lg:block">
        <div class="lg:sticky lg:top-6 max-h-[calc(100vh-3rem)] flex flex-col rounded-3xl border border-slate-200 bg-white shadow-sm">
            @include('partials.client-nav', ['groups' => $groups, 'unread' => $unread, 'more' => $more])
        </div>
    </aside>
    <section class="min-w-0">@yield('client')</section>
</div>
@endif


{{-- Mobile left drawer (opens from the logo, the menu button or Shop) --}}
<div x-data="{ open:false }" @open-drawer.window="open=true" @keydown.escape.window="open=false" class="lg:hidden">
    <div x-show="open" x-cloak x-transition.opacity.duration.150ms @click="open=false" class="fixed inset-0 z-[90] bg-slate-900/55"></div>
    <aside x-show="open" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
        class="fixed inset-y-0 left-0 z-[95] flex w-[19rem] max-w-[86vw] flex-col bg-white shadow-2xl">
        <button type="button" @click="open=false" class="absolute right-3 top-3 z-10 grid h-8 w-8 place-items-center rounded-full bg-white/20 text-white" aria-label="Close menu">✕</button>
        @include('partials.client-nav', ['groups' => $groups, 'unread' => $unread, 'more' => $more])
    </aside>
</div>

{{-- Mobile bottom navigation --}}
<nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 border-t border-slate-200 bg-white/95 backdrop-blur pb-[env(safe-area-inset-bottom)]">
    <div class="grid grid-cols-6 text-[10px] font-semibold">
        @foreach($mobile as [$r,$l,$ic,$pat])
            @php($on = request()->routeIs(...$pat))
            @if($r === 'products.index')
            <a href="{{ route('home') }}" class="flex flex-col items-center gap-0.5 py-2 text-slate-500">
                <span class="grid h-7 w-10 place-items-center rounded-full"><x-icon :name="$ic" class="h-5 w-5"/></span>{{ $l }}
            </a>
            @else
            <a href="{{ route($r) }}" class="flex flex-col items-center gap-0.5 py-2 {{ $on ? 'text-brand-700' : 'text-slate-500' }}">
                <span class="grid h-7 w-10 place-items-center rounded-full {{ $on ? 'bg-brand-50' : '' }}"><x-icon :name="$ic" class="h-5 w-5"/></span>{{ $l }}
            </a>
            @endif
        @endforeach
    </div>
</nav>
@endsection
