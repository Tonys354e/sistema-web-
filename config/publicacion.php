<?php

// Publicación de prueba (docs/PUBLICACION.md). En la instalación normal todo queda desactivado.
return [
    'pdf_en_base' => (bool) env('PDF_EN_BASE', false),
    'clave' => env('CLAVE_PRUEBA'),
];
