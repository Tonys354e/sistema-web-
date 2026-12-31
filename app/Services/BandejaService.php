<?php

namespace App\Services;

use App\Enums\AccionHistorial;
use App\Enums\EstadoDocumento;
use App\Enums\TipoDestinatario;
use App\Models\Destinatario;
use App\Models\Documento;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * CU-04 — «Mis documentos»: se calcula desde destinatario, sin tabla de notificaciones (SPEC §16.4, §19, RN-12).
 */
class BandejaService
{
    public const PESTANAS = ['pendientes', 'atendidos', 'informativos'];

    public function __construct(private readonly HistorialService $historial) {}

    /** Documentos de una pestaña, los derivados más recientes primero. */
    public function listar(Usuario $usuario, string $pestana): LengthAwarePaginator
    {
        return $this->consulta($usuario, $pestana)
            ->with('derivacion.documento.derivacion')
            ->orderByDesc('derivacion.fecha_derivacion')
            ->orderByDesc('destinatario.id_destinatario')
            ->paginate(20)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function totales(Usuario $usuario): array
    {
        return collect(self::PESTANAS)
            ->mapWithKeys(fn (string $pestana) => [$pestana => $this->consulta($usuario, $pestana)->count()])
            ->all();
    }

    /** Nuevo = derivado después del ingreso anterior; para el Principal, además, aún sin consultar. */
    public function esNuevo(Destinatario $destinatario, ?string $accesoPrevio): bool
    {
        if ($destinatario->esPrincipal() && $destinatario->fecha_visto !== null) {
            return false;
        }

        return $accesoPrevio === null || $destinatario->derivacion->fecha_derivacion->gt($accesoPrevio);
    }

    public function contarNuevos(Usuario $usuario, ?string $accesoPrevio): int
    {
        return Destinatario::query()
            ->where('id_trabajador', $usuario->id_trabajador)
            ->where(fn (Builder $q) => $q
                ->where('tipo', TipoDestinatario::Informativo->value)
                ->orWhereNull('fecha_visto'))
            ->when($accesoPrevio !== null, fn (Builder $q) => $q
                ->whereHas('derivacion', fn (Builder $d) => $d->where('fecha_derivacion', '>', $accesoPrevio)))
            ->count();
    }

    /** Guarda la fecha de la primera consulta del Principal (RF-11). Del Informativo no se registra nada (RN-04). */
    public function registrarPrimeraConsulta(Documento $documento, Usuario $usuario): void
    {
        $pendiente = Destinatario::query()
            ->where('id_trabajador', $usuario->id_trabajador)
            ->where('tipo', TipoDestinatario::Principal->value)
            ->whereNull('fecha_visto')
            ->whereHas('derivacion', fn (Builder $q) => $q->where('id_documento', $documento->id_documento));

        if ((clone $pendiente)->doesntExist()) {
            return;
        }

        DB::transaction(function () use ($pendiente, $documento, $usuario) {
            $destinatario = $pendiente->lockForUpdate()->first();

            if ($destinatario === null) {
                return;   // otra petición la registró primero
            }

            $destinatario->update(['fecha_visto' => now()]);
            $this->historial->registrar($documento, AccionHistorial::ConsultaPrincipal, 'Primera consulta del Responsable Principal', $usuario);
        });
    }

    private function consulta(Usuario $usuario, string $pestana): Builder
    {
        $consulta = Destinatario::query()
            ->select('destinatario.*')
            ->join('derivacion', 'derivacion.id_derivacion', '=', 'destinatario.id_derivacion')
            ->join('documento', 'documento.id_documento', '=', 'derivacion.id_documento')
            ->where('destinatario.id_trabajador', $usuario->id_trabajador);

        return match ($pestana) {
            'informativos' => $consulta->where('destinatario.tipo', TipoDestinatario::Informativo->value),
            'atendidos' => $consulta->where('destinatario.tipo', TipoDestinatario::Principal->value)
                ->where('documento.estado', EstadoDocumento::Atendido->value),
            default => $consulta->where('destinatario.tipo', TipoDestinatario::Principal->value)
                ->where('documento.estado', EstadoDocumento::Derivado->value),
        };
    }
}
