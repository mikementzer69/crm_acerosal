<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Crm\CrmCalculo;
use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmInteraccion;
use App\Models\Crm\CrmTallerAliado;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Erp\UsuarioErp;
use App\Models\Erp\Cliente;
use App\Models\Erp\Departamento;
use App\Models\Erp\Municipio;
use App\Models\Erp\ClienteGiroNegocio;
use App\Services\CalculoCrmService;
use App\Services\SlaCalculatorService;
use App\Services\WhatsappCrmService;
use Illuminate\Support\Facades\DB;

class ProspectoController extends Controller
{
    /**
     * Listado de prospectos con filtros de búsqueda y estado.
     */
    public function index(Request $request)
    {
        $query = CrmProspecto::with(['vendedorAsignado', 'tallerReferente', 'clienteConvertido']);

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'LIKE', "%{$search}%")
                  ->orWhere('empresa', 'LIKE', "%{$search}%")
                  ->orWhere('telefono', 'LIKE', "%{$search}%")
                  ->orWhere('whatsapp', 'LIKE', "%{$search}%")
                  ->orWhere('correo', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        if ($request->filled('vendedor')) {
            $query->where('id_usuario_asignado', $request->get('vendedor'));
        }

        if ($request->filled('canal')) {
            $query->where('canal_adquisicion', $request->get('canal'));
        }

        $prospectos = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // Estadísticas rápidas para las métricas superiores
        $stats = [
            'total' => CrmProspecto::count(),
            'nuevos' => CrmProspecto::where('estado', 'NUEVO')->count(),
            'en_seguimiento' => CrmProspecto::where('estado', 'EN_SEGUIMIENTO')->count(),
            'cotizados' => CrmProspecto::where('estado', 'COTIZADO')->count(),
            'convertidos' => CrmProspecto::where('estado', 'CONVERTIDO')->count(),
        ];

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();

        return view('prospectos.index', compact('prospectos', 'stats', 'vendedores', 'talleres'));
    }

    /**
     * Formulario para nuevo prospecto ligero + mini-calculadora integrada.
     */
    public function create()
    {
        CalculoCrmService::ensureTablesExist();

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();
        $familias = CalculoCrmService::obtenerFamiliasActivas();

        return view('prospectos.create', compact('vendedores', 'talleres', 'familias'));
    }

