<?php

namespace App\Http\Controllers;

use App\Services\WhatsappCrmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsappWebhookController extends Controller
{
    /**
     * Validación inicial exigida por Meta WhatsApp Cloud API (GET).
     */
    public function verificar(Request $request)
    {
        $tokenLocal = (string) config('services.whatsapp.webhook_token', '');
        $hubMode = (string) $request->query('hub_mode', $request->query('hub.mode', ''));
        $hubChallenge = (string) $request->query('hub_challenge', $request->query('hub.challenge', ''));
        $hubVerifyToken = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));

        if ($tokenLocal !== '' && $hubMode === 'subscribe' && hash_equals($tokenLocal, $hubVerifyToken)) {
            return response($hubChallenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Token inválido', 403);
    }

    /**
     * Recepción de mensajes entrantes desde Meta (POST).
     * Siempre responde rápido 200 EVENT_RECEIVED tras procesar para evitar reintentos innecesarios.
     */
    public function recibir(Request $request)
    {
        // Validación opcional de firma HMAC-SHA256 si WHATSAPP_APP_SECRET está configurado
        $appSecret = (string) config('services.whatsapp.app_secret', '');
        if ($appSecret !== '') {
            $firmaRecibida = (string) $request->header('X-Hub-Signature-256', '');
            $firmaEsperada = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);

            if ($firmaRecibida === '' || !hash_equals($firmaEsperada, $firmaRecibida)) {
                Log::warning('Webhook WhatsApp rechazado: firma X-Hub-Signature-256 inválida.');
                return response('Firma inválida', 403);
            }
        }

        try {
            $resultado = WhatsappCrmService::procesarPayloadWebhook($request->all());

            if ($resultado['guardados'] > 0) {
                Log::info('WhatsApp CRM: mensajes entrantes almacenados.', $resultado);
            }
        } catch (\Throwable $e) {
            Log::error('Error procesando webhook de WhatsApp en CRM: ' . $e->getMessage());
        }

        return response('EVENT_RECEIVED', 200);
    }
}
