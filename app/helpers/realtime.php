<?php
/**
 * Envío de eventos al servidor WebSocket (bridge HTTP -> WS).
 * Usa cURL para POSTear a /emit en el Node (mismo servidor por defecto).
 */
final class Realtime
{
    /**
     * Emite un evento al servidor WS para uno o varios destinatarios.
     *
     * @param string $event   Nombre del evento (ej. 'notify:oc_created').
     * @param array  $payload Datos a enviar en el evento.
     * @param array  $to      Destinos opcionales. Puede ser lista de userIds (se mapearán a rooms user:ID)
     *                        o strings 'role:cartera', 'role:ventas', etc.
     *
     * @return void
     */
    public static function emit(string $event, array $payload, array $to = []): void
    {
        $host = getenv('WS_HOST') ?: '127.0.0.1';
        $port = (int) (getenv('WS_PORT') ?: 3001);
        $proto = getenv('WS_PROTO') ?: 'http';     // permite 'https' si pones TLS delante
        $path  = getenv('WS_PATH') ?: '/emit';     // por si cambias la ruta

        $url  = sprintf('%s://%s:%d%s', $proto, $host, $port, $path);

        $body = [
            'event'   => $event,
            'payload' => $payload,
            'to'      => array_values($to),
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
        ]);

        $resp = curl_exec($ch);
        if ($resp === false) {
            error_log('[Realtime] emit error(curl): ' . curl_error($ch));
            curl_close($ch);
            return;
        }

        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode < 200 || $httpCode >= 300) {
            // No lanzamos excepción para no romper flujo, solo log
            error_log('[Realtime] emit http error: code=' . $httpCode . ' url=' . $url . ' resp=' . substr($resp, 0, 500));
        }
    }
}
