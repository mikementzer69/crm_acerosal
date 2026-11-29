<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Erp\UsuarioErp;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Crm\CrmCotizacionSeguimiento;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AlertaVendedorMananaCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'crm:alerta-manana';

    /**
     * The console command description.
     */
    protected $description = '7:00 AM - Genera la alerta matutina a cada vendedor con cotizaciones vencidas, por atender hoy y clientes a recontactar';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $hoy = Carbon::today()->toDateString();
        $this->info("=================================================");
        $this->info("  CRM ACEROS - ALERTA MATUTINA DE VENTAS (7:00 AM)");
        $this->info("  Fecha de Operación: {$hoy}");
        $this->info("=================================================");

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();

        foreach ($vendedores as $vendedor) {
            // 1. Tareas vencidas (fuera de SLA)
            $vencidas = CrmTareaSeguimiento::where('id_usuario_asignado', $vendedor->id_usuario)
                ->where('estado', 'PENDIENTE')
                ->whereDate('fecha_programada', '<', $hoy)
                ->with(['ordenDespacho', 'cliente', 'prospecto'])
                ->get();

            // 2. Tareas programadas para hoy
            $hoyTareas = CrmTareaSeguimiento::where('id_usuario_asignado', $vendedor->id_usuario)
                ->where('estado', 'PENDIENTE')
                ->whereDate('fecha_programada', '=', $hoy)
                ->with(['ordenDespacho', 'cliente', 'prospecto'])
                ->get();

            // 3. Clientes o cotizaciones perdidas marcadas para recontactar hoy
            $recontactos = CrmCotizacionSeguimiento::where('estado_crm', 'PERDIDA')
                ->where('permite_recontacto', true)
                ->whereDate('fecha_recontacto', '=', $hoy)
                ->whereHas('ordenDespacho', function ($q) use ($vendedor) {
                    $q->where('id_usuario', $vendedor->id_usuario);
                })
                ->with(['ordenDespacho.cliente'])
                ->get();

            $totalGestiones = $vencidas->count() + $hoyTareas->count() + $recontactos->count();

            $nombre = $vendedor->nombre_completo ?: $vendedor->username;
            $this->line("\n[Vendedor: {$nombre}] - {$totalGestiones} gestiones programadas");

            if ($vencidas->count() > 0) {
                $this->warn("  * VENCIDAS (URGENTE): {$vencidas->count()} cotización(es) fuera de SLA");
                foreach ($vencidas as $t) {
                    $ref = $t->ordenDespacho?->numero_orden ?: ($t->cliente?->nombre ?: ($t->prospecto?->nombre ?: 'Contacto'));
                    $this->line("    - {$ref} (Fecha programada: {$t->fecha_programada})");
                }
            }

            if ($hoyTareas->count() > 0) {
                $this->info("  * PARA CONTACTAR HOY: {$hoyTareas->count()} gestión(es)");
                foreach ($hoyTareas as $t) {
                    $ref = $t->ordenDespacho?->numero_orden ?: ($t->cliente?->nombre ?: ($t->prospecto?->nombre ?: 'Contacto'));
                    $this->line("    - {$ref} [{$t->medio_contacto}]: {$t->notas}");
                }
            }

            if ($recontactos->count() > 0) {
                $this->comment("  * RECONTACTO DE VENTAS PERDIDAS: {$recontactos->count()} cliente(s)");
                foreach ($recontactos as $r) {
                    $this->line("    - Cotización {$r->ordenDespacho?->numero_orden} ({$r->ordenDespacho?->cliente?->nombre})");
                }
            }

            if ($totalGestiones === 0) {
                $this->line("  (Al día: sin tareas pendientes ni cotizaciones vencidas)");
            }

            // Registrar en log para auditoría
            Log::info("Alerta 7:00 AM generada para {$nombre}: Vencidas: {$vencidas->count()}, Hoy: {$hoyTareas->count()}, Recontactos: {$recontactos->count()}");
        }

        $this->info("\nAlertas matutinas procesadas exitosamente.");
        return Command::SUCCESS;
    }
}
