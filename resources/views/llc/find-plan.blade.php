@extends('layouts.app')
@section('hide_footer_cta', '1')
@section('title', 'Find my plan: which state and services? — '.config('app.name'))
@section('description', 'Answer three quick questions and get a recommended US state and the services you need.')
@section('content')
@include('llc._hero', ['eyebrow' => '🧭 Free tool', 'title' => 'Find my plan', 'sub' => 'Three quick questions. No sign-up.'])
<div class="max-w-2xl mx-auto px-4 sm:px-6 mt-8" x-data="plan()">
    <div class="card space-y-6 p-6">
        <div><p class="font-bold text-slate-900">1. What best describes your business?</p>
            <div class="mt-2 grid gap-2">
                @foreach([['online','I sell online or freelance'],['invest','I plan to raise money from investors'],['fl','I have customers or work in Florida'],['tx','I have customers or work in Texas'],['cheap','I want the lowest yearly cost']] as [$v,$t])
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:border-brand-300" :class="goal==='{{ $v }}' && 'border-brand-500 bg-brand-50'"><input type="radio" x-model="goal" value="{{ $v }}" class="text-brand-600"><span class="text-sm">{{ $t }}</span></label>
                @endforeach
            </div></div>
        <div><p class="font-bold text-slate-900">2. What do you need? <span class="font-normal text-slate-400">(choose all)</span></p>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @foreach([['ein','EIN (company tax number)'],['bank','US business bank account'],['agent','Registered agent / US address'],['itin','ITIN (personal tax ID)'],['comp','Yearly compliance help']] as [$v,$t])
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:border-brand-300"><input type="checkbox" x-model="needs" value="{{ $v }}" class="rounded text-brand-600"><span class="text-sm">{{ $t }}</span></label>
                @endforeach
            </div></div>
        <div><p class="font-bold text-slate-900">3. Where do you live?</p>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3"><input type="radio" x-model="home" value="abroad" class="text-brand-600"><span class="text-sm">Outside the US</span></label>
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3"><input type="radio" x-model="home" value="us" class="text-brand-600"><span class="text-sm">In the US</span></label>
            </div></div>
    </div>

    <div class="card mt-5 p-6" x-show="goal" x-cloak>
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Our suggestion</p>
        <h2 class="mt-1 text-2xl font-extrabold" x-text="rec().name + ' LLC'"></h2>
        <p class="mt-1 text-sm text-slate-600" x-text="rec().why"></p>
        <p class="mt-4 text-sm font-semibold text-slate-900">Services to add</p>
        <ul class="mt-2 space-y-1.5 text-sm">
            <template x-for="s in services()" :key="s[0]"><li><a :href="s[1]" class="font-medium text-brand-700 hover:underline" x-text="'✓ ' + s[0]"></a></li></template>
            <li x-show="!services().length" class="text-slate-500">Formation only. You can add services later.</li>
        </ul>
        <div class="mt-5 flex flex-wrap gap-2">
            <a :href="'{{ url('/llc-cost-calculator') }}?state=' + encodeURIComponent(rec().name)" class="btn-primary">See the cost</a>
            <a :href="'{{ url('/states') }}/' + rec().slug" class="btn-ghost">Read the {{ '' }}state guide</a>
            <a href="{{ route('llc.consult') }}" class="btn-ghost">Talk to us</a>
        </div>
        <p class="mt-3 text-xs text-slate-500">General guidance, not legal or tax advice.</p>
    </div>
</div>
<script>
function plan(){ return {
    goal: '', needs: [], home: 'abroad',
    st: { wy: {name:'Wyoming', slug:'wyoming', why:'Low yearly cost, strong privacy and no state income tax. A popular fit for online businesses run from abroad.'},
          de: {name:'Delaware', slug:'delaware', why:'The standard for companies that want to raise money. Investors and banks know it well.'},
          nm: {name:'New Mexico', slug:'new-mexico', why:'No annual report and no yearly state fee, so the lowest upkeep.'},
          fl: {name:'Florida', slug:'florida', why:'A good choice when your business really operates in Florida.'},
          tx: {name:'Texas', slug:'texas', why:'A large, business-friendly market, with low yearly costs for small companies.'} },
    rec(){ return this.st[{online:'wy', invest:'de', fl:'fl', tx:'tx', cheap:'nm'}[this.goal] || 'wy']; },
    services(){ const m = {ein:['EIN','{{ url('/services/ein') }}'], bank:['US business bank account','{{ route('bank') }}'], agent:['Registered agent','{{ url('/services/registered-agent') }}'], itin:['ITIN','{{ url('/services/itin') }}'], comp:['Annual compliance','{{ url('/services/annual-compliance') }}']}; return this.needs.map(n => m[n]).filter(Boolean); }
}}
</script>
@endsection
