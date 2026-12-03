<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'max_responses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $expiresAt = $this->input('expires_at');
                if ($expiresAt) {
                    $tz = config('app.display_timezone', 'Asia/Almaty');
                    try {
                        $dt = Carbon::parse($expiresAt, $tz)->utc();
                        if (!$dt->isFuture()) {
                            $validator->errors()->add('expires_at', 'Срок действия ссылки должен быть в будущем.');
                        }
                    } catch (\Throwable) {
                        // Handled by date rule
                    }
                }
            },
        ];
    }
}
