<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProspectoController;
use App\Http\Controllers\InteraccionController;
use App\Http\Controllers\TallerAliadoController;
use App\Http\Controllers\CotizacionController;
use App\Http\Controllers\DemandaInsatisfechaController;
use App\Http\Controllers\TareaSeguimientoController;
use App\Http\Controllers\MetaVendedorController;

// Redirección inicial al Dashboard Gerencial
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Módulo 4: Dashboard Gerencial de KPIs
Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Metas Comerciales por Vendedor
Route::get('metas', [MetaVendedorController::class, 'index'])->name('metas.index');
Route::post('metas', [MetaVendedorController::class, 'store'])->name('metas.store');

// Módulo 1: Prospectos (Leads) y Gestión Pre-Cotización
Route::resource('prospectos', ProspectoController::class);
Route::post('prospectos/{id}/convertir-cliente', [ProspectoController::class, 'convertirACliente'])
    ->name('prospectos.convertir');

// Bitácora de Interacciones (Llamadas, WhatsApp y Visitas Diarias)
Route::resource('interacciones', InteraccionController::class)->only(['index', 'create', 'store']);

// Talleres Aliados (Alianzas Estratégicas y Marketing)
Route::resource('talleres', TallerAliadoController::class)->only(['index', 'create', 'store']);

// Módulo 2: Extensión de Cotizaciones OD-XXXXXX (Espera, Ganada, Perdida)
Route::get('cotizaciones', [CotizacionController::class, 'index'])->name('cotizaciones.index');
Route::get('cotizaciones/{id}', [CotizacionController::class, 'show'])->name('cotizaciones.show');
Route::post('cotizaciones/{id}/marcar-perdida', [CotizacionController::class, 'marcarPerdida'])->name('cotizaciones.perdida');
Route::post('cotizaciones/{id}/marcar-ganada', [CotizacionController::class, 'marcarGanada'])->name('cotizaciones.ganada');
Route::post('cotizaciones/{id}/seguimiento', [CotizacionController::class, 'registrarSeguimiento'])->name('cotizaciones.seguimiento');

// Demanda Insatisfecha (Ventas Perdidas por Falta de Stock / Compras)
Route::get('demanda', [DemandaInsatisfechaController::class, 'index'])->name('demanda.index');
Route::get('demanda/create', [DemandaInsatisfechaController::class, 'create'])->name('demanda.create');
Route::post('demanda', [DemandaInsatisfechaController::class, 'store'])->name('demanda.store');
Route::post('demanda/{id}/estado', [DemandaInsatisfechaController::class, 'updateEstado'])->name('demanda.estado');

// Motor de Tareas de Seguimiento y Control de SLA
Route::get('tareas', [TareaSeguimientoController::class, 'index'])->name('tareas.index');
Route::post('tareas/{id}/completar', [TareaSeguimientoController::class, 'completar'])->name('tareas.completar');
