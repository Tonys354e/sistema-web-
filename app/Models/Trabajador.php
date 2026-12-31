<?php

namespace App\Models;

use App\Enums\EstadoDocumento;
use App\Enums\TipoDestinatario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\RoutesNotifications;

class Trabajador extends Model
{
    use HasFactory, RoutesNotifications;

    protected $table = 'trabajador';

    protected $primaryKey = 'id_trabajador';

    public $timestamps = false;

    protected $fillable = ['id_area', 'nombres', 'apellidos', 'cargo', 'correo', 'estado'];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'id_area', 'id_area');
    }

    /** Cuenta de acceso (0..1). */
    public function usuario(): HasOne
    {
        return $this->hasOne(Usuario::class, 'id_trabajador', 'id_trabajador');
    }

    public function proyectos(): BelongsToMany
    {
        return $this->belongsToMany(Proyecto::class, 'trabajador_proyecto', 'id_trabajador', 'id_proyecto')
            ->withPivot('fecha_asignacion');
    }

    public function destinos(): HasMany
    {
        return $this->hasMany(Destinatario::class, 'id_trabajador', 'id_trabajador');
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(Respuesta::class, 'id_trabajador', 'id_trabajador');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('estado', 'Activo');
    }

    /** RN-11: solo quien tiene cuenta activa puede ser Responsable Principal. */
    public function scopeConCuentaActiva(Builder $query): Builder
    {
        return $query->whereHas('usuario', fn (Builder $q) => $q->where('estado', 'Activo'));
    }

    /** Dirección para los avisos por correo (SPEC §19). */
    public function routeNotificationForMail(): ?string
    {
        return $this->correo;
    }

    /**
     * RN-15: documentos «Derivado» de los que este trabajador es Responsable Principal.
     * Mientras existan, no se puede desactivar al trabajador ni su cuenta.
     *
     * @return Collection<int, Documento>
     */
    public function documentosPendientesComoPrincipal(): Collection
    {
        return Documento::query()
            ->where('estado', EstadoDocumento::Derivado->value)
            ->whereHas('derivacion.destinatarios', fn (Builder $q) => $q
                ->where('tipo', TipoDestinatario::Principal->value)
                ->where('id_trabajador', $this->id_trabajador))
            ->orderBy('anio')
            ->orderBy('numero_registro')
            ->get(['id_documento', 'codigo_registro', 'asunto']);
    }

    /**
     * Asigna proyectos nuevos con fecha de hoy; conserva las asignaciones existentes y su fecha.
     *
     * @param  array<int, int|string>  $idsProyecto
     */
    public function asignarProyectos(array $idsProyecto): void
    {
        $nuevos = array_diff(array_map('intval', $idsProyecto), $this->proyectos()->pluck('proyecto.id_proyecto')->all());

        $this->proyectos()->attach(array_fill_keys($nuevos, ['fecha_asignacion' => now()->toDateString()]));
    }

    public function nombreCompleto(): string
    {
        return trim($this->nombres.' '.$this->apellidos);
    }

    /** «Ubicación» del trabajador = ubicación de su área (SPEC §11). */
    public function ubicacion(): ?string
    {
        return $this->area?->ubicacion;
    }
}
