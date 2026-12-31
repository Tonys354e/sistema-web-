<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PDF en el disco privado «local» (storage/app/private). Nunca en public/ (SPEC §14, RNF-02).
 * Rutas: documentos/AAAA/{uuid}.pdf y respuestas/AAAA/{uuid}.pdf
 */
class ArchivoService
{
    private const DISCO = 'local';

    public function guardarPdfDocumento(UploadedFile $pdf, int $anio): string
    {
        return $this->guardar($pdf, "documentos/{$anio}");
    }

    public function guardarPdfRespuesta(UploadedFile $pdf, int $anio): string
    {
        return $this->guardar($pdf, "respuestas/{$anio}");
    }

    /** Solo para deshacer un archivo recién subido cuando su transacción falla (§17). */
    public function descartar(?string $ruta): void
    {
        if ($ruta !== null) {
            Storage::disk(self::DISCO)->delete($ruta);
            // La fila de archivo_prueba se revierte con la transacción del registro.
        }
    }

    public function existe(?string $ruta): bool
    {
        return $ruta !== null && (Storage::disk(self::DISCO)->exists($ruta) || $this->recuperar($ruta));
    }

    public function descargar(string $ruta, string $nombre): StreamedResponse
    {
        return Storage::disk(self::DISCO)->download($ruta, $nombre, ['Content-Type' => 'application/pdf']);
    }

    private function guardar(UploadedFile $pdf, string $carpeta): string
    {
        $ruta = Storage::disk(self::DISCO)->putFileAs($carpeta, $pdf, Str::uuid().'.pdf');

        if ($ruta === false) {
            throw new \RuntimeException('No se pudo guardar el archivo PDF.');
        }

        if (config('publicacion.pdf_en_base')) {
            DB::table('archivo_prueba')->insert(['ruta' => $ruta, 'contenido' => base64_encode($pdf->getContent())]);
        }

        return $ruta;
    }

    /** Publicación de prueba: repone en el disco un PDF que se perdió al reiniciarse el alojamiento. */
    private function recuperar(string $ruta): bool
    {
        if (! config('publicacion.pdf_en_base')) {
            return false;
        }

        $contenido = DB::table('archivo_prueba')->where('ruta', $ruta)->value('contenido');

        return $contenido !== null && Storage::disk(self::DISCO)->put($ruta, base64_decode($contenido));
    }
}
