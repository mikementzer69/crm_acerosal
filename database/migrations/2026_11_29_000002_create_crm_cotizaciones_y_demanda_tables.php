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
        // 5. Extensión de Cotizaciones OD-XXXXXX (Espera, Aprobada, Pérdida)
        Schema::create('crm_cotizacion_seguimiento', function (Blueprint $table) {
            $table->id();
            $table->integer('id_orden_despacho')->unique(); // ID en ordenes_despacho (ERP)
            $table->string('estado_crm', 30)->default('EN_ESPERA'); // EN_ESPERA, GANADA, PERDIDA, VENCIDA
            $table->string('motivo_perdida', 50)->nullable(); // PRECIO, TIEMPO_ENTREGA, COMPETENCIA, SIN_STOCK, SIN_RESPUESTA, OTRO
            $table->text('detalle_motivo_perdida')->nullable();
            $table->string('competidor_nombre', 100)->nullable();
            $table->boolean('permite_recontacto')->default(true);
            $table->date('fecha_recontacto')->nullable();
            $table->timestamps();
        });

        // 6. Registro de Demanda Insatisfecha (Ventas perdidas por falta de stock/medidas para compras)
        Schema::create('crm_demanda_insatisfecha', function (Blueprint $table) {
            $table->id();
            $table->integer('id_orden_despacho')->nullable()->index(); // Si nació de una cotización OD-
            $table->foreignId('id_prospecto')->nullable()->constrained('crm_prospectos')->nullOnDelete();
            $table->integer('id_cliente')->nullable()->index(); // ID en clientes (ERP)
            $table->integer('id_usuario')->index(); // Vendedor que registró la demanda
            $table->integer('id_producto')->nullable()->index(); // Si el producto existe en catálogo productos (ERP)
            $table->string('descripcion_material', 255); // Ej: Acero K-110 redondo
            $table->string('medida_solicitada', 100); // Ej: 2 pulgadas x 500 mm
            $table->decimal('cantidad_solicitada', 12, 4);
            $table->string('unidad_medida', 20)->default('metros'); // metros, libras, piezas
            $table->string('motivo', 50)->default('SIN_EXISTENCIA'); // SIN_EXISTENCIA, MEDIDA_NO_DISPONIBLE, TIEMPO_IMPORTACION_LARGO
            $table->string('estado_abastecimiento', 40)->default('PENDIENTE_COMPRAS'); // PENDIENTE_COMPRAS, EN_ORDEN_COMPRA, DISPONIBLE, DESCARTADO
            $table->dateTime('fecha_registro');
            $table->text('notas')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_demanda_insatisfecha');
        Schema::dropIfExists('crm_cotizacion_seguimiento');
    }
};
