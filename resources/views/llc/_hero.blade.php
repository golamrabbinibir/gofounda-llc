{{-- Page hero. Vars: $eyebrow, $title, $sub (optional) --}}
<section class="relative overflow-hidden text-white" style="background:radial-gradient(40rem 20rem at 90% 0%,rgba(255,196,206,.35),transparent 66%),radial-gradient(34rem 18rem at 5% 80%,rgba(196,128,255,.28),transparent 66%),linear-gradient(90deg,#6d2689 0%,#9b3dbd 50%,#e63e66 100%)">
    <div class="relative max-w-4xl mx-auto px-4 sm:px-6 py-12 sm:py-16 text-center">
        @isset($eyebrow)<span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1 text-xs font-medium backdrop-blur">{{ $eyebrow }}</span>@endisset
        <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight">{{ $title }}</h1>
        @isset($sub)<p class="mt-3 text-base sm:text-lg text-white/85 max-w-2xl mx-auto">{{ $sub }}</p>@endisset
    </div>
</section>
