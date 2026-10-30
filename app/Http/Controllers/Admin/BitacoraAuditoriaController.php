<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAccion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BitacoraAuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'usuario' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
        $likeOperator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $eventos = LogAccion::query()->with(['usuarioRel', 'permiso'])
            ->when($filtros['search'] ?? null, fn ($query, $search) => $query->where('accion', $likeOperator, "%{$search}%"))
            ->when($filtros['usuario'] ?? null, fn ($query, $usuario) => $query->whereHas('usuarioRel', fn ($userQuery) => $userQuery->where(fn ($query) => $query
                ->where('nombre_completo', $likeOperator, "%{$usuario}%")
                ->orWhere('nombre_usuario', $likeOperator, "%{$usuario}%"))))
            ->when($filtros['desde'] ?? null, fn ($query, $desde) => $query->whereDate('created_at', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($query, $hasta) => $query->whereDate('created_at', '<=', $hasta))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.auditoria.index', [
            'eventos' => $eventos,
            'filtros' => $filtros,
        ]);
    }
}
