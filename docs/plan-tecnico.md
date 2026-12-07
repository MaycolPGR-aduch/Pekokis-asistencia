# Sistema de asistencia y RR.HH. de Pekokis — Plan técnico

Borrador para revisión · 13-11-2026

---

## 1. Resumen

Una web para que el personal del taller registre sus entradas y salidas desde su propio celular, sin fotocheck ni lectores. Con esas marcas el sistema calcula horas trabajadas, tardanzas, horas extra, trabajo en sábados, domingos y feriados, y un estimado de pagos que se entrega al contador.

### Decisiones tomadas

| Tema | Decisión |
|---|---|
| Desde dónde se marca | Celular de cada trabajador, en una web que se instala como app (PWA) |
| Quién marca | Passkey del celular (huella, rostro o PIN), pedida **en cada marca** |
| Prueba de que está en el taller | WiFi del taller **o** QR que cambia cada 30 s en una pantalla del taller (el modo se puede cambiar) |
| Hosting | Hostinger, sitio aparte del staging, en `asistencia.pekokis.com` |
| Stack | WordPress mínimo + plugin propio `pekokis-asistencia` (PHP 8.2+, MySQL) |
| Horario base | 9:00 a 19:30 |
| Descartado | Enlaces que se reparten y rotan cada 30 min · GPS como bloqueo · reconocimiento facial · Supabase o Neon |

---

## 2. Alcance

| Módulo (del diagrama) | Qué incluye | Fase |
|---|---|---|
| Registro de perfiles y datos personales | Alta, datos, cargo, área, jefe, horario, cese | 1 |
| Registro de entradas y salidas | Marcas con motivo, WiFi o QR, pantalla QR, "mis marcas" | 1 |
| Seguridad | Passkeys, roles, auditoría, integridad, backups | 1 (transversal) |
| Revisión, ediciones y auditoría | Bandeja de revisión, correcciones con motivo, historial de cambios | 1 |
| Sueldos, valor hora, horas extra, sábados, domingos y feriados | Horarios, calendario, cálculo del día, sobretiempo, sueldos con historial, pre-planilla | 2 |
| Dashboard e informes | Panel del día (fase 1), dashboard general e informe por trabajador (fase 3) | 1 y 3 |
| Notificaciones (opcional) | Correo y luego WhatsApp | 4 |

### Fuera de alcance

- **La planilla oficial**: PLAME, T-Registro, AFP/ONP, EsSalud, renta de 5.ª, gratificaciones, CTS y boletas los sigue haciendo el contador. El sistema le entrega una **pre-planilla** en Excel con horas y montos estimados.
- **Personal que trabaja fuera del taller** (remoto, reparto, ferias). El diseño es para el taller; si aparece ese caso, se resuelve aparte.

---

## 3. Arquitectura

```mermaid
flowchart LR
  subgraph Taller
    C[Celular del trabajador]
    P[Tablet con el QR]
    W((WiFi del taller))
  end
  C -- HTTPS --> S
  P -- HTTPS + token de pantalla --> S
  S[asistencia.pekokis.com<br/>Hostinger · WordPress + plugin] --> DB[(MySQL)]
  S -- cron --> M[Correo · Make]
  M --> D[Google Drive<br/>respaldo mensual]
  A[Jefes y RR.HH.] -- HTTPS --> S
```

### Infraestructura

- **Sitio nuevo en el plan de Hostinger**, con su propia base de datos. Nada compartido con el staging `pekokis.com.mx`.
- **DNS**: registro de `asistencia.pekokis.com` en Cloudflare en modo **solo DNS (nube gris)**. Así PHP recibe la IP real del celular en `REMOTE_ADDR`. Certificado SSL gratis de Hostinger. Sin el CDN de Hostinger.
- **WordPress mínimo**: tema en blanco propio, sin plugins de caché (quitar el LiteSpeed Cache que instala Hostinger), sin comentarios, sin registro público, sin XML-RPC.
- **Cron real**: cron de hPanel que ejecuta `php wp-cron.php` cada 5 minutos, con `DISABLE_WP_CRON`, igual que en producción. Nunca por URL.
- **Entornos**: local (LocalWP o Docker) con datos de prueba, y producción en Hostinger. Los datos reales nunca salen de producción.
- **Deploy**: repositorio propio en GitHub; en Hostinger, `git pull` + `composer install --no-dev` por SSH o con la herramienta Git de hPanel.
- **Hora**: todo se guarda en UTC y se muestra en hora de Lima (UTC−5). Nunca se usa la hora del celular.

### Partes del plugin

| Parte | Dónde | Cómo |
|---|---|---|
| App del trabajador | `/` | HTML + JS sin framework; `manifest.json`; service worker que solo guarda archivos estáticos, nunca respuestas de la API |
| Pantalla QR | `/pantalla` | Página a pantalla completa; dibuja el QR en el navegador |
| Panel de administración | wp-admin, menú "Asistencia" | Páginas propias del plugin |
| API | `/wp-json/asistencia/v1/…` | REST de WordPress, respuestas con `Cache-Control: no-store` |

**Dependencias** (Composer): `lbuchs/WebAuthn` para las passkeys y `shuchkin/simplexlsxgen` para los Excel. En la pantalla, una librería JS pequeña para dibujar el QR (por ejemplo `qrcode-generator`).

### Estructura del repositorio

La lógica de negocio va en `src/Nucleo/`, en PHP puro sin funciones de WordPress, y se prueba con PHPUnit sin cargar WordPress. `src/WordPress/` es la capa que conecta ese núcleo con la base de datos, la API y el panel. Si algún día el sistema se pasa a Laravel, el núcleo se lleva tal cual.

```
pekokis-asistencia/
├─ pekokis-asistencia.php      # arranque, constantes, autoload
├─ composer.json
├─ phpunit.xml.dist
├─ src/
│  ├─ Nucleo/                  # PHP puro: estados, validación de marcas, presencia (IP y QR),
│  │                           #   pase de presencia, cadena de hashes, día laboral
│  └─ WordPress/               # instalador, roles, ajustes, secretos, endurecimiento;
│                              #   luego API, app del trabajador, pantalla y panel
├─ temas/pka-vacio/            # tema vacío, registrado por el plugin
├─ templates/                  # app del trabajador y pantalla
├─ assets/                     # js, css, íconos, manifest
├─ docs/
└─ tests/Nucleo/
```

---

## 4. Roles y permisos

| Rol | Puede |
|---|---|
| Trabajador | Marcar, ver sus marcas e informes, pedir correcciones y permisos, subir sustentos |
| Jefe de área | Panel del día de su equipo, aprobar o rechazar solicitudes de su equipo, registrar marca manual con motivo |
| RR.HH. / Administrador | Todo lo anterior, más perfiles, sueldos, horarios, calendario, reglas, redes autorizadas, pantallas, reportes y auditoría |
| Gerencia (opcional) | Dashboard e informes en solo lectura |
| Pantalla | Solo pedir el código QR vigente |

- **Sueldos y DNI** solo los ven RR.HH. y el administrador.
- **Los trabajadores no son usuarios de WordPress**: se identifican solo con su passkey. Solo jefes, RR.HH. y administradores entran a wp-admin. Si un jefe también marca asistencia, su perfil de trabajador se enlaza con su usuario (`trabajadores.user_id`).
- Roles de WordPress: `pka_jefe` y `pka_rrhh`. Capacidades: `pka_ver_equipo`, `pka_ver_todo`, `pka_aprobar`, `pka_marca_manual`, `pka_gestionar_personal`, `pka_ver_sueldos`, `pka_ajustes` y `pka_auditoria`. El administrador recibe todas.

---

## 5. Flujos

### 5.1 Alta y activación

1. RR.HH. crea el perfil: datos, cargo, área, jefe, horario y sueldo.
2. El sistema genera un **enlace de activación de un solo uso** que vence en 24 h. Es el único enlace del sistema y solo sirve para activar, no para marcar.
3. El trabajador lo abre en su celular, crea su passkey (huella, rostro o PIN) y agrega la web a su pantalla de inicio.
4. El celular queda vinculado: se guarda un identificador del dispositivo y no se puede activar a otra persona en ese mismo celular.
5. Si cambia de celular, RR.HH. revoca la passkey anterior y genera otro enlace.

Requisito: el celular debe tener bloqueo de pantalla (la passkey exige verificación del usuario).

