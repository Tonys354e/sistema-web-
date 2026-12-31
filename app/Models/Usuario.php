<?php

namespace App\Models;

use App\Enums\RolNombre;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Cuenta de acceso (SPEC §14, Autenticación).
 * Login por nombre_usuario; contraseña en contrasena_hash (bcrypt); sin remember token.
 */
class Usuario extends Authenticatable
{
    use HasFactory;

    protected $table = 'usuario';

    protected $primaryKey = 'id_usuario';

    public $timestamps = false;

    /** No hay «Recordarme» (SPEC §11.1.5). */
    protected $rememberTokenName = '';

    protected $fillable = [
        'id_trabajador',
        'id_rol',
        'nombre_usuario',
        'contrasena_hash',
        'estado',
        'ultimo_acceso',
        'debe_cambiar_contrasena',
    ];

    protected $hidden = ['contrasena_hash'];

    protected function casts(): array
    {
        return [
            'contrasena_hash' => 'hashed',
            'ultimo_acceso' => 'datetime',
            'debe_cambiar_contrasena' => 'boolean',
        ];
    }

    public function getAuthIdentifierName(): string
    {
        return 'id_usuario';
    }

    public function getAuthPasswordName(): string
    {
        return 'contrasena_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->contrasena_hash;
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class, 'id_trabajador', 'id_trabajador');
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function documentosRegistrados(): HasMany
    {
        return $this->hasMany(Documento::class, 'id_usuario_registro', 'id_usuario');
    }

    public function tieneRol(RolNombre ...$roles): bool
    {
        return in_array($this->rol?->nombre, $roles, true);
    }

    public function estaActivo(): bool
    {
        return $this->estado === 'Activo' && $this->trabajador?->estado === 'Activo';
    }

    /** Pantalla de inicio según el rol (SPEC §15, ruta «/»). */
    public function rutaInicio(): string
    {
        return match ($this->rol?->nombre) {
            RolNombre::MesaDePartes => 'documentos.index',
            RolNombre::SecretariaGeneral => 'secretaria.bandeja',
            RolNombre::AdministradorTI => 'admin.usuarios.index',
            default => 'bandeja.index',
        };
    }
}
