<?php

namespace App\Models;

use App\Enums\EstadoDocumento;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Ingreso aceptado por Mesa de Partes (SPEC §3, §11).
 * codigo_registro es columna generada: no está en $fillable y nunca se escribe desde PHP.
 */
class Documento extends Model
{
    use HasFactory;

    protected $table = 'documento';

    protected $primaryKey = 'id_documento';

    public $timestamps = false;

    protected $fillable = [
        'numero_registro',
        'anio',
        'id_tipo',
        'numero_documento',
        'remitente',
        'asunto',
        'dirigido_a',
        'fecha_recepcion',
        'ruta_pdf',
        'estado',
        'id_usuario_registro',
        'id_proyecto',
        'fecha_registro',
        'fecha_cierre',
    ];

    protected function casts(): array
    {
        return [
            'numero_registro' => 'integer',
            'anio' => 'integer',
            'estado' => EstadoDocumento::class,
            'fecha_recepcion' => 'date',
            'fecha_registro' => 'datetime',
            'fecha_cierre' => 'datetime',
        ];
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'id_tipo', 'id_tipo');
    }

    public function usuarioRegistro(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_registro', 'id_usuario');
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'id_proyecto', 'id_proyecto');
    }

    public function derivacion(): HasOne
    {
        return $this->hasOne(Derivacion::class, 'id_documento', 'id_documento');
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(Respuesta::class, 'id_documento', 'id_documento');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(Historial::class, 'id_documento', 'id_documento')
            ->orderBy('fecha_hora')
            ->orderBy('id_historial');
    }

    /**
     * Cantidad de documentos en cada estado, para las tarjetas de los listados.
     *
     * @return array<string, int>
     */
    public static function totalesPorEstado(): array
    {
        $totales = self::query()->toBase()->selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->pluck('total', 'estado');

        return collect(EstadoDocumento::cases())
            ->mapWithKeys(fn (EstadoDocumento $estado) => [$estado->value => (int) ($totales[$estado->value] ?? 0)])
            ->all();
    }

    /** Días de calendario desde el registro. Solo indicador: no hay plazo (RN-08, RF-17). */
    public function diasDesdeRegistro(): int
    {
        return self::diasDesde($this->fecha_registro);
    }

    public function diasDesdeDerivacion(): ?int
    {
        return $this->derivacion ? self::diasDesde($this->derivacion->fecha_derivacion) : null;
    }

    /** Antigüedad para los listados: desde la derivación o, si aún no se deriva, desde el registro; «—» si ya se atendió. */
    public function antiguedad(): string
    {
        if ($this->estado === EstadoDocumento::Atendido) {
            return '—';
        }

        return self::textoDias($this->diasDesdeDerivacion() ?? $this->diasDesdeRegistro());
    }

    public static function textoDias(int $dias): string
    {
        return $dias === 1 ? '1 día' : "{$dias} días";
    }

    private static function diasDesde(CarbonInterface $fecha): int
    {
        return max(0, (int) $fecha->copy()->startOfDay()->diffInDays(now()->startOfDay()));
    }
}
