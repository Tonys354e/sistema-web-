<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CorrelativoRequest;
use App\Models\CorrelativoAnual;
use App\Models\Documento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * RN-02 / §17 — Fijar el último número del cuaderno para continuar la numeración.
 * Solo mientras no exista ningún documento registrado en ese año.
 */
class CorrelativoController extends Controller
{
    public function edit(): View
    {
        $anioActual = (int) now()->format('Y');

        $correlativos = CorrelativoAnual::query()->orderByDesc('anio')->get()
            ->map(fn (CorrelativoAnual $c) => [
                'anio' => $c->anio,
                'ultimo_numero' => $c->ultimo_numero,
                'siguiente' => sprintf('%04d-%d', $c->ultimo_numero + 1, $c->anio),
                'documentos' => Documento::query()->where('anio', $c->anio)->count(),
            ]);

        return view('admin.correlativo.edit', [
            'correlativos' => $correlativos,
            'anios' => [$anioActual, $anioActual + 1],
            'actual' => CorrelativoAnual::query()->find($anioActual),
        ]);
    }

    public function update(CorrelativoRequest $request): RedirectResponse
    {
        $anio = (int) $request->validated('anio');
        $ultimo = (int) $request->validated('ultimo_numero');

        // Mismo bloqueo que usa el registro de documentos (§17): evita fijar el número mientras se registra uno.
        $guardado = DB::transaction(function () use ($anio, $ultimo) {
            DB::table('correlativo_anual')->insertOrIgnore(['anio' => $anio, 'ultimo_numero' => 0]);
            $correlativo = CorrelativoAnual::query()->whereKey($anio)->lockForUpdate()->firstOrFail();

            if (Documento::query()->where('anio', $anio)->exists()) {
                return false;
            }

            $correlativo->update(['ultimo_numero' => $ultimo]);

            return true;
        });

        if (! $guardado) {
            return back()->withInput()
                ->with('error', "Ya hay documentos registrados en {$anio}: el correlativo de ese año ya no se puede cambiar.");
        }

        return redirect()->route('admin.correlativo.edit')
            ->with('exito', sprintf('Correlativo de %d fijado. El primer documento será %04d-%d.', $anio, $ultimo + 1, $anio));
    }
}
