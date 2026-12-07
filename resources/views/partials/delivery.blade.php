{{-- Renders delivery content: eSIM (QR code + manual activation details), IP/proxy credentials, or plain text.
     Needs $content (string). Optional $title. --}}
@php
    $blocks = collect(preg_split('/\R{2,}/', trim((string) $content)))->map(function ($b) {
        $b = trim($b);
        return trim(preg_replace('/^#\d+\s*\R/', '', $b)); // drop the "#1" header used for multi-quantity orders
    })->filter()->values();

    $parsed = $blocks->map(function ($b) {
        $one = preg_replace('/\s+/', ' ', $b);
        // 1) full LPA string  LPA:1$smdp.example.com$ACTIVATIONCODE
        if (preg_match('/LPA:1\$([^\$\s]+)\$([^\$\s]*)/i', $b, $m)) {
            return ['type' => 'esim', 'addr' => $m[1], 'code' => $m[2], 'raw' => $b];
        }
        // 2) "smdp.address | activation code | optional extra"
        $parts = array_map('trim', explode('|', $b));
        if (count($parts) >= 2 && preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z]{2,}$/i', $parts[0]) && ! preg_match('/^\d{1,3}(\.\d{1,3}){3}$/', $parts[0]) && ! preg_match('/\s/', $parts[1]) && ! ctype_digit($parts[1])) {
            return ['type' => 'esim', 'addr' => $parts[0], 'code' => $parts[1], 'extra' => $parts[2] ?? null, 'raw' => $b];
        }
        // 3) labelled lines  "SM-DP+ Address: x" / "Activation Code: y"
        if (preg_match('/sm-?dp\+?[^:\n]*:\s*(\S+)/i', $b, $a) && preg_match('/activation[^:\n]*:\s*(\S+)/i', $b, $c)) {
            return ['type' => 'esim', 'addr' => $a[1], 'code' => $c[1], 'raw' => $b];
        }
        // 4) IP / proxy  "host | port | user | pass"
        if (count($parts) >= 2 && preg_match('/^([a-z0-9.\-]+|\d{1,3}(\.\d{1,3}){3})$/i', $parts[0]) && ctype_digit($parts[1])) {
            return ['type' => 'ip', 'fields' => array_combine(['Host / IP', 'Port', 'Username', 'Password'], array_pad(array_slice($parts, 0, 4), 4, null)), 'extra' => array_slice($parts, 4), 'raw' => $b];
        }
        if (preg_match('/^(\d{1,3}(?:\.\d{1,3}){3}):(\d{2,5})(?::([^:\s]+):(\S+))?$/', $b, $m)) {
            return ['type' => 'ip', 'fields' => ['Host / IP' => $m[1], 'Port' => $m[2], 'Username' => $m[3] ?? null, 'Password' => $m[4] ?? null], 'extra' => [], 'raw' => $b];
        }

        return ['type' => 'text', 'raw' => $b];
    });
