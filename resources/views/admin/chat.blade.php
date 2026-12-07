@extends('layouts.admin')
@section('title','Live chat')
@section('content')
<h1 class="text-2xl font-extrabold tracking-tight">Live chat <span class="text-xs font-semibold align-middle text-emerald-600 ml-2">● you appear online while this page is open</span></h1>
<div class="mt-5 grid lg:grid-cols-[20rem_1fr] gap-4">
<div class="card chat-list overflow-y-auto {{ $active ? 'hidden lg:block' : '' }}" style="max-height:38rem"><div class="divide-y">
@forelse($list as $c)<a href="{{ route('admin.chat.show',$c) }}" class="flex items-center justify-between gap-2 px-4 py-3 hover:bg-slate-50 {{ $active && $active->id===$c->id ? 'bg-brand-50' : '' }}"><div class="min-w-0"><p class="text-sm font-semibold truncate">{{ $c->user->name ?? $c->guest_name ?? 'Guest' }} @if(!$c->user_id)<span class="text-[10px] text-slate-400">guest</span>@endif</p><p class="text-xs text-slate-500">{{ $c->last_message_at?->diffForHumans() }} · {{ $c->status }}</p></div>@if(($c->unread_count ?? 0)>0)<span class="h-5 min-w-5 px-1 rounded-full bg-rose-500 text-white text-[11px] font-bold grid place-items-center">{{ $c->unread_count }}</span>@endif</a>
@empty<p class="p-8 text-center text-sm text-slate-500">No conversations yet.</p>@endforelse</div></div>

<div class="card chat-wrap flex flex-col {{ $active ? '' : 'hidden lg:flex' }}">
@if($active)
<div class="px-3 sm:px-5 py-3 border-b flex items-center justify-between gap-2"><a href="{{ route('admin.chat.index') }}" class="lg:hidden grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-600" aria-label="Back">←</a><div class="min-w-0 flex-1"><div><p class="font-semibold">{{ $active->displayName() }}</p><p class="text-xs text-slate-500 truncate">{{ $active->displayEmail() }}</p></div></div>
@if($active->status==='open')<form method="POST" action="{{ route('admin.chat.close',$active) }}">@csrf<button class="btn-ghost !py-1.5">Close chat</button></form>@else<x-badge status="closed"/>@endif</div>
<div id="msgs" class="flex-1 overflow-y-auto p-3 sm:p-5 space-y-3 bg-slate-50">
@foreach($active->messages as $m)
<div class="flex {{ $m->sender_type==='admin' ? 'justify-end' : 'justify-start' }}" data-id="{{ $m->id }}"><div class="max-w-[85%] sm:max-w-[75%] rounded-2xl px-3.5 py-2 text-sm {{ $m->sender_type==='admin' ? 'bg-brand-600 text-white' : 'bg-white border' }}">@if($m->body)<p class="whitespace-pre-wrap break-words">{{ $m->body }}</p>@endif @if($m->attachment_path)<a class="underline text-xs" href="{{ route('chat.file',$m) }}">📎 {{ $m->attachment_name }}</a>@endif<p class="text-[10px] opacity-60 mt-1">{{ $m->created_at->format('H:i') }}</p></div></div>
@endforeach</div>
<form id="replyForm" class="border-t p-2 sm:p-3 flex items-center gap-2" enctype="multipart/form-data">@csrf
<label class="cursor-pointer p-2 rounded-lg hover:bg-slate-100">📎<input type="file" name="file" class="hidden"></label><input name="message" placeholder="Type your reply…" autocomplete="off" class="input"><button class="btn-primary">Send</button></form>
@else<div class="flex-1 grid place-items-center text-slate-400 text-sm">Select a conversation</div>@endif
</div></div>

@if($active)
@push('scripts')
<script>
(function(){
  const box=document.getElementById('msgs'); let last={{ $active->messages->max('id') ?? 0 }};
  const csrf=document.querySelector('meta[name=csrf-token]').content;
  function add(m){
    if(box.querySelector('[data-id="'+m.id+'"]')) return;
    const row=document.createElement('div'); row.dataset.id=m.id; row.className='flex '+(m.from==='admin'?'justify-end':'justify-start');
    const b=document.createElement('div'); b.className='max-w-[85%] sm:max-w-[75%] rounded-2xl px-3.5 py-2 text-sm '+(m.from==='admin'?'bg-brand-600 text-white':'bg-white border');
    if(m.body){const p=document.createElement('p'); p.className='whitespace-pre-wrap break-words'; p.textContent=m.body; b.appendChild(p);}
    if(m.file){const a=document.createElement('a'); a.href=m.file; a.className='underline text-xs'; a.textContent='📎 '+(m.file_name||'file'); b.appendChild(a);}
    const t=document.createElement('p'); t.className='text-[10px] opacity-60 mt-1'; t.textContent=m.at; b.appendChild(t);
    row.appendChild(b); box.appendChild(row); box.scrollTop=box.scrollHeight; last=Math.max(last,m.id);
  }
  box.scrollTop=box.scrollHeight;
  async function poll(){ try{ const r=await fetch('{{ route('admin.chat.poll',$active) }}?after='+last,{headers:{'Accept':'application/json'}}); if(r.ok){(await r.json()).forEach(add);} }catch(e){} }
  setInterval(poll,3000);
  document.getElementById('replyForm').addEventListener('submit',async e=>{
    e.preventDefault(); const f=e.target; const fd=new FormData(f);
    if(!fd.get('message') && !f.file.files.length) return;
    await fetch('{{ route('admin.chat.reply',$active) }}',{method:'POST',headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'},body:fd});
    f.reset(); poll();
  });
})();
</script>
@endpush
@endif
@endsection
