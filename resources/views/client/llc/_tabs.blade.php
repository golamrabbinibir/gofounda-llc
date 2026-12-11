@php($tab = request()->routeIs('documents.*') ? 'docs' : 'llc')
<div class="mb-6 inline-flex rounded-xl bg-slate-100 p-1 text-sm font-semibold">
  <a href="{{ route('my-llc.index') }}" class="rounded-lg px-4 py-2 {{ $tab === 'llc' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">My Companies</a>
  <a href="{{ route('documents.index') }}" class="rounded-lg px-4 py-2 {{ $tab === 'docs' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">Completed Documents</a>
</div>
