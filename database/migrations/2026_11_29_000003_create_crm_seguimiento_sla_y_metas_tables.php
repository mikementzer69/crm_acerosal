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
        // 7. Motor de Seguimiento Automático y Control de SLA
        Schema::create('crm_tareas_seguimiento', function (Blueprint $table) {
            $table->id();
            $table->integer('id_orden_despacho')->nullable()->index(); // Cotización OD- vinculada
            $table->foreignId('id_prospecto')->nullable()->constrained('crm_prospectos')->nullOnDelete();
            $table->integer('id_cliente')->nullable()->index();
            $table->integer('id_usuario_asignado')->index(); // Vendedor responsable
            $table->integer('id_usuario_delegado')->nullable()->index(); // Quién lo ejecutó o cubrirá
            $table->date('fecha_programada'); // Calculada con días hábiles y asuetos
            $table->dateTime('fecha_ejecutada')->nullable();
            $table->string('medio_contacto', 30)->default('WHATSAPP'); // WHATSAPP, LLAMADA, CORREO, VISITA
            $table->string('resultado', 50)->nullable(); // INTERESADO, PIDE_DESCUENTO, NO_CONTESTO, REPROGRAMADO, VENTA_CERRADA, PERDIDA
            $table->boolean('atendido_a_tiempo')->nullable(); // fecha_ejecutada <= fecha_programada
            $table->string('estado', 30)->default('PENDIENTE'); // PENDIENTE, COMPLETADA, VENCIDA, CANCELADA
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        // 8. Metas de Vendedores (KPIs gerenciales diarios/mensuales)
        Schema::create('crm_metas_vendedores', function (Blueprint $table) {
            $table->id();
            $table->integer('id_usuario')->index();
            $table->unsignedTinyInteger('mes');
            $table->unsignedSmallInteger('anio');
            $table->unsignedInteger('meta_contactos_diarios')->default(30); // Meta de 30-50 contactos/día
            $table->decimal('meta_monto_cotizado', 12, 2)->default(0.00);
            $table->decimal('meta_monto_cerrado', 12, 2)->default(0.00);
            $table->timestamps();

            $table->unique(['id_usuario', 'mes', 'anio']);
        });

        // 9. Configuración General del CRM
        Schema::create('crm_configuracion', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->text('valor')->nullable();
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_configuracion');
        Schema::dropIfExists('crm_metas_vendedores');
        Schema::dropIfExists('crm_tareas_seguimiento');
    }
};
