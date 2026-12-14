<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name').' — Digital Products & Services Marketplace')</title>
    <meta name="description" content="@yield('description', 'Digital products, software, templates, business services and LLC formation — all in one marketplace, paid from one secure wallet.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website"><meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="@yield('title', config('app.name'))"><meta property="og:description" content="@yield('description', \App\Support\Site::tagline())"><meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    @if(\App\Support\Site::isLlc())
    <meta name="keywords" content="LLC formation, form a US LLC, LLC for non-residents, EIN, registered agent, business bank account, GoFounda">
    <meta property="og:image" content="{{ url(config('app.logo') ?: '/logo-dark.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => ['Organization', 'ProfessionalService'], '@id' => url('/').'#org', 'name' => config('app.name'), 'alternateName' => 'GoFounda LLC Formation', 'url' => url('/'), 'logo' => url('/logo-dark.png'), 'image' => url('/logo-dark.png'), 'description' => 'GoFounda helps founders anywhere in the world form a US LLC, get an EIN, a registered agent and a business bank account, and stay compliant.', 'email' => config('app.support_email'), 'areaServed' => 'Worldwide', 'knowsAbout' => ['US LLC formation', 'EIN', 'Registered agent', 'US business bank account', 'LLC compliance'], 'sameAs' => array_values(config('app.social', []))],
        ['@type' => 'WebSite', '@id' => url('/').'#website', 'url' => url('/'), 'name' => config('app.name'), 'publisher' => ['@id' => url('/').'#org']],
    ]], JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
    @stack('seo')
    @include('partials.head')
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans min-h-screen flex flex-col">
@php($u = auth()->user())
@php($lt = \App\Support\Site::isLlc())
<header x-data="{open:false}" class="{{ View::hasSection('hide_footer') ? 'lg:hidden ' : '' }}sticky top-0 z-40 {{ $lt ? 'bg-white/90 backdrop-blur border-b border-slate-200' : 'bg-gradient-to-r from-brand-800 via-brand-600 to-violet-600 shadow-lg shadow-brand-900/10' }}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-6">
        <a href="{{ route('home') }}" @if(View::hasSection('hide_footer')) @click.prevent="$dispatch('open-drawer')" @endif class="flex items-center gap-2 font-extrabold text-lg tracking-tight {{ $lt ? 'text-slate-900' : 'text-white' }}">
            <img src="{{ config('app.logo') }}" alt="{{ config('app.name') }}" class="h-9 sm:h-11 w-auto" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex'">
            <span style="display:none" class="items-center gap-2"><span class="h-8 w-8 rounded-xl {{ $lt ? 'bg-gradient-to-br from-brand-700 to-violet-600' : 'bg-white/20' }} text-white grid place-items-center text-sm">{{ strtoupper(substr(config('app.name'),0,1)) }}</span>{{ config('app.name') }}</span>
        </a>
        <div class="hidden lg:flex items-center gap-2">
            @if(\App\Support\Site::hasAds())
            <a href="{{ route('categories') }}" class="px-3 py-2 text-sm font-semibold {{ $lt ? 'text-slate-700 hover:text-brand-700' : 'text-white/90 hover:text-white' }}">Categories</a>
            @endif
            @if(\App\Support\Site::hasLlc())
            <a href="{{ route('llc') }}" class="px-3 py-2 text-sm font-semibold {{ $lt ? 'text-slate-700 hover:text-brand-700' : 'text-white/90 hover:text-white' }}">LLC Formation</a>
