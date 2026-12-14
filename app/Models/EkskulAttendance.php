<?php

namespace App\Models;

use App\Enums\StatusKehadiran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EkskulAttendance extends Model
{
    protected $fillable = ['session_id', 'membership_id', 'status', 'catatan'];

    protected function casts(): array
    {
        return ['status' => StatusKehadiran::class];
    }

    public function ekskulSession(): BelongsTo
    {
        return $this->belongsTo(EkskulSession::class, 'session_id');
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(ExtracurricularMembership::class, 'membership_id');
    }
}
