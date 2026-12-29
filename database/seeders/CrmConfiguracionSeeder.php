<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CrmConfiguracionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Configuraciones iniciales del CRM
        $configuraciones = [
            [
                'clave' => 'sla_dias_habiles_seguimiento',
                'valor' => '3',
                'descripcion' => 'Días hábiles por defecto para realizar seguimiento a una cotización en espera',
            ],
            [
                'clave' => 'monto_minimo_sla_seguimiento',
                'valor' => '100.00',
                'descripcion' => 'Monto mínimo en USD sin IVA para generar automáticamente tarea de seguimiento',
            ],
            [
                'clave' => 'hora_alerta_vendedor',
                'valor' => '07:00',
                'descripcion' => 'Hora matutina para enviar correo con cotizaciones vencidas y por atender hoy',
            ],
            [
                'clave' => 'hora_corte_gerencial',
                'valor' => '18:00',
                'descripcion' => 'Hora vespertina para corte gerencial de contactos, ventas y demanda sin stock',
            ],
            [
                'clave' => 'meta_contactos_diarios_default',
                'valor' => '30',
                'descripcion' => 'Meta diaria predeterminada de llamadas y contactos por vendedor',
            ],
        ];

        foreach ($configuraciones as $conf) {
            DB::table('crm_configuracion')->updateOrInsert(
                ['clave' => $conf['clave']],
                [
                    'valor' => $conf['valor'],
                    'descripcion' => $conf['descripcion'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 2. Asuetos oficiales base de El Salvador (2026 y 2027)
        $asuetos = [
            // 2026
            ['fecha' => '2026-01-01', 'descripcion' => 'Año Nuevo'],
            ['fecha' => '2026-04-02', 'descripcion' => 'Jueves Santo'],
            ['fecha' => '2026-04-03', 'descripcion' => 'Viernes Santo'],
            ['fecha' => '2026-04-04', 'descripcion' => 'Sábado de Gloria'],
            ['fecha' => '2026-05-01', 'descripcion' => 'Día Internacional del Trabajo'],
            ['fecha' => '2026-05-10', 'descripcion' => 'Día de las Madres'],
            ['fecha' => '2026-06-17', 'descripcion' => 'Día del Padre'],
            ['fecha' => '2026-08-03', 'descripcion' => 'Fiestas Agostinas'],
            ['fecha' => '2026-08-04', 'descripcion' => 'Fiestas Agostinas'],
            ['fecha' => '2026-08-05', 'descripcion' => 'Fiestas Agostinas'],
            ['fecha' => '2026-08-06', 'descripcion' => 'Fiesta Patronal del Divino Salvador del Mundo'],
            ['fecha' => '2026-09-15', 'descripcion' => 'Día de la Independencia'],
            ['fecha' => '2026-11-02', 'descripcion' => 'Día de los Fieles Difuntos'],
            ['fecha' => '2026-12-25', 'descripcion' => 'Navidad'],
            // 2027
            ['fecha' => '2027-01-01', 'descripcion' => 'Año Nuevo'],
            ['fecha' => '2027-03-25', 'descripcion' => 'Jueves Santo'],
            ['fecha' => '2027-03-26', 'descripcion' => 'Viernes Santo'],
            ['fecha' => '2027-03-27', 'descripcion' => 'Sábado de Gloria'],
            ['fecha' => '2027-05-01', 'descripcion' => 'Día Internacional del Trabajo'],
            ['fecha' => '2027-05-10', 'descripcion' => 'Día de las Madres'],
            ['fecha' => '2027-06-17', 'descripcion' => 'Día del Padre'],
            ['fecha' => '2027-08-03', 'descripcion' => 'Fiestas Agostinas'],
            ['fecha' => '2027-08-04', 'descripcion' => 'Fiestas Agostinas'],
            ['fecha' => '2027-08-05', 'descripcion' => 'Fiestas Agostinas'],
            ['fecha' => '2027-08-06', 'descripcion' => 'Fiesta Patronal del Divino Salvador del Mundo'],
            ['fecha' => '2027-09-15', 'descripcion' => 'Día de la Independencia'],
            ['fecha' => '2027-11-02', 'descripcion' => 'Día de los Fieles Difuntos'],
            ['fecha' => '2027-12-25', 'descripcion' => 'Navidad'],
        ];

        foreach ($asuetos as $asueto) {
            DB::table('crm_asuetos')->updateOrInsert(
                ['fecha' => $asueto['fecha']],
                [
                    'descripcion' => $asueto['descripcion'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
