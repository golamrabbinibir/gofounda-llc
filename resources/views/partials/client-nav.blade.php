            @if(\App\Support\Site::isLlc())
            <a href="{{ route('home') }}" class="flex items-center justify-center border-b border-slate-100 px-5 py-4">
                <img src="{{ config('app.logo') }}" alt="{{ config('app.name') }}" class="h-9 w-auto" onerror="this.style.display='none';this.nextElementSibling.style.display='inline'">
                <span style="display:none" class="font-extrabold text-brand-700 text-xl">{{ config('app.name') }}</span>
            </a>
            @else
            <a href="{{ route('home') }}" class="m-3 mb-0 flex items-center justify-center rounded-2xl px-4 py-3" style="background:linear-gradient(120deg,#6d2689,#9b3dbd 55%,#e63e66)">
                <img src="{{ config('app.logo') }}" alt="{{ config('app.name') }}" class="h-9 w-auto" onerror="this.style.display='none';this.nextElementSibling.style.display='inline'">
                <span style="display:none" class="font-extrabold text-white text-lg">{{ config('app.name') }}</span>
            </a>
            @endif
            <nav class="flex-1 overflow-y-auto p-3 text-sm font-medium">
                @foreach($groups as $title => $items)
                    @if($title !== '')<p class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 {{ $loop->first ? '!pt-1' : '' }}">{{ $title }}</p>@endif
                    @foreach($items as [$r,$l,$ic,$pat])
                        @php $on = request()->routeIs(...$pat); @endphp
                        <a href="{{ route($r) }}" class="group flex items-center gap-3 rounded-xl px-2 py-1.5 transition {{ $on ? (\App\Support\Site::isLlc() ? 'bg-brand-50 text-brand-700 font-semibold' : 'bg-white text-brand-800 shadow-sm ring-1 ring-brand-200') : 'text-slate-600 hover:bg-slate-50' }}">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ \App\Support\Site::isLlc() ? ($on ? 'text-brand-700' : 'text-slate-500 group-hover:text-brand-700') : ($on ? 'text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-brand-50 group-hover:text-brand-600') }}" @if($on && ! \App\Support\Site::isLlc()) style="background:linear-gradient(135deg,#9b3dbd,#e63e66)" @endif><x-icon :name="$ic" class="h-[18px] w-[18px]"/></span>
                            <span class="flex-1 truncate">{{ $l }}</span>
                            @if($r === 'notifications' && $unread)<span class="rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white">{{ $unread }}</span>@endif
                        </a>
                    @endforeach
                @endforeach
                @if(! empty($more))
                @php($moreOpen = collect($more)->contains(fn ($m) => request()->routeIs(...$m[3])))
                <div x-data="{ m: {{ $moreOpen ? 'true' : 'false' }} }" class="mt-2 border-t border-slate-100 pt-2">
                    <button type="button" @click="m=!m" class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-xs font-bold uppercase tracking-wider text-slate-400 hover:text-slate-600">
                        <span>More</span><svg class="h-4 w-4 transition" :class="m && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7"/></svg>
                    </button>
                    <div x-show="m" x-cloak class="mt-1">
                    @foreach($more as [$r,$l,$ic,$pat])
                        @php($on = request()->routeIs(...$pat))
                        <a href="{{ route($r) }}" class="group flex items-center gap-3 rounded-xl px-2 py-1.5 transition {{ $on ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $on ? 'text-brand-700' : 'text-slate-500 group-hover:text-brand-700' }}"><x-icon :name="$ic" class="h-[18px] w-[18px]"/></span>
                            <span class="flex-1 truncate">{{ $l }}</span>
                            @if($r === 'notifications' && $unread)<span class="rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white">{{ $unread }}</span>@endif
                        </a>
                    @endforeach
                    </div>
                </div>
                @endif
            </nav>
            <a href="{{ route('tickets.create') }}" class="m-3 flex items-center gap-3 rounded-2xl bg-brand-50 p-3 hover:bg-brand-100 transition">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-white text-brand-600"><x-icon name="chat" class="h-[18px] w-[18px]"/></span>
                <span class="text-xs leading-tight"><b class="block text-sm text-brand-800">Need help?</b><span class="text-brand-700/70">Contact support</span></span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="px-3 pb-3 -mt-1">@csrf
                <button class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:text-rose-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/></svg>Sign out</button>
            </form>
