@extends('layouts.admin')
@section('title','Email design')
@section('content')
@include('admin.emails._tabs')
<div class="mt-5 grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-[22rem_minmax(0,1fr)] items-start" x-data="emailPreview()" x-init="load()">
    <form id="designForm" method="POST" action="{{ route('admin.emails.design.save') }}" class="card space-y-4 !p-0" @input.debounce.300ms="load()" @change="load()">
        @csrf @method('PUT')
        <input type="hidden" name="key" value="order_status">
        <div class="sec-head"><span class="sec-ico"><x-icon name="chart" class="h-5 w-5"/></span><div><h2>Look of every email</h2><p>Colours, logo and footer</p></div></div>
        <div class="space-y-4 p-5">
            <div><label class="label">Brand name</label><input name="brand_name" value="{{ old('brand_name',$d['brand_name']) }}" class="input"></div>
            <div><label class="label">Logo URL <span class="font-normal text-slate-400">(use a light logo, it sits on the colour header)</span></label><input name="logo_url" value="{{ old('logo_url',$d['logo_url']) }}" class="input"></div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="label">Header start</label><input type="color" name="header_from" value="{{ old('header_from',$d['header_from']) }}" class="h-11 w-full cursor-pointer rounded-lg border border-slate-200 bg-white p-1"></div>
                <div><label class="label">Header end</label><input type="color" name="header_to" value="{{ old('header_to',$d['header_to']) }}" class="h-11 w-full cursor-pointer rounded-lg border border-slate-200 bg-white p-1"></div>
                <div><label class="label">Button</label><input type="color" name="button_color" value="{{ old('button_color',$d['button_color']) }}" class="h-11 w-full cursor-pointer rounded-lg border border-slate-200 bg-white p-1"></div>
            </div>
            <div><label class="label">Sender name</label><input name="from_name" value="{{ old('from_name',$d['from_name']) }}" class="input"></div>
            <div><label class="label">Support email shown in the footer</label><input name="support_email" value="{{ old('support_email',$d['support_email']) }}" class="input"></div>
            <div><label class="label">Sign-off</label><input name="signature" value="{{ old('signature',$d['signature']) }}" class="input"></div>
            <div><label class="label">Footer text</label><textarea name="footer_text" rows="3" class="input">{{ old('footer_text',$d['footer_text']) }}</textarea></div>
            <p class="text-xs text-slate-400">You can use <code>&#123;site&#125;</code> for your site name.</p>
            <button class="btn-primary w-full justify-center !rounded-lg">Save design</button>
        </div>
    </form>
    <div class="xl:sticky xl:top-24">
        <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Live preview</p>
        <iframe :srcdoc="html" class="h-[760px] w-full rounded-2xl border border-slate-200 bg-white shadow-sm"></iframe>
    </div>
</div>
<script>
function emailPreview(){return{html:'',async load(){const f=document.getElementById('designForm');if(!f)return;try{const fd=new FormData(f);fd.delete('_method');const r=await fetch(@json(route('admin.emails.preview')),{method:'POST',headers:{'X-CSRF-TOKEN':@json(csrf_token())},body:fd});this.html=await r.text();}catch(e){}}}}
</script>
@endsection
