# SPEC.md — Sistema web de trámite documentario interno de Cáritas Abancay

> **Para Claude Code:** este archivo es la única fuente de verdad para construir el sistema. Si algo del código contradice este documento, manda este documento. Si encuentras un caso que este documento no resuelve, **no inventes una regla de negocio**: deja un `// TODO(SPEC): …` y pregunta.
>
> Origen: informe de prácticas v11 («Listo para programar», 10/12/2026), secciones 9 a 11, y el script `caritas_tramite_mysql.sql` probado en MariaDB 10.11. Las decisiones que este documento agrega para poder programar están marcadas con **[Decisión de implementación]**.

---

## Índice

1. Contexto y objetivo
2. Alcance
3. Glosario mínimo
4. Las 8 reglas reales de Cáritas (no negociables)
5. Roles, papeles y permisos
6. Requisitos funcionales (RF)
7. Requisitos no funcionales (RNF)
8. Reglas de negocio (RN) y restricciones (RES)
9. Estados del documento y transiciones
10. Casos de uso con flujos
11. Modelo de datos
12. Script SQL completo (referencia)
13. Arquitectura y stack
14. Convenciones de programación (Laravel)
15. Rutas, controladores y servicios
16. Pantallas (a partir de los prototipos)
17. Numeración correlativa anual
18. Historial (auditoría)
19. Notificaciones
20. Datos iniciales y puesta en marcha
21. Orden de implementación (hitos)
22. Casos de prueba y criterios de aceptación
23. Fuera de alcance y preguntas abiertas

---

## 1. Contexto y objetivo

**Institución:** Cáritas Abancay (Abancay, Apurímac, Perú), institución privada sin fines de lucro.
**Autor del proyecto:** Antony Dany López Pérez, practicante de Ingeniería de Sistemas e Informática (UTEA), área de Informática.

**Situación actual (AS-IS).** Mesa de Partes anota cada documento que llega en un cuaderno (N.º, fecha, documento, remite, asunto y «firma», donde en realidad se anota para quién es; nadie firma la recepción). Fotocopia el documento y guarda la copia. Lleva el original a Secretaría General (piso 2), donde el secretario general escribe a mano el **proveído** sobre el papel y decide quién es el **Responsable Principal** y quiénes reciben **copia informativa**. Mesa de Partes recoge el documento. Nadie avisa a los trabajadores: se enteran cuando pasan por Mesa de Partes. El responsable atiende el documento, lo guarda en sus fólderes y nunca se registra cuándo terminó.

Problemas que el sistema resuelve:

| Código | Problema | Cómo lo resuelve el sistema |
|---|---|---|
| P1 | Registro a mano, sin proveído ni estado | Registro digital con correlativo automático, responsable y estado |
| P2 | Observaciones y rechazos solo verbales | Constancia de observación/rechazo con motivo y fecha |
| P3 | Nadie avisa al destinatario | Bandeja «Mis documentos» + correo al derivar |
| P4 | Proveído solo en papel | Proveído digital guardado en la derivación y el historial |
| P5 | No se sabe cuándo terminó la atención | «Marcar como atendido» obligatorio con fecha de cierre |
| P6 | Para saber dónde está un documento hay que preguntar | Búsqueda por varios criterios y recorrido completo |

**Objetivo del software.** Que en todo momento se sepa, de cada documento que ingresa por Mesa de Partes: quién lo registró, qué ordenó Secretaría General, quién es el responsable, quiénes fueron informados, en qué estado está y cuándo se cerró.

**Volumen esperado:** ~470 documentos/año (≈39/mes). Diseñar para 5 000 documentos (≈10 años) con respuesta < 3 s.

**Usuarios:** 10 áreas en 3 pisos y un edificio de enfrente (ver §20). Pocos usuarios concurrentes; hosting compartido.

**El documento físico sigue siendo el original.** El sistema registra y avisa; no reemplaza el papel ni usa firma digital.

---

## 2. Alcance

**Dentro del alcance**
- Registro de documentos que ingresan por Mesa de Partes, con correlativo anual y PDF opcional.
- Constancia de observaciones y rechazos (sin número).
- Proveído digital y derivación a un Responsable Principal y a cero o más Destinatarios Informativos, con avisos.
- Bandeja de cada usuario, registro de la atención y de respuestas/informes.
- Búsqueda, historial del recorrido e indicador de antigüedad.
- Administración de usuarios, roles, áreas, trabajadores y proyectos.

**Fuera del alcance** (no programar)
- Mesa de partes virtual para el público; página web institucional.
- Firma digital; reemplazo del documento físico.
- Gestión del archivo central; plazos con alertas de vencimiento.
- Integraciones (contabilidad, logística); app móvil nativa.
- Digitalizar registros antiguos del cuaderno (solo se continúa su numeración).
- Recuperación de contraseña por correo (la restablece el Administrador TI). **[Decisión de implementación]**
- Re-derivar o reasignar un documento ya derivado (no existe en la institución).

---

## 3. Glosario mínimo

| Término | Significado en el código |
|---|---|
| Documento | Fila de `documento`: un ingreso aceptado por Mesa de Partes, con código `NNNN-AAAA`. |
| Observación de ingreso | Fila de `observacion_ingreso`: documento observado o rechazado. **No es un documento** y no tiene número. |
| Proveído | Texto de la instrucción de Secretaría General (`derivacion.proveido`). |
| Derivación | Acto único de Secretaría General sobre un documento: proveído + destinatarios. |
| Responsable Principal | Destinatario `tipo='Principal'`. Recibe el original completo, atiende, responde y cierra. Exactamente uno. |
| Destinatario Informativo | Destinatario `tipo='Informativo'`. Recibe solo la copia de la primera cara. No firma, no atiende, no responde. |
| Bandeja / Mis documentos | Lista de documentos en los que el usuario es Principal o Informativo. |
| Antigüedad | Días transcurridos desde el registro y desde la derivación. Indicador, nunca «vencido». |

---

## 4. Las 8 reglas reales de Cáritas (no negociables)

Confirmadas con Mesa de Partes y Secretaría General. Todo el diseño parte de aquí.

| # | Regla real | Cómo se refleja en el sistema |
|---|---|---|
| R1 | **Mesa de Partes recibe, verifica, solicita correcciones y registra solo lo aceptado; conserva una copia.** | Solo el rol Mesa de Partes crea `documento` y `observacion_ingreso`. La copia física es práctica de Mesa de Partes (el sistema muestra un recordatorio tras registrar). RN-01, RN-09. |
| R2 | **Secretaría General hace el proveído y asigna.** | Solo el rol Secretaría General crea `derivacion` y `destinatario`. RN-06. |
| R3 | **El Responsable Principal recibe el documento completo.** | El Principal ve datos, proveído, PDF y recorrido. RN-03. |
| R4 | **Las copias informativas son solo la primera cara y no generan obligación.** | El Informativo ve solo datos + proveído (sin PDF, sin botones de atender/responder). No se registra «visto» para él. RN-04. |
| R5 | **El responsable conserva el documento después de atenderlo; no lo devuelve.** | No existe estado «Devuelto» ni «Archivado en Mesa de Partes». El cierre es «Atendido». RN-09. |
| R6 | **Mesa de Partes y Secretaría General ven todos los trámites y su historial.** | Política: estos dos roles pueden ver cualquier documento e historial (ver ≠ modificar). RNF-02. |
| R7 | **Los responsables solo ven lo que se les asignó.** | Para cualquier otro usuario, búsqueda y detalle filtran por `destinatario`. RNF-02. |
| R8 | **Observado/rechazado es distinto de aceptado.** | Tabla separada `observacion_ingreso`, sin correlativo y sin flujo. RN-01. |

Además, confirmado por la institución: **marcar como atendido es obligatorio** para cerrar (RN-05) y la **numeración es anual con el año en el código** (propuesta aceptada para implementar, RN-02).

---

## 5. Roles, papeles y permisos

### 5.1 Roles de cuenta (tabla `rol`, uno por usuario)

| Rol | Quién | Puede |
|---|---|---|
| **Mesa de Partes** | Encargada de Mesa de Partes (piso 1) | Ver todos los documentos e historial. Registrar documentos, corregirlos mientras estén «Registrado», adjuntar PDF, registrar observaciones/rechazos. **No deriva.** |
| **Secretaría General** | Secretario general (piso 2) | Ver todos los documentos e historial. Bandeja de registrados. Registrar proveído y derivar. Registrar y editar proyectos, y asignarles trabajadores. **No modifica datos del registro.** |
| **Trabajador** | Personal de las 10 áreas | Bandeja «Mis documentos», búsqueda limitada a sus documentos. |
| **Administrador TI** | Área de Informática | Usuarios, roles (solo lectura de los 4 roles **[Decisión]**), áreas, trabajadores, proyectos. **No participa en el trámite** (no ve documentos ajenos). |

