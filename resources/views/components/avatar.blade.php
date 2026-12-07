@props(['name' => '?', 'size' => 'h-9 w-9 text-xs'])
@php
$pal = [['#fdeee3','#d9480f'],['#e0f2fe','#0369a1'],['#dcfce7','#15803d'],['#ede9fe','#6d28d9'],['#fce7f3','#be185d'],['#fef3c7','#b45309'],['#e2e8f0','#334155']];
$c = $pal[crc32((string) $name) % count($pal)];
@endphp
<span class="grid {{ $size }} shrink-0 place-items-center rounded-full font-bold" style="background:{{ $c[0] }};color:{{ $c[1] }}">{{ strtoupper(mb_substr((string) $name, 0, 1)) }}</span>
