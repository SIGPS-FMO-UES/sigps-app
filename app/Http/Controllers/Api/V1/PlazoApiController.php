<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use Illuminate\Http\JsonResponse;

class PlazoApiController extends Controller
{
    /**
     * Tablero de alertas según fecha final del proyecto o, si falta, el hito de 18 meses.
     */
    public function alertas(): JsonResponse
    {
        $ahora = now();

        $proyectos = Proyecto::query()
            ->with(['estudiantes', 'areaConocimiento'])
            ->where('estado_expediente', 'en_tramite')
            ->whereNotNull('fecha_inicio')
            ->get();

        $alertas = $proyectos->map(function (Proyecto $p) use ($ahora) {
            $mesesTranscurridos = $p->fecha_inicio ? $ahora->diffInMonths($p->fecha_inicio) : 0;
            $fechaHito18Meses = $p->fecha_inicio?->copy()->addMonths(18);
            $diasPara18Meses = $fechaHito18Meses ? (int) $ahora->diffInDays($fechaHito18Meses, false) : 0;
            $fechaVencimiento = $p->fecha_final ?? $fechaHito18Meses;
            $diasParaVencimiento = $fechaVencimiento ? (int) $ahora->diffInDays($fechaVencimiento, false) : 0;

            $nivelAlerta = 'normal';
            if ($diasParaVencimiento <= 0) {
                $nivelAlerta = 'critico'; // Vencido el plazo vigente del proyecto
            } elseif ($diasParaVencimiento <= 60) {
                $nivelAlerta = 'advertencia'; // Próximo a vencer (menos de 2 meses)
            }

            return [
                'id_proyecto' => $p->id_proyecto,
                'titulo' => $p->titulo,
                'fase_actual' => $p->fase_actual,
                'fecha_inicio' => $p->fecha_inicio?->toDateString(),
                'meses_transcurridos' => $mesesTranscurridos,
                'dias_para_18_meses' => $diasPara18Meses,
                'fecha_vencimiento' => $fechaVencimiento?->toDateString(),
                'dias_para_vencimiento' => $diasParaVencimiento,
                'nivel_alerta' => $nivelAlerta,
                'remitido_junta' => $p->fecha_remision_junta !== null,
            ];
        })->filter(fn ($item) => in_array($item['nivel_alerta'], ['critico', 'advertencia']))->values();

        return response()->json([
            'status' => 'success',
            'total_alertas' => $alertas->count(),
            'data' => $alertas,
        ]);
    }
}