### 5.2 Papeles por documento (tabla `destinatario`)

Cualquier usuario, **sea cual sea su rol**, puede ser Responsable Principal o Destinatario Informativo de un documento (RN-12). Por eso **todos** los roles tienen el menú «Mis documentos».

### 5.3 Separación de funciones

Mesa de Partes registra pero no deriva; Secretaría General deriva pero no edita el registro; solo el Responsable Principal cierra; el Administrador TI gestiona cuentas pero no actúa en el trámite.

### 5.4 Matriz de permisos (implementar en `DocumentoPolicy` + middleware de rol)

| Acción | Mesa de Partes | Secretaría General | Principal del doc. | Informativo del doc. | Otro usuario / Admin TI |
|---|---|---|---|---|---|
| Ver lista/búsqueda de todos los documentos | ✅ | ✅ | — | — | — |
| Ver ficha (datos) | ✅ | ✅ | ✅ | ✅ | ❌ 403 |
| Ver proveído y destinatarios | ✅ | ✅ | ✅ | ✅ | ❌ |
| Ver historial / recorrido | ✅ | ✅ | ✅ | ❌ | ❌ |
| Ver respuestas | ✅ | ✅ | ✅ | ❌ | ❌ |
| Descargar PDF del documento | ✅ | ✅ | ✅ | ❌ | ❌ |
| Descargar PDF de respuesta | ✅ | ✅ | ✅ | ❌ | ❌ |
| Registrar documento | ✅ | ❌ | — | — | ❌ |
| Corregir datos (solo «Registrado») | ✅ | ❌ | ❌ | ❌ | ❌ |
| Adjuntar PDF posterior (no «Atendido») | ✅ | ❌ | ❌ | ❌ | ❌ |
| Registrar observación/rechazo | ✅ | ❌ | — | — | ❌ |
| Ver observaciones de ingreso | ✅ | ✅ | — | — | ❌ |
| Derivar (solo «Registrado», una vez) | ❌ | ✅ | ❌ | ❌ | ❌ |
| Registrar respuesta (solo «Derivado») | ❌* | ❌* | ✅ | ❌ | ❌ |
| Marcar como atendido (solo «Derivado») | ❌* | ❌* | ✅ | ❌ | ❌ |
| Proyectos y asignación de trabajadores (`/admin/proyectos`) | ❌ | ✅ | — | — | Solo Admin TI |
| Resto de la administración (`/admin/*`) | ❌ | ❌ | — | — | Solo Admin TI |

\* Salvo que ese mismo usuario sea el Principal del documento: el permiso de atender/responder depende del **papel**, no del rol.

El acceso directo por URL a algo no permitido devuelve **403** (CP-10, CP-11). Los botones no permitidos **no se muestran**.

---

## 6. Requisitos funcionales (RF)

| Código | Requisito («El sistema debe…») | Prioridad | CU | Pruebas |
|---|---|---|---|---|
| RF-01 | Autenticar al usuario con su cuenta personal y mostrarle solo las opciones de su rol. | Alta | CU-01 | CP-01, CP-02 |
| RF-02 | Permitir al Administrador TI crear, modificar, activar y desactivar cuentas de usuario, roles y áreas. | Alta | CU-08 | CP-17, CP-24 |
| RF-03 | Permitir registrar trabajadores con cargo, área (de la que se deriva la ubicación) y correo. | Alta | CU-09 | CP-18 |
| RF-04 | Permitir registrar proyectos aprobados y asignarles uno o más trabajadores. | Media | CU-09 | CP-18 |
| RF-05 | Permitir a Mesa de Partes registrar un documento con tipo, número del documento, remitente, asunto, dirigido a, fecha de recepción y proyecto (opcional). | Alta | CU-02 | CP-03 |
| RF-06 | Asignar a cada documento el siguiente correlativo del año y su código (p. ej. 0394-2026). | Alta | CU-02 | CP-03, CP-04, CP-05 |
| RF-07 | Permitir adjuntar un PDF de hasta 10 MB al registrar o después. | Media | CU-02 | CP-06 |
| RF-08 | Permitir registrar la observación o el rechazo con motivo y fecha, sin número correlativo. | Media | CU-02 | CP-07 |
| RF-09 | Permitir a Secretaría General registrar el proveído y derivar a un único Responsable Principal y a cero o más Destinatarios Informativos. | Alta | CU-03 | CP-08, CP-09, CP-10, CP-23 |
| RF-10 | Avisar a cada involucrado de una derivación en su bandeja y por correo. | Alta | CU-03, CU-04 | CP-09, CP-25 |
| RF-11 | Mostrar al Principal solo sus documentos asignados y al Informativo solo datos y proveído de los documentos de los que recibió copia; registrar la fecha de la primera consulta del Principal. | Alta | CU-04 | CP-13, CP-19 |
| RF-12 | Permitir al Principal marcar el documento como atendido y registrar la fecha de cierre. | Alta | CU-05 | CP-11, CP-12 |
| RF-13 | Permitir al Principal registrar respuestas o informes asociados al documento. | Media | CU-06 | CP-20, CP-26 |
| RF-14 | Permitir buscar por número, remitente, asunto, trabajador, proyecto, rango de fechas o estado. | Alta | CU-07 | CP-13, CP-15 |
| RF-15 | Mostrar el recorrido completo de un documento con fechas y responsables. | Alta | CU-07 | CP-21 |
| RF-16 | Registrar en el historial cada acción sobre un documento, con usuario, fecha y hora. | Alta | CU-02, 03, 05, 06 | CP-03, CP-09, CP-12 |
| RF-17 | Mostrar el tiempo transcurrido desde el registro y desde la derivación como indicador de antigüedad. | Media | CU-04, CU-07 | CP-22 |

---

## 7. Requisitos no funcionales (RNF, ISO/IEC 25010:2023)

| Código | Característica | Requisito medible | Cómo implementarlo | Prueba |
|---|---|---|---|---|
| RNF-01 | Seguridad (autenticidad) | Hash bcrypt; sesión vence a los 30 min sin actividad; bloqueo 15 min tras 5 intentos fallidos seguidos; solo HTTPS. | `Hash::make`; `SESSION_LIFETIME=30`; `RateLimiter` con clave `login:{nombre_usuario}`, 5 intentos, 900 s; `URL::forceScheme('https')` en producción. | CP-01, CP-02 |
| RNF-02 | Seguridad (confidencialidad) | Visibilidad según §5.4; los PDF no tienen enlace público. | `DocumentoPolicy`; disco `local` privado; descarga por ruta protegida. | CP-11, CP-13, CP-14 |
| RNF-03 | Seguridad (no repudio) | 100 % de las acciones quedan en historial con su usuario; el historial no se edita ni borra. | `HistorialService` único; modelo `Historial` lanza excepción en `updating`/`deleting`; sin rutas de edición. | CP-03, CP-09, CP-12, CP-21 |
| RNF-04 | Seguridad (integridad) | El código nunca se repite, incluso con registros simultáneos; documentos y usuarios con historial no se eliminan. | Transacción + `lockForUpdate()` sobre `correlativo_anual`; UNIQUE en BD; sin acciones de borrado. | CP-05, CP-17 |
| RNF-05 | Eficiencia | Búsquedas y bandejas < 3 s con 5 000 documentos. | Índices del script; paginación (20 por página); eager loading. | CP-15 |
| RNF-06 | Fiabilidad (disponibilidad) | ≥ 99 % del horario laboral mensual. | Responsabilidad del hosting. | Reporte del hosting |
| RNF-07 | Fiabilidad (recuperabilidad) | Copia diaria automática en hosting; semanal de BD + PDF en disco externo; restauración probada. | Documentar procedimiento en `docs/respaldo.md`; opcional comando `php artisan respaldo:crear`. | CP-16 |
| RNF-08 | Capacidad de aprendizaje | Tras 1 h de capacitación, Mesa de Partes registra un documento en < 2 min. | Formularios cortos, foco inicial, valores por defecto (fecha = hoy). | Aceptación |
| RNF-09 | Adaptabilidad | Chrome, Edge, Firefox actuales; computadora y teléfono. | Bootstrap 5 responsive. | Aceptación |
| RNF-10 | Mantenibilidad | MVC en capas y módulos; migraciones versionadas; Git; manual técnico. | Estructura de §13–§15. | Revisión |

---

## 8. Reglas de negocio (RN) y restricciones (RES)

