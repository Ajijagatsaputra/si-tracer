<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicRiskRule extends Model
{
    protected $fillable = ['key', 'name', 'enabled', 'configuration'];

    protected $casts = ['enabled' => 'boolean', 'configuration' => 'array'];
}
