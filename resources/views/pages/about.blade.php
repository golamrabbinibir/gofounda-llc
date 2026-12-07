@extends('layouts.app')
@section('title','About Us — '.config('app.name'))
@section('content')
@php($wa = config('llc.whatsapp'))
<div class="bg-gradient-to-b from-violet-50 via-white to-white">
<div class="max-w-4xl mx-auto px-4 sm:px-6 pt-14 pb-10 text-center">
<span class="inline-block text-xs font-semibold tracking-wide uppercase text-brand-700 bg-brand-50 border border-brand-100 rounded-full px-3 py-1">About {{ config('app.name') }}</span>
<h1 class="mt-4 text-3xl sm:text-5xl font-extrabold tracking-tight text-slate-900">We help founders start a US company, <span class="bg-gradient-to-r from-brand-700 to-[#e63e66] bg-clip-text text-transparent">the simple way</span></h1>
<p class="mt-5 text-lg text-slate-600 leading-relaxed max-w-2xl mx-auto">{{ config('app.name') }} is a US business formation service for entrepreneurs around the world. We handle the paperwork, the filings and the setup, so you can focus on building your business.</p>
</div>
</div>

<div class="max-w-4xl mx-auto px-4 sm:px-6 pb-14">

<section class="mt-4">
<h2 class="text-2xl font-bold text-slate-900">Who we are</h2>
<p class="mt-3 text-slate-600 leading-relaxed">Starting a company in the United States can feel confusing, especially from another country. There are state filings, an EIN, a registered agent, an operating agreement, banking and ongoing compliance. {{ config('app.name') }} brings all of this into one clear process, with plain-language guidance and a real person you can ask when you are unsure.</p>
<p class="mt-3 text-slate-600 leading-relaxed">We work with freelancers, e-commerce sellers, agencies, SaaS founders and online businesses who want a legitimate US presence without needing to travel or hire a local law firm.</p>
</section>

<section class="mt-12">
<h2 class="text-2xl font-bold text-slate-900">What we do</h2>
<div class="mt-5 grid sm:grid-cols-2 gap-4">
@foreach([
['🏢','US LLC formation','We file your LLC in the state you choose and prepare your formation documents.'],
['🧾','EIN (Employer Identification Number)','We apply for your EIN so your company can open accounts and handle taxes.'],
['📍','Registered agent and US address','A registered agent, business address and mail forwarding for your company.'],
['📄','Operating agreement','A clear operating agreement that sets out how your company is run.'],
['✅','Annual compliance','Help staying in good standing with annual state requirements.'],
['🏦','Banking and payments','Guidance and application support for a US business bank account and Stripe setup.'],
] as [$i,$t,$d])
<div class="rounded-2xl border border-slate-200 bg-white p-5 flex gap-4 shadow-sm">
<div class="text-2xl shrink-0">{{ $i }}</div>
<div><h3 class="font-semibold text-slate-900">{{ $t }}</h3><p class="text-sm text-slate-500 mt-1 leading-relaxed">{{ $d }}</p></div>
</div>
@endforeach
</div>
</section>

<section class="mt-12">
<h2 class="text-2xl font-bold text-slate-900">How we work</h2>
<div class="mt-5 grid sm:grid-cols-4 gap-4">
@foreach([['1','Choose a package','Pick the package that fits your business.'],['2','Share your details','Tell us your company name, state and owner details.'],['3','We file and set up','We submit your filings and prepare your documents.'],['4','You are ready','Receive your documents and start doing business.']] as [$n,$t,$d])
<div class="rounded-2xl bg-violet-50/60 border border-violet-100 p-5">
<div class="w-8 h-8 rounded-full bg-gradient-to-br from-brand-700 to-[#e63e66] text-white text-sm font-bold flex items-center justify-center">{{ $n }}</div>
<h3 class="mt-3 font-semibold text-slate-900">{{ $t }}</h3>
<p class="text-sm text-slate-500 mt-1">{{ $d }}</p>
</div>
@endforeach
</div>
</section>

<section class="mt-12">
<h2 class="text-2xl font-bold text-slate-900">What we stand for</h2>
<div class="mt-5 grid sm:grid-cols-3 gap-4">
@foreach([['Clarity','Clear pricing and clear steps. You know what you get and what comes next.'],['Care','Your details are handled carefully and used only to complete your order.'],['Support','Questions answered by a real team, by chat, email or a free call.']] as [$t,$d])
<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
<h3 class="font-semibold text-brand-700">{{ $t }}</h3>
<p class="text-sm text-slate-500 mt-2 leading-relaxed">{{ $d }}</p>
</div>
@endforeach
</div>
</section>

<section class="mt-12 rounded-2xl bg-slate-50 border border-slate-200 p-5">
<h3 class="font-semibold text-slate-900">Please note</h3>
<p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ config('app.name') }} is a business formation and filing service. We are not a law firm and we do not provide legal or tax advice. For advice about your specific situation, please consult a licensed attorney or tax professional.</p>
</section>

<section class="mt-12 rounded-3xl bg-gradient-to-br from-brand-700 to-[#e63e66] p-8 sm:p-10 text-center text-white">
<h2 class="text-2xl sm:text-3xl font-extrabold">Ready to start your US company?</h2>
<p class="mt-2 text-white/90">Pick a package, or talk to us first. It is free.</p>
<div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
<a href="{{ url('/#packages') }}" class="inline-flex justify-center rounded-xl bg-white text-brand-700 font-semibold px-6 py-3 hover:bg-violet-50">See packages</a>
<a href="{{ url('/contact') }}" class="inline-flex justify-center rounded-xl border border-white/60 text-white font-semibold px-6 py-3 hover:bg-white/10">Contact us</a>
</div>
</section>

</div>
@endsection
