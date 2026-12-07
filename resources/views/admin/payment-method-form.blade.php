@extends('layouts.admin')
@section('title', $isNew ? 'Add Payment Account' : 'Edit Payment Account')
@section('content')
@php
$d = $method->driver;
$old = fn($k, $def = null) => old($k, $method->cfg($k, $def));
$icons = ['bank' => 'card', 'bdt' => 'wallet', 'crypto' => 'dollar'];
@endphp
<h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900">{{ $isNew ? 'Add Payment Account' : 'Edit '.$method->name }}</h1>
<a href="{{ route('admin.methods') }}" class="mt-2 inline-block text-sm text-slate-600 hover:text-slate-900">← Payment Account List</a>

@if($isNew)
<div class="mt-6 grid max-w-3xl grid-cols-1 sm:grid-cols-3 gap-4">
@foreach($types as $k => [$l,$desc])
<a href="{{ route('admin.methods.create', ['type' => $k]) }}" class="rounded-2xl p-4 transition {{ $d === $k ? 'bg-white ring-2 ring-slate-900 shadow-md' : 'bg-white/80 hover:bg-white hover:shadow-sm' }}">
    <x-icon :name="$icons[$k]" class="h-6 w-6 text-slate-800"/><p class="mt-3 font-bold text-slate-900">{{ $l }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $desc }}</p>
</a>
@endforeach
</div>
@endif

