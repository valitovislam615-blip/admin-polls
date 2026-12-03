<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use RuntimeException;

class ShortLinkService
{
    private const ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyz';
    private const CODE_LENGTH = 8;
    private const MAX_ATTEMPTS = 5;

    public function createForPoll(Poll $poll, array $data): ShortLink
    {
        $expiresAt = !empty($data['expires_at'])
            ? Carbon::parse($data['expires_at'], config('app.display_timezone', 'Asia/Almaty'))->utc()
            : null;

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $code = $this->generateCode();

            if (ShortLink::withTrashed()->where('code', $code)->exists()) {
                continue;
            }

            try {
                return ShortLink::create([
                    'poll_id' => $poll->id,
                    'code' => $code,
                    'name' => trim($data['name']),
                    'max_responses' => isset($data['max_responses']) && $data['max_responses'] !== '' ? (int) $data['max_responses'] : null,
                    'expires_at' => $expiresAt,
                    'is_active' => true,
                ]);
            } catch (QueryException $e) {
                if ($attempt === self::MAX_ATTEMPTS) {
                    throw new RuntimeException('Не удалось сгенерировать уникальный код короткой ссылки после 5 попыток.');
                }
            }
        }

        throw new RuntimeException('Не удалось сгенерировать уникальный код короткой ссылки после 5 попыток.');
    }

    public function generateCode(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $code;
    }
}