### 5.2 Marcar

Una sola huella por marca:

1. El trabajador abre la app, o escanea el QR con la cámara del celular (el QR abre la misma web).
2. Pone la huella. El servidor lo identifica con la passkey y responde su estado ("Trabajando desde 08:58"), los botones válidos y un **ticket de marca** que sirve para una sola marca durante 2 minutos.
3. Toca la acción. Si es una salida temporal, elige el motivo.
4. El servidor valida (ver 6.3) y responde, por ejemplo, "Entrada 08:58 ✔ · WiFi".

Si no hay prueba de presencia, la app muestra: "No estás en el WiFi del taller. Escanea el QR de la pantalla o escribe su código".

### 5.3 Pantalla QR

- **El equipo**: tablet Android en la entrada del taller, siempre enchufada, a pantalla completa y sin suspensión.
- **Activación**: un administrador inicia sesión en la tablet y toca "Usar este equipo como pantalla". Se guarda un token largo en una cookie HttpOnly; en la base de datos solo queda su hash. Se puede revocar.
- **Código**: cada 5 s la tablet pide `GET /pantalla/codigo`. El servidor devuelve el token de la ventana actual de 30 s y un código de 6 dígitos.
- **Lo que se ve**: el QR, que lleva a `https://asistencia.pekokis.com/m?q=TOKEN`, el código en números, una cuenta regresiva y la hora oficial.
- **Token**: `HMAC-SHA256(secreto, id_pantalla + número de ventana)`. Se aceptan la ventana actual y la anterior, así que dura como máximo 60 s.
- **Pase de presencia**: al validar el QR o el código, el servidor deja en ese navegador un pase firmado de 3 minutos, para que alcance a elegir el motivo y poner la huella.
- **Límite de intentos**: 5 códigos fallidos bloquean a ese trabajador o dispositivo por 15 minutos.
- **Alertas** (en el panel desde la fase 1 y por correo en la fase 4):
  - pantalla sin pedir código por más de 5 minutos en horario de trabajo (apagada o sin internet);
  - token de pantalla usado desde dos lugares a la vez, o desde una IP distinta a la del taller.
- **La pantalla no se bloquea por IP**: si cambió la IP del taller, el QR es justamente el respaldo.

### 5.4 Solicitudes y correcciones

- **El trabajador puede pedir**:
  - "Olvidé marcar", proponiendo la hora y el motivo;
  - un permiso: salida, día libre o vacaciones;
  - subir un sustento, como un descanso médico en PDF o foto.
- **El jefe** aprueba o rechaza, y queda en la auditoría.
- **Marca manual del jefe**: solo con motivo, y queda registrada como corrección.
- **Nada se edita ni se borra.** Una corrección agrega, anula o reemplaza una marca, y la original sigue visible.

### 5.5 Cierre del día (cron a las 23:00)

- Calcula el día de cada trabajador.
- Si alguien quedó "trabajando" sin salida, el día queda **incompleto** y se avisa al trabajador y al jefe. El sistema nunca completa una marca por su cuenta.
- Si un día laborable no tiene marcas ni permiso, queda como **falta a revisar**.

---

## 6. Reglas de negocio

### 6.1 Estados y marcas

Hay solo dos tipos de marca, **Entrada** y **Salida**, y cada salida lleva un motivo. Toda entrada después de una salida es un regreso.

```mermaid
stateDiagram-v2
  [*] --> Fuera
  Fuera --> Trabajando: Entrada
  Trabajando --> Refrigerio: Salida · refrigerio
  Refrigerio --> Trabajando: Entrada
  Trabajando --> FueraTemporal: Salida · encargo, personal, salud, lactancia, emergencia
  FueraTemporal --> Trabajando: Entrada
  Trabajando --> Fuera: Salida · fin de jornada
```

**Motivos por defecto** (RR.HH. puede cambiarlos):

| Motivo | ¿Cuenta como trabajado? | ¿Necesita aprobación? | ¿Se puede marcar sin estar en el taller? |
|---|---|---|---|
| Refrigerio | No | No | No |
| Encargo de Pekokis | Sí | No | No |
| Personal / trámite | No | Sí, si no pidió permiso antes | No |
| Salud / cita médica | Según política, con sustento | Sí | No |
| Lactancia | Sí | No | No |
| Emergencia | No, salvo decisión de RR.HH. | Se justifica después | **Sí** (queda marcada para revisión) |
| Fin de jornada | — | No | No |

Otras reglas:
- **Pausas cortas** dentro del taller (baño, agua, café) no se marcan.
- **El día termina en la última salida registrada**, tenga el motivo que tenga.
- **Antirrebote**: una segunda marca del mismo tipo en menos de 2 minutos devuelve la primera, sin duplicar.
- **Día laboral**: se cuenta en hora de Lima con corte a las 04:00; lo marcado antes de esa hora pertenece al día anterior. Si alguien olvidó marcar la salida ayer, hoy empieza como "Fuera" y el día anterior queda incompleto.

### 6.2 Presencia

Hay un ajuste con el modo de presencia: `wifi_o_qr` (el inicial), `wifi_y_qr`, `solo_qr` y `solo_wifi`.

- **WiFi**: la IP de la petición (`REMOTE_ADDR`) debe estar en las redes autorizadas. En IPv4 se compara la IP exacta; en IPv6, el prefijo (/56 o /64).
- **Antes de activar el WiFi**: revisar la IP de internet (WAN) en el router del taller. Si está entre `100.64.0.0` y `100.127.255.255`, el proveedor usa una IP compartida (CGNAT) y hay que usar `solo_qr` o pedir una IP fija.
- **IP nueva**: si 3 o más marcas con QR válido llegan en un día desde la misma IP desconocida, el sistema avisa al administrador con un botón "Es la nueva IP del taller". Nunca la agrega solo.
- **La presencia se vuelve a comprobar al guardar la marca**, no solo al abrir la app.
- Cada marca guarda la **prueba** que usó: `wifi`, `qr`, `wifi+qr`, `sin_presencia` (emergencia) o `manual`.

### 6.3 Validación de una marca en el servidor

En este orden:

1. El ticket de marca existe, está vigente (2 minutos) y no se usó.
2. La passkey no está revocada y el trabajador está activo.
3. La presencia cumple el modo configurado, salvo que el motivo permita marcar sin estar en el taller.
4. La acción es válida para el estado actual.
5. Antirrebote.
6. Se guarda con la hora del servidor (UTC), la IP, el dispositivo, la credencial, la prueba de presencia y el hash encadenado.
7. Se recalcula el día.

Los intentos fallidos se registran y cuentan para el límite de intentos.

### 6.4 Horarios y calendario

- **Horario base de Pekokis**: 9:00 a 19:30, de lunes a viernes (por confirmar). La duración y franja del refrigerio están por definir.
- Cada trabajador tiene un horario asignado, que puede ser distinto al base.
- **Tolerancia** configurable, por ejemplo 5 minutos.
- **Calendario**: RR.HH. carga cada año los feriados nacionales y los días no laborables de la empresa.
- **Sábados, domingos y feriados**: el trabajo en esos días se programa antes, indicando quién, qué día, qué horas y cómo se compensa (pago con sobretasa o descanso sustitutorio). Si alguien marca en esos días sin programación, la marca se guarda igual y queda "a revisar".

> **Ojo con la jornada máxima.** 9:00 a 19:30 menos 1 h de refrigerio son 9,5 h al día. De lunes a viernes suman 47,5 h por semana, dentro del máximo legal de 48. Cualquier sábado trabajado pasa a ser sobretiempo. Hay que confirmarlo con el contador.

### 6.5 Cálculo del día

A partir de las marcas efectivas (descontando correcciones), los permisos y el horario del día:

1. Arma los tramos *dentro* (de una entrada a una salida) y *fuera* (de una salida a la siguiente entrada).
2. **Tiempo trabajado** = los tramos dentro, más los tramos fuera cuyo motivo cuenta como trabajado y está aprobado.
3. **Tardanza** = primera entrada después de la hora de inicio más la tolerancia.
4. **Exceso de refrigerio** = refrigerio real menos el refrigerio del horario, si es positivo.
5. **Salida anticipada** = última salida antes de la hora de fin, salvo que haya permiso o emergencia aprobada.
6. **Tiempo fuera de horario**: se separa en *sobretiempo autorizado* y *permanencia sin autorizar*.
7. **Sobretiempo autorizado**: las 2 primeras horas del día van al 25 % y el resto al 35 %.
8. **Trabajo en descanso semanal o feriado**: va a su propia bolsa (sobretasa del 100 % o descanso sustitutorio).
9. **Estado del día**: completo, incompleto, falta, justificado o a revisar.