<form method="POST" action="{{ $isNew ? route('admin.methods.store') : route('admin.methods.update',$method) }}" class="mt-6 max-w-3xl">@csrf @if(! $isNew) @method('PUT') @endif
<input type="hidden" name="driver" value="{{ $d }}">
@if($errors->any())<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif
<div class="card p-6 sm:p-7">
<div class="grid sm:grid-cols-2 gap-x-5 gap-y-5">
@if($d === 'bank')
    <div><label class="label">Bank name</label><input name="bank_name" value="{{ $old('bank_name') }}" required class="input" placeholder="e.g. Brac Bank PLC"></div>
    <div><label class="label">Account holder name</label><input name="holder" value="{{ $old('holder') }}" required class="input" placeholder="e.g. PayySite"></div>
    <div><label class="label">Account number</label><input name="account_number" value="{{ $old('account_number') }}" required class="input font-mono" placeholder="e.g. 2081065390001"></div>
    <div><label class="label">Branch <span class="text-slate-400 font-normal">(optional)</span></label><input name="branch" value="{{ $old('branch') }}" class="input" placeholder="e.g. Mirpur DOHS"></div>
    <div><label class="label">Account type <span class="text-slate-400 font-normal">(optional)</span></label><select name="account_type" class="input"><option value="">Not set</option>@foreach(['Checking','Savings','Business','Current'] as $o)<option @selected($old('account_type')===$o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Routing number <span class="text-slate-400 font-normal">(optional)</span></label><input name="routing" value="{{ $old('routing') }}" class="input font-mono" placeholder="e.g. 060263433"></div>
@elseif($d === 'bdt')
    <div><label class="label">Wallet</label><input name="provider" value="{{ $old('provider') }}" required list="wallets" class="input" placeholder="bKash, Nagad, Rocket…"><datalist id="wallets"><option>bKash</option><option>Nagad</option><option>Rocket</option><option>Upay</option></datalist></div>
    <div><label class="label">Account type <span class="text-slate-400 font-normal">(optional)</span></label><select name="wallet_type" class="input"><option value="">Not set</option>@foreach(['Personal','Agent','Merchant'] as $o)<option @selected($old('wallet_type')===$o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Wallet number</label><input name="number" value="{{ $old('number') }}" required class="input font-mono" placeholder="01XXXXXXXXX"></div>
    <div><label class="label">Dollar rate (BDT = $1)</label><input name="rate" type="number" step="0.01" min="1" value="{{ old('rate', $method->rate) }}" required class="input" placeholder="125"><p class="mt-1 text-xs text-slate-500">The wallet is credited BDT ÷ this rate in dollars.</p></div>
@elseif($d === 'crypto')
    <div><label class="label">Provider</label><input name="provider" value="{{ $old('provider') }}" required list="cryptos" class="input" placeholder="Binance Pay, USDT…"><datalist id="cryptos"><option>Binance Pay</option><option>USDT (TRC20)</option><option>USDT (BEP20)</option><option>Bitcoin</option></datalist></div>
    <div><label class="label">Network <span class="text-slate-400 font-normal">(optional)</span></label><input name="network" value="{{ $old('network') }}" class="input" placeholder="e.g. TRC20"></div>
    <div class="sm:col-span-2"><label class="label">Binance Pay ID / wallet address</label><input name="address" value="{{ $old('address') }}" required class="input font-mono" placeholder="Paste the ID or address clients should send to"></div>
@else
    @if($d === 'stripe')
    <div class="sm:col-span-2"><label class="label">Secret key</label><input name="cfg[secret_key]" type="password" autocomplete="off" placeholder="{{ $method->cfg('secret_key') ? '•••••• (saved)' : 'sk_live_…' }}" class="input"></div>
    <div class="sm:col-span-2"><label class="label">Webhook signing secret</label><input name="cfg[webhook_secret]" type="password" autocomplete="off" placeholder="{{ $method->cfg('webhook_secret') ? '•••••• (saved)' : 'whsec_…' }}" class="input"><p class="mt-1 text-xs text-slate-500">Webhook URL: <code>{{ url('/webhooks/stripe') }}</code> (event: checkout.session.completed)</p></div>
    @else
    <div><label class="label">Client ID</label><input name="cfg[client_id]" type="password" autocomplete="off" placeholder="{{ $method->cfg('client_id') ? '•••••• (saved)' : '' }}" class="input"></div>
    <div><label class="label">Secret</label><input name="cfg[secret]" type="password" autocomplete="off" placeholder="{{ $method->cfg('secret') ? '•••••• (saved)' : '' }}" class="input"></div>
    <div><label class="label">Mode</label><select name="cfg[mode]" class="input"><option value="sandbox" @selected($method->cfg('mode','sandbox')==='sandbox')>Sandbox</option><option value="live" @selected($method->cfg('mode')==='live')>Live</option></select></div>
    @endif
    <div class="sm:col-span-2"><label class="label">Display name</label><input name="name" value="{{ old('name', $method->name) }}" required class="input"></div>
    <p class="sm:col-span-2 text-xs text-slate-500">Secret keys are stored encrypted. Leave a key field blank to keep the saved value.</p>
@endif
</div>

<div class="mt-6 border-t border-slate-100 pt-6 grid sm:grid-cols-[10rem_minmax(0,1fr)] gap-x-5 gap-y-5">
    <div><label class="label">Payment fee (%)</label><input name="fee_percent" type="number" step="0.01" min="0" max="30" value="{{ old('fee_percent', $method->fee_percent ?? 0) }}" class="input"></div>
    @if($method->isManual())
    <div><label class="label">Note for the client <span class="text-slate-400 font-normal">(optional)</span></label><input name="note" value="{{ $old('note') }}" class="input" placeholder="e.g. Use “Send Money” and keep the screenshot"></div>
    <div class="sm:col-span-2"><label class="label">Display name <span class="text-slate-400 font-normal">(optional — auto if empty)</span></label><input name="name" value="{{ old('name', $isNew ? '' : $method->name) }}" class="input" placeholder="Shown to clients, e.g. bKash Personal"></div>
    @endif
</div>
<label class="mt-6 flex items-center gap-3 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300" @checked(old('is_active', $method->is_active))><span><b>Active</b> — clients can see and pay to this account</span></label>
</div>

@if(! $isNew && $method->isManual() && $method->instructions && ! $method->config)
<div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><p class="font-semibold">Current text shown to clients</p><pre class="mt-1 whitespace-pre-wrap font-sans text-xs">{{ $method->instructions }}</pre><p class="mt-2 text-xs">Fill in the fields above and save to replace this text.</p></div>
@endif

<div class="mt-6 flex gap-3"><button class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800">{{ $isNew ? 'Add account' : 'Save changes' }}</button><a href="{{ route('admin.methods') }}" class="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a></div>
</form>
@endsection
