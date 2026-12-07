@extends('layouts.admin')
@section('title','Pages & FAQ')
@section('content')
<x-page-head title="Pages & FAQ" sub="Edit the text of your public pages and manage the questions shown on the FAQ page."/>
<div class="mt-6 grid xl:grid-cols-2 gap-6">
<div class="space-y-4">@foreach($pages as $p)<form method="POST" action="{{ route('admin.content.page',$p) }}" class="card p-5 space-y-3">@csrf @method('PUT')<div class="flex items-center justify-between"><h2 class="font-bold">{{ $p->title }}</h2><span class="text-xs text-slate-400">/{{ $p->slug }}</span></div><input name="title" value="{{ $p->title }}" class="input"><textarea name="content" rows="8" class="input">{{ $p->content }}</textarea><button class="btn-primary">Save</button></form>@endforeach</div>
<div class="space-y-4"><form method="POST" action="{{ route('admin.content.faq.store') }}" class="card p-5 space-y-3">@csrf<h2 class="font-bold">Add FAQ</h2><input name="question" required placeholder="Question" class="input"><textarea name="answer" rows="3" required placeholder="Answer" class="input"></textarea><button class="btn-primary">Add</button></form>
<div class="card divide-y">@foreach($faqs as $f)<div class="p-4 flex justify-between gap-3"><div><p class="text-sm font-semibold">{{ $f->question }}</p><p class="text-xs text-slate-500 mt-1">{{ \Illuminate\Support\Str::limit($f->answer,120) }}</p></div><form method="POST" action="{{ route('admin.content.faq.destroy',$f) }}">@csrf @method('DELETE')<button class="text-rose-600 text-xs">Delete</button></form></div>@endforeach</div></div>
</div>
@endsection