El resultado se guarda en `pka_dias` como caché. La fuente de verdad son siempre las marcas, las correcciones, los permisos y los horarios.

**Reglas legales por defecto** (configurables; hay que validarlas con el contador antes de la fase 2):

- **Sobretiempo**: sobretasa mínima del 25 % las dos primeras horas y del 35 % las siguientes (TUO de jornada, D.S. 007-2002-TR).
- **Feriado o día de descanso trabajado** sin descanso sustitutorio: sobretasa del 100 % (D.Leg. 713).
- **Refrigerio**: mínimo 45 minutos y no forma parte de la jornada.
- **Lactancia**: 1 hora diaria hasta que el bebé cumple un año, y cuenta como tiempo trabajado (Ley 27240).
- **Permanencia fuera de horario**: la normativa de jornada presume sobretiempo por el tiempo que el trabajador se queda en el centro de trabajo fuera de su horario, salvo prueba en contrario. Por eso el sistema separa el sobretiempo autorizado de la permanencia sin autorizar y se lo muestra al jefe el mismo día.
- **Tardanzas**: se descuenta el tiempo no trabajado. No se aplican multas.

### 6.6 Pagos (recibos por honorarios)

Decidido el 14-11-2026, siguiendo las maquetas entregadas por Pekokis (`CONTEXTO_SISTEMA_ASISTENCIA.md`, sección 8). Reemplaza el cálculo de la 0.7.0, que era al estilo planilla: sobretasas del 25 % y 35 %, valor hora y sobretiempo autorizado.

- Cada persona tiene un **honorario mensual** y **4 tarifas por hora**: extra, sábado, domingo y feriado. Cada cambio se guarda con su fecha de vigencia.
- **Total del mes** = honorario + horas extra × tarifa extra + horas de sábado × tarifa sábado + horas de domingo × tarifa domingo + horas de feriado × tarifa feriado.
- **Horas extra de lunes a viernes:** lo trabajado por encima de la jornada efectiva del horario (9 h 30 min con el horario base). Son automáticas: no se autorizan.
- **Sábado, domingo y feriado:** todas las horas van con su tarifa. Un día de semana libre en el horario de la persona: todo es hora extra.
- **Comida no marcada:** en días laborables se descuentan 60 min (configurable; por confirmar).
- **No hay descuentos:** las faltas, tardanzas y salidas anticipadas se señalan, pero no se descuentan (por confirmar).
- **Estado del pago:** "Listo para pagar", "Resolver incidencia" (días incompletos o marcas por revisar) o "Falta su honorario". El recibo por honorarios no frena el pago.
- **Planilla de pagos** en Excel (Exportar y Pagos), con una fila por persona, el detalle por día y las reglas.
- **Calculadora** (Asistencia → Pagos, versión 0.11.0): total del mes; "Antes de pagar" (incidencias, personas sin honorario, estado de los recibos); una fila por persona con "Ver cálculo" y la casilla "Pagado" (guarda el total de ese momento; desmarcar no borra, anula); planilla de las listas o de todas.

### 6.7 Recibos por honorarios (versión 0.11.0)

- Un recibo por persona y mes, con número (serie-número, por ejemplo E001-482), monto y PDF (no vacío, hasta 5 MB). El trabajador lo envía desde la app ("Mi recibo"), con un permiso de 15 minutos que da su huella.
- Estados: falta enviar → enviado (se puede anular mientras no se revise) → recibido u observado (con comentario; se corrige enviando otro). En la app, "Pagado" cuando el mes ya se marcó como pagado.
- Gerencia (Asistencia → Recibos): pestañas por mes, filtros, comparación con el cálculo ("Coincide" / "Difiere S/ x"), recibido u observar, "Recordar" a quien falta (sale aunque los avisos estén apagados) y el historial de cada persona.
- Los PDF van a `uploads/pka-recibos/`, con nombre aleatorio y un `.htaccess` que niega el acceso directo. Solo se abren desde wp-admin con permiso para ver sueldos, y cada apertura queda en el historial.

### 6.8 App del trabajador (versión 0.12.0, diseño de las maquetas)

- **Sesión:** al poner la huella se crea la cookie `pka_sesion` (HttpOnly, 30 días; los datos quedan en el servidor). Sirve para ver Marcar, Mis horas, Mi recibo y Perfil. **No sirve para marcar:** cada marca pide la huella otra vez (el ticket de 2 minutos). La sesión deja de valer si se revoca la llave o la persona cesa, y se cierra desde Perfil.
- **Marcar (T2):** botón único según `VistaDia` (entrada → salir a comer → volver de comer → salida); las salidas temporales van como botón secundario con su motivo. Tarjeta grande: lo que lleva trabajando y lo que falta; en comida o fuera, desde cuándo. Sin presencia, los botones se apagan y aparece cómo conseguirla (WiFi o QR). El botón Escanear usa `BarcodeDetector` donde exista (Android) y, si no, el código de 6 números.
- **Mis horas (T5/T6):** horas, extra y días completos (sin dinero), "Te falta marcar", calendario con cada día tocable y el detalle con sus pasos, otras salidas y correcciones pedidas. "Pedir corrección" manda la hora, qué pasó y un comentario a `POST /correcciones`.
- **Perfil (T7):** DNI oculto; "Ver" lo trae con `POST /yo/dni` y queda en el historial.

### 6.26 Horario del evento (versión 0.32.0)

- `eventos.entrada`, `eventos.salida` y `eventos.comida_min` (BD v20).
  - `Eventos::crear()` exige el horario (`DiaDeEvento::horasEvento`) y una comida de 0 a 180 minutos.
  - `delRango()` los devuelve.
- `DiaDeEvento::marcas( $horario, $dia, $zona, $entrada, $salida, $comida )`:
  - En un día laborable usa su horario (como antes).
  - En su día libre usa el horario del evento, con la comida como salida por "refrigerio" y regreso a mitad de la jornada.
  - Esas horas se clasifican como las de ese día (sábado, domingo, feriado).
- Pruebas: la sección 9 elegía días de la última semana que a comienzos de mes caían en dos meses. Ahora usa los del mes con más días.

### 6.25 Calendario de cumpleaños (versión 0.31.0)

- `trabajadores.cumple_oculto` (BD v19).
- `WordPress\Cumpleanos`:
  - `delMes( $mes, $soloVisibles )`: personas activas; el 29-02 cae el 28 en los años que no son bisiestos.
  - `enDia()` y `proximos()`.
  - `mostrar( $id, $visible )` registra `trabajador.cumple_visible`, con la persona como autora.
- App:
  - `POST yo/cumpleanos` (mes y, si viene, visible) → días con las personas visibles, más `tengo` y `visible`. El estado (`yo`) trae `cumple: {mio, hoy[]}`.
  - Vista `vistaCumpleanos` (desde Perfil y desde el aviso de Marcar).
- Panel: `Admin\PantallaCumpleanos` (`pka-cumpleanos`, `VER_EQUIPO`, módulo de roles "dashboard"). Muestra a todos, con la marca "oculto", y su `tarjeta()` va en el Dashboard (7 días).
- Avisos:
  - `ReglasAvisos::CUMPLEANOS` (a gerencia). `Notificaciones::revisarCumpleanos()` corre desde las 8:00, con la clave `cumple|id|fecha`.
  - Las etiquetas de SOLICITUD y RESUELTA ahora nombran también el cambio de feriado.
- Aviso de datos:
  - El texto de fábrica menciona el cumpleaños y el calendario.
  - Al subir a v19, si se usa ese texto, sube `aviso_version` y todos lo vuelven a aceptar. Un texto propio no se toca.

### 6.24 Cambio de feriado (versión 0.30.0)

