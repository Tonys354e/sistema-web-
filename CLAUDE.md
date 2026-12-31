# CLAUDE.md

Proyecto: sistema web de trámite documentario interno de Cáritas Abancay (Laravel 13 + MySQL/MariaDB).

- La especificación completa está en `docs/SPEC.md`. Léela antes de escribir código y síguela como fuente de verdad.
- Trabaja por hitos (SPEC §21). Al terminar cada hito: `php artisan test` en verde y un commit.
- No inventes reglas de negocio. Si algo no está en SPEC.md, deja `// TODO(SPEC): …` y pregunta.
- Código de dominio, interfaz y mensajes en español. Zona horaria America/Lima.
- Toda acción sobre un documento pasa por un servicio, dentro de una transacción, y escribe en `historial` con `HistorialService`.
- Nunca borrar físicamente documentos, usuarios, trabajadores ni historial.
- Los PDF van en el disco privado y se descargan solo tras autorizar con `DocumentoPolicy`.
