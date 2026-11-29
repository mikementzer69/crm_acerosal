<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Vendedores del equipo comercial mencionados en la operación
        $usuariosEquipo = [
            [
                'username' => 'JALFARO',
                'password' => Hash::make('123456'),
                'nombre' => 'Julio',
                'apellidos' => 'Alfaro',
                'email' => 'julio.alfaro@aceros.com',
                'celular' => '78901234',
                'id_rol' => 3, // Vendedor
                'inactivo' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'username' => 'KMARTINEZ',
                'password' => Hash::make('123456'),
                'nombre' => 'Karina',
                'apellidos' => 'Martínez',
                'email' => 'karina.martinez@aceros.com',
                'celular' => '78905678',
                'id_rol' => 3, // Vendedor
                'inactivo' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'username' => 'RHERNANDEZ',
                'password' => Hash::make('123456'),
                'nombre' => 'Rosmery',
                'apellidos' => 'Hernández',
                'email' => 'rosmery.hernandez@aceros.com',
                'celular' => '78909012',
                'id_rol' => 3, // Vendedor
                'inactivo' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($usuariosEquipo as $u) {
            $existe = DB::table('usuarios')->where('username', $u['username'])->exists();
            if (!$existe) {
                DB::table('usuarios')->insert($u);
            }
        }

        // Obtener el ID de Julio para asignarle gestiones
        $julioId = DB::table('usuarios')->where('username', 'JALFARO')->value('id_usuario') ?? 1;
        $karinaId = DB::table('usuarios')->where('username', 'KMARTINEZ')->value('id_usuario') ?? 1;

        // 2. Talleres Aliados iniciales
        $talleres = [
            [
                'nombre_taller' => 'Taller Industrial y Mecánico Los Héroes',
                'propietario_contacto' => 'Don Roberto Flores',
                'telefono' => '22258899',
                'whatsapp' => '78112233',
                'direccion' => 'Blvd. Los Héroes #450, San Salvador',
                'material_promocional_entregado' => true,
                'fecha_entrega_material' => Carbon::now()->subDays(10)->toDateString(),
                'id_usuario_gestor' => $julioId,
                'comision_o_beneficio' => '5% de descuento en aceros para el taller',
                'activo' => true,
                'notas' => 'Taller de torno y fresado de alta precisión. Recomienda muchos clientes de la zona central.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nombre_taller' => 'Maquinados y Soldaduras San Benito',
                'propietario_contacto' => 'Ing. Carlos Mendoza',
                'telefono' => '22987744',
                'whatsapp' => '79445566',
                'direccion' => 'Zona Industrial Soyapango, Km 7.5',
                'material_promocional_entregado' => true,
                'fecha_entrega_material' => Carbon::now()->subDays(5)->toDateString(),
                'id_usuario_gestor' => $julioId,
                'comision_o_beneficio' => 'Calcomanía instalada en fachada + catálogo técnico entregado',
                'activo' => true,
                'notas' => 'Especialistas en flechas industriales y engranajes.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($talleres as $t) {
            $existeTaller = DB::table('crm_talleres_aliados')->where('nombre_taller', $t['nombre_taller'])->exists();
            if (!$existeTaller) {
                DB::table('crm_talleres_aliados')->insert($t);
            }
        }

        $tallerId = DB::table('crm_talleres_aliados')->first()->id ?? null;

        // 3. Prospectos de demostración
        $prospectos = [
            [
                'nombre' => 'Mauricio Rivas',
                'empresa' => 'Industrias Metálicas Rivas & Cía',
                'telefono' => '22401122',
                'whatsapp' => '71223344',
                'correo' => 'mrivas@metalicasrivas.com',
                'canal_adquisicion' => 'TALLER_ALIADO',
                'id_taller_referente' => $tallerId,
                'acepta_boletin_tecnico' => true,
                'id_usuario_asignado' => $julioId,
                'estado' => 'EN_SEGUIMIENTO',
                'notas' => 'Requiere barra redonda de acero bonificado 4140 para fabricar pernos especiales.',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ],
            [
                'nombre' => 'Ing. Claudia Portillo',
                'empresa' => 'Agroindustrias del Norte',
                'telefono' => '24119900',
                'whatsapp' => '72998811',
                'correo' => 'compras@agronorte.com.sv',
                'canal_adquisicion' => 'WHATSAPP',
                'id_taller_referente' => null,
                'acepta_boletin_tecnico' => true,
                'id_usuario_asignado' => $karinaId,
                'estado' => 'NUEVO',
                'notas' => 'Preguntó por plancha antidesgaste AR400 o Hardox para tolvas de molino.',
                'created_at' => now()->subHours(4),
                'updated_at' => now()->subHours(4),
            ],
        ];

        foreach ($prospectos as $p) {
            $existeP = DB::table('crm_prospectos')->where('nombre', $p['nombre'])->exists();
            if (!$existeP) {
                $pId = DB::table('crm_prospectos')->insertGetId($p);

                // Insertar una interacción inicial
                DB::table('crm_interacciones')->insert([
                    'tipo_entidad' => 'PROSPECTO',
                    'id_entidad' => $pId,
                    'id_usuario_cartera' => $p['id_usuario_asignado'],
                    'id_usuario_registro' => $karinaId,
                    'canal' => 'WHATSAPP',
                    'asunto' => 'Consulta inicial de aceros especiales',
                    'detalle' => 'Cliente preguntó por cotización de barras y tiempo de entrega. Se le envió catálogo técnico.',
                    'fecha_interaccion' => now()->subHours(3),
                    'requiere_seguimiento' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
