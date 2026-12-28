<?php

use PHPUnit\Framework\TestCase;
use Sendery\Webhook;

class WebhookTest extends TestCase
{
    public function test_checks_raw_body_and_timestamp(): void
    {
        $key = random_bytes(32);
        $secret = 'whsec_'.base64_encode($key);
        $body = '{"value":"日本語"}';
        foreach ([0, -310, 310] as $seconds) {
            $time = (string) (time() + $seconds);
            $signature = base64_encode(hash_hmac('sha256', "evt.$time.$body", $key, true));
            $headers = ['Webhook-Id' => ['evt'], 'webhook-timestamp' => $time, 'Webhook-Signature' => 'v1,old v1,'.$signature];
            $this->assertSame($seconds === 0, Webhook::verify($secret, $body, $headers));
            $this->assertFalse(Webhook::verify($secret, $body.' ', $headers));
            $this->assertFalse(Webhook::verify('whsec_', $body, $headers));
        }
    }
}
