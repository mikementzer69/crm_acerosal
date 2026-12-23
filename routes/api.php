<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WhatsappWebhookController;

// Webhook público oficial de Meta WhatsApp Cloud API (sin auth ni CSRF)
Route::get('whatsapp/webhook', [WhatsappWebhookController::class, 'verificar'])->name('api.whatsapp.verify');
Route::post('whatsapp/webhook', [WhatsappWebhookController::class, 'recibir'])->name('api.whatsapp.receive');
