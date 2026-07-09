<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payload extends Model
{
    protected $fillable = [
        'fleet',
        'payload_gl',
        'payload_ccr',
        'time',
    ];
}