@unless(\App\Support\Site::isLlc())<a href="{{ route('bank') }}" class="px-3 py-2 text-sm font-semibold {{ $lt ? 'text-slate-700 hover:text-brand-700' : 'text-white/90 hover:text-white' }}">Business Bank</a>@endunless
            @endif
            @if(\App\Support\Site::isLlc())
            <a href="{{ route('llc.services') }}" class="px-3 py-2 text-sm font-semibold {{ $lt ? 'text-slate-700 hover:text-brand-700' : 'text-white/90 hover:text-white' }}">Services</a>
            <a href="{{ route('llc.states') }}" class="px-3 py-2 text-sm font-semibold {{ $lt ? 'text-slate-700 hover:text-brand-700' : 'text-white/90 hover:text-white' }}">State Guides</a>
            <a href="{{ route('llc.resources') }}" class="px-3 py-2 text-sm font-semibold {{ $lt ? 'text-slate-700 hover:text-brand-700' : 'text-white/90 hover:text-white' }}">Resources</a>
            @endif
            @auth
                <a href="{{ route('notifications') }}" class="relative p-2 rounded-lg {{ $lt ? 'text-slate-700 hover:bg-slate-100' : 'text-white hover:bg-white/10' }}" title="Notifications">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0"/></svg>
                    @if($u->unreadNotificationCount()) <span class="absolute top-1 right-1 h-2.5 w-2.5 rounded-full bg-rose-500 ring-2 ring-white"></span> @endif
                </a>
                <a href="{{ $u->isStaffOrAdmin() ? ($u->role==='staff' ? route('admin.orders.index') : route('admin.dashboard')) : route('dashboard') }}" class="{{ $lt ? 'rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50' : 'btn-outline-light' }}">{{ $u->isStaffOrAdmin() ? 'Admin Panel' : 'Dashboard' }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf <button class="{{ $lt ? 'rounded-full bg-slate-900 px-4 py-2 text-sm font-bold text-white hover:bg-slate-800' : 'btn-light' }}">Sign out</button></form>
            @else
                @if(\App\Support\Site::isLlc())
                <a href="{{ route('login') }}" class="{{ $lt ? 'rounded-full bg-gradient-to-r from-brand-700 to-violet-600 px-6 py-2 text-sm font-bold text-white shadow-sm hover:opacity-90' : 'btn-light' }}">Log in</a>
                @else
                <a href="{{ route('login') }}" class="{{ $lt ? 'rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50' : 'btn-outline-light' }}">Sign in</a>
                <a href="{{ route('register') }}" class="{{ $lt ? 'rounded-full bg-gradient-to-r from-brand-700 to-violet-600 px-5 py-2 text-sm font-bold text-white shadow-sm hover:opacity-90' : 'btn-light' }}">Get started</a>
                @endif
            @endauth
        </div>
        <button @click="{{ View::hasSection('hide_footer') ? "\$dispatch('open-drawer')" : 'open=!open' }}" class="lg:hidden p-2 rounded-lg {{ $lt ? 'text-slate-800 hover:bg-slate-100' : 'text-white hover:bg-white/10' }}" aria-label="Menu">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </div>
    <div x-show="open" x-cloak x-transition class="lg:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1 text-sm font-medium">
        @if(\App\Support\Site::hasAds())
        <a href="{{ route('categories') }}" class="block rounded-lg px-3 py-2.5 text-slate-700 hover:bg-slate-50">📂 Categories</a>
        @endif
        @if(\App\Support\Site::hasLlc())
        <a href="{{ route('llc') }}" class="block rounded-lg px-3 py-2.5 text-slate-700 hover:bg-slate-50">🏢 LLC Formation</a>
@unless(\App\Support\Site::isLlc())<a href="{{ route('bank') }}" class="block rounded-lg px-3 py-2.5 text-slate-700 hover:bg-slate-50">🏦 Business Bank Account</a>@endunless
        @endif
        @if(\App\Support\Site::isLlc())
        <a href="{{ route('llc.services') }}" class="block rounded-lg px-3 py-2.5 text-slate-700 hover:bg-slate-50">🧾 Services</a>
        <a href="{{ route('llc.states') }}" class="block rounded-lg px-3 py-2.5 text-slate-700 hover:bg-slate-50">🗺️ State Guides</a>
        <a href="{{ route('llc.resources') }}" class="block rounded-lg px-3 py-2.5 text-slate-700 hover:bg-slate-50">📚 Resources</a>
        <a href="{{ route('llc.consult') }}" class="block rounded-lg px-3 py-2.5 text-slate-700 hover:bg-slate-50">📞 Book a free consultation</a>
        @endif
        <div class="pt-2 flex gap-2">
            @auth
                <a href="{{ $u->isStaffOrAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="btn-ghost flex-1 justify-center">{{ $u->isStaffOrAdmin() ? 'Admin' : 'Dashboard' }}</a>
                <form method="POST" action="{{ route('logout') }}" class="flex-1">@csrf <button class="btn-primary w-full justify-center">Sign out</button></form>
            @else
                @if(\App\Support\Site::isLlc())
                <a href="{{ route('login') }}" class="btn-primary flex-1 justify-center">Log in</a>
                @else
                <a href="{{ route('login') }}" class="btn-ghost flex-1 justify-center">Sign in</a>
                <a href="{{ route('register') }}" class="btn-primary flex-1 justify-center">Get started</a>
                @endif
            @endauth
        </div>
    </div>
</header>

@include('partials.flash')

<main class="flex-1">@yield('content')</main>

@unless(View::hasSection('hide_footer'))
<footer class="relative mt-24 text-white/60" style="background:radial-gradient(60rem 22rem at 90% -10%,rgba(230,62,102,.22),transparent 60%),radial-gradient(50rem 20rem at 0% 110%,rgba(155,61,189,.25),transparent 60%),#15101d">
    <div class="absolute inset-x-0 top-0 h-1" style="background:linear-gradient(90deg,#6d2689,#9b3dbd 50%,#e63e66)"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 pb-12 pt-14 grid gap-10 {{ \App\Support\Site::isLlc() ? 'md:grid-cols-5' : 'md:grid-cols-4' }}">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center">
                <img src="{{ config('app.logo') }}" alt="{{ config('app.name') }}" class="h-10 w-auto" onerror="this.style.display='none';this.nextElementSibling.style.display='inline'">
                <span style="display:none" class="text-white font-extrabold text-xl">{{ config('app.name') }}</span>
            </a>
            <p class="mt-4 text-sm leading-relaxed text-white/60">{{ \App\Support\Site::tagline() }}</p>
            @if(!empty(config('app.social')))<div class="mt-5 flex items-center gap-3">
                @if(config('app.social.facebook'))<a href="{{ config('app.social.facebook') }}" target="_blank" rel="noopener me" aria-label="{{ config('app.name') }} on Facebook" class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 22v-8.2h2.8l.4-3.3h-3.2V8.4c0-.9.3-1.6 1.6-1.6h1.7V3.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.4H7.3v3.3h2.8V22h3.4z"/></svg></a>@endif
                @if(config('app.social.linkedin'))<a href="{{ config('app.social.linkedin') }}" target="_blank" rel="noopener me" aria-label="{{ config('app.name') }} on LinkedIn" class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-white/80 transition hover:bg-white/20 hover:text-white"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.8h4V21H3V9.8zm6.5 0h3.8v1.6h.1c.5-1 1.8-1.9 3.7-1.9 4 0 4.7 2.6 4.7 6V21h-4v-4.9c0-1.2 0-2.7-1.7-2.7s-1.9 1.3-1.9 2.6V21h-4V9.8z"/></svg></a>@endif
            </div>@endif
        </div>
        <div><h4 class="text-white font-bold mb-4 text-xs uppercase tracking-widest">Explore</h4><ul class="space-y-2 text-sm">
            @if(\App\Support\Site::hasAds())<li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('categories') }}">All Categories</a></li>@endif @if(\App\Support\Site::hasLlc())<li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('llc') }}">LLC Formation</a></li><li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('bank') }}">Business Bank Account</a></li>@endif @if(\App\Support\Site::hasAds())<li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('digital') }}">Digital Products</a></li>@endif</ul></div>
        @if(\App\Support\Site::isLlc())
        <div><h4 class="text-white font-bold mb-4 text-xs uppercase tracking-widest">Learn</h4><ul class="space-y-2 text-sm">
            <li><a class="text-white/60 hover:text-white transition" href="{{ route('llc.services') }}">All Services</a></li><li><a class="text-white/60 hover:text-white transition" href="{{ route('llc.states') }}">State Guides</a></li><li><a class="text-white/60 hover:text-white transition" href="{{ route('llc.resources') }}">Resources</a></li><li><a class="text-white/60 hover:text-white transition" href="{{ route('llc.find') }}">Find My Plan</a></li><li><a class="text-white/60 hover:text-white transition" href="{{ route('llc.calculator') }}">Cost Calculator</a></li><li><a class="text-white/60 hover:text-white transition" href="{{ route('llc.consult') }}">Free Consultation</a></li></ul></div>
        @endif
        <div><h4 class="text-white font-bold mb-4 text-xs uppercase tracking-widest">Company</h4><ul class="space-y-2 text-sm">
            <li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('about') }}">About Us</a></li><li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('pricing') }}">Pricing</a></li><li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('faq') }}">FAQ</a></li><li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('contact') }}">Contact Us</a></li></ul></div>
        <div><h4 class="text-white font-bold mb-4 text-xs uppercase tracking-widest">Legal</h4><ul class="space-y-2 text-sm">
            <li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('privacy') }}">Privacy Policy</a></li><li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('terms') }}">Terms & Conditions</a></li><li><a class="text-white/60 hover:text-white hover:underline decoration-[#e63e66] underline-offset-4 transition" href="{{ route('refund-policy') }}">Refund Policy</a></li></ul></div>
    </div>
    <div class="border-t border-white/10 py-5 px-4 text-center text-xs text-white/45">© {{ date('Y') }} {{ config('app.name') }}. All rights reserved.@if(\App\Support\Site::isLlc())<p class="mx-auto mt-2 max-w-3xl">{{ config('app.name') }} is a business formation and filing service. We are not a law firm, a bank or a tax adviser, and we do not give legal, tax or investment advice. Bank approvals are decided by the banks.</p>@endif</div>
</footer>
@endunless

@include('partials.chat-widget')
@if(\App\Support\Site::isLlc())@include('partials.cookie-banner')@endif
@stack('scripts')
</body>
</html>
