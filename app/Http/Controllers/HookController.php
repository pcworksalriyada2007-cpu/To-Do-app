<?php

namespace App\Http\Controllers;

use App\Models\Trigger;
use Illuminate\Http\JsonResponse;

/**
 * The link a phone automation opens, e.g. when you open Claude on your phone.
 * No login: the secret token in the link is the key.
 */
class HookController extends Controller
{
    public function __invoke(string $token): JsonResponse
    {
        $trigger = Trigger::where('token', $token)->first();
        if (! $trigger) {
            return response()->json(['ok' => false, 'message' => 'Unknown link.'], 404);
        }

        $sent = $trigger->fire();

        if ($sent === null) {
            return response()->json([
                'ok' => true,
                'sent' => 0,
                'message' => 'Already reminded in the last '.Trigger::COOLDOWN_MINUTES.' minutes.',
            ]);
        }

        return response()->json(['ok' => true, 'sent' => $sent, 'message' => "Sent {$sent} reminder(s)."]);
    }
}
