@extends('layouts.admin')
@section('title','Edit email')
@section('content')
@include('admin.emails._tabs')
<div class="mt-5 grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-2 items-start" x-data="emailPreview()" x-init="load()">
    <div class="card !p-0">
        <div class="sec-head"><span class="sec-ico"><x-icon name="doc" class="h-5 w-5"/></span><div><h2>{{ $t['name'] }}</h2><p>{{ $t['when'] }}</p></div></div>
        <form id="tplForm" method="POST" action="{{ route('admin.emails.update',$t['key']) }}" class="space-y-4 p-5" @input.debounce.400ms="load()">
            @csrf @method('PUT')
            <input type="hidden" name="key" value="{{ $t['key'] }}">
            <div><label class="label">Subject</label><input name="subject" value="{{ old('subject',$t['subject']) }}" required class="input"></div>
            <div><label class="label">Heading <span class="font-normal text-slate-400">(big title inside the email)</span></label><input name="heading" value="{{ old('heading',$t['heading']) }}" required class="input"></div>
            <div><label class="label">Message</label><textarea name="body" rows="9" required class="input">{{ old('body',$t['body']) }}</textarea>
                <p class="mt-1 text-xs text-slate-400">Leave a blank line for a new paragraph. Wrap words in **double stars** for bold.</p></div>
            <div><label class="label">Button text <span class="font-normal text-slate-400">(leave empty for no button)</span></label><input name="button_text" value="{{ old('button_text',$t['button_text']) }}" class="input"></div>
            <div class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500"><b class="text-slate-700">Auto-filled words:</b>
                @foreach($t['vars'] as $v)<code class="ml-1 rounded bg-white px-1.5 py-0.5 text-[#d9480f] ring-1 ring-slate-200">&#123;{{ $v }}&#125;</code>@endforeach
                <span class="block mt-1">Type them anywhere in the subject, heading or message. They are replaced with the real order, amount, name, etc.</span></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled',$t['is_enabled']))> Send this email automatically</label>
            <div class="flex flex-wrap gap-2 pt-1">
                <button class="btn-primary !rounded-lg">Save template</button>
                <button type="submit" formaction="{{ route('admin.emails.test',$t['key']) }}" formnovalidate class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Send test to me</button>
            </div>
        </form>
        @if($t['customised'])
        <form method="POST" action="{{ route('admin.emails.reset',$t['key']) }}" class="border-t border-slate-100 px-5 py-3" onsubmit="return confirm('Reset this email to the default text?')">@csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600">Reset to default text</button></form>
        @endif
    </div>
    <div class="xl:sticky xl:top-24">
        <div class="mb-2 flex items-center justify-between"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Live preview</p><p class="text-xs text-slate-400">Sample data is used here</p></div>
        <iframe :srcdoc="html" class="h-[720px] w-full rounded-2xl border border-slate-200 bg-white shadow-sm"></iframe>
    </div>
</div>
<script>
function emailPreview(){return{html:'',async load(){const f=document.getElementById('tplForm');if(!f)return;try{const fd=new FormData(f);fd.delete('_method');const r=await fetch(@json(route('admin.emails.preview')),{method:'POST',headers:{'X-CSRF-TOKEN':@json(csrf_token())},body:fd});this.html=await r.text();}catch(e){}}}}
</script>
@endsection