| Código | Regla | Dónde se valida |
|---|---|---|
| RN-01 | Mesa de Partes verifica y solicita correcciones. Solo los aceptados entran al flujo con correlativo; observados/rechazados se registran aparte, sin número. | `ObservacionController`, `RegistroDocumentoService` |
| RN-02 | Correlativo que se reinicia el 1 de enero; código `NNNN-AAAA`. En el año de implantación continúa la numeración del cuaderno. | `RegistroDocumentoService`, `correlativo_anual` |
| RN-03 | Cada derivación tiene exactamente un Principal y cero o más Informativos. | `DerivacionService` (al menos uno) + UNIQUE `uk_un_principal` (máximo uno) |
| RN-04 | Los Informativos reciben solo copia de la primera cara; no firman, no atienden ni responden. | `DocumentoPolicy`, vistas |
| RN-05 | Solo el Principal puede marcar como atendido; es obligatorio para cerrar. | `DocumentoPolicy::atender`, `AtencionService` |
| RN-06 | Solo Secretaría General proveé y asigna. Una sola derivación por documento. | Middleware de rol, UNIQUE `derivacion.id_documento`, estado = «Registrado» |
| RN-07 | Mesa de Partes corrige datos solo en «Registrado»; la corrección va al historial (con valores antes/después). Un documento no se elimina. | `DocumentoController@update`, `HistorialService` |
| RN-08 | Sin plazo obligatorio; el tiempo es solo indicador. | Vistas (nunca mostrar «vencido» ni rojo de alarma) |
| RN-09 | Mesa de Partes conserva copia; el Principal conserva el original y no lo devuelve. | Textos de ayuda; no hay estado de devolución |
| RN-10 | Usuarios y trabajadores con historial no se eliminan; solo se desactivan. | Sin acciones de borrado en admin **[Decisión: ningún borrado físico en ningún catálogo]** |
| RN-11 | El Principal debe ser un trabajador con cuenta (`usuario`) **activa** y trabajador activo. Los Informativos pueden no tener cuenta (reciben papel). | `DerivacionService`, lista del formulario |
| RN-12 | Todo usuario tiene «Mis documentos». Un documento aparece como **nuevo** si se derivó después del ingreso anterior del usuario. | `BandejaController` (ver §16.4) |
| RN-13 | Respuestas solo mientras el documento está «Derivado». Un «Atendido» ya no se modifica. | `RespuestaController`, Policy |
| RN-14 | Si falla el correo, la derivación se conserva; el aviso queda en bandeja y el error se registra para el Admin TI. | Notificación en cola, `afterCommit`, log + `failed_jobs` |
| RN-15 | No se puede desactivar un trabajador (ni su cuenta) que es Principal de documentos «Derivado»; se muestra la lista de pendientes. | `TrabajadorController`/`UsuarioController` |

| Código | Restricción |
|---|---|
| RES-01 | PHP 8.3+ con Laravel 13; MySQL 8.4 o MariaDB 10.11+; hosting compartido con Apache. |
| RES-02 | Costo ≤ S/ 1,012.00 (sin licencias de pago). |
| RES-03 | Un solo desarrollador, 4 meses. |
| RES-04 | Solo navegador, sin instalar programas. |
| RES-05 | Datos personales conforme a la Ley N.º 29733. |
| RES-06 | El físico sigue siendo el original; sin firma digital. |
| RES-07 | Hosting con SSH, Composer, cron y SMTP. |

---

## 9. Estados del documento y transiciones

```
             (Mesa de Partes: CU-02)          (Secretaría General: CU-03)        (Responsable Principal: CU-05)
  [ingreso] ───────────────────────▶ Registrado ─────────────────────────▶ Derivado ─────────────────────────▶ Atendido (final)
                                       │  ▲                                  │  ▲
                                       └──┘ corregir datos / adjuntar PDF    └──┘ registrar respuesta (0..n) / primera consulta
```

| Estado | Entra por | Acciones permitidas | Sale a |
|---|---|---|---|
| `Registrado` | Registro de Mesa de Partes | Corregir datos, adjuntar PDF (Mesa de Partes); derivar (Secretaría General) | `Derivado` |
| `Derivado` | Derivación | Adjuntar PDF (Mesa de Partes); registrar respuestas, marcar atendido (Principal) | `Atendido` |
| `Atendido` | Marcar como atendido | Solo consulta | — (final) |

- No hay transiciones hacia atrás, ni anulación, ni re-derivación.
- `fecha_cierre` se llena solo al pasar a `Atendido`.
- **Observado / Rechazado no son estados de `documento`**: son el campo `tipo` de `observacion_ingreso`. Nunca crear un `documento` para ellos.
- Implementar el estado como `enum` PHP `App\Enums\EstadoDocumento` con método `puedeTransicionarA()`; cada servicio verifica el estado actual **dentro de la transacción** (con `lockForUpdate()` sobre la fila del documento) antes de cambiarlo.

---

## 10. Casos de uso con flujos

### CU-01 Iniciar sesión — todos
**Pre:** cuenta activa. **Flujo:** 1) abre el sistema; 2) formulario; 3) usuario y contraseña; 4) valida credenciales y que `usuario.estado` y `trabajador.estado` sean «Activo»; 5) guarda el valor anterior de `ultimo_acceso` en sesión como `acceso_previo`, actualiza `ultimo_acceso = now()` y muestra el menú del rol.
**Alternos:** 4a) credenciales incorrectas → mensaje genérico, reintento; 4b) cuenta desactivada → «Comuníquese con el Administrador TI»; 4c) 5 fallos seguidos → bloqueo 15 min.
**Post:** sesión iniciada, `ultimo_acceso` actualizado. **[Decisión]** Si `debe_cambiar_contrasena = 1`, redirigir a `/perfil/contrasena` hasta cambiarla.

### CU-02 Revisar y registrar ingreso de documento — Mesa de Partes
**Pre:** rol Mesa de Partes; documento físico entregado.
**Flujo:** 1) revisa que esté completo y bien redactado; 2) «Nuevo registro»; 3) ingresa fecha de recepción*, tipo*, N.º del documento, remitente*, asunto*, dirigido a, proyecto (opcional); 4) adjunta PDF (opcional); 5) confirma; 6) el sistema valida, genera correlativo, guarda, estado «Registrado», historial `REGISTRO`, aparece en bandeja de Secretaría General; 7) pantalla de confirmación grande con el código («Anote 0394-2026 en el documento y archive su copia»).
**Alternos:** 1a) no cumple → «Registrar observación»: tipo (Observado/Rechazado)*, tipo de documento*, remitente*, asunto, motivo* → se guarda en `observacion_ingreso` sin número; Mesa de Partes lo comunica al remitente. 4a) sin escáner → sin PDF. 4b) no es PDF o > 10 MB → se rechaza el archivo con mensaje y **se conservan los demás datos** (old input). 8a) adjuntar PDF después → historial `PDF_ADJUNTO`. 8b) corregir datos mientras «Registrado» → historial `CORRECCION` con campos cambiados.
**Validaciones:** `fecha_recepcion` ≤ hoy; `remitente` ≤150; `asunto` ≤255; `numero_documento` ≤60; `dirigido_a` ≤150; PDF `mimes:pdf|max:10240`.

### CU-03 Registrar proveído y derivar — Secretaría General
**Pre:** rol Secretaría General; documento «Registrado».
**Flujo:** 1) abre su bandeja de registrados (más antiguos primero); 2) abre un documento y revisa datos y PDF; 3) escribe el proveído*; 4) elige **un** Responsable Principal* entre trabajadores activos con usuario activo (filtro por área o proyecto); 5) opcionalmente elige uno o más Informativos (cualquier trabajador activo, con o sin cuenta, distinto del Principal); 6) confirma; 7) en una transacción: crea `derivacion`, `destinatario`s, estado → «Derivado», historial `DERIVACION` (detalle: Principal e informados); tras el commit, envía avisos.
**Alternos:** 4a) sin Principal → no deja confirmar; 5a) sin informados → continúa; 7a) trabajador sin correo → solo bandeja; 7b) falla el correo → derivación se conserva, error registrado (RN-14). Si el documento ya no está «Registrado» (otro usuario derivó) → mensaje y no se guarda.

### CU-04 Consultar documento asignado — Principal / Informativo (cualquier rol)
**Flujo:** 1) «Mis documentos», nuevos resaltados; 2) lista solo documentos donde el usuario es destinatario, con su papel; 3) abre uno; 4) Principal: datos, proveído, PDF, respuestas y recorrido. Informativo: solo datos y proveído, con el aviso «Usted recibió copia informativa de la primera cara. No requiere atender ni responder.»; 5) si es Principal y `fecha_visto` es NULL → se guarda `fecha_visto = now()` (historial `CONSULTA_PRINCIPAL`); 6) indicación «Recoja el original completo en Mesa de Partes» / «Recoja la copia de la primera cara en Mesa de Partes».
**Alterno:** 2a) sin documentos → mensaje informativo. **Post:** el estado no cambia.

