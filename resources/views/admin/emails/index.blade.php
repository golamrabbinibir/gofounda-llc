@extends('layouts.admin')
@section('title','Email Center')
@section('content')
@include('admin.emails._tabs')
<p class="mt-4 text-sm text-slate-500">These emails are sent automatically when something happens on the website. Open one to change the subject, the text or the button, and see exactly how it will look.</p>
<div class="mt-4 space-y-6">
@foreach($groups as $group => $items)
    <div class="card overflow-x-auto !p-0">
        <div class="border-b border-slate-100 px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $group }}</div>
        <table class="min-w-full">
            <tbody class="divide-y divide-slate-100">
            @foreach($items as $t)
                <tr class="hover:bg-slate-50/70">
                    <td class="td"><p class="font-semibold">{{ $t['name'] }} @if($t['customised'])<span class="ml-1 rounded-full bg-[#fdeee3] px-2 py-0.5 text-[10px] font-bold text-[#d9480f]">EDITED</span>@endif</p><p class="text-xs text-slate-400">{{ $t['when'] }}</p></td>
                    <td class="td hidden text-sm text-slate-500 lg:table-cell">{{ $t['subject'] }}</td>
                    <td class="td">
                        <form method="POST" action="{{ route('admin.emails.toggle',$t['key']) }}">@csrf
                            <button class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $t['is_enabled'] ? 'bg-emerald-500' : 'bg-slate-300' }}" title="{{ $t['is_enabled'] ? 'On: click to turn off' : 'Off: click to turn on' }}"><span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition {{ $t['is_enabled'] ? 'translate-x-5' : 'translate-x-0.5' }}"></span></button>
                        </form>
                    </td>
                    <td class="td text-right"><a href="{{ route('admin.emails.edit',$t['key']) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit &amp; preview</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endforeach
</div>
@endsection
