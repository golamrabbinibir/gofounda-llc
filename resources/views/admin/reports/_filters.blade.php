<form method="GET" class="mt-5 flex flex-wrap items-end gap-3 card !p-4">
    <div><label class="label">From</label><input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="input !w-40"></div>
    <div><label class="label">To</label><input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="input !w-40"></div>
    {{ $slot }}
    <div class="min-w-[12rem] flex-1"><label class="label">Search</label><input name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" class="input"></div>
    <button class="btn-primary !rounded-lg">Apply</button>
    <a href="{{ request()->url() }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
    <a href="{{ request()->fullUrlWithQuery(['export'=>'csv']) }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Export CSV</a>
    <a href="{{ request()->fullUrlWithQuery(['export'=>'pdf']) }}" target="_blank" class="rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Download PDF</a>
</form>