- Tabla `feriado_cambios` (BD v18): trabajador, feriado, dia, nota, estado, respuesta, pedido_en, revisado_por y revisado_en. Estados: pendiente, aprobado, rechazado, cancelado y anulado.
- `WordPress\FeriadoCambios`:
  - `pedir( $t, $feriado, $dia, $nota )` valida, con errores por campo:
    - el feriado: que esté en el calendario, sea futuro y laborable en su horario base, y no esté ya pedido;
    - el día: que no haya pasado, no sea feriado, sea laborable en su horario base y no esté ya usado.
  - Decisiones: `cancelar()` (el trabajador, si está pendiente), `aprobar()` (solo antes del feriado), `rechazar()` (con respuesta) y `anular()`, con las guardas de Alcance y `esPropio`.
  - `delDia( $tid, $dia )` responde "trabaja" o "descansa" para los cambios aprobados, con caché por petición que vacía `Horarios::limpiarCache()`.
- `Horarios::deTrabajador()`:
  - Si no hay un cambio de horario por día, consulta el cambio de feriado.
  - "trabaja": usa `delDiaBase()`, el horario sin calendario. "descansa": usa `HorarioDelDia::libre( "Feriado cambiado (del …)", true )`.
  - `delDia()` ahora es calendario + `delDiaBase()`.
- Al aprobar o anular: `Tardanzas::resincronizar` de los dos días. Avisos: `Notificaciones::feriadoPedido` (SOLICITUD, a gerencia) y `feriadoResuelto` (RESUELTA, al trabajador). Auditoría: `feriado.*`.
- App: Perfil → "Usar un feriado otro día" (`vistaFeriados`), con `GET yo/feriados` y `POST yo/feriados/pedir|cancelar`.
- Panel: sección al final de Solicitudes (cap `HORARIOS`), acción `pka_feriado_cambio`. Los pendientes suman al número de Solicitudes.

### 6.23 Días de evento (versión 0.29.0)

- Tablas `eventos` (nombre, fecha, nota, estado, creado y anulado) y `evento_personas` (BD v17).
- `WordPress\Eventos`:
  - `crear()`: solo con fecha de hoy en adelante, con personas o áreas (todas sus personas activas). Llama a `Tardanzas::resincronizar` y registra `evento.crear`.
  - `anular()` pide motivo y registra `evento.anular`.
  - Consultas: `delRango( $ids, $desde, $hasta )` (trabajador => día => evento) y `de( $id, $dia )`.
- `Nucleo\DiaDeEvento::marcas( $horario, $dia, $zona )`: entrada y fin de jornada a la hora del horario. Son solo para el cálculo y no se guardan. En un día libre no devuelve marcas.
- `CalculoJornada::calcular( …, string $evento )`: guarda la propiedad `evento`, y el detalle dice "Evento: …".
- `Jornadas::delRango()`: con evento, calcula con esas marcas y sin ausencia. Así no hay tardanza, extra ni comida descontada.
- Además:
  - `Tardanzas::sincronizar` no registra tardanza ese día.
  - `Seguimiento` no lo cuenta como falta.
  - `Notificaciones::revisar` no avisa "no llegó".
  - `PantallaHoy::datos()` lo muestra como justificado con el nombre del evento.
- Panel: `Admin\PantallaEventos` (`pka-eventos`, Control, `manage_options`), con la acción `pka_evento` (crear o anular).

### 6.22 Filtros en reportes y dashboards (versión 0.28.0)

- `Admin\Filtros`:
  - Parámetros: `f=1` (aplicar) o `f=0` (limpiar), `f_areas[]`, `f_persona`, `f_cargo`, `f_horario` y `f_pago` (fijo/horas). `?area=` también vale (enlaces anteriores).
  - `actuales()` guarda lo aplicado en la meta del usuario `pka_filtros` (sin la persona) y lo devuelve al abrir otra pantalla.
  - `ids( $f, $dia )`: personas de cualquier estado que cumplen los filtros, o null si no hay ninguno. La forma de pago se mira con `Sueldos::vigente` ese día. `alcance( $alcancePermisos, $f )` intersecta con el alcance; `aplicar()` filtra listas; `resumen()` da el texto del chip.
  - `barra( $f, $campos, $ocultos )` dibuja un `<details>` con el formulario GET y el chip de lo filtrado.
- Dónde se usa:
  - Dashboard, Resumen del mes y Registros: `Filtros::alcance( PantallaHoy::alcance(), … )`.
  - Hoy, Calculadora, Contabilidad de horas y Perfiles: `ids` o `aplicar`, en lugar del selector de una sola área de `FiltroArea`, que queda para los chips y el `?area=`.
- Informes: periodo por mes o por fechas (`periodo=fechas&desde&hasta`, hasta hoy y como máximo un año; `PantallaExportar::rangoPedido()`).
  - `Reportes::datos/excel( …, ?array $rango, string $filtros )`.
  - Por fechas: el resumen usa `PrePlanilla::calcular` sobre `Informes::diasDelPeriodo()`, y el detalle diario, la extra y las incidencias usan `marcasDelRango` y `correcciones( $desde, $hasta )`.
  - Los recibos siguen por mes. Las personas salen de `PrePlanillas::trabajadoresDelPeriodo()`.
  - Las descargas llevan los filtros en la dirección; el Excel y el PDF los anotan.

### 6.22 "Ver como" y enlace del perfil (versión 0.33.0)

- `WordPress\VerComo`: el administrador (`manage_options`) mira el panel como otra persona que no es administrador.
  - La vista se guarda en la sesión de WordPress de ese navegador (`WP_Session_Tokens`, clave `pka_ver_como`): usuario y vencimiento, 30 minutos. Termina al salir, al vencer, al cerrar la sesión o si la persona pierde el acceso.
  - `aplicar()` (init, −1000) usa `decidir()`:
    - GET de `admin.php?page=pka-*` o de `/gerencia/`: la petición sigue con `wp_set_current_user()` de la persona. Así el menú, los permisos y el alcance salen del mismo código.
    - El resto de wp-admin, todo `admin-post.php` (menos `pka_ver_como`) y cualquier POST: se detiene con un 403 y el botón de salir.
    - `admin-ajax.php`, la API y la app del trabajador no cambian: siguen con el administrador.
  - `actor()` devuelve al administrador durante la vista. Lo usan `Auditoria::registrar()`, `Avisos` y los formularios temporales. Las metas de usuario no se escriben durante la vista.
  - Auditoría: `rol.ver_como`, a nombre del administrador.
- `Trabajadores::guardar()`: `user_id` solo lo cambia `manage_options`, y si el formulario no lo trae, se conserva. La lista "Usuario de wp-admin" incluye a los usuarios con rol `pka_delegado`; antes no, y guardar el perfil borraba el enlace.

### 6.21 Roles y permisos (versión 0.27.0)

- `WordPress\Roles`: los roles van en la opción `pka_roles` (clave => nombre, modulos, alcance todo/areas y áreas) y el rol de cada usuario en su meta `pka_rol`.
  - `MODULOS`: cada módulo da sus capacidades por nivel (si, o ver/cambiar en Registros) y sus pantallas (slugs).
  - `capacidades()` suma las de los módulos y agrega `VER_TODO` si el alcance es todo el taller. `pantallas()` lista las pantallas del rol.
  - `asignar()`: el rol de WordPress pasa a `pka_delegado`, sin capacidades propias. Se guarda la meta, se recalculan las capacidades y se borra la meta antigua `pka_delegado`. Nunca a un administrador ni a uno mismo.
  - `quitar()` saca la meta y las 12 capacidades. `guardar()` recalcula a todos los que tienen ese rol. `borrar()` solo funciona si nadie lo tiene.
  - Auditoría: `rol.*`.
- Pantallas:
  - `protegerPantalla()` (admin_init) niega las páginas `pka-*` que el rol no incluye; el Dashboard redirige a la primera permitida.
  - `Menu::recortar()` deja en el submenú solo las pantallas del rol, con sus títulos de grupo.
  - `GerenciaMovil::vista()` y su menú "Más" siguen las mismas pantallas.
- `WordPress\Alcance` (`PantallaHoy::alcance()` lo usa):
  - Con un rol por áreas, `ids()` devuelve las personas de esas áreas (en cualquier estado). Con `VER_TODO`, null. Si no, el equipo del jefe (versión anterior).
  - `filtrar()` se aplica en `Trabajadores::listar()`, así que llega a todas las listas, informes, Excel y pagos.
  - `fuera()` + `error()` frenan las escrituras sobre personas de otras áreas en:
    - correcciones, revisiones y horarios (cambios y asignar);
    - celulares (aprobar, rechazar, liberar);
    - ausencias, tardanzas, ajustes de horas, descuentos, pagos, sueldos, recibos y constancias;
    - trabajadores: guardar, cesar y reincorporar. Al crear o editar, la persona debe quedar en alguna de sus áreas.
  - La ficha y las vistas por persona de un área ajena muestran el aviso.