@endphp
@once
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
window.copyText = function (t, el) {
    const done = () => { if (!el) return; const o = el.textContent; el.textContent = 'Copied ✓'; setTimeout(() => el.textContent = o, 1400); };
    if (navigator.clipboard && window.isSecureContext !== false) { navigator.clipboard.writeText(t).then(done, done); }
    else { const a = document.createElement('textarea'); a.value = t; document.body.appendChild(a); a.select(); try { document.execCommand('copy'); } catch (e) {} a.remove(); done(); }
};
</script>
@endonce
<div class="space-y-4">
@foreach($parsed as $i => $b)
    @if($b['type'] === 'esim')
        @php $lpa = 'LPA:1$'.$b['addr'].'$'.$b['code']; @endphp
        <div class="rounded-2xl border border-slate-200 overflow-hidden" x-data="{ made:false }" x-init="$nextTick(() => { const mk = () => { if (!window.QRCode) { return setTimeout(mk, 200); } $refs.qr.innerHTML=''; new QRCode($refs.qr, { text: @js($lpa), width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M }); made = true; }; mk(); })">
            <div class="px-4 py-2.5 bg-gradient-to-r from-brand-700 to-violet-600 text-white text-sm font-bold flex items-center gap-2">📶 USA eSIM @if($parsed->count() > 1)<span class="rounded-full bg-white/20 px-2 text-xs">#{{ $i + 1 }}</span>@endif</div>
            <div class="grid gap-5 p-5 sm:grid-cols-[auto_1fr] items-start">
                <div class="mx-auto sm:mx-0 text-center">
                    <div class="rounded-2xl border border-slate-200 bg-white p-3 inline-block"><div x-ref="qr" class="h-[220px] w-[220px] grid place-items-center text-xs text-slate-400">Loading QR…</div></div>
                    <p class="mt-2 text-xs text-slate-500">Scan with your phone: Settings → Cellular → Add eSIM</p>
                    <button type="button" x-show="made" x-cloak @click="const c=$refs.qr.querySelector('canvas'); if(c){ const a=document.createElement('a'); a.href=c.toDataURL('image/png'); a.download='esim-qr.png'; a.click(); }" class="mt-2 text-xs font-semibold text-brand-700 hover:underline">⬇ Download QR</button>
                </div>
                <div class="space-y-3 min-w-0">
                    <p class="text-sm font-bold text-slate-900">Manual activation <span class="font-normal text-slate-500">(if you cannot scan)</span></p>
                    <div class="rounded-xl bg-slate-50 p-3"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">SM-DP+ address</p><div class="mt-1 flex items-center justify-between gap-3"><code class="break-all text-sm font-semibold text-slate-900">{{ $b['addr'] }}</code><button type="button" onclick="copyText(@js($b['addr']), this)" class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold hover:bg-slate-100">Copy</button></div></div>
                    <div class="rounded-xl bg-slate-50 p-3"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Activation code</p><div class="mt-1 flex items-center justify-between gap-3"><code class="break-all text-sm font-semibold text-slate-900">{{ $b['code'] ?: '—' }}</code>@if($b['code'])<button type="button" onclick="copyText(@js($b['code']), this)" class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold hover:bg-slate-100">Copy</button>@endif</div></div>
                    <div class="rounded-xl bg-slate-50 p-3"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Full activation string</p><div class="mt-1 flex items-center justify-between gap-3"><code class="break-all text-xs text-slate-700">{{ $lpa }}</code><button type="button" onclick="copyText(@js($lpa), this)" class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold hover:bg-slate-100">Copy</button></div></div>
                    @if(! empty($b['extra']))<p class="text-xs text-slate-500">{{ $b['extra'] }}</p>@endif
                    <p class="text-xs text-slate-500">iPhone: Settings → Cellular → Add eSIM → Use QR Code / Enter Details Manually. Android: Settings → Network → SIMs → Add eSIM. Keep this page safe: a QR code works for one install only.</p>
                </div>
            </div>
        </div>
    @elseif($b['type'] === 'ip')
        <div class="rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-900 text-white text-sm font-bold flex items-center justify-between gap-3"><span>🌐 IP / Proxy @if($parsed->count() > 1)<span class="ml-1 rounded-full bg-white/20 px-2 text-xs">#{{ $i + 1 }}</span>@endif</span><button type="button" onclick="copyText(@js($b['raw']), this)" class="rounded-lg bg-white/15 px-2.5 py-1 text-xs font-semibold hover:bg-white/25">Copy all</button></div>
            <div class="grid gap-3 p-4 sm:grid-cols-2">
                @foreach($b['fields'] as $label => $val)
                    @continue($val === null || $val === '')
                    <div class="rounded-xl bg-slate-50 p-3"><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $label }}</p><div class="mt-1 flex items-center justify-between gap-3"><code class="break-all text-sm font-semibold text-slate-900">{{ $val }}</code><button type="button" onclick="copyText(@js($val), this)" class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold hover:bg-slate-100">Copy</button></div></div>
                @endforeach
            </div>
            @if(! empty($b['extra']))<p class="px-4 pb-4 text-xs text-slate-500">{{ implode(' · ', $b['extra']) }}</p>@endif
        </div>
    @else
        <div class="rounded-xl bg-slate-50 p-4"><div class="flex justify-between gap-3"><pre class="min-w-0 flex-1 whitespace-pre-wrap break-words font-sans text-sm text-slate-800">{{ $b['raw'] }}</pre><button type="button" onclick="copyText(@js($b['raw']), this)" class="h-fit shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold hover:bg-slate-100">Copy</button></div></div>
    @endif
@endforeach
</div>
