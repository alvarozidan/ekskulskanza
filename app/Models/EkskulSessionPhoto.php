<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EkskulSessionPhoto extends Model
{
    protected $fillable = ['session_id', 'path', 'uploaded_by'];
}
