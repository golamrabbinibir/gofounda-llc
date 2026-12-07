@if(config('app.favicon'))<link rel="icon" href="{{ config('app.favicon') }}"><link rel="apple-touch-icon" href="{{ config('app.favicon') }}">@else<link rel="icon" type="image/svg+xml" href="/favicon.svg">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {theme:{extend:{fontFamily:{sans:['Inter','ui-sans-serif','system-ui','sans-serif']},colors:{
 brand:{50:'#fbf5fd',100:'#f4e6fa',200:'#e8cbf3',300:'#d6a2e8',400:'#c176da',500:'#a94bc4',600:'#9b3dbd',700:'#832fa3',800:'#6d2689',900:'#4f1a66'},
 violet:{50:'#fff1f4',100:'#ffe0e7',200:'#ffc2d0',300:'#ff9bb2',400:'#f86f8f',500:'#f0527a',600:'#e63e66',700:'#cc2f57',800:'#a8264a',900:'#8a2040'}
}}}}
</script>
<style>@media(max-width:640px){input,select,textarea{font-size:16px!important}} html{-webkit-text-size-adjust:100%} html,body{overflow-x:clip} body{max-width:100vw} .grid>*{min-width:0}</style>
<style type="text/tailwindcss">
@layer components {
  .btn-primary{@apply inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-brand-600 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand-500/25 transition hover:brightness-110 hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-50}
  .btn-ghost{@apply inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:border-slate-300}
  .btn-danger{@apply inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700}
  .btn-light{@apply inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-brand-700 shadow-sm transition hover:bg-brand-50}
  .btn-outline-light{@apply inline-flex items-center gap-2 rounded-xl border border-white/40 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10}
  .card{@apply rounded-2xl border border-slate-200 bg-white shadow-sm}
  .input{@apply block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none}
  .label{@apply mb-1.5 block text-sm font-medium text-slate-700}
  .th{@apply px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500}
  .td{@apply px-4 py-3 text-sm}
}
[x-cloak]{display:none!important}
</style>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
