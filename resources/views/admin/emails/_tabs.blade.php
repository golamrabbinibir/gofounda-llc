<div class="flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">Email Center</h1>
        <p class="mt-1 text-sm text-slate-500">Design and control every email your clients receive.</p>
    </div>
    <a href="{{ route('admin.emails.compose') }}" class="btn-primary !rounded-lg">Write an email</a>
</div>
<div class="mt-5 flex flex-wrap gap-2 border-b border-slate-200 pb-3">
    @foreach(['admin.emails.index' => 'System emails', 'admin.emails.compose' => 'Send email', 'admin.emails.design' => 'Email design', 'admin.emails.log' => 'Email log'] as $r => $l)
        <a href="{{ route($r) }}" class="rounded-full px-4 py-1.5 text-sm font-semibold {{ request()->routeIs($r) || ($r==='admin.emails.index' && request()->routeIs('admin.emails.edit')) ? 'bg-[#fdeee3] text-[#d9480f]' : 'text-slate-500 hover:bg-slate-100' }}">{{ $l }}</a>
    @endforeach
</div>
