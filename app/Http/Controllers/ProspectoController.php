<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmInteraccion;
use App\Models\Crm\CrmTallerAliado;
use App\Models\Erp\UsuarioErp;
use App\Models\Erp\Cliente;
use App\Models\Erp\Departamento;
use App\Models\Erp\Municipio;
use App\Models\Erp\ClienteGiroNegocio;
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
     * Formulario para nuevo prospecto ligero.
     */
    public function create()
    {
        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();

        return view('prospectos.create', compact('vendedores', 'talleres'));
    }

    /**
     * Almacenar nuevo prospecto ligero y registrar su primer contacto.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'empresa' => 'nullable|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'correo' => 'nullable|email|max:120',
            'canal_adquisicion' => 'required|string|max:50',
            'id_taller_referente' => 'nullable|exists:crm_talleres_aliados,id',
            'id_usuario_asignado' => 'nullable|exists:usuarios,id_usuario',
            'acepta_boletin_tecnico' => 'nullable|boolean',
            'notas' => 'nullable|string|max:1000',
            'primer_contacto_asunto' => 'nullable|string|max:150',
            'primer_contacto_detalle' => 'nullable|string',
            'primer_contacto_digitador' => 'nullable|exists:usuarios,id_usuario',
        ]);

        DB::beginTransaction();
        try {
            $prospecto = CrmProspecto::create([
                'nombre' => $validated['nombre'],
                'empresa' => $validated['empresa'] ?? null,
                'telefono' => $validated['telefono'] ?? null,
                'whatsapp' => $validated['whatsapp'] ?? null,
                'correo' => $validated['correo'] ?? null,
                'canal_adquisicion' => $validated['canal_adquisicion'],
                'id_taller_referente' => $validated['id_taller_referente'] ?? null,
                'id_usuario_asignado' => $validated['id_usuario_asignado'] ?? null,
                'acepta_boletin_tecnico' => $request->has('acepta_boletin_tecnico'),
                'estado' => 'NUEVO',
                'notas' => $validated['notas'] ?? null,
            ]);

            // Si se agregó un detalle de primer contacto, registrarlo de una vez en la bitácora
            if (!empty($validated['primer_contacto_detalle'])) {
                CrmInteraccion::create([
                    'tipo_entidad' => 'PROSPECTO',
                    'id_entidad' => $prospecto->id,
                    'id_usuario_cartera' => $validated['id_usuario_asignado'] ?? ($validated['primer_contacto_digitador'] ?? 1),
                    'id_usuario_registro' => $validated['primer_contacto_digitador'] ?? ($validated['id_usuario_asignado'] ?? 1),
                    'canal' => $validated['canal_adquisicion'] === 'VISITA' ? 'VISITA_CALLE' : ($validated['canal_adquisicion'] === 'LLAMADA' ? 'LLAMADA_ENTRANTE' : 'WHATSAPP'),
                    'asunto' => $validated['primer_contacto_asunto'] ?? 'Primer contacto / Solicitud de información',
                    'detalle' => $validated['primer_contacto_detalle'],
                    'fecha_interaccion' => now(),
                    'requiere_seguimiento' => true,
                ]);

                $prospecto->update(['estado' => 'EN_SEGUIMIENTO']);
            }

            DB::commit();

            return redirect()->route('prospectos.show', $prospecto->id)
                ->with('success', "Prospecto {$prospecto->nombre} registrado correctamente.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al guardar el prospecto: ' . $e->getMessage());
        }
    }

    /**
     * Vista 360° del prospecto (información, bitácora y conversión).
     */
    public function show($id)
    {
        $prospecto = CrmProspecto::with([
            'vendedorAsignado',
            'tallerReferente',
            'clienteConvertido',
            'tareas',
            'interacciones' => function ($q) {
                $q->with(['vendedorCartera', 'usuarioRegistro'])->orderBy('fecha_interaccion', 'desc');
            }
        ])->findOrFail($id);

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();
        $giros = ClienteGiroNegocio::orderBy('descripcion')->take(100)->get();
        $departamentos = Departamento::orderBy('depto_nombre')->get();

        return view('prospectos.show', compact('prospecto', 'vendedores', 'talleres', 'giros', 'departamentos'));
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
