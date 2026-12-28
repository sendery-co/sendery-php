<?php

namespace Sendery;

final class Webhook
{
    /** @param array<string,string|list<string>> $headers */
    public static function verify(string $secret, string $body, array $headers): bool
    {
        $headers = array_change_key_case($headers);
        $read = static fn (string $name): mixed => is_array($headers[$name] ?? null)
            ? ($headers[$name][0] ?? null) : ($headers[$name] ?? null);
        $id = $read('webhook-id');
        $timestamp = $read('webhook-timestamp');
        $signatures = $read('webhook-signature');
        $key = str_starts_with($secret, 'whsec_') ? base64_decode(substr($secret, 6), true) : false;
        if (! is_string($key) || strlen($key) !== 32 || ! is_string($id) || $id === '' || ! is_string($signatures)
            || ! is_string($timestamp) || ! preg_match('/^\d{10}$/D', $timestamp) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }
        $expected = 'v1,'.base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$body, $key, true));
        foreach (explode(' ', $signatures) as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