- Panel: `Admin\PantallaRoles` (`pka-roles`, `manage_options`) reemplaza a Delegar permisos en el menú. Su acción es `pka_rol`. `asignarPersona( "t:ID" | "u:ID" )` crea el acceso con `PantallaDelegar::crearAcceso` si hace falta. `PantallaDelegar::delegar()` sigue para los permisos sueltos antiguos.

### 6.20 Catálogo de áreas (versión 0.26.0)

- Tabla `areas` (BD v16): nombre, clave (`ValidacionTrabajador::claveArea`, única), archivada, creado_por y creado_en.
  - `trabajadores.area` sigue guardando los nombres separados por coma.
  - Al subir a la v16, `Areas::sincronizar()` llena el catálogo con las áreas de todos los perfiles. `todas()` también lo llena si encuentra el catálogo vacío.
- `WordPress\Areas`:
  - Lectura: `todas()` (con las personas activas de cada área), `nombres( $conArchivadas )` y `asegurar( $nombres )`.
  - Cambios: `crear`, `renombrar` y `unir`, que reescriben `trabajadores.area` en todos los perfiles sin repetir y sin pasar de 255 letras. `archivar` y su reverso, solo si nadie activo tiene el área.
  - Auditoría: `area.*`.
- `Trabajadores::guardar` usa el catálogo como `areas_conocidas` y luego `asegurar` las áreas guardadas.
- `FiltroArea` y el formulario del perfil leen el catálogo; los archivados no se ofrecen.
- Panel: `Admin\PantallaAreas` (`pka-areas`, Personas, con `GESTIONAR_PERSONAL`). La acción es `pka_area`, con el campo operacion: crear, renombrar, unir, archivar o reactivar.
- Simulador: por defecto abre el mes de "ayer". El día 1, el mes en curso aún no tiene días terminados.

### 6.19 Prueba piloto: borrar y empezar de cero (versión 0.25.0)

- `WordPress\PruebaPiloto`:
  - Estado en la opción `pka_piloto` (terminada, por, inicio, limpiezas, ultima).
  - `activa()`, `inicio()`, `conteos()`, `mesesConMarcas()`, `personas()`, `usuariosDePrueba()` (roles pka_*, nunca administradores ni uno mismo) y `redes()`.
- `borrar( $o )`:
  - Antes de borrar, valida con `Nucleo\ValidacionPiloto` (escribir BORRAR; el inicio va de hoy a hoy + 31) y manda una copia a la nube de cada mes con marcas (`Respaldo::aLaNube`).
  - Siempre borra la actividad entera con DELETE (no TRUNCATE, para no reutilizar ids): marcas, revisiones, correcciones, tardanzas, horas_ajustes, sobretiempo, avisos y solicitudes_celular, más las ausencias con `hasta` < hoy.
  - Opcionales: pagos y descuentos; recibos y constancias con sus PDF; personas, que se quitan con credenciales, dispositivos, activaciones, sueldos, reingresos, cambios de horario y ausencias; usuarios (`wp_delete_user`, sus llaves de gerencia, y deja en NULL `user_id` y `jefe_user_id`); y redes.
  - Registra `piloto.borrar` en la auditoría, que no se borra.
  - Con `terminar`, la herramienta queda cerrada para siempre.
- La cadena de hashes de las marcas sigue sana porque la tabla se vacía entera: la siguiente marca vuelve a partir de GENESIS.
- `PruebaPiloto::inicio()` acota `Jornadas::periodoDe()` y `Seguimiento::pendientes()`: antes de ese día no hay jornadas ni faltas. No toca el honorario (`Vinculo`).
- Panel: `Admin\PantallaPiloto` es la pestaña `piloto` de Seguridad y reglas, visible solo con `manage_options`. Usa la acción `pka_piloto_borrar` y descarga cada mes con `pka_descargar_registro`.

### 6.18 Reincorporación y honorario por días (versión 0.24.0)

- `Nucleo\Vinculo` (ingreso, cese y pausas `[cese, vuelta]`):
  - `activo( $dia )`: el día de ingreso, el del cese y el de la vuelta cuentan; los que están entre un cese y su vuelta, no.
  - `diasDelMes()`, `algunDia()` y `motivos()` ("ingresó el…", "cesó el… y volvió el…").
- Tabla `reingresos` (BD v15): trabajador, cese, reingreso, motivo, creado_por, creado_en.
- `Trabajadores`:
  - `reincorporar( $id, $fecha, $motivo )`: la vuelta va del día siguiente al cese hasta hoy. Guarda la fila, deja el estado `activo` y `fecha_cese` en NULL, y registra `trabajador.reincorporar` en la auditoría. No restaura celulares ni llaves.
  - `cesar()` no acepta una fecha anterior a la última vuelta.
  - `vinculos( $trabajadores )` arma un `Vinculo` por persona con una sola consulta.
- `Jornadas::delRango()` salta los días en que no estaba vinculado. `delMes()` devuelve `vinculos`, y `prePlanilla()` se los pasa a `PrePlanilla::calcular( …, ?Vinculo $vinculo )`.
- `PrePlanilla`:
  - El honorario se cuenta por los días vinculados del mes: honorario × días ÷ días del mes.
  - Si el mes también mezcla sueldo fijo y por horas, solo por los días fijos vinculados.
  - Deja `diasVinculo` y `motivosVinculo` para "Ver cálculo" y las Observaciones del Excel.
  - El inicio usa `fecha_ingreso`, no la fecha de alta en el sistema.
- También usan el vínculo:
  - `SimulacionPago::conJornadas( …, ?Vinculo )`.
  - `Seguimiento::pendientes()`: no hay faltas mientras estuvo cesado.
  - `PrePlanillas::trabajadoresDelMes()`: quien estuvo cesado todo el mes no entra.
- Panel:
  - Acción `pka_reincorporar_trabajador` y vista `reincorporar` en Perfiles, con el enlace en la pestaña *Cesados*.
  - En la ficha, el botón *Reincorporar* y las filas "Reincorporación" y "Cese".

### 6.17 Avisos a gerencia (versión 0.23.1)

- `ReglasAvisos`:
  - `PARA_GERENCIA` reemplaza a `PARA_JEFE` y `PARA_ADMIN`, que quedan como alias.
  - Tipos nuevos: `TARDANZA_CONVERSAR`, `CONSTANCIA_VENCE` y `CONSTANCIA_RENOVAR`.
- `Notificaciones::destinos()`:
  - Para gerencia usa `Respaldo::destinatario()` (ajuste `correo_rrhh`) y el ajuste `telefono_gerencia`.
  - Ya no mira `trabajadores.jefe_user_id`.
- Disparadores de los avisos nuevos:
  - `Tardanzas::sincronizar()` llama a `Notificaciones::tardanza()` desde la 4.ª.
  - El cron (`revisar()`) llama a `revisarConstancias()`, con la clave por constancia y estado.

### 6.16 Áreas y constancias de retención (versión 0.23.0)

- Áreas:
  - `trabajadores.area` (varchar 255, BD v14) guarda varias áreas separadas por coma.
  - `ValidacionTrabajador::unirAreas()` junta las casillas `areas[]`, `area_otra` o el texto `area`, sin repetir (sin distinguir mayúsculas).
  - `Trabajadores::areasEnUso()` lista las de las personas activas.
  - `Admin\FiltroArea` lee `?area=`, filtra listas y da los ids para `Informes::mes( $mes, $alcance )`.
- Constancias:
  - Tabla `constancias` (trabajador, tipo cuarta/quinta, número, vigente_hasta, archivo, bytes, sha256, estado, comentario, enviado/revisado/anulado); los estados son los de `ValidacionRecibo`.
  - `Nucleo\ValidacionConstancia`: datos, `vigencia()` (vigente, por vencer a 30 días, vencida) y `textoVigencia()`.
  - `WordPress\Constancias`: enviar, anular, recibir, observar, `actuales()`, `porVencer()`, `porRevisar()` y `paraApp()`.
  - El PDF va a `uploads/pka-recibos/c-*.pdf`.
  - Panel: `Admin\PantallaConstancias` (pestaña de Recibos, acciones `pka_constancia_revisar` y `pka_constancia_pdf`).
  - Avisos: `Notificaciones::constanciaEnviada()` y `constanciaObservada()` usan los tipos de aviso de los recibos.

