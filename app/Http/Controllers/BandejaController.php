<?php

namespace App\Http\Controllers;

use App\Services\BandejaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CU-04 — «Mis documentos», para todos los roles (SPEC §16.4, RN-12).
 */
class BandejaController extends Controller
{
    public function index(Request $request, BandejaService $bandeja): View
    {
        $usuario = $request->user();
        $pestana = in_array($request->query('pestana'), BandejaService::PESTANAS, true) ? $request->query('pestana') : 'pendientes';
        $accesoPrevio = $request->session()->get('acceso_previo');

        $destinos = $bandeja->listar($usuario, $pestana);

        return view('bandeja.index', [
            'pestana' => $pestana,
            'destinos' => $destinos,
            'totales' => $bandeja->totales($usuario),
            'nuevos' => $bandeja->contarNuevos($usuario, $accesoPrevio),
            'idsNuevos' => $destinos->getCollection()
                ->filter(fn ($d) => $bandeja->esNuevo($d, $accesoPrevio))
                ->pluck('id_destinatario')->all(),
        ]);
    }
}
