{{-- Horario de un grupo en una línea: "Lun 17:00–18:30 · Mié 17:00–18:30 (tarde)".
     Se usa con @include('ocupacion._horario', ['franjas' => $horarios->get($grupo->id, collect())]).
     Mañana o tarde: según la hora de inicio de la primera clase (antes de las 14:00, mañana). --}}
@if($franjas->isEmpty())
    <span class="form-help">Sin horario</span>
@else
    {{ $franjas->map(fn ($f) => mb_substr($f->dia, 0, 3) . ' ' . substr($f->hora_inicio, 0, 5) . '–' . substr($f->hora_fin, 0, 5))->implode(' · ') }}
    <span class="badge badge-muted">{{ substr($franjas->first()->hora_inicio, 0, 5) < '14:00' ? 'mañana' : 'tarde' }}</span>
@endif