### 6.15 Pagos: semana completa, madrugada, ajustes, descuentos y modo por horas (versión 0.22.0)

- `CalculoJornada::calcular(…, int $ajuste = 0)` reparte lo trabajado con `partes()`:
  - Partes: madrugada (00:00–6:00, y hasta la entrada si el tramo empezó antes de las 6), antes de la entrada, dentro del horario, después de la salida y, sin horario, el resto.
  - La comida se descuenta del horario: `max(0, refrigerioMin − comida marcada)`, o la regla si no la marcó.
  - Lo que falta del horario se cubre primero con lo de después y luego con lo de antes. Extra = lo que queda después + horas completas de lo de antes.
  - Campos nuevos: `minutosMadrugada`, `minutosTemprano` y `minutosAjuste`.
- `PrePlanilla::calcular( $jornadas, $historial, ?ReglasPago, ?array $semanas, int $descuentos )`:
  - `semanas()` suma lunes a viernes sin madrugada ni días justificados; `lunes()` da la clave.
  - El sábado se paga con `tarifa('extra')` si la semana está completa, y si no con `Sueldo::valorHora()` (honorario ÷ `HORAS_MES` = 192).
  - Madrugada = valor hora × `ReglasPago::multiplicadorMadrugada` (ajuste `madrugada_multiplicador`).
  - En el modo `Sueldo::HORAS`, lo trabajado va a `montos['horas']`, salvo lo marcado en `aparte` (extra, madrugada, domingo).
- `Jornadas::delMes()` calcula desde el lunes de la primera semana y devuelve jornadas del mes, semanas y descuentos; `prePlanilla()` lo usa.
- Base de datos v13: `descuentos` (trabajador, mes, monto, motivo, estado y anulación), `horas_ajustes` (trabajador, día, minutos con signo, motivo, estado y anulación) y `sueldos.opciones`.
  - Clases: `Descuentos` (permiso pka_ver_sueldos) y `HorasAjustes` (permiso pka_justificar).
  - Pantallas: `PantallaHoras` (Contabilidad de horas) y `PantallaDescuentos` (ficha).

### 6.14 Auditoría, horarios por persona, feriados e informes (versión 0.18.0)

- `Horarios::deTrabajador( $t, $dia )` reemplaza a `delDia( horario_id, dia )` en todos los cálculos: primero mira `horario_cambios` (trabajador, desde, hasta, laborable, entrada, salida, motivo, estado vigente/anulado), después el horario base. En un feriado devuelve el horario del cambio con `feriado = true`, para que se pague como feriado.
- `Reportes` arma cada informe de G16 como columnas y filas; `PantallaExportar::reporteExcel()` lo baja con SimpleXLSXGen y `reportePdf()` lo pinta en una página con `imprimir.css`.
- `Historial::describir()` devuelve `tipo` (chip) y `detalle` (campo, antes, después) para la Auditoría (G5).

### 6.13 Acceso de gerencia y gerencia en el celular (versión 0.16.0)

- `AccesoGerencia` (G0): estilos de `wp-login.php` (`assets/login.css` y `login.js`); passkeys de gerencia en `llaves_gerencia` (user_id, credential_hash único, public_key, sign_count, revocada_en), con `userHandle` = HMAC('gerencia|id'), distinto del de los trabajadores. Rutas: `POST gerencia/entrar/opciones` y `gerencia/entrar` (públicas, con bloqueo por IP compartido con el login), y `gerencia/llave/opciones`, `gerencia/llave` y `gerencia/llave/quitar` (con sesión y nonce). `destino()` lleva al celular cuando se entra desde un celular sin un destino pedido.
- `GerenciaMovil` (M1–M9): ruta `/gerencia/?v=inicio|hoy|solicitudes|pagos|recibos|persona|mas`, dibujada en el servidor con `tokens.css`, `componentes.css` y `gerencia.css`, y la misma CSP que la app. Reusa `PantallaHoy::datos()`, `PantallaDashboard::cifrasHoy()` e `itemsAlerta( …, $movil )`, `Informes`, `Pagos` y `Recibos`. Los formularios van a los admin-post de siempre con `pk_volver`.
- `PantallaAjustes` (G14): pestañas `?pestana=`; `PantallaAjustes::url( $pestana )`.

### 6.12 Registros y revisión y Sueldos y tarifas (versión 0.15.0)

- `Admin\PantallaRegistros` (G4/G4B): filas desde `Jornadas::delRango` + `Marcas::delRango` + `PasosDelDia`; "Editado" = alguna marca con `origen <> 'trabajador'`; "Por revisar" = `Revisiones::pendientes`. Edición con `Correcciones::editarDia( trabajador, día, [paso => "HH:MM" o ''], motivo )`: valida el día final con `MaquinaEstados::problemaEnSecuencia` y horas repetidas antes de anular o agregar; marcas nuevas con `origen = 'manual'` y el `dia_laboral` del día editado; auditoría `marca.editar_dia`.
- `Admin\PantallaSueldos` (G8): `aplicar()` compara cada fila con lo que se mostró (`antes[]`) y llama a `Sueldos::agregar` solo en las que cambian.

### 6.11 Estilos compartidos (versión 0.14.1)

- `tokens.css` (letra y colores, `--pk-*`) → `componentes.css` (`.pk-chip`, `.pk-kpi`, `.pk-caja`, `.pk-datos`, `.pk-aviso`, `.pk-av`, `.pk-cal` + `.pk-est-*`, `.pk-leyenda`, `.pk-barras`, `.pk-viz`, utilidades) → la hoja propia de cada interfaz (`app.css`, `admin.css`, `imprimir.css`).
- Regla: nada de `style="…"` ni `<style>` en el PHP; si un estilo se repite, va a `componentes.css`; si es de una sola interfaz, a su hoja. Colores siempre por token.
- Los colores de los estados del día existen dos veces a propósito: `.pk-est-*` en CSS (pantalla) e `Informes::COLORES` en PHP (textos y Excel).

### 6.10 Panel de gerencia (versión 0.14.0)

- Se quedó dentro de wp-admin, con el estilo de las maquetas (`assets/admin.css`, `Admin\Tema`) y el menú por grupos. Quien solo usa Asistencia entra directo al Dashboard y no ve lo de WordPress.
- Pantallas nuevas: Dashboard (G1), Solicitudes (G6, con "Hora final" para aprobar con otra hora, G6B), ficha con pestañas (G3), Delegar permisos (G17).
- Delegar = capacidades en el usuario del trabajador (`add_cap`/`remove_cap`), marcadas en el meta `pka_delegado`; si no tiene usuario, se crea con el rol `pka_delegado` (sin permisos propios) y `wp_new_user_notification()`.

### 6.9 Identidad y celulares (versión 0.13.0, etapa B de las maquetas)

- **Dos cosas distintas:** entrar (ver horas, recibo, perfil) se hace desde cualquier lugar con la huella o el PIN; marcar, registrar o cambiar el celular solo en el taller (WiFi o QR) y siempre con la huella.
- **PIN opcional:** lo crea la persona en su perfil (6 números por defecto, sin escaleras ni números repetidos ni parte del DNI), se guarda con `password_hash()`, sirve solo en el celular registrado (cookie del celular + llave vigente) y nunca para marcar. 5 errores → 15 min. Gerencia lo activa, elige el largo y lo puede quitar.
- **Registro propio:** perfil `pendiente` (origen `registro`) con cumpleaños `MM-DD` y el aviso aceptado; llave creada; solicitud `registro` en `solicitudes_celular`. Gerencia aprueba (queda `activo` con el horario base) o rechaza con motivo (queda `rechazado` y puede volver a registrarse).
- **Cambio de celular:** buscar por nombre (solo nombres, hasta 8), confirmar con DNI + cumpleaños (5 errores por persona o por IP → 15 min), llave nueva con `pendiente = 1`. Hasta aprobar, la llave nueva no entra y la anterior sigue; al aprobar, `revocarOtros` da de baja el resto. Sin cumpleaños en la ficha no se puede (se usa el enlace de activación de RR.HH.).
- **Liberar:** la persona lo pide desde el celular registrado (o su perfil) y gerencia lo aprueba, o gerencia libera directamente con motivo. Se dan de baja ese celular y sus llaves; los datos y las horas se conservan.
- **Jornada que pasa la medianoche:** `Jornadas::diaActual` continúa la jornada de ayer si sigue abierta, hoy no hay marcas y no hay corrección pedida. Al cerrarla con más de `jornada_larga_horas` (16) desde la entrada, la salida queda por revisar y avisa al jefe.
- **QR:** periodo configurable (`qr_segundos`: 30, 300, 900 o 1800); el pase dura lo mismo que el QR (o los minutos del pase, lo que sea mayor).
- **Recordatorio de campaña:** `RecordatorioCampana` (activo, fechas, hora, día laborable, sin marcas) → `yo.recordatorio`.

