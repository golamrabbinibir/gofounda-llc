@extends('layouts.admin')
@section('title','Logo')
@section('content')
<div>
    <h1 class="text-2xl font-extrabold tracking-tight">Logo</h1>
    <p class="mt-1 text-sm text-slate-500">Upload your logo once and it appears on the website, the client area, receipts and invoices.</p>
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <div class="card !p-0">
        <div class="sec-head"><span class="sec-ico"><x-icon name="plus" class="h-5 w-5"/></span><div><h2>Current logo</h2><p>What visitors see right now</p></div></div>
        <div class="p-5">
            <div class="grid h-32 place-items-center rounded-2xl bg-slate-50 ring-1 ring-slate-200">
                @if(config('app.logo_custom'))
                    <img src="{{ config('app.logo') }}" alt="Logo" class="max-h-20 max-w-[80%] w-auto">
                @else
                    <p class="text-sm text-slate-400">No logo yet. The site name "{{ config('app.name') }}" is shown as text.</p>
                @endif
            </div>
            @if(config('app.logo_custom'))
            <form method="POST" action="{{ route('admin.branding.destroy') }}" class="mt-3" onsubmit="return confirm('Remove the logo?')">@csrf @method('DELETE')
                <button class="text-sm font-semibold text-rose-600 hover:underline">Remove logo</button>
            </form>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('admin.branding.store') }}" enctype="multipart/form-data" class="card !p-0">
        @csrf
        <div class="sec-head"><span class="sec-ico"><x-icon name="plus" class="h-5 w-5"/></span><div><h2>Upload new logo</h2><p>PNG, JPG or WEBP, up to 2 MB</p></div></div>
        <div class="space-y-4 p-5">
            @if(session('status'))<p class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('status') }}</p>@endif
            <div>
                <label class="label">Logo image</label>
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required class="input">
                @error('logo')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <p class="text-xs text-slate-500">Best result: a PNG with a transparent background, about 400 px wide.</p>
            <button class="btn-primary !rounded-lg">Save logo</button>
        </div>
    </form>
</div>
@endsection