### CU-05 Atender documento — Responsable Principal
**Pre:** documento «Derivado» y el usuario es su Principal.
**Flujo:** 1) consulta (CU-04); 2) atiende; 3) extensión «Solicita respuesta» → CU-06; 4) guarda el físico en sus fólderes; 5) «Marcar como atendido» + comentario opcional, con confirmación («Esta acción cierra el trámite y no se puede deshacer»); 6) estado «Atendido», `fecha_cierre = now()`, historial `ATENCION` (detalle = comentario).
**Alterno:** 5a) aún no termina → sigue «Derivado», se muestra antigüedad.

### CU-06 Registrar respuesta o informe — Responsable Principal
**Pre:** Principal del documento; estado «Derivado».
**Flujo:** 1) «Registrar respuesta»; 2) tipo* (Oficio, Informe, Carta, Otro), número, fecha*, destinatario, descripción; 3) PDF opcional (≤10 MB); 4) confirma; 5) se asocia al documento, historial `RESPUESTA`. Un documento puede tener 0..n respuestas. **No** cambia el estado.

### CU-07 Buscar documentos y consultar recorrido — todos
**Flujo:** 1) «Búsqueda»; 2) criterios: código/número, remitente, asunto (texto completo), trabajador (destinatario), proyecto, rango de fechas de recepción, estado; 3) resultados **filtrados por permiso** (§5.4), con estado y antigüedad, paginados; 4) abre uno; 5) ficha + recorrido (registro, derivación, consultas, respuestas, atención) con fechas y usuarios.
**Alterno:** 3a) sin resultados → mensaje. **Post:** no modifica datos. Admin TI no tiene esta opción.

### CU-08 Gestionar usuarios, roles y áreas — Administrador TI
**Flujo:** áreas (nombre, ubicación, estado); crear cuenta para un trabajador ya registrado (nombre de usuario, contraseña inicial, rol); activar/desactivar cuentas; restablecer contraseña (marca `debe_cambiar_contrasena`).
**Alternos:** 3a) nombre de usuario repetido → aviso; 4a) desactivar a quien es Principal de documentos «Derivado» → impedido y se listan (RN-15). No existe «eliminar».

### CU-09 Gestionar trabajadores y proyectos — Administrador TI (y Secretaría General, solo proyectos)
**Flujo:** registrar trabajador (nombres, apellidos, cargo, área, correo); registrar proyecto (nombre, descripción, fecha de aprobación, estado); asignar trabajadores a proyectos (un trabajador puede estar en varios). Proyectos 1, 2 y 3 son ambientes de **una sola área** «Proyectos».
**Alterno:** desactivar trabajador → misma validación RN-15.

---

## 11. Modelo de datos

14 tablas de negocio, 3FN. Nombres en singular, claves `id_<tabla>`, sin `created_at/updated_at`.

| Tabla | Propósito | Relaciones clave |
|---|---|---|
| `rol` | 4 roles fijos | 1—N `usuario` |
| `area` | 10 áreas y ubicación | 1—N `trabajador` |
| `trabajador` | Personal que puede recibir documentos | N—1 `area`; 1—0..1 `usuario`; N—M `proyecto` |
| `usuario` | Cuenta de acceso | 1—1 `trabajador` (UNIQUE), N—1 `rol` |
| `proyecto` | Proyectos aprobados | N—M `trabajador` |
| `trabajador_proyecto` | Asignación N—M | PK compuesta |
| `tipo_documento` | Catálogo | 1—N `documento`, `observacion_ingreso` |
| `documento` | Ingreso aceptado | N—1 tipo, usuario registrador, proyecto (nullable); 1—0..1 `derivacion`; 1—N `respuesta`, `historial` |
| `correlativo_anual` | Último número por año | — |
| `observacion_ingreso` | Observados / rechazados | N—1 usuario, tipo |
| `derivacion` | Proveído (una por documento) | 1—1 documento (UNIQUE) ; 1—N destinatario |
| `destinatario` | Principal / Informativo | N—1 derivacion, trabajador; máx. 1 Principal por derivación |
| `respuesta` | Respuestas/informes del Principal | N—1 documento, trabajador |
| `historial` | Auditoría inmutable | N—1 documento, usuario |

Puntos finos:
- `documento.codigo_registro` es **columna generada** (`CONCAT(LPAD(numero_registro,4,'0'),'-',anio)`); nunca se escribe desde PHP (excluir de `$fillable`). Ojo: `LPAD(x, 4, '0')` recorta a 4 caracteres, así que un número mayor que 9999 daría un código erróneo. Con ~470/año no ocurre, pero el servicio debe lanzar una excepción si `numero_registro > 9999`.
- `destinatario.principal_de` es columna generada `IF(tipo='Principal', id_derivacion, NULL)` con UNIQUE: impide un segundo Principal. Excluir de `$fillable`.
- `destinatario` relaciona **trabajador**, no usuario. La bandeja se obtiene con `usuario.id_trabajador`.
- `respuesta.id_trabajador` = trabajador del Principal que la registra.
- «Ubicación» del trabajador = `area.ubicacion` (no hay columna propia).

### 11.1 Ajustes aprobados para las migraciones **[Decisión de implementación]**

El script de §12 es la referencia probada. Las migraciones de Laravel deben reproducirlo **más** estos cambios mínimos, necesarios para lo que el informe ya pide:

1. `usuario.debe_cambiar_contrasena TINYINT(1) NOT NULL DEFAULT 1` — el informe exige cambiar la contraseña inicial en el primer ingreso.
2. `respuesta.tipo` se valida en PHP contra `['Oficio','Informe','Carta','Otro']` (sigue siendo VARCHAR(40)).
3. `historial.detalle` se amplía a `TEXT` — las correcciones (RN-07) guardan valores antes/después y no caben en 255.
4. Tablas técnicas de Laravel: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. **Eliminar** la migración por defecto de `users`/`password_reset_tokens`.
5. No se usa columna `remember_token` (no hay «Recordarme»).

---

## 12. Script SQL completo (referencia, v11, probado en MariaDB 10.11)

> Se copia sin cambios. Los ajustes de §11.1 van en las migraciones, no aquí. Archivo también disponible como `caritas_tramite_mysql.sql` en esta carpeta.

