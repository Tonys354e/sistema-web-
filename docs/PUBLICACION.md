# Publicación de prueba

Copia del sistema para que el docente lo revise por Internet (Render, plan gratuito).

- `render.yaml` crea el servicio web y la base. Solo pide `CLAVE_PRUEBA` (8 caracteres o más), la contraseña de las cuentas de ejemplo.
- Cuentas: `mpartes`, `sgeneral`, `trabajador` y `admin`.
- El alojamiento gratuito ofrece PostgreSQL, no MySQL. Las clases de `app/Database` hacen que las búsquedas se comporten igual. La instalación normal sigue en MySQL.
- Los PDF se copian a la tabla `archivo_prueba`, porque el disco del servicio se borra al dormir.
- No se envían correos.
- Render elimina la base gratuita a los 30 días.
