<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
    private const IGNORED_FIELDS = ['updated_at', 'created_at', 'deleted_at', 'token_hash'];

    public function created(Model $model): void
    {
        if (!Auth::check()) {
            return;
        }

        $attributes = array_diff_key(
            $model->getAttributes(),
            array_flip(self::IGNORED_FIELDS)
        );

        $this->record('created', $model, null, $attributes);
    }

    public function updated(Model $model): void
    {
        if (!Auth::check()) {
            return;
        }

        $changes = array_diff_key(
            $model->getChanges(),
            array_flip(self::IGNORED_FIELDS)
        );

        if (empty($changes)) {
            return;
        }

        $oldValues = [];
        $newValues = [];

        foreach ($changes as $key => $newValue) {
            $oldValues[$key] = $model->getOriginal($key);
            $newValues[$key] = $newValue;
        }

        $this->record('updated', $model, $oldValues, $newValues);
    }

    public function deleted(Model $model): void
    {
        if (!Auth::check()) {
            return;
        }

        $oldAttributes = array_diff_key(
            $model->getOriginal(),
            array_flip(self::IGNORED_FIELDS)
        );

        $this->record('deleted', $model, $oldAttributes, null);
    }

    private function record(string $action, Model $model, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => class_basename($model),
            'auditable_id' => $model->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
