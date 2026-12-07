@props(['status'])
@php
$map = ['completed'=>'emerald','approved'=>'emerald','active'=>'emerald','answered'=>'emerald','credit'=>'emerald','sent'=>'emerald',
 'pending'=>'amber','payment_processing'=>'amber','requested'=>'amber','open'=>'sky','processing'=>'sky','in_progress'=>'sky','uploaded'=>'sky',
 'awaiting_documents'=>'orange','cancelled'=>'slate','closed'=>'slate','refunded'=>'violet','rejected'=>'rose','failed'=>'rose','suspended'=>'rose','debit'=>'rose'];
$c = $map[$status] ?? 'slate';
$cls = ['emerald'=>'bg-emerald-50 text-emerald-700 ring-emerald-600/20','amber'=>'bg-amber-50 text-amber-700 ring-amber-600/20','sky'=>'bg-sky-50 text-sky-700 ring-sky-600/20','orange'=>'bg-orange-50 text-orange-700 ring-orange-600/20','slate'=>'bg-slate-100 text-slate-600 ring-slate-500/20','violet'=>'bg-violet-50 text-violet-700 ring-violet-600/20','rose'=>'bg-rose-50 text-rose-700 ring-rose-600/20'][$c];
@endphp
<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $cls }}"><span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>{{ ucwords(str_replace('_',' ',$status)) }}</span>
