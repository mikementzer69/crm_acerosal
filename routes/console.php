<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 1. Alerta matutina a vendedores (7:00 AM)
Schedule::command('crm:alerta-manana')
    ->dailyAt('07:00')
    ->description('Envío matutino de cotizaciones vencidas, por contactar hoy y recontactos');

// 2. Generación automática de tareas SLA para cotizaciones en espera
Schedule::command('crm:generar-tareas-sla')
    ->hourly()
    ->description('Detección periódica de cotizaciones en espera >= $100');

// 3. Corte diario gerencial de actividad y ventas (6:00 PM)
Schedule::command('crm:corte-gerencial')
    ->dailyAt('18:00')
    ->description('Corte vespertino para gerencia con resumen de contactos, ventas y demanda sin stock');
