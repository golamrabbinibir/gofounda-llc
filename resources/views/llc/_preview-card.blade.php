{{-- One product preview card for the hero carousel. Vars: $t = tracker|compliance|documents|bank, $i = position. Illustration only, no real figures. --}}
<div class="relative h-[19rem] w-[var(--w)] shrink-0 overflow-hidden rounded-[2rem] bg-white p-6 text-left shadow-[0_24px_50px_-22px_rgba(76,29,149,.40)] ring-1 ring-slate-900/5 transition-all duration-700" :class="cardClass({{ $i }})">
@if($t==='tracker')
    <p class="text-[13px] font-semibold uppercase tracking-[.14em] text-brand-700">Formation tracker</p>
    <div class="absolute right-4 top-14 grid h-[5.5rem] w-[5.5rem] place-items-center rounded-full" style="background:conic-gradient(from 200deg,#e63e66 0 28%,#9b3dbd 28% 38%,#eee4f6 38% 100%)">
        <div class="grid h-[4.6rem] w-[4.6rem] place-items-center rounded-full bg-white text-center leading-tight"><span><span class="block text-[13px] font-bold text-slate-900">LLC Filing</span><span class="block text-[10px] font-medium text-brand-700">In Progress</span></span></div>
    </div>
    <ul class="mt-5 space-y-3.5 text-[15px] font-medium">
        <li class="text-slate-700">Account Setup</li>
        <li class="flex items-center gap-2 font-semibold text-brand-700">LLC Filing <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-brand-300 border-t-brand-700"></span></li>
        <li class="text-slate-600">Registered Agent</li>
        <li class="text-slate-500">EIN Processing</li>
        <li class="text-slate-300">US Bank Account Application</li>
    </ul>
@elseif($t==='compliance')
    <p class="text-[13px] font-semibold uppercase tracking-[.14em] text-brand-700">Compliance</p>
    <div class="mt-4 rounded-2xl bg-slate-50 p-4 text-center">
        <div class="mx-auto grid h-24 w-24 place-items-center rounded-full" style="background:conic-gradient(#9b3dbd,#e63e66 73%,#eee4f6 73% 100%)"><div class="grid h-[5rem] w-[5rem] place-items-center rounded-full bg-slate-50"><span><span class="block text-xl font-extrabold leading-none text-slate-900">73%</span><span class="block text-[10px] font-semibold text-brand-700">Preparing</span></span></div></div>
        <p class="mt-3 text-sm font-semibold text-slate-900">Annual report</p>
        <p class="text-xs text-slate-500">Due in 30 days</p>
    </div>
@elseif($t==='documents')
    <p class="text-[13px] font-semibold uppercase tracking-[.14em] text-brand-700">Documents</p>
    <ul class="mt-4 space-y-2.5">
        @foreach([['Articles of Organization','opacity-100'],['EIN confirmation letter','opacity-100'],['Operating agreement','opacity-70'],['Good standing certificate','opacity-40']] as [$d,$o])
        <li class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-3 text-sm font-medium text-slate-800 {{ $o }}"><svg class="h-5 w-5 shrink-0 text-brand-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.6a1 1 0 01.7.3l5.4 5.4a1 1 0 01.3.7V19a2 2 0 01-2 2z"/></svg>{{ $d }}</li>
        @endforeach
    </ul>
@else
    <p class="text-[13px] font-semibold uppercase tracking-[.14em] text-brand-700">US business bank</p>
    <svg class="mt-3 h-14 w-full" viewBox="0 0 220 60" fill="none"><defs><linearGradient id="gfw{{ $i }}" x1="0" x2="1"><stop offset="0" stop-color="#e63e66"/><stop offset="1" stop-color="#9b3dbd"/></linearGradient></defs><path d="M4 48C34 52 52 36 82 40S128 54 158 30 190 12 212 10" stroke="url(#gfw{{ $i }})" stroke-width="4" stroke-linecap="round"/><circle cx="212" cy="10" r="5" fill="#fff" stroke="#9b3dbd" stroke-width="3"/></svg>
    <ul class="mt-3 space-y-3.5 text-[15px] font-medium">
        <li class="flex items-center gap-2.5 text-slate-800"><span class="font-bold text-emerald-500">↗</span>Application approved</li>
        <li class="flex items-center gap-2.5 text-slate-700"><span class="font-bold text-emerald-500">↗</span>Account opened</li>
        <li class="flex items-center gap-2.5 text-slate-500"><span class="font-bold text-emerald-400">↗</span>Ready to receive USD</li>
        <li class="flex items-center gap-2.5 text-slate-300"><span class="font-bold">↗</span>Business debit card</li>
    </ul>
@endif
</div>
