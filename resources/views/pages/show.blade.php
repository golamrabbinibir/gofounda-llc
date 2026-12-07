@extends('layouts.app')
@section('title', $page->title.' — '.config('app.name'))
@section('content')
@php
    // Simple formatting: "## Heading", "- bullet", blank line = new paragraph. Everything is escaped.
    $html = ''; $inList = false;
    foreach (preg_split('/\R/', (string) $page->content) as $line) {
        $t = trim($line);
        if (str_starts_with($t, '- ')) {
            if (! $inList) { $html .= '<ul class="mt-3 space-y-2 pl-1">'; $inList = true; }
            $html .= '<li class="flex gap-2.5"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500"></span><span>'.e(substr($t, 2)).'</span></li>';
            continue;
        }
        if ($inList) { $html .= '</ul>'; $inList = false; }
        if ($t === '') { continue; }
        if (str_starts_with($t, '## ')) { $html .= '<h2 class="mt-9 text-lg font-extrabold tracking-tight text-slate-900">'.e(substr($t, 3)).'</h2>'; }
        elseif (str_starts_with($t, 'Last updated:')) { $html .= '<p class="text-sm font-medium text-slate-400">'.e($t).'</p>'; }
        else { $html .= '<p class="mt-3">'.e($t).'</p>'; }
    }
    if ($inList) { $html .= '</ul>'; }
@endphp
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-14">
    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">{{ $page->title }}</h1>
    <div class="mt-6 card p-6 sm:p-10 leading-relaxed text-slate-700">{!! $html !!}</div>
    <p class="mt-6 text-center text-sm text-slate-500">Questions? <a href="{{ route('contact') }}" class="font-semibold text-brand-700 hover:underline">Contact us</a></p>
</div>
@endsection