---

## 7. Modelo de datos

Todas las tablas usan el prefijo `{$wpdb->prefix}pka_`.

| Tabla | Campos principales |
|---|---|
| `trabajadores` | id, user_id, dni, nombres, apellidos, telefono, correo, cargo, area, jefe_id, horario_id, fecha_ingreso, fecha_cese, estado |
| `sueldos` | id, trabajador_id, modalidad (mensual/por_hora), monto, vigente_desde, vigente_hasta, creado_por |
| `horarios` | id, nombre, tolerancia_min, refrigerio_min |
| `horario_dias` | horario_id, dia_semana, entrada, salida, laborable |
| `calendario` | fecha, tipo (feriado/no_laborable), nombre |
| `motivos` | id, clave, nombre, cuenta_como_trabajado, requiere_aprobacion, sin_presencia, activo |
| `marcas` | id, trabajador_id, dia_laboral, tipo, motivo_clave, nota, marcado_utc, prueba, requiere_revision, ip, dispositivo_id, credencial_id, pantalla_id, origen, correccion_id, registrado_por, hash_anterior, hash |
| `revisiones` | id, marca_id, decision (aprobada/rechazada), nota, revisado_por, revisado_en |
| `correcciones` | id, trabajador_id, accion (agregar/anular/reemplazar), marca_id, datos, motivo, solicitado_por, resuelto_por, estado, fechas |
| `permisos` | id, trabajador_id, tipo, desde, hasta, motivo, sustento_id, estado, resuelto_por |
| `sobretiempo` | id, trabajador_id, fecha, desde, hasta, compensacion (pago/descanso), autorizado_por |
| `dias` | trabajador_id, fecha, estado, min_trabajados, min_tardanza, min_exceso_refrigerio, min_salida_anticipada, min_extra_25, min_extra_35, min_descanso_feriado, min_sin_autorizar, recalculado_en |
| `credenciales` | id, trabajador_id, credential_id, public_key, sign_count, dispositivo_id, nombre, creado, ultimo_uso, revocada_en |
| `dispositivos` | id, trabajador_id, token_hash, user_agent, creado, ultimo_uso, revocado_en |
| `activaciones` | token_hash, trabajador_id, expira, usado_en |
| `redes` | id, ip_o_prefijo, nombre, activa, creada_por |
| `pantallas` | id, nombre, token_hash, ultima_conexion, ultima_ip, activa |
| `auditoria` | id, actor_id, accion, entidad, entidad_id, antes, despues, motivo, ip, fecha, hash_anterior, hash |
| `notificaciones` | id, destinatario, canal, evento, datos, estado, enviado_en (fase 4) |

Los ajustes generales (modo de presencia, tolerancias, secreto del QR) van en `wp_options`, salvo los secretos, que van en `wp-config.php`.

### Integridad

- `marcas` y `auditoria` **solo admiten inserciones**: el código nunca hace UPDATE ni DELETE sobre ellas.
- Cada fila guarda `hash = SHA-256(hash_anterior + datos de la fila)`, lo que forma una cadena verificable: si alguien altera una fila directamente en la base de datos, la cadena se rompe.
- Si Hostinger permite triggers en MySQL, se bloquean también UPDATE y DELETE a nivel de base de datos.
- El export mensual incluye el último hash del mes.

---

## 8. API

Todas las rutas van bajo `/wp-json/asistencia/v1`.

| Método y ruta | Quién | Para qué |
|---|---|---|
| `POST /activacion/opciones` | Trabajador con enlace | Reto para crear la passkey |
| `POST /activacion/completar` | Trabajador con enlace | Guarda la passkey y vincula el celular |
| `POST /identificar/opciones` | Público | Reto para la huella |
| `POST /identificar` | Público | Verifica la huella; devuelve estado, botones válidos y el ticket de marca |
| `GET /presencia` | Público | Indica si la petición viene del WiFi del taller o tiene un pase de presencia vigente |
| `POST /presencia/codigo` | Público | Valida el QR o el código de 6 dígitos y deja el pase de presencia |
| `POST /marcas` | Trabajador (con ticket) | Crea la marca |
| `GET /yo` | Trabajador (sesión) | Estado del día, "Tu día", presencia y si falta aceptar el aviso |
| `POST /yo/mes` | Trabajador (sesión o ticket) | Calendario, detalle de cada día y resumen del mes |
| `GET /yo/perfil` · `POST /yo/dni` | Trabajador (sesión) | Perfil con el DNI oculto; mostrarlo completo queda en el historial |
| `POST /yo/salir` | Trabajador | Cierra la sesión de ese celular |
| `GET /pin/estado` · `POST /pin/entrar` | Celular registrado | ¿Se puede entrar con PIN aquí? / Entrar con PIN (solo sesión) |
| `POST /yo/pin` · `POST /yo/pin/quitar` | Trabajador (sesión) | Crear, cambiar o quitar su PIN |
| `GET /registro/estado` | Público | ¿Está en el taller? y el aviso de datos |
| `POST /registro/nuevo` · `/registro/buscar` · `/registro/confirmar` · `/registro/completar` | En el taller | Registro propio y cambio de celular (quedan para gerencia) |
| `POST /celular/liberar` | Celular registrado | Pedir que liberen este celular |
| `POST /yo/recibos` (y `/enviar`, `/anular`) | Trabajador (sesión) | Sus recibos por honorarios |
| `POST /correcciones` | Trabajador (sesión o ticket) | "Olvidé marcar": queda pendiente para su jefe |
| `GET /pantalla/codigo` | Pantalla | Token y código vigentes |
| `…/admin/*` | Jefe, RR.HH. | Panel del día, aprobaciones, marcas manuales, reportes |

La página `/m?q=TOKEN`, que es la que abre el QR, llama sola a `POST /presencia/codigo` y sigue con el flujo de marcar.

---

## 9. Seguridad

- **Trabajadores sin contraseña**: entran solo con passkey, con verificación del usuario obligatoria. Los retos son de un solo uso y vencen en 2 minutos.
- **Administradores y jefes**: contraseña fuerte más passkey o segundo factor obligatorio, sesiones de 8 horas y cierre por inactividad.
- **Roles y capacidades**: sueldos y DNI solo para RR.HH. y el administrador.
- **HTTPS obligatorio**; cookies `Secure`, `HttpOnly` y `SameSite`.
- **Nonces de WordPress** en todo el panel.
- **Límite de intentos** en huella, códigos QR e inicio de sesión de administradores.
- **Un celular por trabajador**; las passkeys, los dispositivos y las pantallas se pueden revocar.
- **Marcas y auditoría** solo admiten inserciones, con la cadena de hashes.
- **Secretos** (HMAC del QR y claves) en `wp-config.php`, fuera del repositorio.
- **Sin caché**: ni LiteSpeed, ni CDN; el service worker solo guarda archivos estáticos y la API responde con `no-store`.
- **WordPress mínimo**: sin plugins de terceros salvo SMTP, con actualizaciones de seguridad al día, XML-RPC apagado y el listado de usuarios por REST apagado.
- **Backups**:
  - diarios de Hostinger;
  - un export mensual del registro (Excel + hash) que va por correo a RR.HH. y a Google Drive mediante Make;
  - un dump semanal cifrado de la base de datos.
- **Opcional**: cifrar el monto del sueldo en la base de datos con libsodium.

---

## 10. Cumplimiento legal y datos personales

Esto es lo que entendemos de la norma; hay que confirmarlo con el contador o el abogado laboral.