```sql
-- =====================================================================
-- Sistema web de gestión, seguimiento y trazabilidad del trámite
-- documentario interno – Cáritas Abancay
-- Script de creación de la base de datos (MySQL 8.4 / MariaDB 10.11+) – aplicación PHP 8.3 + Laravel 13
-- Probado en MariaDB 10.11
-- Corresponde al modelo de datos de la sección 9.10 (Figura 10).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS caritas_tramite
  CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE caritas_tramite;

-- ---------- Catálogos y seguridad ----------
CREATE TABLE rol (
  id_rol        INT AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(40)  NOT NULL UNIQUE,
  descripcion   VARCHAR(150)
) ENGINE=InnoDB;

CREATE TABLE area (
  id_area       INT AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(80)  NOT NULL UNIQUE,
  ubicacion     VARCHAR(60)  NOT NULL,             -- Piso 1, Piso 2, Piso 3, Edificio de al frente
  estado        ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB;

CREATE TABLE trabajador (
  id_trabajador INT AUTO_INCREMENT PRIMARY KEY,
  id_area       INT NOT NULL,
  nombres       VARCHAR(80)  NOT NULL,
  apellidos     VARCHAR(80)  NOT NULL,
  cargo         VARCHAR(80),
  correo        VARCHAR(120),
  estado        ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  CONSTRAINT fk_trabajador_area FOREIGN KEY (id_area) REFERENCES area(id_area)
) ENGINE=InnoDB;

CREATE TABLE usuario (
  id_usuario      INT AUTO_INCREMENT PRIMARY KEY,
  id_trabajador   INT NOT NULL UNIQUE,              -- un trabajador tiene como máximo una cuenta
  id_rol          INT NOT NULL,
  nombre_usuario  VARCHAR(40)  NOT NULL UNIQUE,
  contrasena_hash VARCHAR(255) NOT NULL,            -- nunca se guarda la contraseña en texto plano
  estado          ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  ultimo_acceso   DATETIME NULL,
  CONSTRAINT fk_usuario_trabajador FOREIGN KEY (id_trabajador) REFERENCES trabajador(id_trabajador),
  CONSTRAINT fk_usuario_rol        FOREIGN KEY (id_rol)        REFERENCES rol(id_rol)
) ENGINE=InnoDB;

CREATE TABLE proyecto (
  id_proyecto      INT AUTO_INCREMENT PRIMARY KEY,
  nombre           VARCHAR(150) NOT NULL,
  descripcion      TEXT,
  fecha_aprobacion DATE,
  estado           ENUM('En ejecución','Concluido') NOT NULL DEFAULT 'En ejecución'
) ENGINE=InnoDB;

CREATE TABLE trabajador_proyecto (
  id_trabajador    INT NOT NULL,
  id_proyecto      INT NOT NULL,
  fecha_asignacion DATE NOT NULL,
  PRIMARY KEY (id_trabajador, id_proyecto),
  CONSTRAINT fk_tp_trabajador FOREIGN KEY (id_trabajador) REFERENCES trabajador(id_trabajador),
  CONSTRAINT fk_tp_proyecto   FOREIGN KEY (id_proyecto)   REFERENCES proyecto(id_proyecto)
) ENGINE=InnoDB;

CREATE TABLE tipo_documento (
  id_tipo INT AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------- Trámite ----------
CREATE TABLE documento (
  id_documento        INT AUTO_INCREMENT PRIMARY KEY,
  numero_registro     INT  NOT NULL,                -- correlativo anual de Mesa de Partes (se reinicia cada año)
  anio                YEAR NOT NULL,
  codigo_registro     VARCHAR(12) GENERATED ALWAYS AS (CONCAT(LPAD(numero_registro, 4, '0'), '-', anio)) STORED,  -- ej. 0001-2026
  id_tipo             INT  NOT NULL,
  numero_documento    VARCHAR(60),                  -- ej. Oficio N.º 00582-2026
  remitente           VARCHAR(150) NOT NULL,
  asunto              VARCHAR(255) NOT NULL,
  dirigido_a          VARCHAR(150) NULL,            -- para quién es (como en el cuaderno)
  fecha_recepcion     DATE NOT NULL,
  ruta_pdf            VARCHAR(255) NULL,            -- PDF opcional
  estado              ENUM('Registrado','Derivado','Atendido') NOT NULL DEFAULT 'Registrado',
  id_usuario_registro INT NOT NULL,
  id_proyecto         INT NULL,
  fecha_registro      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_cierre        DATETIME NULL,
  CONSTRAINT uk_documento_numero UNIQUE (numero_registro, anio),   -- numeración anual (propuesta)
  CONSTRAINT uk_documento_codigo UNIQUE (codigo_registro),
  CONSTRAINT fk_documento_tipo     FOREIGN KEY (id_tipo)             REFERENCES tipo_documento(id_tipo),
  CONSTRAINT fk_documento_usuario  FOREIGN KEY (id_usuario_registro) REFERENCES usuario(id_usuario),
  CONSTRAINT fk_documento_proyecto FOREIGN KEY (id_proyecto)         REFERENCES proyecto(id_proyecto),
  INDEX idx_documento_remitente (remitente),
  INDEX idx_documento_estado (estado),
  FULLTEXT INDEX ftx_documento_asunto (asunto)
) ENGINE=InnoDB;

-- Control del correlativo anual: se bloquea con SELECT ... FOR UPDATE al registrar.
-- Permite fijar el número inicial del año de implantación (continuar el cuaderno).
CREATE TABLE correlativo_anual (
  anio          YEAR PRIMARY KEY,
  ultimo_numero INT  NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE observacion_ingreso (
  id_observacion INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario     INT NOT NULL,
  id_tipo        INT NOT NULL,
  remitente      VARCHAR(150) NOT NULL,
  asunto         VARCHAR(255),
  tipo           ENUM('Observado','Rechazado') NOT NULL,
  motivo         TEXT NOT NULL,
  fecha          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_obs_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
  CONSTRAINT fk_obs_tipo    FOREIGN KEY (id_tipo)    REFERENCES tipo_documento(id_tipo)
) ENGINE=InnoDB;

CREATE TABLE derivacion (
  id_derivacion    INT AUTO_INCREMENT PRIMARY KEY,
  id_documento     INT NOT NULL UNIQUE,             -- una sola derivación por documento
  id_usuario       INT NOT NULL,                    -- usuario de Secretaría General
  proveido         TEXT NOT NULL,
  fecha_derivacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_derivacion_documento FOREIGN KEY (id_documento) REFERENCES documento(id_documento),
  CONSTRAINT fk_derivacion_usuario   FOREIGN KEY (id_usuario)   REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;

CREATE TABLE destinatario (
  id_destinatario INT AUTO_INCREMENT PRIMARY KEY,
  id_derivacion   INT NOT NULL,
  id_trabajador   INT NOT NULL,
  tipo            ENUM('Principal','Informativo') NOT NULL,
  fecha_visto     DATETIME NULL,                   -- solo para el Responsable Principal
  -- columna técnica: vale id_derivacion solo para el Principal; su valor único impide un segundo Principal
  principal_de    INT AS (IF(tipo = 'Principal', id_derivacion, NULL)) STORED,
  CONSTRAINT uk_destinatario UNIQUE (id_derivacion, id_trabajador),
  CONSTRAINT uk_un_principal UNIQUE (principal_de),
  CONSTRAINT fk_dest_derivacion FOREIGN KEY (id_derivacion) REFERENCES derivacion(id_derivacion),
  CONSTRAINT fk_dest_trabajador FOREIGN KEY (id_trabajador) REFERENCES trabajador(id_trabajador)
) ENGINE=InnoDB;
-- Regla de negocio: cada derivación tiene exactamente un destinatario de tipo 'Principal'
-- (máximo uno: uk_un_principal; al menos uno: lo valida el servicio de derivación, módulo M3).

CREATE TABLE respuesta (
  id_respuesta  INT AUTO_INCREMENT PRIMARY KEY,
  id_documento  INT NOT NULL,
  id_trabajador INT NOT NULL,
  tipo          VARCHAR(40) NOT NULL,               -- oficio, informe, carta u otro
  numero        VARCHAR(60),
  fecha         DATE NOT NULL,
  destinatario  VARCHAR(150),
  descripcion   VARCHAR(255),
  ruta_pdf      VARCHAR(255) NULL,
  CONSTRAINT fk_respuesta_documento  FOREIGN KEY (id_documento)  REFERENCES documento(id_documento),
  CONSTRAINT fk_respuesta_trabajador FOREIGN KEY (id_trabajador) REFERENCES trabajador(id_trabajador)
) ENGINE=InnoDB;

CREATE TABLE historial (
  id_historial BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_documento INT NOT NULL,
  id_usuario   INT NOT NULL,
  accion       VARCHAR(40) NOT NULL,                -- REGISTRO, DERIVACION, RESPUESTA, ATENCION, ...
  detalle      VARCHAR(255),
  fecha_hora   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_historial_documento FOREIGN KEY (id_documento) REFERENCES documento(id_documento),
  CONSTRAINT fk_historial_usuario   FOREIGN KEY (id_usuario)   REFERENCES usuario(id_usuario),
  INDEX idx_historial_documento (id_documento, fecha_hora)
) ENGINE=InnoDB;

-- ---------- Datos iniciales ----------
INSERT INTO rol (nombre, descripcion) VALUES
  ('Mesa de Partes',     'Revisa y registra los documentos que ingresan'),
  ('Secretaría General', 'Registra el proveído, deriva los documentos y gestiona los proyectos'),
  ('Trabajador',         'Consulta y atiende los documentos asignados'),
  ('Administrador TI',   'Gestiona usuarios, roles, áreas, trabajadores y proyectos');

INSERT INTO area (nombre, ubicacion) VALUES
  ('Mesa de Partes', 'Piso 1'), ('Gerencia de Administración', 'Piso 1'), ('Jefatura de Contabilidad', 'Piso 1'),
  ('Tesorería', 'Piso 1'), ('Logística', 'Piso 1'), ('Secretaría General', 'Piso 2'), ('Pre-inversión', 'Piso 2'),
  ('Proyectos', 'Pisos 2 y 3, y edificio de al frente'), ('Infraestructura', 'Piso 3'), ('Asesoría Legal', 'Piso 3');

INSERT INTO tipo_documento (nombre) VALUES
  ('Oficio'), ('Oficio múltiple'), ('Solicitud'), ('Proyecto'), ('Informe'), ('Carta'), ('Otro');

-- Año de implantación: continuar la numeración del cuaderno (ajustar al último número anotado).
INSERT INTO correlativo_anual (anio, ultimo_numero) VALUES (2026, 393);
```

---

## 13. Arquitectura y stack

**Estilo:** cliente-servidor en 3 capas (presentación, lógica de negocio, datos) con MVC de Laravel. Las vistas nunca acceden a la BD; toda regla del trámite (numeración, permisos, historial, estados) vive en **servicios** de la capa de negocio. Los controladores solo validan (Form Requests), autorizan (Policies) y llaman a servicios.

| Capa | Tecnología |
|---|---|
| Cliente | Chrome, Edge, Firefox actuales |
| Presentación | Blade + Bootstrap 5 (vía Vite), JavaScript mínimo |
| Negocio | PHP 8.3+, Laravel 13 |
| Datos | MySQL 8.4 LTS o MariaDB 10.11+, InnoDB, utf8mb4_spanish_ci |
| Correo | SMTP del hosting con Laravel Notifications (cola `database`) |
| Pruebas | PHPUnit (incluido en Laravel) |
| Despliegue | Hosting compartido Apache + SSL + dominio .pe; cron para `schedule:run` y `queue:work --stop-when-empty` |
| Local | Laragon o XAMPP; Composer; Node (Vite); Mailpit para correos |

