<?php

namespace App\Services;

use App\Models\Share;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends SMS and WhatsApp messages through Twilio.
 * Set TWILIO_SID, TWILIO_TOKEN and TWILIO_SMS_FROM / TWILIO_WHATSAPP_FROM in .env.
 */
class TwilioSender
{
    public function isConfigured(string $channel): bool
    {
        $config = config('services.twilio');

        return ! empty($config['sid']) && ! empty($config['token']) && ! empty($this->from($channel));
    }

    /** Sends the text and returns Twilio's message id. Throws on failure. */
    public function send(string $channel, string $phoneDigits, string $text): string
    {
        if (! $this->isConfigured($channel)) {
            throw new RuntimeException(Share::CHANNELS[$channel].' is not set up (Twilio keys missing in .env).');
        }

        $config = config('services.twilio');
        $prefix = $channel === Share::WHATSAPP ? 'whatsapp:' : '';

        $response = Http::asForm()
            ->withBasicAuth($config['sid'], $config['token'])
            ->timeout(15)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$config['sid']}/Messages.json", [
                'To' => $prefix.'+'.$phoneDigits,
                'From' => $prefix.$this->from($channel),
                'Body' => $text,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Twilio error: '.($response->json('message') ?? $response->status()));
        }

        return (string) $response->json('sid');
    }

    private function from(string $channel): ?string
    {
        return match ($channel) {
            Share::SMS => config('services.twilio.sms_from'),
            Share::WHATSAPP => config('services.twilio.whatsapp_from'),
            default => null,
        };
    }
}
