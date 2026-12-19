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
        // 10. Cálculos / Pre-Cotizaciones rápidas del CRM
        Schema::create('crm_calculos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique(); // Ej: CALC-000001
            $table->foreignId('id_prospecto')->nullable()->constrained('crm_prospectos')->nullOnDelete();
            $table->integer('id_cliente')->nullable()->index(); // ID en clientes (ERP) al convertir
            $table->integer('id_usuario')->index(); // Vendedor responsable
            $table->integer('id_empresa')->default(1)->index();
            $table->decimal('total_metros', 12, 4)->default(0);
            $table->decimal('total_libras', 12, 4)->default(0);
            $table->decimal('subtotal_sin_iva', 12, 2)->default(0);
            $table->decimal('iva', 12, 2)->default(0);
            $table->decimal('total_con_iva', 12, 2)->default(0);
            $table->string('estado', 30)->default('GUARDADO'); // GUARDADO, EN_SEGUIMIENTO, CONVERTIDO_OD, DESCARTADO
            $table->integer('id_orden_despacho')->nullable()->index(); // OD-XXXXXX generada formalmente
            $table->string('motivo_precio', 50)->nullable(); // 1: Autorizado gerencia, 2: Igual competencia
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });

        // 11. Detalle de líneas de cada cálculo del CRM
        Schema::create('crm_calculos_detalle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_calculo')->constrained('crm_calculos')->cascadeOnDelete();
            $table->integer('id_familia')->index();
            $table->string('nombre_familia', 150);
            $table->integer('id_producto')->index();
            $table->string('descripcion_producto', 255);
            $table->string('medida_solicitada', 200)->nullable();
            $table->unsignedInteger('cantidad_cortes')->default(1);
            $table->decimal('medida_unitaria', 12, 4)->default(0); // Largo en metros por corte
            $table->string('unidad_entrada', 10)->default('mts'); // mts, plg, ft, cm, mm
            $table->decimal('valor_entrada', 12, 4)->nullable();
            $table->decimal('cantidad_metros', 12, 4)->default(0); // Metros netos totales
            $table->decimal('peso_lb_mts', 12, 4)->default(0); // Factor lb/mt del ERP
            $table->decimal('tolerancia_unitaria_mts', 12, 4)->default(0); // Tolerancia en metros por corte
            $table->decimal('merma_metros', 12, 4)->default(0); // Tolerancia total en metros
            $table->decimal('cantidad_libras', 12, 4)->default(0); // Libras netas totales
            $table->decimal('merma_libras', 12, 4)->default(0); // Libras por tolerancia totales
            $table->string('tipo_precio', 20)->default('lista'); // lista, especial
            $table->decimal('precio_venta_sin_iva', 12, 4)->default(0); // Precio por libra del ERP
            $table->decimal('precio_unitario_corte', 12, 2)->default(0); // Precio por pieza/corte c/tolerancia
            $table->decimal('subtotal', 12, 2)->default(0); // Subtotal línea sin IVA
            $table->boolean('tenia_stock')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_calculos_detalle');
        Schema::dropIfExists('crm_calculos');
    }
};
