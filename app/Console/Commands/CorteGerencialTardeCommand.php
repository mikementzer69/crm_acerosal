<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Erp\UsuarioErp;
use App\Models\Erp\OrdenDespacho;
use App\Models\Crm\CrmInteraccion;
use App\Models\Crm\CrmDemandaInsatisfecha;
use App\Models\Crm\CrmMetaVendedor;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CorteGerencialTardeCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'crm:corte-gerencial';

    /**
     * The console command description.
     */
    protected $description = '6:00 PM - Genera el corte diario gerencial de contactos, cotizaciones, ventas cerradas y demanda sin stock';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $hoy = Carbon::today()->toDateString();
        $mes = Carbon::now()->month;
        $anio = Carbon::now()->year;

        $this->info("=========================================================");
        $this->info("  CRM ACEROS - CORTE DIARIO GERENCIAL DE VENTAS (6:00 PM)");
        $this->info("  Fecha: {$hoy}");
        $this->info("=========================================================");

        // 1. Actividad de Contactos Diarios por Vendedor vs Meta (30-50 contactos/día)
        $this->line("\n--- 1. CUMPLIMIENTO DE CONTACTOS DIARIOS POR VENDEDOR ---");
        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $totalContactosGlobal = 0;

        foreach ($vendedores as $v) {
            $contactosHoy = CrmInteraccion::where('id_usuario_cartera', $v->id_usuario)
                ->whereDate('fecha_interaccion', $hoy)
                ->count();

            $totalContactosGlobal += $contactosHoy;

            $meta = CrmMetaVendedor::where('id_usuario', $v->id_usuario)
                ->where('mes', $mes)
                ->where('anio', $anio)
                ->value('meta_contactos_diarios') ?? 30;

            $porcentaje = min(100, round(($contactosHoy / $meta) * 100));
            $nombre = str_pad($v->nombre_completo ?: $v->username, 25);
            $semaforo = $contactosHoy >= $meta ? '✅ Cumplida' : '⚠️ Pendiente';

            $this->line("  {$nombre} : {$contactosHoy} / {$meta} contactos ({$porcentaje}%) [{$semaforo}]");
        }
        $this->info("  Total de gestiones comerciales realizadas hoy: {$totalContactosGlobal}");

        // 2. Cotizaciones Emitidas Hoy
        $cotizacionesHoy = OrdenDespacho::whereDate('fecha', $hoy)->with('detalles')->get();
        $montoCotizadoHoy = $cotizacionesHoy->sum('total_sin_iva');

        $this->line("\n--- 2. COTIZACIONES OD EMITIDAS HOY ---");
        $this->info("  Total emitidas: {$cotizacionesHoy->count()} cotización(es) | Monto Total: \${$montoCotizadoHoy}");
        foreach ($cotizacionesHoy as $c) {
            $this->line("  - {$c->numero_orden} ({$c->cliente?->nombre}): \${$c->total_sin_iva} [{$c->estado}]");
        }

        // 3. Ventas Cerradas / Despachos Aprobados Hoy
        $ventasCerradasHoy = OrdenDespacho::where('estado', 'FINALIZADA')
            ->whereDate('updated_at', $hoy)
            ->with('detalles')
            ->get();
        $montoCerradoHoy = $ventasCerradasHoy->sum('total_sin_iva');

        $this->line("\n--- 3. VENTAS CERRADAS / DESPACHOS APROBADOS HOY ---");
        $this->info("  Total cerradas: {$ventasCerradasHoy->count()} venta(s) | Monto Facturado: \${$montoCerradoHoy}");
        foreach ($ventasCerradasHoy as $vc) {
            $this->line("  - {$vc->numero_orden} ({$vc->cliente?->nombre}): \${$vc->total_sin_iva}");
        }

        // 4. Demanda Insatisfecha Reportada Hoy (Falta de Stock para Compras)
        $demandasHoy = CrmDemandaInsatisfecha::whereDate('fecha_registro', $hoy)->get();

        $this->line("\n--- 4. DEMANDA SIN STOCK REPORTADA HOY (PARA COMPRAS) ---");
        if ($demandasHoy->count() > 0) {
            $this->warn("  Se detectaron {$demandasHoy->count()} peticione(s) de materiales sin inventario:");
            foreach ($demandasHoy as $d) {
                $this->line("  - Material: {$d->descripcion_material} | Medida: {$d->medida_solicitada} | Cantidad: {$d->cantidad_solicitada} {$d->unidad_medida}");
            }
        } else {
            $this->line("  No se reportaron pérdidas por falta de stock el día de hoy.");
        }

        $this->info("\nCorte diario gerencial finalizado con éxito.");

        Log::info("Corte 6:00 PM procesado: Contactos: {$totalContactosGlobal}, Cotizaciones: \${$montoCotizadoHoy}, Ventas: \${$montoCerradoHoy}, Demandas: {$demandasHoy->count()}");

        return Command::SUCCESS;
    }
}
