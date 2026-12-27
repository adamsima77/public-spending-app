<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class ValidTurnstile implements ValidationRule
{
    public function __construct(private readonly ?string $ip = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret'),
                    'response' => $value,
                    'remoteip' => $this->ip,
                ]);
        } catch (ConnectionException) {
            $fail('Overenie je dočasne nedostupné, skúste to znova.');

            return;
        }

        if ($response->json('success') !== true) {
            $fail('Overenie zlyhalo, skúste to znova.');
        }
    }
}
