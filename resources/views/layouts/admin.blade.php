<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title','Admin') — {{ config('app.name') }}</title>
    @include('partials.head')
    <style>
        body.admin{background:#f7f8fb}
        .admin aside nav{scrollbar-width:none;-ms-overflow-style:none}
        .admin aside nav::-webkit-scrollbar{display:none}
        .admin .card{border-color:transparent;border-radius:1.25rem;box-shadow:0 1px 2px rgba(16,24,40,.04),0 8px 24px rgba(16,24,40,.06)}
        .admin .btn-primary{background:#fff;background-image:none;color:#334155;border:1px solid #e2e5ee;box-shadow:none;border-radius:.85rem}
        .admin .btn-primary:hover{background:#f8fafc;border-color:#cfd4e1;color:#0f172a;filter:none}
        .admin .btn-brand,.admin .btn-brand:hover{background:#fff;color:#334155;border:1px solid #e2e5ee;filter:none}
        .admin .btn-brand:hover{background:#f8fafc;border-color:#cfd4e1}
        .admin table thead tr{background:#f8fafc}
        .admin table thead th{border-bottom:1px solid #eef0f5;padding-top:.8rem;padding-bottom:.8rem}
        .admin .td{padding:.95rem 1rem;vertical-align:middle}
        .admin table tbody tr{transition:background .12s}
        .admin table tbody tr:hover{background:#fafbfd}
        .admin .ibtn{display:inline-flex;align-items:center;gap:.35rem;border:1px solid #e2e5ee;background:#fff;border-radius:.65rem;padding:.4rem .75rem;font-size:12.5px;font-weight:600;color:#334155;transition:all .12s}
        .admin .ibtn:hover{background:#f8fafc;border-color:#cfd4e1}
        .admin .ibtn.danger{color:#e11d48;border-color:#fecdd3}
        .admin .ibtn.danger:hover{background:#fff1f2}
        .admin .searchbox{position:relative}
        .admin .searchbox svg{position:absolute;left:.85rem;top:50%;transform:translateY(-50%);height:1rem;width:1rem;color:#94a3b8;pointer-events:none}
        .admin .searchbox input{padding-left:2.4rem}
        .admin .empty{padding:3.5rem 1rem;text-align:center;color:#94a3b8;font-size:14px}
        .admin .th{font-size:11px;letter-spacing:.08em;color:#6b7280;font-weight:600;background:transparent}
        .admin .input{border-radius:.8rem;box-shadow:none;border:1px solid #e2e5ee;background:#fafbfd;padding:.65rem .9rem;transition:border-color .15s,box-shadow .15s,background .15s}
        .admin .input:hover{border-color:#cfd4e1}
        .admin .input:focus{background:#fff;border-color:#f0782c;box-shadow:0 0 0 4px rgba(240,120,44,.12)}
        .admin .label{font-size:12.5px;font-weight:600;color:#475569;margin-bottom:.4rem;letter-spacing:.01em}
        .admin input[type=checkbox]{accent-color:#f0782c}
        .admin .sec-head{display:flex;align-items:center;gap:.8rem;padding:1rem 1.25rem;border-bottom:1px solid #eef0f5}
        .admin .sec-ico{display:grid;place-items:center;height:2.25rem;width:2.25rem;flex:none;border-radius:.7rem;background:#fdeee3;color:#d9480f}
        .admin .sec-head h2{font-weight:700;font-size:15px;line-height:1.2;color:#0f172a}
        .admin .sec-head p{font-size:12px;color:#94a3b8;margin-top:2px}

        /* ---------- mobile ---------- */
        @media (max-width:1023px){
            .admin aside{height:100dvh}
        }
        @media (max-width:767px){
            html{-webkit-text-size-adjust:100%}
            .admin .input,.admin select.input,.admin textarea.input{font-size:16px}
            .admin .card{border-radius:1rem}
            .admin h1{font-size:1.35rem;line-height:1.75rem}
            .admin main{overflow-x:hidden}
            .admin .btn-primary,.admin .btn-ghost{min-height:2.6rem}
            .admin .sec-head{padding:.85rem 1rem}
            /* tables become stacked cards */
            .admin .card.overflow-x-auto{overflow:visible;background:transparent;box-shadow:none;border-radius:0}
            .admin table.mtable{display:block;width:100%;background:transparent}
            .admin table.mtable thead{display:none}
            .admin table.mtable tbody{display:block}
            .admin table.mtable tr{display:block;background:#fff;border:1px solid #eef0f5;border-radius:1rem;margin-bottom:.75rem;padding:.35rem .9rem;box-shadow:0 1px 2px rgba(16,24,40,.04)}
            .admin table.mtable td{display:flex;align-items:center;justify-content:space-between;gap:.9rem;padding:.55rem 0;border:0;border-bottom:1px dashed #eef0f5;text-align:right;white-space:normal;word-break:break-word}
            .admin table.mtable td:last-child{border-bottom:0}
            .admin table.mtable td[data-label]:not([data-label=""])::before{content:attr(data-label);flex:none;font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#94a3b8;text-align:left}
            .admin table.mtable td[colspan]{display:block;text-align:left;padding:.4rem 0}
            .admin table.mtable td[data-label=""]{justify-content:flex-end}
            .admin table.mtable td .max-w-md,.admin table.mtable td .max-w-\[16rem\],.admin table.mtable td .max-w-\[12rem\]{max-width:100%}
            .admin table.mtable td .flex-wrap{justify-content:flex-end}
        }
        .admin .chat-wrap{height:38rem}
        @media (max-width:1023px){ .admin .chat-wrap{height:calc(100dvh - 8.5rem)} .admin .chat-list{max-height:none!important} }
    </style>
</head>
<body class="admin text-slate-800 font-sans antialiased" x-data="{nav:false, user:false}" @keydown.escape.window="nav=false;user=false">
@php
$au = auth()->user();
$isStaff = $au->role === 'staff';
$pendingDeposits = $au->hasPermission('deposits') ? \App\Models\Deposit::where('status', 'pending')->count() : 0;
$openTickets = $au->hasPermission('tickets') ? \App\Models\Ticket::where('status', '!=', 'closed')->count() : 0;
$badges = ['admin.deposits' => $pendingDeposits, 'admin.tickets.index' => $openTickets];
$alerts = $pendingDeposits + $openTickets;
$allGroups = [
    '' => [['admin.dashboard','Dashboard','home','admin']],
    'Sales' => [['admin.orders.index','Orders','orders','orders'],['admin.clients.index','Clients','users','clients']],
    'Reports' => [['admin.reports.deposits','Deposit Report','chart','reports'],['admin.reports.sales','Sales Report','swap','reports']],
    'Finance' => [['admin.deposits','Deposits','download','deposits'],['admin.transactions','Transactions','swap','transactions'],['admin.methods','Payment Methods','card','payment_methods']],
    'Marketing' => [['admin.coupons.index','Coupons','ticket','coupons']],
    'LLC' => \App\Support\Site::hasLlc() ? [['admin.consultations','Consultations','chat','admin'],['admin.compliance.index','Compliance Reminders','doc','admin']] : [],
    'Support' => [['admin.chat.index','Live Chat','chat','chat'],['admin.tickets.index','Tickets','ticket','tickets']],
    'Catalog' => [['admin.products.index','Products & Categories','cube','products']],
    'Content' => [['admin.content','Pages & FAQ','doc','content'],['admin.emails.index','Email Center','mail','emails']],
];
$groups = [];
foreach ($allGroups as $gt => $gi) {
    $keep = array_values(array_filter($gi, fn ($i) => $i[3] === 'admin' ? ! $isStaff : $au->hasPermission($i[3])));
    if ($keep) { $groups[$gt] = $keep; }
}
$homeUrl = $au->adminHome();
$initials = strtoupper(substr($au->name, 0, 1));
@endphp
<div class="min-h-screen lg:flex">
    <div x-show="nav" x-cloak x-transition.opacity @click="nav=false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>
    <aside :class="nav ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" class="fixed lg:sticky top-0 z-40 h-screen w-[17rem] max-w-[85vw] lg:w-[15.5rem] shrink-0 flex flex-col bg-white border-r border-slate-200/80 transition-transform duration-200">
        <a href="{{ $homeUrl }}" class="mx-4 mt-5 mb-3 shrink-0 flex h-14 items-center justify-start px-2">
            <img src="{{ config('app.logo') }}" alt="{{ config('app.name') }}" class="h-8 w-auto" onerror="this.style.display='none';this.nextElementSibling.style.display='inline'">
            <span style="display:none" class="font-extrabold text-2xl tracking-tight text-[#e8590c]">{{ config('app.name') }}</span>
        </a>
        <nav class="flex-1 overflow-y-auto px-3 pb-4 text-[14px] font-medium">
            @foreach($groups as $title => $items)
                @if($title !== '')<p class="px-3 pb-1.5 pt-6 text-[10.5px] font-semibold uppercase tracking-[.16em] text-slate-400">{{ $title }}</p>@endif
                @foreach($items as [$r,$l,$ic,$pm])
                    @php $on = $r === 'admin.dashboard' ? request()->routeIs('admin.dashboard') : (request()->routeIs(preg_replace('/\.(index|dashboard)$/','.*',$r), $r.'.*') || ($r === 'admin.products.index' && request()->routeIs('admin.categories.*'))); $bc = $badges[$r] ?? 0; @endphp
                    <a href="{{ route($r) }}" class="flex items-center gap-3 rounded-xl px-3 py-2 transition {{ $on ? 'bg-[#fdeee3] font-semibold text-[#d9480f]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <x-icon :name="$ic" class="h-[18px] w-[18px] shrink-0"/>
                        <span class="flex-1 truncate">{{ $l }}</span>
                        @if($bc)<span class="grid h-5 min-w-5 place-items-center rounded-full border border-slate-200 bg-white px-1.5 text-[11px] font-bold text-slate-600">{{ $bc }}</span>@endif
                    </a>
                    @if($r === 'admin.orders.index' && request()->routeIs('admin.orders.*', 'admin.invoices.*'))
                        @php $cs = request('status'); $subs = ['pending'=>'Pending','processing'=>'Processing','awaiting_documents'=>'Awaiting documents','in_progress'=>'In progress','completed'=>'Completed','cancelled'=>'Cancelled']; @endphp
                        <div class="mb-2 ml-[1.5rem] mt-1 space-y-0.5 border-l-2 border-slate-200 pl-2">
                            @foreach($subs as $sk => $sl)
                                <a href="{{ $sk === '' ? route('admin.orders.index') : route('admin.orders.index', ['status' => $sk]) }}" class="relative block rounded-lg px-3 py-1.5 text-[13.5px] {{ (string) $cs === (string) $sk && request()->routeIs('admin.orders.index') ? 'bg-[#fdeee3]/70 font-semibold text-[#d9480f] before:absolute before:-left-[10px] before:bottom-1.5 before:top-1.5 before:w-[2px] before:rounded-full before:bg-[#f0782c]' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">{{ $sl }}</a>
                            @endforeach
                            @unless($isStaff)<a href="{{ route('admin.invoices.index') }}" class="relative block rounded-lg px-3 py-1.5 text-[13.5px] {{ request()->routeIs('admin.invoices.*') ? 'bg-[#fdeee3]/70 font-semibold text-[#d9480f] before:absolute before:-left-[10px] before:bottom-1.5 before:top-1.5 before:w-[2px] before:rounded-full before:bg-[#f0782c]' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">Custom invoices</a>@endunless
                        </div>
                    @endif
                @endforeach
            @endforeach
        </nav>
        <div class="shrink-0 border-t border-slate-100 p-3">
            <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-2.5">
                <x-avatar :name="$au->name" size="h-9 w-9 text-sm"/>
                <div class="min-w-0 flex-1"><p class="truncate text-[13px] font-semibold text-slate-800">{{ $au->name }}</p><p class="text-[11px] capitalize text-slate-400">{{ str_replace('_',' ',$au->role) }}</p></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button title="Sign out" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-white hover:text-rose-600"><x-icon name="logout" class="h-4 w-4"/></button></form>
            </div>
        </div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="sticky top-0 z-20 h-16 sm:h-[4.5rem] shrink-0 flex items-center gap-2 sm:gap-3 px-3 sm:px-6 lg:px-10 bg-[#f4f5f9]/90 backdrop-blur">
            <button type="button" @click="nav=true" class="lg:hidden grid h-10 w-10 place-items-center rounded-xl bg-white text-slate-600 shadow-sm" aria-label="Menu"><x-icon name="menu" class="h-5 w-5"/></button>
            <div class="min-w-0"><p class="truncate text-[10px] font-semibold uppercase tracking-[.16em] text-slate-400">{{ config('app.name') }} · Admin</p><p class="truncate text-[15px] font-bold leading-tight text-slate-800 lg:hidden">@yield('title', 'Admin')</p></div>
            <div class="ml-auto flex shrink-0 items-center gap-2 sm:gap-3">
                <a href="{{ $pendingDeposits ? route('admin.deposits') : ($openTickets ? route('admin.tickets.index') : $homeUrl) }}" class="relative grid h-10 w-10 sm:h-11 sm:w-11 place-items-center rounded-full bg-white shadow-sm text-slate-600 hover:text-slate-900" title="Alerts">
                    <x-icon name="bell" class="h-5 w-5"/>
                    @if($alerts)<span class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-[#f0782c] px-1 text-[11px] font-bold text-white">{{ $alerts }}</span>@endif
                </a>
                <div class="relative" @click.outside="user=false">
                    <button type="button" @click="user=!user" class="flex items-center gap-2.5 rounded-full bg-white py-1.5 pl-1.5 pr-3.5 shadow-sm">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-slate-200 text-sm font-bold text-slate-700">{{ $initials }}</span>
                        <span class="hidden sm:block text-sm font-semibold text-slate-800">{{ $au->name }}</span>
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="user" x-cloak x-transition class="absolute right-0 mt-2 w-56 rounded-2xl bg-white p-2 shadow-xl ring-1 ring-slate-200">
                        <div class="px-3 py-2"><p class="text-sm font-semibold truncate">{{ $au->name }}</p><p class="text-xs capitalize text-slate-500">{{ $au->role }}</p></div>
                        @if($au->role === 'super_admin')<a href="{{ route('admin.staff.index') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="users" class="h-4 w-4"/>Team access</a>@endif
                        @if($au->role === 'super_admin')<a href="{{ route('admin.branding.index') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="plus" class="h-4 w-4"/>Logo</a>@endif
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50"><x-icon name="logout" class="h-4 w-4"/>Sign out</button></form>
                    </div>
                </div>
            </div>
        </header>
        <main class="px-3 pb-10 pt-2 sm:px-6 lg:px-10 max-w-[96rem] w-full">
            @include('partials.flash', ['flashClass' => 'mb-4'])
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
<script>
document.querySelectorAll('.admin main table').forEach(function(t){
  t.classList.add('mtable');
  var heads=Array.from(t.querySelectorAll('thead th')).map(function(h){return h.textContent.trim()});
  t.querySelectorAll('tbody tr').forEach(function(tr){
    Array.from(tr.children).forEach(function(td,i){ if(!td.hasAttribute('colspan')) td.setAttribute('data-label',heads[i]||''); });
  });
});
</script>
</body>
</html>