**Módulos**

| Módulo | Responsabilidad | CU |
|---|---|---|
| M1 Autenticación, usuarios y roles | Login, bloqueo, cambio de contraseña, cuentas, roles, áreas, middleware de rol | CU-01, CU-08 |
| M2 Registro de documentos | Registro, correlativo, PDF, correcciones, observaciones | CU-02 |
| M3 Proveído y derivación | Bandeja de Secretaría General, derivación, avisos | CU-03 |
| M4 Bandeja, atención y respuestas | Mis documentos, consulta, respuestas, atender | CU-04, 05, 06 |
| M5 Búsqueda y seguimiento | Búsqueda con permisos, recorrido, antigüedad | CU-07 |
| M6 Trabajadores y proyectos | Trabajadores, proyectos, asignaciones | CU-09 |
| Transversal | `HistorialService`, `DocumentoPolicy`, `ArchivoService` | todos |

**Estructura sugerida**

```
app/
  Enums/EstadoDocumento.php, TipoDestinatario.php, AccionHistorial.php, RolNombre.php
  Http/Controllers/  Auth/LoginController, PerfilController, DocumentoController, ObservacionController,
                     DerivacionController, BandejaController, AtencionController, RespuestaController,
                     BusquedaController, ArchivoController, Admin/{Area,Usuario,Trabajador,Proyecto}Controller
  Http/Middleware/RolMiddleware.php, CambioContrasenaMiddleware.php
  Http/Requests/ ...Form Requests por acción
  Models/ Rol, Area, Trabajador, Usuario, Proyecto, TipoDocumento, Documento, CorrelativoAnual,
          ObservacionIngreso, Derivacion, Destinatario, Respuesta, Historial
  Policies/DocumentoPolicy.php
  Services/ RegistroDocumentoService, DerivacionService, AtencionService, RespuestaService,
            HistorialService, ArchivoService, BusquedaService
  Notifications/DocumentoDerivadoNotification.php
database/migrations, database/seeders
resources/views/ layouts, auth, documentos, observaciones, secretaria, bandeja, busqueda, admin
tests/Feature, tests/Unit
```

---

## 14. Convenciones de programación (Laravel)

| Tema | Decisión |
|---|---|
| Idioma | Código de dominio en español (modelos, tablas, servicios, rutas). `APP_LOCALE=es`, mensajes de validación en español (`lang/es`). |
| Zona horaria | `APP_TIMEZONE=America/Lima`. Fechas en pantalla `dd/mm/aaaa hh:mm`. |
| Tablas y claves | Cada modelo declara `$table`, `$primaryKey`; `public $timestamps = false`. |
| Autenticación | Modelo `Usuario` extiende `Authenticatable`; `getAuthPassword()` devuelve `contrasena_hash`; `getAuthIdentifierName()` = `id_usuario`; login por `nombre_usuario`. Deshabilitar el remember token (p. ej. `protected $rememberTokenName = '';`) o, si da problemas, agregar la columna. `config/auth.php` → provider `eloquent` con `App\Models\Usuario`. |
| Contraseñas | `Hash::make` (bcrypt). Mínimo 8 caracteres. |
| Bloqueo | `RateLimiter` clave `login:`.mb_strtolower(nombre_usuario), 5 intentos, decay 900 s; se limpia al ingresar bien. |
| Sesión | Driver `database`, `SESSION_LIFETIME=30`, `SESSION_EXPIRE_ON_CLOSE=false`, cookie `secure` en producción. |
| Permisos | `RolMiddleware` (`rol:Mesa de Partes,Secretaría General`) para menús/rutas; `DocumentoPolicy` (`view`, `viewHistorial`, `viewPdf`, `update`, `adjuntarPdf`, `derivar`, `responder`, `atender`) para cada documento. |
| Transacciones | Toda acción que cambia el trámite va en `DB::transaction()` e incluye su fila de historial. |
| Historial | Solo `HistorialService::registrar($documento, AccionHistorial $accion, ?string $detalle)` escribe en `historial`. `Historial` bloquea `update`/`delete` con eventos de modelo. |
| PDF | Disco `local` (privado): `storage/app/private/documentos/AAAA/{uuid}.pdf` y `.../respuestas/AAAA/{uuid}.pdf`. Validar `mimes:pdf` y `max:10240`. Descarga con `Storage::download` tras autorizar. Nunca en `public/`. |
| Correo | `DocumentoDerivadoNotification` `implements ShouldQueue`, `afterCommit()`; canal `mail` solo si el trabajador tiene correo y cuenta activa (o correo, aunque no tenga cuenta, en el caso del informado). En `failed()` escribir `Log::error` con el código del documento. |
| Datos personales | No exponer correos en listados públicos; no registrar contraseñas en logs (Ley 29733). |
| Paginación | 20 por página en listados y búsquedas. |
| Calidad | `php artisan test` en verde antes de cada commit de hito; Laravel Pint para formato. |

---

## 15. Rutas, controladores y servicios

| Método y ruta | Controlador@acción | Acceso | CU |
|---|---|---|---|
| GET/POST `/login`, POST `/logout` | `Auth\LoginController` | Invitados / autenticados | CU-01 |
| GET/PUT `/perfil/contrasena` | `PerfilController` | Autenticado | CU-01 |
| GET `/` | redirige según rol: Mesa de Partes → `/documentos`, Secretaría → `/secretaria/bandeja`, Trabajador → `/mis-documentos`, Admin → `/admin/usuarios` | — | — |
| GET `/documentos` | `DocumentoController@index` (registrados por Mesa de Partes, todos) | Mesa de Partes | CU-02 |
| GET `/documentos/create`, POST `/documentos` | `DocumentoController@create/store` | Mesa de Partes | CU-02 |
| GET `/documentos/{documento}/edit`, PUT `/documentos/{documento}` | `DocumentoController@edit/update` (solo «Registrado») | Mesa de Partes | CU-02 |
| POST `/documentos/{documento}/pdf` | `DocumentoController@adjuntarPdf` | Mesa de Partes | CU-02 |
| GET `/observaciones`, GET `/observaciones/create`, POST `/observaciones` | `ObservacionController` | Mesa de Partes (Secretaría: solo index) | CU-02 |
| GET `/secretaria/bandeja` | `DerivacionController@index` (estado «Registrado») | Secretaría General | CU-03 |
| GET `/secretaria/derivados` | `DerivacionController@derivados` | Secretaría General | CU-03 |
| GET `/documentos/{documento}/derivar`, POST `/documentos/{documento}/derivacion` | `DerivacionController@create/store` | Secretaría General | CU-03 |
| GET `/mis-documentos` | `BandejaController@index` (pestañas Pendientes / Atendidos / Informativos) | Todos | CU-04 |
| GET `/documentos/{documento}` | `DocumentoController@show` + Policy | Según §5.4 | CU-04, CU-07 |
| GET `/documentos/{documento}/pdf` | `ArchivoController@documento` + Policy | MP, SG, Principal | CU-04 |
| GET `/respuestas/{respuesta}/pdf` | `ArchivoController@respuesta` + Policy | MP, SG, Principal | CU-06 |
| POST `/documentos/{documento}/respuestas` | `RespuestaController@store` | Principal, «Derivado» | CU-06 |
| PATCH `/documentos/{documento}/atender` | `AtencionController@update` | Principal, «Derivado» | CU-05 |
| GET `/busqueda` | `BusquedaController@index` | MP, SG, Trabajador (filtrado) | CU-07 |
| `/admin/areas`, `/admin/usuarios` (+ PATCH `/estado`, PUT `/contrasena`) | Recursos sin `destroy` | Admin TI | CU-08 |
| `/admin/trabajadores` | Recurso sin `destroy` | Admin TI | CU-09 |
| `/admin/proyectos` (+ asignaciones) | Recurso sin `destroy` | Admin TI, SG | CU-09 |
| GET `/admin/correlativo`, PUT | Fijar número inicial del año (solo si aún no hay documentos ese año) | Admin TI | RN-02 |

**Servicios (firma orientativa)**

```php
RegistroDocumentoService::registrar(array $datos, ?UploadedFile $pdf, Usuario $u): Documento
RegistroDocumentoService::corregir(Documento $d, array $datos, Usuario $u): Documento   // solo Registrado
RegistroDocumentoService::adjuntarPdf(Documento $d, UploadedFile $pdf, Usuario $u): void // no Atendido
DerivacionService::derivar(Documento $d, string $proveido, int $idPrincipal, array $idsInformativos, Usuario $u): Derivacion
AtencionService::marcarAtendido(Documento $d, ?string $comentario, Usuario $u): void
RespuestaService::registrar(Documento $d, array $datos, ?UploadedFile $pdf, Usuario $u): Respuesta
BusquedaService::buscar(array $filtros, Usuario $u): LengthAwarePaginator  // aplica visibilidad
HistorialService::registrar(Documento $d, AccionHistorial $a, ?string $detalle, Usuario $u): void
```

