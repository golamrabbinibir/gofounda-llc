<div class="grid gap-4 md:grid-cols-2">
@foreach($groups as $group => $items)
    <div class="rounded-xl border border-slate-200 bg-white p-3">
        <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $group }}</p>
        <div class="space-y-1.5">
        @foreach($items as $key => $p)
            <label class="flex cursor-pointer items-start gap-2.5 rounded-lg px-1.5 py-1 hover:bg-slate-50">
                <input type="checkbox" name="permissions[]" value="{{ $key }}" class="mt-0.5 h-4 w-4" @checked(in_array($key, (array) $selected, true))>
                <span><b class="text-sm font-semibold text-slate-700">{{ $p['label'] }}</b><span class="block text-xs text-slate-400">{{ $p['desc'] }}</span></span>
            </label>
        @endforeach
        </div>
    </div>
@endforeach
</div>
