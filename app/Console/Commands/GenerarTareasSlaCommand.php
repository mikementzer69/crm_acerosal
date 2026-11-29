<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Erp\OrdenDespacho;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Crm\CrmConfiguracion;
use App\Services\SlaCalculatorService;

class GenerarTareasSlaCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'crm:generar-tareas-sla';

    /**
     * The console command description.
     */
    protected $description = 'Detecta cotizaciones OD en espera sin tarea y crea el seguimiento automático en días hábiles (SLA)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $diasHabiles = (int) CrmConfiguracion::get('sla_dias_habiles_seguimiento', 3);
        $montoMinimo = (float) CrmConfiguracion::get('monto_minimo_sla_seguimiento', 100.00);

        $this->info("Buscando cotizaciones en espera con monto >= \${$montoMinimo}...");

        $cotizaciones = OrdenDespacho::whereIn('estado', ['COTIZACION', 'ESPERA', 'BORRADOR'])
            ->where(function ($q) {
                $q->whereDoesntHave('seguimientoCrm')
                  ->orWhereHas('seguimientoCrm', function ($qs) {
                      $qs->where('estado_crm', 'EN_ESPERA');
                  });
            })
            ->with(['detalles', 'tareas'])
            ->get();

        $tareasCreadas = 0;

        foreach ($cotizaciones as $cot) {
            $total = $cot->total_sin_iva;

            // Si el monto total supera el mínimo configurable
            if ($total >= $montoMinimo) {
                $tieneTareaAbierta = $cot->tareas->where('estado', 'PENDIENTE')->count() > 0;

                if (!$tieneTareaAbierta) {
                    $fechaSla = SlaCalculatorService::calcularFechaSla(now(), $diasHabiles);

                    CrmTareaSeguimiento::create([
                        'id_orden_despacho' => $cot->id_orden_despacho,
                        'id_cliente' => $cot->id_cliente,
                        'id_usuario_asignado' => $cot->id_usuario ?: 1,
                        'id_usuario_delegado' => $cot->id_usuario ?: 1,
                        'fecha_programada' => $fechaSla->toDateString(),
                        'medio_contacto' => 'LLAMADA',
                        'estado' => 'PENDIENTE',
                        'notas' => "Seguimiento automático SLA generado para cotización {$cot->numero_orden} (Monto: \${$total}). Contactar en {$diasHabiles} días hábiles.",
                    ]);

                    $tareasCreadas++;
                    $this->line("-> Tarea creada para cotización {$cot->numero_orden} (Fecha programada: {$fechaSla->toDateString()})");
                }
            }
        }

        $this->info("Proceso completado. Se crearon {$tareasCreadas} nuevas tareas de seguimiento.");

        return Command::SUCCESS;
    }
}
