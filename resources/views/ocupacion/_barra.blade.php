{{-- Barra de ocupación: "18 / 20" con una barra que se llena. Se usa con
     @include('ocupacion._barra', ['ocupadas' => 18, 'total' => 20]).
     Verde si hay sitio, naranja si queda poco (90 % o más), rojo si está lleno. --}}
@php
    $porcentaje = $total > 0 ? min(100, round($ocupadas * 100 / $total)) : 0;
    $color = $porcentaje >= 100 ? '#dc2626' : ($porcentaje >= 90 ? '#f59e0b' : '#16a34a');
@endphp
<div style="min-width:110px;">
    <div style="font-size:13px;">{{ $ocupadas }} / {{ $total }}</div>
    <div style="background:var(--border); border-radius:4px; height:7px; margin-top:3px;">
        <div style="width:{{ $porcentaje }}%; background:{{ $color }}; height:7px; border-radius:4px;"></div>
    </div>
</div>
