@extends('layouts.portal')
@section('title', 'Bandeja UPS')
@section('heading', 'Bandeja de expedientes UPS')
@section('subtitle', 'Control de admisión y avance de expedientes por sus fases institucionales.')
@section('content')
<section class="card"><div class="card-body">
    <form class="filters" method="GET" action="{{ route('ups.bandeja.index') }}">
        <div class="field"><label for="search">Buscar expediente</label><input id="search" name="search" value="{{ $filtros['search'] ?? '' }}" maxlength="100" placeholder="Proyecto, carnet o estudiante"></div>
        <div class="field"><label for="fase">Fase actual</label><select id="fase" name="fase" onchange="this.form.requestSubmit()"><option value="">Todas las fases</option>@foreach(['inscripcion'=>'Inscripción','anteproyecto'=>'Anteproyecto','avance_50'=>'Avance 50%','memoria_final'=>'Memoria final','finalizacion'=>'Finalización'] as $valor=>$etiqueta)<option value="{{ $valor }}" @selected(($filtros['fase'] ?? '') === $valor)>{{ $etiqueta }}</option>@endforeach</select></div>
        <div class="field"><label for="estado">Estado del expediente</label><select id="estado" name="estado" onchange="this.form.requestSubmit()"><option value="">Todos</option><option value="en_tramite" @selected(($filtros['estado'] ?? '') === 'en_tramite')>En trámite</option><option value="finalizado" @selected(($filtros['estado'] ?? '') === 'finalizado')>Finalizado</option><option value="cancelado" @selected(($filtros['estado'] ?? '') === 'cancelado')>Cancelado</option></select></div>
    </form>
</div></section>
<section class="card"><div class="card-head"><h2>Expedientes</h2><span class="badge">{{ $expedientes->total() }} registros</span></div><div class="table-wrap"><table class="table"><thead><tr><th>Proyecto</th><th>Participantes</th><th>Área</th><th>Fase actual</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
@forelse($expedientes as $proyecto)
    @php($fases=['inscripcion'=>'Inscripción','anteproyecto'=>'Anteproyecto','avance_50'=>'Avance 50%','memoria_final'=>'Memoria final','finalizacion'=>'Finalización'])
    <tr><td><strong>{{ $proyecto->titulo }}</strong><br><small class="muted">Expediente #{{ $proyecto->id_proyecto }}</small></td><td>{{ $proyecto->estudiantes->map(fn($estudiante) => $estudiante->due)->join(', ') ?: '—' }}</td><td>{{ $proyecto->areaConocimiento?->nombre ?? '—' }}</td><td><span class="badge badge-info">{{ $fases[$proyecto->fase_actual] ?? $proyecto->fase_actual }}</span>@if($proyecto->fase_actual === 'anteproyecto')<br><small class="muted">Revisión: {{ ['pendiente'=>'Pendiente','aprobado'=>'Aprobado','rechazado'=>'Rechazado'][$proyecto->estado_anteproyecto] ?? 'Pendiente' }}</small>@endif</td><td><span class="badge {{ $proyecto->estado_expediente === 'finalizado' ? 'badge-success' : ($proyecto->estado_expediente === 'cancelado' ? 'badge-danger' : 'badge-warning') }}">{{ ['en_tramite'=>'En trámite','finalizado'=>'Finalizado','cancelado'=>'Cancelado'][$proyecto->estado_expediente] ?? $proyecto->estado_expediente }}</span></td><td><div class="actions"><a href="{{ route('ups.proyectos.show', $proyecto->id_proyecto) }}">Ver proyecto</a><a href="{{ route('ups.proyectos.show', ['id' => $proyecto->id_proyecto, 'modal' => 'historial']) }}">Historial</a>
        @if($proyecto->estado_expediente === 'en_tramite' && $proyecto->fase_actual !== 'finalizacion')
            @if($proyecto->fase_actual === 'anteproyecto' && $proyecto->estado_anteproyecto !== 'aprobado')
                <span class="badge {{ $proyecto->estado_anteproyecto === 'rechazado' ? 'badge-danger' : 'badge-warning' }}">{{ $proyecto->estado_anteproyecto === 'rechazado' ? 'Revisión rechazada' : 'Pendiente de revisión' }}</span>
            @elseif($proyecto->fase_actual === 'anteproyecto' && ! $proyecto->documentos->contains(fn ($documento) => $documento->fase === 'avance_50' && $documento->mime_type === 'application/pdf' && $documento->tamano_bytes > 0))
                <span class="badge badge-warning">Falta PDF de Avance 50%</span>
            @else
                <details><summary class="btn btn-small">Admitir fase</summary><form method="POST" action="{{ route('ups.proyectos.admitirFase', $proyecto->id_proyecto) }}" class="card-body" style="position:absolute;z-index:2;width:min(320px,80vw);margin-top:6px;border:1px solid var(--border);border-radius:8px;background:#fff;box-shadow:0 8px 24px #17283a24">@csrf<div class="field"><label for="obs-{{ $proyecto->id_proyecto }}">Observaciones (opcional)</label><textarea id="obs-{{ $proyecto->id_proyecto }}" name="observaciones" maxlength="2000"></textarea></div><button class="btn btn-primary btn-small" type="submit">Confirmar admisión</button></form></details>
            @endif
        @endif
        @if($proyecto->estado_expediente === 'en_tramite' && $proyecto->fase_actual === 'finalizacion' && auth()->user()->hasRole('jefe_ups'))<details><summary class="btn btn-small btn-primary">Finalizar</summary><form method="POST" action="{{ route('ups.proyectos.finalizar', $proyecto->id_proyecto) }}" class="card-body" style="position:absolute;z-index:2;width:min(320px,80vw);margin-top:6px;border:1px solid var(--border);border-radius:8px;background:#fff;box-shadow:0 8px 24px #17283a24">@csrf<div class="field"><label for="fin-{{ $proyecto->id_proyecto }}">Observaciones (opcional)</label><textarea id="fin-{{ $proyecto->id_proyecto }}" name="observaciones" maxlength="2000"></textarea></div><button class="btn btn-primary btn-small" type="submit">Confirmar finalización</button></form></details>@endif
    </div></td></tr>
@empty<tr><td colspan="6" class="empty">No hay expedientes que coincidan con los filtros.</td></tr>@endforelse
</tbody></table></div>@if($expedientes->hasPages())<div class="pagination"><span>Mostrando {{ $expedientes->firstItem() }}–{{ $expedientes->lastItem() }} de {{ $expedientes->total() }}</span>{{ $expedientes->onEachSide(1)->links() }}</div>@endif</section>
<p class="muted" style="font-size:12px">La admisión registra la fase actual y avanza el expediente a la siguiente. La finalización queda reservada a Jefatura y requiere completar las fases, incluida la aprobación de memoria final.</p>
@endsection