    /**
     * Almacenar nuevo prospecto ligero, contacto rápido y/o cálculo de materiales con seguimiento SLA.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'empresa' => 'nullable|string|max:150',
            'telefono' => 'nullable|string|max:30|required_without:whatsapp',
            'whatsapp' => 'nullable|string|max:30|required_without:telefono',
            'correo' => 'nullable|email|max:120',
            'canal_adquisicion' => 'nullable|string|max:50',
            'id_taller_referente' => 'nullable|exists:crm_talleres_aliados,id',
            'id_usuario_asignado' => 'nullable|exists:usuarios,id_usuario',
            'acepta_boletin_tecnico' => 'nullable|boolean',
            'notas' => 'nullable|string|max:1000',
            'primer_contacto_asunto' => 'nullable|string|max:150',
            'primer_contacto_detalle' => 'nullable|string',
            'primer_contacto_digitador' => 'nullable|exists:usuarios,id_usuario',
            'accion_guardado' => 'nullable|string|max:40',
            'calculo_items' => 'nullable|string',
            'calculo_observaciones' => 'nullable|string|max:1000',
            'calculo_motivo_precio' => 'nullable|string|max:50',
            'crear_seguimiento_calculo' => 'nullable|boolean',
            'dias_seguimiento_calculo' => 'nullable|integer|min:1|max:30',
        ], [
            'telefono.required_without' => 'Debe registrar al menos un número de WhatsApp o Teléfono del contacto.',
            'whatsapp.required_without' => 'Debe registrar al menos un número de WhatsApp o Teléfono del contacto.',
        ]);

        $itemsCalculo = [];
        if (!empty($validated['calculo_items'])) {
            $decoded = json_decode($validated['calculo_items'], true);
            if (is_array($decoded)) {
                $itemsCalculo = $decoded;
            }
        }

        $idUsuarioLogueado = (int) (auth()->id() ?: 1);
        $idCartera = (int) (!empty($validated['id_usuario_asignado']) ? $validated['id_usuario_asignado'] : $idUsuarioLogueado);
        $idDigitador = (int) (!empty($validated['primer_contacto_digitador']) ? $validated['primer_contacto_digitador'] : $idUsuarioLogueado);
        $canalAdq = !empty($validated['canal_adquisicion']) ? $validated['canal_adquisicion'] : 'WHATSAPP';
        $canalBitacora = $canalAdq === 'VISITA' ? 'VISITA_CALLE' : ($canalAdq === 'LLAMADA' ? 'LLAMADA_ENTRANTE' : 'WHATSAPP');
        $esGuardadoRapido = ($validated['accion_guardado'] ?? '') === 'contacto_rapido';

        DB::beginTransaction();
        try {
            $prospecto = CrmProspecto::create([
                'nombre' => $validated['nombre'],
                'empresa' => $validated['empresa'] ?? null,
                'telefono' => $validated['telefono'] ?? null,
                'whatsapp' => $validated['whatsapp'] ?? null,
                'correo' => $validated['correo'] ?? null,
                'canal_adquisicion' => $canalAdq,
                'id_taller_referente' => $validated['id_taller_referente'] ?? null,
                'id_usuario_asignado' => $idCartera,
                'acepta_boletin_tecnico' => $request->has('acepta_boletin_tecnico'),
                'estado' => 'NUEVO',
                'notas' => $validated['notas'] ?? null,
            ]);

            $mensajeExito = "Prospecto {$prospecto->nombre} registrado correctamente.";

            // Caso A: Viene con líneas calculadas en la Mini-Calculadora
            if (!empty($itemsCalculo)) {
                $crearSeg = $request->boolean('crear_seguimiento_calculo', true);
                $diasSla = (int) ($validated['dias_seguimiento_calculo'] ?? 3);

                $calculo = CalculoCrmService::crearCalculoParaProspecto(
                    $prospecto,
                    $itemsCalculo,
                    $idCartera,
                    $validated['calculo_observaciones'] ?? ($validated['primer_contacto_detalle'] ?? null),
                    $validated['calculo_motivo_precio'] ?? null,
                    $crearSeg,
                    $diasSla,
                    $canalBitacora,
                    $idDigitador
                );

                $mensajeExito = "Prospecto {$prospecto->nombre} y cálculo [{$calculo->codigo}] por $"
                    . number_format((float) $calculo->total_con_iva, 2) . ' guardados con éxito'
                    . ($crearSeg ? ' + seguimiento SLA programado.' : '.');
            }
            // Caso B: Guardado rápido de datos básicos del contacto para darle seguimiento
            elseif ($esGuardadoRapido) {
                $diasSla = (int) ($validated['dias_seguimiento_calculo'] ?? 2);
                $fechaSla = SlaCalculatorService::calcularFechaSla(now(), $diasSla);

                CrmInteraccion::create([
                    'tipo_entidad' => 'PROSPECTO',
                    'id_entidad' => $prospecto->id,
                    'id_usuario_cartera' => $idCartera,
                    'id_usuario_registro' => $idDigitador,
                    'canal' => $canalBitacora,
                    'asunto' => 'Captura rápida de contacto para seguimiento',
                    'detalle' => !empty($validated['primer_contacto_detalle'])
                        ? $validated['primer_contacto_detalle']
                        : 'Contacto capturado desde registro rápido para dar seguimiento comercial y cotizar materiales.',
                    'fecha_interaccion' => now(),
                    'requiere_seguimiento' => true,
                ]);

                CrmTareaSeguimiento::create([
                    'id_prospecto' => $prospecto->id,
                    'id_usuario_asignado' => $idCartera,
                    'id_usuario_delegado' => $idDigitador,
                    'fecha_programada' => $fechaSla->toDateString(),
                    'medio_contacto' => !empty($prospecto->whatsapp) ? 'WHATSAPP' : 'LLAMADA',
                    'estado' => 'PENDIENTE',
                    'notas' => 'Contactar al prospecto capturado en registro rápido para levantar requerimiento y medidas.',
                ]);

                $prospecto->update(['estado' => 'EN_SEGUIMIENTO']);
                $mensajeExito = "Contacto {$prospecto->nombre} guardado rápidamente con tarea de seguimiento para el {$fechaSla->format('d/m/Y')}.";
            }
            // Caso C: Registro estándar con detalle opcional de primer contacto
            elseif (!empty($validated['primer_contacto_detalle'])) {
                CrmInteraccion::create([
                    'tipo_entidad' => 'PROSPECTO',
                    'id_entidad' => $prospecto->id,
                    'id_usuario_cartera' => $idCartera,
                    'id_usuario_registro' => $idDigitador,
                    'canal' => $canalBitacora,
                    'asunto' => $validated['primer_contacto_asunto'] ?? 'Primer contacto / Solicitud de información',
                    'detalle' => $validated['primer_contacto_detalle'],
                    'fecha_interaccion' => now(),
                    'requiere_seguimiento' => true,
                ]);

                $fechaSla = SlaCalculatorService::calcularFechaSla(now(), 3);
                CrmTareaSeguimiento::create([
                    'id_prospecto' => $prospecto->id,
                    'id_usuario_asignado' => $idCartera,
                    'id_usuario_delegado' => $idDigitador,
                    'fecha_programada' => $fechaSla->toDateString(),
                    'medio_contacto' => !empty($prospecto->whatsapp) ? 'WHATSAPP' : 'LLAMADA',
                    'estado' => 'PENDIENTE',
                    'notas' => 'Dar seguimiento a solicitud inicial: ' . mb_substr($validated['primer_contacto_detalle'], 0, 180),
                ]);

                $prospecto->update(['estado' => 'EN_SEGUIMIENTO']);
            }

            // Vincular retroactivamente cualquier mensaje previo de WhatsApp que haya entrado con este número
            WhatsappCrmService::vincularMensajesAProspecto($prospecto);

            DB::commit();

            return redirect()->route('prospectos.show', $prospecto->id)
                ->with('success', $mensajeExito);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al guardar el prospecto: ' . $e->getMessage());
        }
    }

    /**
     * Vista 360° del prospecto (información, cálculos guardados, bitácora y conversión).
     */
    public function show($id)
    {
        CalculoCrmService::ensureTablesExist();

        $prospecto = CrmProspecto::with([
            'vendedorAsignado',
            'tallerReferente',
            'clienteConvertido',
            'tareas' => function ($q) {
                $q->orderBy('fecha_programada', 'desc');
            },
            'calculos' => function ($q) {
                $q->with(['detalles', 'vendedor', 'ordenDespacho'])->orderBy('created_at', 'desc');
            },
            'interacciones' => function ($q) {
                $q->with(['vendedorCartera', 'usuarioRegistro'])->orderBy('fecha_interaccion', 'desc');
            }
        ])->findOrFail($id);

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();
        $giros = ClienteGiroNegocio::orderBy('descripcion')->take(100)->get();
        $departamentos = Departamento::orderBy('depto_nombre')->get();
        $familias = CalculoCrmService::obtenerFamiliasActivas();
        $mensajesWhatsapp = WhatsappCrmService::obtenerMensajesDeProspecto($prospecto);

        return view('prospectos.show', compact('prospecto', 'vendedores', 'talleres', 'giros', 'departamentos', 'familias', 'mensajesWhatsapp'));
    }

