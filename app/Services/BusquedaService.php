<?php

namespace App\Services;

use App\Enums\RolNombre;
use App\Models\Documento;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * CU-07 — Búsqueda filtrada por permiso (SPEC §5.4, §16.6, RF-14, RNF-02, RNF-05).
 */
class BusquedaService
{
    /** Palabras que InnoDB no indexa (lista por defecto) y tienen 3 letras o más: se buscan con LIKE. */
    private const PALABRAS_NO_INDEXADAS = ['about', 'are', 'com', 'for', 'from', 'how', 'that', 'the', 'this', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'und', 'www'];

    /** @param  array<string, mixed>  $filtros */
    public function buscar(array $filtros, Usuario $usuario): LengthAwarePaginator
    {
        $filtros = array_filter($filtros, fn ($valor) => filled($valor));

        return Documento::query()
            ->with('derivacion.principal.trabajador')
            ->tap(fn (Builder $q) => $this->limitarPorPermiso($q, $usuario))
            ->when($filtros['numero'] ?? null, fn (Builder $q, string $v) => $q->where(fn (Builder $w) => $w
                ->where('codigo_registro', 'like', $this->contiene($v))
                ->orWhere('numero_documento', 'like', $this->contiene($v))))
            ->when($filtros['remitente'] ?? null, fn (Builder $q, string $v) => $q->where('remitente', 'like', $this->contiene($v)))
            ->when($filtros['asunto'] ?? null, fn (Builder $q, string $v) => $this->filtrarAsunto($q, $v))
            ->when($filtros['trabajador'] ?? null, fn (Builder $q, string $v) => $this->filtrarTrabajador($q, $v))
            ->when($filtros['id_proyecto'] ?? null, fn (Builder $q, $v) => $q->where('id_proyecto', $v))
            ->when($filtros['desde'] ?? null, fn (Builder $q, string $v) => $q->where('fecha_recepcion', '>=', $v))
            ->when($filtros['hasta'] ?? null, fn (Builder $q, string $v) => $q->where('fecha_recepcion', '<=', $v))
            ->when($filtros['estado'] ?? null, fn (Builder $q, string $v) => $q->where('estado', $v))
            ->orderByDesc('anio')
            ->orderByDesc('numero_registro')
            ->paginate(20)
            ->withQueryString();
    }

    /** Mesa de Partes y Secretaría General ven todo; los demás, solo los documentos donde son destinatarios (R6, R7). */
    private function limitarPorPermiso(Builder $consulta, Usuario $usuario): void
    {
        if ($usuario->tieneRol(RolNombre::MesaDePartes, RolNombre::SecretariaGeneral)) {
            return;
        }

        $consulta->whereHas('derivacion.destinatarios', fn (Builder $q) => $q->where('id_trabajador', $usuario->id_trabajador));
    }

    /** Texto completo en asunto: deben estar todas las palabras; las que el índice no cubre se buscan con LIKE. */
    private function filtrarAsunto(Builder $consulta, string $texto): void
    {
        preg_match_all('/[\p{L}\p{N}]+/u', $texto, $coincidencias);
        [$indexadas, $otras] = collect($coincidencias[0])
            ->partition(fn (string $p) => mb_strlen($p) >= 3 && ! in_array(mb_strtolower($p), self::PALABRAS_NO_INDEXADAS, true));

        if ($indexadas->isNotEmpty()) {
            $consulta->whereFullText('asunto', $indexadas->map(fn (string $p) => "+{$p}*")->implode(' '), ['mode' => 'boolean']);
        }

        $otras->each(fn (string $p) => $consulta->where('asunto', 'like', $this->contiene($p)));

        if ($indexadas->isEmpty() && $otras->isEmpty()) {
            $consulta->where('asunto', 'like', $this->contiene($texto));
        }
    }

    /** Documentos donde el trabajador es destinatario, por nombre o apellido. */
    private function filtrarTrabajador(Builder $consulta, string $texto): void
    {
        $consulta->whereHas('derivacion.destinatarios.trabajador', function (Builder $q) use ($texto) {
            foreach (preg_split('/\s+/u', trim($texto)) as $palabra) {
                $q->where(fn (Builder $w) => $w
                    ->where('nombres', 'like', $this->contiene($palabra))
                    ->orWhere('apellidos', 'like', $this->contiene($palabra)));
            }
        });
    }

    private function contiene(string $texto): string
    {
        return '%'.addcslashes(trim($texto), '%_\\').'%';
    }
}
