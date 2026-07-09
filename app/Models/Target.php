<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Target extends Model
{
    protected $fillable = [
        'date',
        'shift',
        'ob_target',
        'coal_target',
    ];
}