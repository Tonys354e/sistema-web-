<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use App\Models\Respuesta;
use App\Services\ArchivoService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga de PDF tras autorizar con DocumentoPolicy (SPEC §14, RNF-02). Los PDF no tienen enlace público.
 */
class ArchivoController extends Controller
{
    public function __construct(private readonly ArchivoService $archivos) {}

    public function documento(Documento $documento): StreamedResponse
    {
        Gate::authorize('viewPdf', $documento);

        abort_unless($this->archivos->existe($documento->ruta_pdf), 404, 'El documento no tiene PDF adjunto.');

        return $this->archivos->descargar($documento->ruta_pdf, "{$documento->codigo_registro}.pdf");
    }

    /** El PDF de una respuesta sigue los permisos de su documento (§5.4). */
    public function respuesta(Respuesta $respuesta): StreamedResponse
    {
        Gate::authorize('viewPdf', $respuesta->documento);

        abort_unless($this->archivos->existe($respuesta->ruta_pdf), 404, 'La respuesta no tiene PDF adjunto.');

        return $this->archivos->descargar($respuesta->ruta_pdf, "{$respuesta->documento->codigo_registro}-respuesta-{$respuesta->id_respuesta}.pdf");
    }
}
