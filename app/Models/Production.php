<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Production extends Model
{
    protected $fillable = [
        'date',
        'shift',
        'pit',
        'hour',
        'category',
        'actual',
        'target',
        'unit',
    ];
}