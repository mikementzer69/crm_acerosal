<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('crm_whatsapp_mensajes', function (Blueprint $table) {
            $table->id();
            $table->string('wamid', 150)->unique(); // ID único de Meta para evitar duplicados
            $table->string('telefono_origen', 30)->index(); // Número tal como lo envía Meta (ej. 50371223344)
            $table->string('telefono_normalizado', 20)->index(); // Últimos 8 dígitos (SV) para cruce flexible
            $table->string('nombre_perfil_wa', 150)->nullable(); // Nombre de perfil de WhatsApp del remitente
            $table->string('phone_number_id', 60)->nullable(); // ID del número receptor en Meta
            $table->string('tipo_entidad', 20)->default('DESCONOCIDO')->index(); // PROSPECTO, CLIENTE, DESCONOCIDO
            $table->unsignedBigInteger('id_entidad')->nullable()->index(); // id de crm_prospectos o clientes.id_cliente
            $table->string('direccion', 15)->default('ENTRANTE'); // ENTRANTE (Fase 1)
            $table->string('tipo_contenido', 30)->default('text'); // text, image, audio, document, video, location, etc.
            $table->text('cuerpo')->nullable(); // Texto o caption / resumen del contenido
            $table->string('media_id', 150)->nullable(); // ID del adjunto en Meta (si aplica)
            $table->string('media_mime', 100)->nullable();
            $table->string('media_filename', 255)->nullable();
            $table->boolean('leido')->default(false)->index();
            $table->integer('id_usuario_leido')->nullable();
            $table->dateTime('leido_at')->nullable();
            $table->dateTime('fecha_mensaje')->index();
            $table->json('payload_json')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_whatsapp_mensajes');
    }
};
