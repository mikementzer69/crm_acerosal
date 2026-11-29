<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\SlaCalculatorService;

class Modulo2SampleSeeder extends Seeder
{
    public function run(): void
    {
        $julioId = DB::table('usuarios')->where('username', 'JALFARO')->value('id_usuario') ?? 1;
        $karinaId = DB::table('usuarios')->where('username', 'KMARTINEZ')->value('id_usuario') ?? 1;
        $clienteId = DB::table('clientes')->value('id_cliente') ?? 1;

        // 1. Asegurar cotización OD-000063 existente en seguimiento CRM
        $od63 = DB::table('ordenes_despacho')->where('id_orden_despacho', 63)->first();
        if ($od63) {
            DB::table('crm_cotizacion_seguimiento')->updateOrInsert(
                ['id_orden_despacho' => 63],
                [
                    'estado_crm' => 'EN_ESPERA',
                    'motivo_perdida' => null,
                    'detalle_motivo_perdida' => null,
                    'permite_recontacto' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            // Tarea de seguimiento para OD-000063
            $fechaSla = SlaCalculatorService::calcularFechaSla(now(), 3);
            DB::table('crm_tareas_seguimiento')->updateOrInsert(
                ['id_orden_despacho' => 63],
                [
                    'id_cliente' => $od63->id_cliente,
                    'id_usuario_asignado' => $od63->id_usuario ?: $julioId,
                    'id_usuario_delegado' => $karinaId,
                    'fecha_programada' => $fechaSla->toDateString(),
                    'medio_contacto' => 'LLAMADA',
                    'estado' => 'PENDIENTE',
                    'notas' => 'Llamar al cliente para verificar si ya autorizó la orden de despacho.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 2. Cotización OD-000066 (Nueva en espera para Julio Alfaro)
        $existeOd66 = DB::table('ordenes_despacho')->where('numero_orden', 'OD-000066')->first();
        $idOd66 = $existeOd66?->id_orden_despacho;
        if (!$idOd66) {
            $idOd66 = DB::table('ordenes_despacho')->insertGetId([
                'numero_orden' => 'OD-000066',
                'fecha' => now()->toDateString(),
                'id_cliente' => $clienteId,
                'id_usuario' => $julioId,
                'id_empresa' => 1,
                'estado' => 'COTIZACION',
                'observaciones' => 'Cotización de flechas de maquinaria pesada.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('ordenes_despacho_detalle')->insert([
                'id_orden_despacho' => $idOd66,
                'id_familia' => 8,
                'id_producto' => 6,
                'id_lote' => 118,
                'id_pieza' => 50,
                'cantidad_metros' => 5.0000,
                'cantidad_libras' => 50.00,
                'precio_venta_sin_iva' => 7.50,
                'id_empresa' => 1,
                'medida_solicitada' => '5 metros cortados a 1.25m c/u',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('crm_cotizacion_seguimiento')->insert([
                'id_orden_despacho' => $idOd66,
                'estado_crm' => 'EN_ESPERA',
                'permite_recontacto' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Tarea programada para hoy
            DB::table('crm_tareas_seguimiento')->insert([
                'id_orden_despacho' => $idOd66,
                'id_cliente' => $clienteId,
                'id_usuario_asignado' => $julioId,
                'id_usuario_delegado' => $julioId,
                'fecha_programada' => now()->toDateString(),
                'medio_contacto' => 'WHATSAPP',
                'estado' => 'PENDIENTE',
                'notas' => 'Contactar hoy por WhatsApp para confirmar si el corte a 1.25m le funciona.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Cotización OD-000067 (Cotización Perdida por Precio/Competencia)
        $existeOd67 = DB::table('ordenes_despacho')->where('numero_orden', 'OD-000067')->first();
        $idOd67 = $existeOd67?->id_orden_despacho;
        if (!$idOd67) {
            $idOd67 = DB::table('ordenes_despacho')->insertGetId([
                'numero_orden' => 'OD-000067',
                'fecha' => now()->subDays(5)->toDateString(),
                'id_cliente' => $clienteId,
                'id_usuario' => $karinaId,
                'id_empresa' => 1,
                'estado' => 'COTIZACION',
                'observaciones' => 'Cotización de pernos y barras.',
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDays(5),
            ]);

            DB::table('ordenes_despacho_detalle')->insert([
                'id_orden_despacho' => $idOd67,
                'id_familia' => 8,
                'id_producto' => 2,
                'id_lote' => 118,
                'id_pieza' => 50,
                'cantidad_metros' => 3.0000,
                'cantidad_libras' => 120.00,
                'precio_venta_sin_iva' => 6.25,
                'id_empresa' => 1,
                'medida_solicitada' => 'Lámina lisa 1/8 cortada a medida',
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDays(5),
            ]);

            DB::table('crm_cotizacion_seguimiento')->insert([
                'id_orden_despacho' => $idOd67,
                'estado_crm' => 'PERDIDA',
                'motivo_perdida' => 'PRECIO',
                'detalle_motivo_perdida' => 'El cliente indicó que la competencia le ofreció un 8% menos por libra y entrega el mismo día.',
                'competidor_nombre' => 'Distribuidora Metálica Centro',
                'permite_recontacto' => true,
                'fecha_recontacto' => now()->addDays(15)->toDateString(),
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDays(1),
            ]);

            // Tarea que fue completada y cerrada como PERDIDA
            DB::table('crm_tareas_seguimiento')->insert([
                'id_orden_despacho' => $idOd67,
                'id_cliente' => $clienteId,
                'id_usuario_asignado' => $karinaId,
                'id_usuario_delegado' => $karinaId,
                'fecha_programada' => now()->subDays(2)->toDateString(),
                'fecha_ejecutada' => now()->subDays(1),
                'medio_contacto' => 'LLAMADA',
                'resultado' => 'PERDIDA',
                'atendido_a_tiempo' => false, // Atendido con 1 día de desfase
                'estado' => 'COMPLETADA',
                'notas' => 'Cliente informó que compró en la competencia.',
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDays(1),
            ]);
        }

        // 4. Demanda Insatisfecha (Ventas perdidas por falta de stock para compras)
        $demandas = [
            [
                'id_orden_despacho' => $idOd66,
                'id_prospecto' => null,
                'id_cliente' => $clienteId,
                'id_usuario' => $julioId,
                'id_producto' => null,
                'descripcion_material' => 'Acero Especial Bohler K-110 Redondo',
                'medida_solicitada' => '2 pulgadas diámetro x 1.5 metros',
                'cantidad_solicitada' => 1.5000,
                'unidad_medida' => 'metros',
                'motivo' => 'SIN_EXISTENCIA',
                'estado_abastecimiento' => 'PENDIENTE_COMPRAS',
                'fecha_registro' => now()->subDays(2),
                'notas' => 'Cliente taller mecánico de precisión necesita K-110 urgente para matrices de troquelado.',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ],
            [
                'id_orden_despacho' => null,
                'id_prospecto' => 1,
                'id_cliente' => null,
                'id_usuario' => $karinaId,
                'id_producto' => null,
                'descripcion_material' => 'Barra Bonificada SAE 4140 Redonda',
                'medida_solicitada' => '3 pulgadas diámetro x 2 metros',
                'cantidad_solicitada' => 2.0000,
                'unidad_medida' => 'metros',
                'motivo' => 'MEDIDA_NO_DISPONIBLE',
                'estado_abastecimiento' => 'SOLICITADO_A_PROVEEDOR',
                'fecha_registro' => now()->subDays(4),
                'notas' => 'Solo teníamos en 2.5 pulg en bodega. Compras colocó solicitud con proveedor de Guatemala.',
                'created_at' => now()->subDays(4),
                'updated_at' => now()->subDays(1),
            ],
            [
                'id_orden_despacho' => null,
                'id_prospecto' => 2,
                'id_cliente' => null,
                'id_usuario' => $julioId,
                'id_producto' => null,
                'descripcion_material' => 'Plancha Antidesgaste AR400 / Hardox',
                'medida_solicitada' => 'Espesor 1/2 pulgada (Plancha 4 x 8 pies)',
                'cantidad_solicitada' => 1.0000,
                'unidad_medida' => 'piezas',
                'motivo' => 'SIN_EXISTENCIA',
                'estado_abastecimiento' => 'PENDIENTE_COMPRAS',
                'fecha_registro' => now()->subHours(5),
                'notas' => 'Para tolva de trituradora de piedra en San Miguel.',
                'created_at' => now()->subHours(5),
                'updated_at' => now()->subHours(5),
            ],
        ];

        foreach ($demandas as $dem) {
            $existeDem = DB::table('crm_demanda_insatisfecha')
                ->where('descripcion_material', $dem['descripcion_material'])
                ->where('medida_solicitada', $dem['medida_solicitada'])
                ->exists();
            if (!$existeDem) {
                DB::table('crm_demanda_insatisfecha')->insert($dem);
            }
        }
    }
}
