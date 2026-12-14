<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * Catat satu perubahan data.
     * Panggil DI DALAM DB::transaction() supaya log ikut dibatalkan jika prosesnya gagal.
     *
     * @param  array<string, mixed>|null  $oldValues  nilai sebelum (khusus kolom yang berubah)
     * @param  array<string, mixed>|null  $newValues  nilai sesudah
     */
    public function record(string $action, Model $model, ?array $oldValues = null, ?array $newValues = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'table_name' => $model->getTable(),
            'record_id' => $model->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }
}