- **Registro de asistencia (D.S. 004-2006-TR)**:
  - el trabajador marca personalmente;
  - contenido mínimo: razón social y RUC, nombre y DNI del trabajador, fecha y hora y minuto de ingreso y de salida, y sobretiempo;
  - puede ser digital, con medidas contra la adulteración;
  - se conserva 5 años y debe estar a disposición de SUNAFIL y del trabajador.
- **Datos personales (Ley 29733 y su reglamento, D.S. 016-2024-JUS)**:
  - aviso escrito a cada trabajador sobre qué se guarda (hora, IP, dispositivo, motivo), para qué, quién accede y por cuánto tiempo;
  - **no se guardan** huellas (se quedan en el celular), fotos ni ubicación;
  - acceso restringido por rol;
  - consultar con el abogado si hay que inscribir el banco de datos de trabajadores ante la Autoridad Nacional de Protección de Datos Personales.
- **Retención**: el registro se guarda 5 años. Qué hacer con los perfiles de quienes dejan la empresa se define con el contador o el abogado.

---

## 11. Dashboard e informes

- **Panel del día** (fase 1), que se actualiza cada 30 s:
  - presentes, tarde y ausentes;
  - en refrigerio, con los minutos que lleva;
  - fuera, con el motivo;
  - marcas a revisar y solicitudes pendientes;
  - estado de la pantalla QR y avisos de IP nueva.
- **Dashboard general** (fase 3), por mes:
  - horas trabajadas, horas extra (en horas y soles estimados), tardanzas, faltas y feriados trabajados, por trabajador y en total;
  - comparación con meses anteriores;
  - costo estimado de las horas extra.
- **Informe por trabajador**: calendario del mes con colores por estado, el detalle de cada día (marcas, prueba usada, correcciones) y totales. Se exporta en Excel; el PDF es opcional.
- **Vista del trabajador**: su propio informe, sin datos de los demás.
- **Exports**:
  - registro de asistencia mensual, en el formato para SUNAFIL;
  - pre-planilla para el contador.

---

## 12. Notificaciones (opcional, fase 4)

| Evento | A quién |
|---|---|
| A las 20:00 sigue figurando como "trabajando" | Trabajador |
| Refrigerio o salida temporal que pasa del límite | Jefe |
| Solicitud nueva | Jefe |
| Solicitud aprobada o rechazada | Trabajador |
| Ausentes a las 9:15 | Jefe |
| Pantalla QR sin conexión | Administrador |
| IP nueva detectada | Administrador |
| Export mensual listo | RR.HH. |

Canales:
- **Correo** desde el principio, por SMTP del dominio.
- **WhatsApp** después, mediante Make o el número de la API de Meta del bot.
- **Push web** solo si hace falta; en iPhone solo funciona con la app instalada.

---

## 13. Fases y estimación

La estimación es gruesa y sirve solo como orden de magnitud.

| Fase | Entrega | Horas |
|---|---|---|
| 0. Preparación | Decisiones pendientes (sección 16), IP del router, sitio en Hostinger, subdominio, repositorio, tablet | 4–8 |
| 1. Registro (cumple la norma) | Perfiles básicos, activación con passkey, marcas con motivos, WiFi o QR, pantalla, "mis marcas", panel del día, correcciones y auditoría, export mensual, backups | 50–70 |
| 2. Horas y sueldos | Horarios, calendario y feriados, cálculo del día, sobretiempo autorizado, sábados, domingos y feriados, sueldos con historial, valor hora, permisos y sustentos, pre-planilla | 40–60 |
| 3. Dashboard e informes | Dashboard general, informe por trabajador, Excel y PDF | 20–30 |
| 4. Notificaciones | Correo, luego WhatsApp | 10–20 |
| Piloto | Dos semanas en paralelo con el método actual | 10–15 |
| **Total** | | **≈ 135–200** |

Con la fase 1 ya se cumple el registro de asistencia que pide la norma. La fase 2 es la que depende de las reglas que valide el contador.

**14-11-2026:** la fase 2 empezó con la versión 0.7.0 (cálculo del día, horas extra autorizadas, sueldos con historial y pre-planilla). Las reglas de la sección 6.5 quedaron configurables en Ajustes, a la espera del contador. Todavía no se guardan los días en `pka_dias`: se calculan al vuelo.

**14-11-2026:** la fase 3 llegó con la versión 0.8.0: Resumen del mes (dashboard con comparación de 6 meses) e Informe por trabajador (calendario, detalle, Excel y vista para imprimir o guardar como PDF). El PDF sale del navegador, sin librerías en el servidor.

**14-11-2026:** la fase 4 (avisos) llegó con la versión 0.9.0. Tiene una cola en la tabla `avisos` y un cron cada 5 minutos, y agrupa por destinatario. Avisa por correo y por un webhook firmado para WhatsApp. Todo empieza apagado. El envío por WhatsApp (escenario de Make o bot con la API de Meta) queda para cuando se apruebe la plantilla del mensaje en Meta.

**Decisión del 13-11-2026:** el MVP son las fases 0 y 1. Las fases 2, 3 y 4 se harán por etapas, según lo que pida gerencia. El avance se lleva en [TAREAS.md](../TAREAS.md).

---

## 14. Pruebas y piloto

- **Pruebas automáticas (PHPUnit) del motor de cálculo**, con al menos estos casos:
  - día normal;
  - tardanza dentro y fuera de la tolerancia;
  - refrigerio largo;
  - salida por encargo y salida personal;
  - emergencia sin regreso;
  - olvido de salida;
  - sábado sin programar;
  - domingo con descanso sustitutorio;
  - feriado pagado;
  - más de 2 horas de sobretiempo;
  - cambio de sueldo a mitad de mes;
  - día que pasa la medianoche.
- **Pruebas de validación de marcas**:
  - sin presencia;
  - ticket vencido o reutilizado;
  - QR de una ventana vieja;
  - doble marca;
  - estado inválido;
  - passkey revocada;
  - límite de intentos.
- **Celulares reales**: Android con Chrome e iPhone con Safari, con la app instalada y desde el navegador.
- **Piloto**: una semana con 3 o 4 trabajadores y una semana con todos, en paralelo con el método actual, comparando los resultados.

---

## 15. Riesgos

| Riesgo | Mitigación |
|---|---|
| Un trabajador presta su celular desbloqueado | Un celular por trabajador, panel del jefe en vivo; opcional: foto al marcar, sin reconocimiento facial |
| QR reenviado por WhatsApp en menos de 60 s (complicidad) | Validez corta; si ocurre, pasar al modo `wifi_y_qr` |
| La señal del WiFi llega fuera del taller | Modo `wifi_y_qr` o `solo_qr` |
| La IP del taller cambia o es compartida (CGNAT) | QR como respaldo, aviso de IP nueva, pedir IP fija |
| Pantalla apagada y sin WiFi a la vez | Marca manual del jefe con motivo |
| Trabajador sin smartphone o sin bloqueo de pantalla | Pendiente de decidir: modo kiosko en la tablet con PIN, o marca asistida |
| Error en el cálculo de pagos | Pruebas automáticas, validación del contador, montos marcados como estimados |
| Pérdida de datos | Backups de Hostinger, export mensual fuera del hosting, dump semanal |

---

## 16. Pendiente de decidir (con gerencia y el contador)

1. **Jornada**: ¿9:00 a 19:30 de lunes a viernes? ¿Se trabaja los sábados? ¿Cuánto dura el refrigerio y en qué franja?
2. **Tardanzas**: ¿cuánta tolerancia? ¿La tardanza se cuenta desde las 9:00 o desde el fin de la tolerancia? ¿Qué política de descuento se aplica?
3. **Salidas**: ¿cuáles cuentan como tiempo trabajado (encargo, salud, emergencia)?
4. **Pago**: ¿cuál es la fórmula del valor hora? ¿Quién cobra por hora?
5. **Horas extra**: ¿quién las autoriza y con cuánta anticipación? ¿Se pagan o se compensan con descanso?
6. **Jefes**: ¿quién aprueba las solicitudes de quién?
7. **Celulares**: ¿todos tienen smartphone con bloqueo de pantalla? Si no, ¿modo kiosko con PIN en la tablet o marca asistida?
8. **IP del taller**: revisar el router por si hay CGNAT y ver si se puede pedir IP fija.
9. **Tablet**: ¿se compra o hay una disponible? ¿Dónde va el soporte en la entrada?
10. **Aviso de datos personales**: redactarlo con el abogado.
11. **Método actual de asistencia** y fecha de inicio del piloto.