**Acciones de historial** (`AccionHistorial`): `REGISTRO`, `CORRECCION`, `PDF_ADJUNTO`, `DERIVACION`, `CONSULTA_PRINCIPAL`, `RESPUESTA`, `ATENCION`.

---

## 16. Pantallas (a partir de los prototipos)

Plantilla común: barra superior «Trámite documentario · Cáritas Abancay», a la derecha «{Rol} · Cerrar sesión»; menú lateral o pestañas según rol. Los PNG de referencia están en `prototipos/`.

### 16.1 Login
Usuario, contraseña, botón «Ingresar». Mensajes de error genéricos; mensaje de bloqueo con minutos restantes.

### 16.2 Registro de documento — Mesa de Partes (Figura 10)
Menú: **Nuevo registro · Documentos registrados · Observaciones · Búsqueda · Mis documentos**.
1. Cabecera informativa: «Siguiente número: 0394-2026 (se asigna al guardar)». Es solo referencia (no reserva número).
2. Campos: Fecha de recepción* (hoy por defecto) · Tipo de documento* (select) · N.º del documento (p. ej. «Oficio N.º 00582-2026») · Remitente* · Dirigido a · Asunto* · Proyecto relacionado (opcional, «— Ninguno —»).
3. PDF del documento (opcional, máx. 10 MB), zona de arrastrar o elegir.
4. Botones: **Registrar** (primario) y **Registrar observación** (abre el formulario de observación conservando tipo, remitente y asunto ya escritos).
Tras registrar: página de éxito con el código grande y recordatorio «Anote el número en el documento y archive su copia».

### 16.3 Proveído y derivación — Secretaría General (Figura 11)
Menú: **Bandeja (N nuevos) · Documentos derivados · Observaciones · Búsqueda · Mis documentos**.
Título «Derivar documento 0394-2026». Resumen: remitente, asunto, recibido (fecha · N.º del documento · «Ver PDF»).
1. Proveído (instrucción)* — textarea.
2. Responsable Principal (uno solo)* — select con buscador; filtro radio «Área / Proyecto» que limita la lista; solo trabajadores activos con cuenta activa (RN-11). Mostrar «Nombre Apellido – Área».
3. Destinatarios informativos (opcional) — checkboxes con buscador; todos los trabajadores activos excepto el Principal elegido; nota «Recibirán solo la copia de la primera cara».
Botones **Confirmar derivación** / **Cancelar**. Texto: «Se avisará al responsable y a los informados (bandeja y correo)».

### 16.4 Mis documentos — todos (Figura 12)
Pestañas: **Pendientes** (Principal + «Derivado») · **Atendidos** · **Informativos**. Título con «(N nuevos)».
Tabla: Código · Asunto · Mi papel (Principal / Informativo) · Estado · Antigüedad (días desde la derivación; «—» si atendido) · Abrir. Filas nuevas en negrita con insignia «Nuevo».
- **Nuevo** = `derivacion.fecha_derivacion > session('acceso_previo')` (o `acceso_previo` nulo). Para el Principal, además deja de ser nuevo si ya tiene `fecha_visto`.
Detalle (panel o página): «0394-2026 · Proveído: «…»», recorrido en una línea («Registrado 10/12 09:15 (Mesa de Partes) → Derivado 10/12 11:40 (Secretaría General)»), «Original: recoger en Mesa de Partes · Ver PDF», botones **Registrar respuesta** y **Marcar como atendido** con la nota «Paso obligatorio para cerrar el trámite». Botones y PDF solo para el Principal en «Derivado».

### 16.5 Ficha del documento / recorrido (CU-07)
Datos del registro; proveído y destinatarios (Principal con «visto el …» si aplica); respuestas (tabla); línea de tiempo del historial (fecha-hora, acción, usuario, detalle); antigüedad: «Registrado hace X días · Derivado hace Y días» en gris, nunca en rojo.

### 16.6 Búsqueda
Filtros: código/número, remitente, asunto, trabajador, proyecto, desde/hasta (fecha de recepción), estado. Resultados paginados: Código, Fecha recepción, Remitente, Asunto, Responsable, Estado, Antigüedad.

### 16.7 Observaciones de ingreso
Formulario: Tipo (Observado / Rechazado)*, Tipo de documento*, Remitente*, Asunto, Motivo*. Listado por fecha descendente con filtros por tipo y fecha.

### 16.8 Administración
CRUD sin eliminar: Áreas, Trabajadores (con asignación a proyectos), Proyectos, Usuarios (crear para trabajador sin cuenta, rol, activar/desactivar, restablecer contraseña), Correlativo (número inicial del año).

---

## 17. Numeración correlativa anual

- Código `NNNN-AAAA` (4 dígitos con ceros + año). Ej.: `0001-2027`, `0394-2026`.
- **Año usado = año de la fecha de registro en el sistema (servidor, America/Lima)**, no de `fecha_recepcion`. **[Decisión de implementación]** Así el correlativo es estrictamente creciente en el tiempo aunque un documento se registre tarde (p. ej. caída de Internet). `documento.anio` guarda ese año.
- Algoritmo (dentro de `DB::transaction`):
  1. `INSERT IGNORE INTO correlativo_anual (anio, ultimo_numero) VALUES (:anio, 0)` (o `firstOrCreate`).
  2. `SELECT ... FROM correlativo_anual WHERE anio = :anio FOR UPDATE` (`lockForUpdate()`).
  3. `$n = ultimo_numero + 1`; si `$n > 9999` → excepción.
  4. `UPDATE correlativo_anual SET ultimo_numero = $n`.
  5. Guardar PDF (si hay), crear `documento` con `numero_registro=$n`, `anio`, estado «Registrado».
  6. `HistorialService::registrar(REGISTRO)`.
  Si algo falla, se revierte todo y el número no se consume; si el PDF se guardó, borrarlo en el `catch`.
- Año de implantación: `correlativo_anual(2026, 393)` → el primer documento será `0394-2026`. El Admin TI puede ajustar ese valor en `/admin/correlativo` solo mientras no exista ningún documento de ese año.
- El número «siguiente» mostrado en el formulario es solo informativo (`ultimo_numero + 1`, sin bloqueo).
- Las observaciones **no** consumen número.

---

## 18. Historial (auditoría)

- Una fila por acción: `id_documento`, `id_usuario`, `accion`, `detalle`, `fecha_hora` (`now()`).
- Se escribe en la **misma transacción** que la acción.
- Detalle por acción:
  - `REGISTRO`: «Registrado por {usuario}».
  - `CORRECCION`: JSON o texto `campo: «antes» → «después»` por cada campo cambiado.
  - `PDF_ADJUNTO`: «PDF adjuntado».
  - `DERIVACION`: «Principal: {nombre}. Informados: {nombres|ninguno}.» (el proveído está en `derivacion`).
  - `CONSULTA_PRINCIPAL`: «Primera consulta del Responsable Principal».
  - `RESPUESTA`: «{tipo} {número} a {destinatario}».
  - `ATENCION`: comentario opcional o «Marcado como atendido».
- Nunca: rutas, botones ni métodos para editar/borrar. Modelo `Historial` lanza `LogicException` en `updating`/`deleting`.

---

## 19. Notificaciones

- **Bandeja:** no hay tabla de notificaciones; la bandeja se calcula desde `destinatario` (RN-12). No usar la tabla `notifications` de Laravel salvo que se decida después.
- **Correo:** al confirmar una derivación, después del commit, encolar `DocumentoDerivadoNotification` para cada destinatario con correo. Asunto: «Documento 0394-2026 derivado a usted ({Principal|Copia informativa})». Cuerpo: código, remitente, asunto, proveído, papel e instrucción de recojo («recoja el original completo» / «recoja la copia de la primera cara en Mesa de Partes»), enlace a `/documentos/{id}`. **No adjuntar el PDF.**
- Si el trabajador no tiene correo → solo bandeja. Si falla el envío → reintentos de la cola (3), luego `failed_jobs` + `Log::error`; la derivación no se revierte (RN-14). El Admin TI revisa `storage/logs` / `failed_jobs`.
- En hosting compartido: cron cada minuto `php artisan schedule:run`, y en el `schedule` `queue:work --stop-when-empty --tries=3`.

---

## 20. Datos iniciales y puesta en marcha

