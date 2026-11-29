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
        // 1. Calendario de asuetos oficiales (para cálculo de días hábiles)
        Schema::create('crm_asuetos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->unique();
            $table->string('descripcion', 100);
            $table->timestamps();
        });

        // 2. Talleres Aliados (Alianzas y Marketing)
        Schema::create('crm_talleres_aliados', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_taller', 150);
            $table->string('propietario_contacto', 120);
            $table->string('telefono', 30);
            $table->string('whatsapp', 30)->nullable();
            $table->text('direccion')->nullable();
            $table->integer('id_departamento')->nullable()->index();
            $table->integer('id_municipio')->nullable()->index();
            $table->boolean('material_promocional_entregado')->default(false);
            $table->date('fecha_entrega_material')->nullable();
            $table->integer('id_usuario_gestor')->nullable()->index();
            $table->string('comision_o_beneficio', 150)->nullable();
            $table->boolean('activo')->default(true);
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        // 3. Prospectos ligeros (Leads pre-cotización)
        Schema::create('crm_prospectos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('empresa', 150)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('correo', 120)->nullable();
            $table->string('canal_adquisicion', 50)->default('WHATSAPP');
            $table->foreignId('id_taller_referente')->nullable()->constrained('crm_talleres_aliados')->nullOnDelete();
            $table->boolean('acepta_boletin_tecnico')->default(false);
            $table->integer('id_usuario_asignado')->nullable()->index();
            $table->string('estado', 30)->default('NUEVO'); // NUEVO, EN_SEGUIMIENTO, COTIZADO, CONVERTIDO, DESCARTADO
            $table->integer('id_cliente_convertido')->nullable()->index(); // ID en clientes (ERP) al comprar
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        // 4. Bitácora de Interacciones (Llamadas, Visitas de calle, WhatsApp)
        Schema::create('crm_interacciones', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_entidad', 20); // PROSPECTO, CLIENTE
            $table->unsignedBigInteger('id_entidad')->index(); // ID del prospecto o cliente
            $table->integer('id_usuario_cartera')->index(); // Vendedor responsable (ej. Julio)
            $table->integer('id_usuario_registro')->index(); // Vendedora que digitó (ej. Karina/Rosmery)
            $table->string('canal', 30); // LLAMADA_ENTRANTE, LLAMADA_SALIENTE, WHATSAPP, VISITA_CALLE, CORREO
            $table->string('asunto', 150);
            $table->text('detalle');
            $table->dateTime('fecha_interaccion');
            $table->boolean('requiere_seguimiento')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_interacciones');
        Schema::dropIfExists('crm_prospectos');
        Schema::dropIfExists('crm_talleres_aliados');
        Schema::dropIfExists('crm_asuetos');
    }
};
