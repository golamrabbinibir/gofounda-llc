@extends('layouts.admin')
@section('title','Send email')
@section('content')
@include('admin.emails._tabs')
<div class="mt-5 grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-2 items-start" x-data="composer()" x-init="load()">
    <form id="composeForm" method="POST" action="{{ route('admin.emails.send') }}" class="card !p-0" @input.debounce.400ms="load()" @change="load()">
        @csrf
        <input type="hidden" name="key" value="custom">
        <div class="sec-head"><span class="sec-ico"><x-icon name="chat" class="h-5 w-5"/></span><div><h2>Write an email</h2><p>To one client, or everyone at once</p></div></div>
        <div class="space-y-4 p-5">
            <div><label class="label">Send to</label>
                <select name="audience" x-model="audience" class="input">
                    <option value="all" @selected($audience==='all')>All active clients ({{ $counts['all'] }})</option>
                    <option value="with_orders" @selected($audience==='with_orders')>Clients who have ordered ({{ $counts['with_orders'] }})</option>
                    <option value="no_deposit" @selected($audience==='no_deposit')>Clients who never deposited ({{ $counts['no_deposit'] }})</option>
                    <option value="one" @selected($audience==='one')>One person (type the email)</option>
                    <option value="test">Only me (test)</option>
                </select></div>
            <div x-show="audience==='one'" x-cloak><label class="label">Email address</label><input type="email" name="to" value="{{ old('to',$to) }}" placeholder="client@example.com" class="input"></div>
            @error('to')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <div><label class="label">Subject</label><input name="subject" value="{{ old('subject') }}" required class="input" placeholder="A special offer for you"></div>
            <div><label class="label">Heading</label><input name="heading" value="{{ old('heading') }}" required class="input" placeholder="Big title inside the email"></div>
            <div><label class="label">Message</label><textarea name="body" rows="8" required class="input" placeholder="Hi {name},&#10;&#10;Write your message here.">{{ old('body',"Hi {name},\n\n") }}</textarea>
                <p class="mt-1 text-xs text-slate-400"><code>&#123;name&#125;</code> becomes each client's name. Blank line = new paragraph. **bold** works.</p></div>
            <div class="grid gap-3 md:grid-cols-2">
                <div><label class="label">Button text <span class="font-normal text-slate-400">(optional)</span></label><input name="button_text" value="{{ old('button_text') }}" class="input" placeholder="Shop now"></div>
                <div><label class="label">Button link</label><input name="button_url" value="{{ old('button_url') }}" class="input" placeholder="https://..."></div>
            </div>
            @if($errors->any())<p class="text-sm text-red-600">{{ $errors->first() }}</p>@endif
            <div class="flex flex-wrap gap-2 pt-1">
                <button class="btn-primary !rounded-lg" onclick="return confirm('Send this email now?')">Send email</button>
                <button type="submit" name="audience" value="test" formnovalidate class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Send test to me</button>
            </div>
            <p class="text-xs text-slate-400">Large lists are sent one by one and can take a little while. Keep this page open until it finishes.</p>
        </div>
    </form>
    <div class="xl:sticky xl:top-24">
        <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Live preview</p>
        <iframe :srcdoc="html" class="h-[720px] w-full rounded-2xl border border-slate-200 bg-white shadow-sm"></iframe>
    </div>
</div>
<script>
function composer(){return{audience:@json($audience),html:'',async load(){const f=document.getElementById('composeForm');if(!f)return;try{const r=await fetch(@json(route('admin.emails.preview')),{method:'POST',headers:{'X-CSRF-TOKEN':@json(csrf_token())},body:new FormData(f)});this.html=await r.text();}catch(e){}}}}
</script>
@endsection
