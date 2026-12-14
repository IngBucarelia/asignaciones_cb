<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroCosecha extends Model
{
    use HasFactory;

    protected $table = 'registros_cosechas';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'batch_uuid',
        'supervisor_id',
        'numero_cuadrilla',
        'numero_lote',
        'fecha_hora_supervisor',
        'cedulas_cortadores',
        'conductor_id',
        'numero_racimos',
        'peso',
        'tipo',
        'numero_timbos',
        'placa',
        'fecha_hora_conductor',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cedulas_cortadores' => 'array',
            'fecha_hora_supervisor' => 'datetime',
            'fecha_hora_conductor' => 'datetime',
            'numero_racimos' => 'integer',
            'numero_timbos' => 'integer',
            'peso' => 'decimal:2',
        ];
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conductor_id');
    }
}
