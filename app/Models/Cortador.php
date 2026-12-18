<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cortador extends Model
{
    use HasFactory;

    protected $table = 'cortadores';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cedula',
        'nombre',
    ];
}
