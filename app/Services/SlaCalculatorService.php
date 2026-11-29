<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\Crm\CrmAsueto;
use App\Models\Crm\CrmConfiguracion;

class SlaCalculatorService
{
    /**
     * Calcula la fecha programada sumando N días hábiles,
     * excluyendo fines de semana (sábado y domingo) y asuetos oficiales salvadoreños.
     *
     * @param Carbon|string|null $fechaInicio
     * @param int|null $diasHabiles
     * @return Carbon
     */
    public static function calcularFechaSla($fechaInicio = null, ?int $diasHabiles = null): Carbon
    {
        $fecha = $fechaInicio ? Carbon::parse($fechaInicio) : Carbon::now();

        if ($diasHabiles === null) {
            $diasHabiles = (int) CrmConfiguracion::get('sla_dias_habiles_seguimiento', 3);
        }

        $diasSumados = 0;

        while ($diasSumados < $diasHabiles) {
            $fecha->addDay();

            // Omitir fines de semana
            if ($fecha->isWeekend()) {
                continue;
            }

            // Omitir asuetos registrados en la base de datos
            $esAsueto = CrmAsueto::whereDate('fecha', $fecha->toDateString())->exists();
            if ($esAsueto) {
                continue;
            }

            $diasSumados++;
        }

        return $fecha;
    }

    /**
     * Determina si una tarea fue atendida a tiempo comparando
     * la fecha en que se ejecutó contra la fecha programada.
     */
    public static function esAtendidoATiempo($fechaProgramada, $fechaEjecucion = null): bool
    {
        $programada = Carbon::parse($fechaProgramada)->endOfDay();
        $ejecutada = $fechaEjecucion ? Carbon::parse($fechaEjecucion) : Carbon::now();

        return $ejecutada->lessThanOrEqualTo($programada);
    }
}
