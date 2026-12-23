<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\Cliente;
use App\Models\Erp\UsuarioErp;

class CrmWhatsappMensaje extends Model
{
    protected $table = 'crm_whatsapp_mensajes';

    protected $fillable = [
        'wamid',
        'telefono_origen',
        'telefono_normalizado',
        'nombre_perfil_wa',
        'phone_number_id',
        'tipo_entidad',
        'id_entidad',
        'direccion',
        'tipo_contenido',
        'cuerpo',
        'media_id',
        'media_mime',
        'media_filename',
        'leido',
        'id_usuario_leido',
        'leido_at',
        'fecha_mensaje',
        'payload_json',
    ];

    protected $casts = [
        'leido' => 'boolean',
        'leido_at' => 'datetime',
        'fecha_mensaje' => 'datetime',
        'payload_json' => 'array',
    ];

    public function prospecto()
    {
        return $this->belongsTo(CrmProspecto::class, 'id_entidad');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_entidad', 'id_cliente');
    }

    public function usuarioLeido()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario_leido', 'id_usuario');
    }

    public function getEtiquetaTipoContenidoAttribute(): string
    {
        return match ($this->tipo_contenido) {
            'text' => 'Texto',
            'image' => 'Imagen',
            'audio' => 'Audio',
            'document' => 'Documento',
            'video' => 'Video',
            'location' => 'Ubicación',
            'sticker' => 'Sticker',
            'contacts' => 'Contacto',
            'button', 'interactive' => 'Botón / Respuesta',
            default => strtoupper((string) $this->tipo_contenido),
        };
    }

    public function getTelefonoFormateadoAttribute(): string
    {
        $tel = (string) $this->telefono_normalizado;
        if (strlen($tel) === 8) {
            return substr($tel, 0, 4) . '-' . substr($tel, 4);
        }
        return $this->telefono_origen ?: $tel;
    }
}