    /**
     * Formulario de edición.
     */
    public function edit($id)
    {
        $prospecto = CrmProspecto::findOrFail($id);
        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();

        return view('prospectos.edit', compact('prospecto', 'vendedores', 'talleres'));
    }

    /**
     * Actualizar datos del prospecto.
     */
    public function update(Request $request, $id)
    {
        $prospecto = CrmProspecto::findOrFail($id);

        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'empresa' => 'nullable|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'correo' => 'nullable|email|max:120',
            'canal_adquisicion' => 'required|string|max:50',
            'id_taller_referente' => 'nullable|exists:crm_talleres_aliados,id',
            'id_usuario_asignado' => 'nullable|exists:usuarios,id_usuario',
            'estado' => 'required|string|max:30',
            'acepta_boletin_tecnico' => 'nullable|boolean',
            'notas' => 'nullable|string|max:1000',
        ]);

        $prospecto->update([
            'nombre' => $validated['nombre'],
            'empresa' => $validated['empresa'] ?? null,
            'telefono' => $validated['telefono'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? null,
            'correo' => $validated['correo'] ?? null,
            'canal_adquisicion' => $validated['canal_adquisicion'],
            'id_taller_referente' => $validated['id_taller_referente'] ?? null,
            'id_usuario_asignado' => $validated['id_usuario_asignado'] ?? null,
            'estado' => $validated['estado'],
            'acepta_boletin_tecnico' => $request->has('acepta_boletin_tecnico'),
            'notas' => $validated['notas'] ?? null,
        ]);

        WhatsappCrmService::vincularMensajesAProspecto($prospecto);

        return redirect()->route('prospectos.show', $prospecto->id)
            ->with('success', 'Prospecto actualizado correctamente.');
    }

    /**
     * Conversión de Prospecto a Cliente formal del ERP (cuando va a facturar/comprar).
     * Solicita datos tributarios (NRC, NIT, Giro, etc.) e inserta en la tabla `clientes`.
     */
    public function convertirACliente(Request $request, $id)
    {
        $prospecto = CrmProspecto::findOrFail($id);

        if ($prospecto->estado === 'CONVERTIDO' && $prospecto->id_cliente_convertido) {
            return back()->with('error', 'Este prospecto ya ha sido convertido previamente a cliente.');
        }

        $validated = $request->validate([
            'tipo_cliente' => 'required|in:JURIDICO,NATURAL',
            'nombre_fiscal' => 'required|string|max:150',
            'nombre_comercial' => 'nullable|string|max:150',
            'nrc' => 'nullable|string|max:20',
            'nit' => 'nullable|string|max:20',
            'dui' => 'nullable|string|max:10',
            'id_giro' => 'nullable|integer',
            'direccion' => 'nullable|string',
            'departamento' => 'nullable|string|max:80',
            'ciudad' => 'nullable|string|max:80',
            'limite_credito' => 'nullable|numeric|min:0',
            'dias_credito' => 'nullable|integer|min:0',
            'id_usuario_registro' => 'required|exists:usuarios,id_usuario',
        ]);

        DB::beginTransaction();
        try {
            // Generar correlativo automático para el cliente en el ERP (ej: CLI-J006 o CLI-N006)
            $prefijo = $validated['tipo_cliente'] === 'JURIDICO' ? 'CLI-J' : 'CLI-N';
            $ultimoCodigo = DB::table('clientes')
                ->where('codigo', 'LIKE', "{$prefijo}%")
                ->orderBy('codigo', 'desc')
                ->value('codigo');

            $nuevoNumero = 1;
            if ($ultimoCodigo && preg_match('/(\d+)$/', $ultimoCodigo, $matches)) {
                $nuevoNumero = ((int) $matches[1]) + 1;
            }
            $nuevoCodigo = $prefijo . str_pad($nuevoNumero, 3, '0', STR_PAD_LEFT);

            // Crear el registro en la tabla oficial `clientes` de acerosal
            $cliente = Cliente::create([
                'codigo' => $nuevoCodigo,
                'nombre' => mb_strtoupper($validated['nombre_fiscal']),
                'nombre_comercial' => $validated['nombre_comercial'] ? mb_strtoupper($validated['nombre_comercial']) : null,
                'tipo_cliente' => $validated['tipo_cliente'],
                'nrc' => $validated['nrc'] ?? null,
                'nit' => $validated['nit'] ?? null,
                'dui' => $validated['dui'] ?? null,
                'id_giro' => $validated['id_giro'] ?? null,
                'telefono' => $prospecto->whatsapp ?: $prospecto->telefono,
                'correo' => $prospecto->correo,
                'contacto_principal' => $prospecto->nombre,
                'direccion' => $validated['direccion'] ?? null,
                'departamento' => $validated['departamento'] ?? 'SAN SALVADOR',
                'ciudad' => $validated['ciudad'] ?? 'SAN SALVADOR',
                'pais' => 'El Salvador',
                'limite_credito' => $validated['limite_credito'] ?? 0.00,
                'dias_credito' => $validated['dias_credito'] ?? 0,
                'estado' => 'ACTIVO',
                'notas' => 'Convertido desde prospecto CRM #' . $prospecto->id . ' (Canal: ' . $prospecto->canal_adquisicion . ')',
            ]);

            // Actualizar prospecto enlazándolo con su nuevo ID de cliente
            $prospecto->update([
                'estado' => 'CONVERTIDO',
                'id_cliente_convertido' => $cliente->id_cliente,
            ]);

            // Enlazar automáticamente todos los cálculos previos del prospecto con el nuevo Cliente ERP
            CalculoCrmService::ensureTablesExist();
            CrmCalculo::where('id_prospecto', $prospecto->id)
                ->whereNull('id_cliente')
                ->update(['id_cliente' => $cliente->id_cliente]);

            // Promover también los mensajes de WhatsApp del prospecto al nuevo Cliente ERP
            WhatsappCrmService::vincularMensajesAClientePorConversion($prospecto, (int) $cliente->id_cliente);

            // Registrar la interacción de conversión en la bitácora
            CrmInteraccion::create([
                'tipo_entidad' => 'PROSPECTO',
                'id_entidad' => $prospecto->id,
                'id_usuario_cartera' => $prospecto->id_usuario_asignado ?? $validated['id_usuario_registro'],
                'id_usuario_registro' => $validated['id_usuario_registro'],
                'canal' => 'LLAMADA_SALIENTE',
                'asunto' => '¡Prospecto Convertido a Cliente ERP!',
                'detalle' => "El prospecto completó sus datos fiscales y fue convertido a Cliente formal en el ERP con código {$nuevoCodigo}. Ya puede emitirse cotización aprobada o despacho.",
                'fecha_interaccion' => now(),
                'requiere_seguimiento' => false,
            ]);

            DB::commit();

            return redirect()->route('prospectos.show', $prospecto->id)
                ->with('success', "¡Éxito! El prospecto fue promovido a Cliente formal con código [{$nuevoCodigo}].");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al convertir el prospecto: ' . $e->getMessage());
        }
    }
}