Seeders (idénticos al script):
- **Roles:** Mesa de Partes, Secretaría General, Trabajador, Administrador TI.
- **Áreas (10):** Mesa de Partes (Piso 1), Gerencia de Administración (Piso 1), Jefatura de Contabilidad (Piso 1), Tesorería (Piso 1), Logística (Piso 1), Secretaría General (Piso 2), Pre-inversión (Piso 2), Proyectos (Pisos 2 y 3, y edificio de al frente), Infraestructura (Piso 3), Asesoría Legal (Piso 3).
- **Tipos de documento:** Oficio, Oficio múltiple, Solicitud, Proyecto, Informe, Carta, Otro.
- **Correlativo:** (2026, 393) — ajustar al último número del cuaderno el día de implantación.
- **Administrador inicial:** comando `php artisan caritas:crear-admin` (pide usuario y contraseña; crea trabajador en Informática + usuario con `debe_cambiar_contrasena=1`). No dejar contraseñas en el repositorio.
- `DemoSeeder` solo para desarrollo: un usuario por rol, 6 trabajadores, 2 proyectos, ~20 documentos en distintos estados; y `PruebaCargaSeeder` con 5 000 documentos para CP-15. Nunca ejecutarlos en producción.

Antes de la capacitación: cargar trabajadores y sus cuentas para que Secretaría General pueda elegir responsables desde el primer día (RN-11).

---

## 21. Orden de implementación (hitos)

Cada hito termina con sus pruebas en verde y un commit. No empezar el siguiente con pruebas rojas.

| Hito | Contenido | Hecho cuando |
|---|---|---|
| **H0 Proyecto base** | `laravel new`, Git, `.env.example` (es, America/Lima, utf8mb4_spanish_ci), Bootstrap 5 con Vite, layout Blade, quitar migración `users`. | `php artisan serve` muestra el layout; `php artisan test` en verde. |
| **H1 Datos** | Migraciones de las 14 tablas (§12 + §11.1), modelos Eloquent con relaciones, enums, seeders base, comando de admin. | `migrate:fresh --seed` sin errores en MySQL/MariaDB; prueba que verifica columnas generadas y UNIQUE. |
| **H2 Acceso (CU-01)** | Login con `nombre_usuario`, bloqueo 5/15, sesión 30 min, cambio de contraseña obligatorio, `RolMiddleware`, menú por rol, redirección `/`. | CP-01, CP-02. |
| **H3 Administración (CU-08, CU-09)** | Áreas, trabajadores, proyectos y asignaciones, usuarios, activar/desactivar con RN-15, correlativo inicial. | CP-17, CP-18, CP-24. |
| **H4 Registro (CU-02)** | `RegistroDocumentoService`, `HistorialService`, formulario, PDF privado, corrección, adjuntar después, observaciones. | CP-03 a CP-07, CP-14. |
| **H5 Derivación (CU-03)** | Bandeja SG, formulario con filtros, `DerivacionService`, `DocumentoPolicy`, notificación por correo en cola. | CP-08, CP-09, CP-10, CP-23, CP-25. |
| **H6 Bandeja y atención (CU-04, 05, 06)** | Mis documentos con «nuevo», ficha según papel, `fecha_visto`, respuestas con PDF, marcar atendido. | CP-11, CP-12, CP-19, CP-20, CP-26. |
| **H7 Búsqueda y recorrido (CU-07)** | `BusquedaService` con visibilidad, filtros, FULLTEXT en asunto, línea de tiempo, antigüedad. | CP-13, CP-15, CP-21, CP-22. |
| **H8 Cierre** | Revisión de seguridad (Policies en todas las rutas), README de instalación, `docs/manual-tecnico.md`, `docs/respaldo.md`, guía de usuario breve por rol. | CP-16 documentado; recorrido completo manual sin errores. |

Prioridad si falta tiempo: H0–H6 son el flujo mínimo usable (RF de prioridad Alta). RF-04, RF-07, RF-08, RF-13, RF-17 (prioridad Media) pueden quedar para después sin bloquear el uso.

---

## 22. Casos de prueba y criterios de aceptación

Implementar cada CP como prueba de Feature (o Unit) con `RefreshDatabase`. Nombre del test con el código, p. ej. `test_cp03_registrar_documento_asigna_correlativo`.

| CP | Caso | Origen | Resultado esperado |
|---|---|---|---|
| CP-01 | Ingresar con credenciales válidas | CU-01 | Menú del rol. |
| CP-02 | Fallar la contraseña 5 veces seguidas | RNF-01 | Cuenta bloqueada 15 min. |
| CP-03 | Registrar documento válido | CU-02, RN-02 | Número siguiente (ej. 0394-2026), «Registrado», 1 fila `REGISTRO`. |
| CP-04 | Primer documento del año siguiente | RN-02 | Código 0001-2027 (simular fecha con `travelTo`). |
| CP-05 | Dos registros simultáneos | RNF-04 | Números distintos y consecutivos (prueba unitaria del servicio + UNIQUE). |
| CP-06 | Archivo no PDF o > 10 MB | CU-02 4b | Rechazado con mensaje; datos conservados. |
| CP-07 | Registrar documento observado | RN-01 | Constancia con motivo, sin número; `correlativo_anual` sin cambio. |
| CP-08 | Derivar sin Principal | RN-03 | No se permite. |
| CP-09 | Derivar con 1 Principal y 2 informados | CU-03 | «Derivado»; los 3 lo ven en bandeja; correos encolados (`Notification::fake`). |
| CP-10 | Mesa de Partes intenta derivar | RN-06 | Opción oculta; POST directo → 403. |
| CP-11 | Informativo intenta marcar atendido | RN-05 | Opción oculta; PATCH directo → 403. |
| CP-12 | Principal marca atendido | CU-05 | «Atendido», `fecha_cierre`, fila `ATENCION`. |
| CP-13 | Trabajador busca un documento ajeno | RNF-02 | No aparece; GET directo → 403. |
| CP-14 | Abrir URL de PDF sin sesión | RNF-02 | Redirige a login / denegado. |
| CP-15 | Buscar por remitente con 5 000 documentos | RNF-05 | < 3 s. |
| CP-16 | Restaurar copia en entorno de prueba | RNF-07 | Datos y PDF recuperados (procedimiento manual documentado). |
| CP-17 | Desactivar usuario con historial | RN-10 | No puede ingresar; historial intacto; no existe eliminar. |
| CP-18 | Trabajador en dos proyectos | CU-09 | Disponible para derivar; aparece en ambos. |
| CP-19 | Principal e informado abren doc nuevo | RN-04 | `fecha_visto` solo del Principal; informado sin PDF. |
| CP-20 | Registrar respuesta con PDF | CU-06 | Asociada y visible en el recorrido. |
| CP-21 | Recorrido de documento atendido | CU-07 | Registro, derivación, respuestas y atención con fechas y usuarios. |
| CP-22 | Documento derivado hace 3 días | RF-17 | «3 días», sin «vencido». |
| CP-23 | Trabajador sin cuenta como Principal | RN-11 | No aparece como Principal; sí como informado; POST forzado → error de validación. |
| CP-24 | Desactivar trabajador con «Derivados» a su cargo | RN-15 | Impedido; lista de pendientes. |
| CP-25 | Derivar con SMTP caído | RN-14 | Derivación guardada; aviso en bandeja; error en log. |
| CP-26 | Respuesta en documento «Atendido» | RN-13 | Opción oculta; POST directo → 403. |

**Pruebas adicionales sugeridas:** segundo intento de derivar el mismo documento → rechazado; corrección en «Derivado» → 403; historial no se puede actualizar ni borrar (excepción); Secretaría General no puede editar datos del registro.

**Criterio de aceptación global:** todos los CP se cumplen y Mesa de Partes y Secretaría General completan registro → derivación → atención sin ayuda del practicante; Mesa de Partes registra un documento en < 2 min tras 1 h de capacitación.

**Definición de terminado por funcionalidad:** pruebas del CP en verde; permisos verificados por rol y por papel; acción registrada en historial; textos en español; funciona en pantalla de teléfono.

---

## 23. Fuera de alcance y preguntas abiertas

**Preguntas abiertas con la institución** (no bloquean la programación; el diseño ya las aísla):
1. Política de numeración definitiva (hoy: anual `NNNN-AAAA`, propuesta). Si cambia, solo se toca `RegistroDocumentoService` y `correlativo_anual`.
2. Último número del cuaderno el día de implantación (hoy: 393).
3. Si en el futuro se quieren plazos de atención: hoy no existen (RN-08).

**Decisiones de implementación tomadas en este documento** (revisarlas con el ingeniero supervisor):
- Año del correlativo = año de registro en el sistema (§17).
- Columna `usuario.debe_cambiar_contrasena` y `historial.detalle` como TEXT (§11.1).
- PDF posterior permitido en «Registrado» y «Derivado», no en «Atendido» (RN-13).
- El Informativo no ve historial, respuestas ni PDF; el Principal ve todo su documento (§5.4).
- «Nuevo» en la bandeja se calcula con el acceso anterior guardado en la sesión (§16.4).
- Sin recuperación de contraseña por correo; la restablece el Administrador TI.
- Roles fijos (los 4 del seeder); el Admin TI asigna roles pero no crea roles nuevos.
