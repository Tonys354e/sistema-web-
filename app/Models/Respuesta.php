<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Respuesta o informe registrado por el Responsable Principal (SPEC §10, CU-06).
 */
class Respuesta extends Model
{
    /** Valores permitidos para respuesta.tipo (SPEC §11.1.2). */
    public const TIPOS = ['Oficio', 'Informe', 'Carta', 'Otro'];

    protected $table = 'respuesta';

    protected $primaryKey = 'id_respuesta';

    public $timestamps = false;

    protected $fillable = [
        'id_documento',
        'id_trabajador',
        'tipo',
        'numero',
        'fecha',
        'destinatario',
        'descripcion',
        'ruta_pdf',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
        ];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class, 'id_documento', 'id_documento');
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class, 'id_trabajador', 'id_trabajador');
    }
}
