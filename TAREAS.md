# Control de tareas — Sistema de asistencia Pekokis

Este archivo lleva lo hecho, lo pendiente y la bitácora del proyecto. Se actualiza cada vez que avanzamos.
El detalle técnico de cada punto está en [docs/plan-tecnico.md](docs/plan-tecnico.md).

**Estado actual (09-12-2026):** en producción está la **0.34.0**, con la página de ayuda y el manual en Word, con todo lo de las maquetas, los cambios pedidos por gerencia, roles y permisos, "Ver como", filtros, eventos, cambio de feriado y cumpleaños. Hay 4 trabajadores reales en prueba. **Siguiente:** el [plan de arranque](#plan-de-arranque-armado-el-03-12-2026), para empezar oficialmente el viernes 1 de enero de 2027.

**Estrategia:** primero un MVP con las fases 0 y 1 del plan (registro de asistencia funcionando y conforme a la norma). Después, mejoras por etapas según lo que opine gerencia.

Leyenda: `[x]` hecho · `[ ]` pendiente · `[~]` en curso

---

## Plan de arranque (armado el 03-12-2026)

**Meta:** que desde el **viernes 1 de enero de 2027** la asistencia oficial y la planilla de enero salgan del sistema. Diciembre es la prueba con todos, en paralelo con el método actual.

**Dónde estamos (revisado en producción el 03-12):**
- La 0.32.2 funciona y "Estado del sistema" está en orden.
- Solo hay 4 trabajadores reales (Maycol, Reyna, Marcos y Brigitte), y casi no marcan bien. Desde el 16-11, Brigitte no marcó ningún día y, de unos 10 días con marcas, solo 1 salió normal.
- Además sigue activa una red de pruebas, el correo no está configurado y el aviso de datos no tiene revisión legal.

### Etapa 1 — Preparar (jueves 3 a lunes 7 de diciembre)
El martes 8 y el miércoles 9 son feriado.
- [x] **(Maycol) Correo del sistema (SMTP).** Hecho el 04-12: envía desde asistencia@pekokis.com por mail.pekokis.com, y la prueba llegó a la bandeja de admin1@pekokis.com (ver bitácora). Opcional: probar "Enviar respaldo" en Informes.
- [ ] **(Maycol, o Claude con su OK) Presencia en el taller:**
  - Quitar las 2 redes de la casa de Maycol (187.102.208.128 y .129) antes del martes 15. El 07-12 y otra vez el 09-12, Maycol prefirió dejarlas por ahora.
  - Preguntar al proveedor de internet si la IP del taller es fija, porque ya tuvo 3 distintas.
  - [x] Confirmar el modo. El 09-12 a las 09:39, Marcos lo cambió de "WiFi del taller y QR" a **"Solo WiFi del taller"**; su rol lo permite. Sin la tablet, con "WiFi y QR" nadie podía marcar. Maycol decidió dejar **Solo WiFi** para el piloto. Cuando la tablet esté en la entrada, se vuelve a decidir; si la IP no es fija, conviene "WiFi del taller o QR".
  - Si el modo usa QR: la tablet en la entrada, con su soporte y su cargador, y la pantalla del QR conectada. Las 3 registradas están sin conexión desde el 30-11.
- [ ] **(Maycol → abogado) Aviso de datos personales.** Mandar el texto de `/privacidad/`, que ya tiene la razón social, el RUC y la dirección de FUSION ART SAC. Aplicar sus cambios **antes** de activar a la gente: si el texto cambia después, todos tienen que volver a aceptarlo.
  - [x] 07-12: preparado para enviar, con 7 preguntas y un texto corregido: [Aviso para revisión legal](https://claude.ai/artifact/7zVMJrs9E348zykwaRsKAo). El texto publicado no menciona pagos, recibos, constancias, amonestaciones ni salud, y dice que gerencia entra "solo para consulta".
  - [ ] Que Maycol lo envíe al abogado, y con su respuesta guardar el texto en Seguridad y reglas → Empresa y datos personales.
- [ ] **(Gerencia) Cerrar lo que sigue "por confirmar"**. Preparado el 07-12 para que elijan en una tabla: [Decisiones de gerencia](https://claude.ai/artifact/8GNxf8Q5dca1tP7gdTwZvt).
  - los 60 minutos de comida cuando no se marca;
  - si las faltas y las tardanzas descuentan;
  - cómo se paga la madrugada que cae en sábado, domingo o feriado;
  - el límite de 16 h y que gerencia apruebe cada registro;
  - quién aprueba las solicitudes de quién.
- [ ] **(RR.HH.) La lista del equipo completo.** Por persona: nombres, DNI, cargo, área, horario, honorario y tarifas, cumpleaños, celular y correo. Anotar también quién no tiene un smartphone con bloqueo de pantalla.
  - [x] 07-12: Excel para llenar, en `Downloads/pekokis/documentos/asistencia/Lista-del-equipo-asistencia.xlsx`. No subir al repositorio el archivo lleno: lleva DNI y pagos.
- [x] **Feriados de 2027.** Ya estaban cargados desde noviembre, los 16 nacionales (revisado el 07-12). Los de diciembre también: 8, 9, 14 (cena de Navidad, del taller) y 25.

### Etapa 2 — Cargar y activar (jueves 10 a sábado 12 de diciembre)
- [ ] **(RR.HH., o Claude con la lista) Cargar a cada persona:** su perfil en Perfiles, su horario en Horarios y su honorario y tarifas en Sueldos y tarifas.
- [ ] **(Maycol, en el taller) Activar los celulares.** Cada persona abre su enlace de activación, acepta el aviso, pone su PIN y hace una marca de prueba. Son unos 5 minutos por persona.
- [ ] **(Maycol) Roles** para RR.HH. y los jefes, en Roles y permisos, cada uno con su área.
  - [x] 07-12: creados en producción **Control y personas** y **Control, personas y sistema**, los dos con todo el taller (ver bitácora).
  - [x] 07-12: cuentas creadas. Reyna Gonzales (Control y personas), Marcos Gutierrez (Control, personas y sistema) y el administrador `admin1`.
  - [x] 07-12: `admin1` es la cuenta de gerencia (dicho por Maycol). No tiene perfil de trabajador; solo habría que enlazarla si esa persona llega a marcar asistencia.
  - [x] Subir la 0.33.2 y enlazar el usuario `admin` al perfil de Maycol (07-12, fila 54 de la guía de despliegue).
  - [x] Subir la 0.33.3, con el arreglo de "Hoy/Ayer" en "¿Olvidaste marcar algo?" (09-12). En producción ya se ven la versión y el `app.js` nuevo.
  - [x] Subir la 0.33.4 (09-12): en Solicitudes, las 5 de Marcos y Reyna ya salen en rojo, "No cuadra con su día", con "Abrir su día".
  - [ ] Ver en un celular real lo de la 0.33.3 y la 0.33.4 (filas 55 y 56): los días con su fecha, las marcas del día y el aviso al pedir algo que no cuadra. Lo hace Maycol desde su propia app.
  - [x] 07-12: Reyna ya entró al panel y activó su huella o rostro en un Mac o iPad (se ve en la Auditoría).
  - [x] Que entre Marcos: el 07-12 a las 17:03 ya aprobó una solicitud de Reyna.
  - [ ] Que entre gerencia (`admin1`).
  - [x] 07-12: 0.33.0 subida por Maycol y verificada en producción. Trae "Ver como" y corrige el error del enlace: los perfiles de Reyna y de Marcos ya se pueden editar.
  - [x] 07-12: 0.33.1 subida por Maycol y verificada en producción. En Solicitudes y en el día de cada persona ya no salen los botones en lo propio.
- [x] **Encender los avisos a gerencia.** Hecho el 09-12 con el OK de Maycol: **No llegó**, **Solicitud nueva de "olvidé marcar"** y **Jornada muy larga**. Llegan a admin1@pekokis.com; el resto sigue apagado.
- [x] **Ayuda para el equipo (0.34.0, 09-12).** Página `asistencia.pekokis.com/ayuda/` con cómo usar todo y 29 preguntas frecuentes, y el mismo texto en Word (`documentos/asistencia/Manual-de-uso-Asistencia-Pekokis.docx`).
  - [x] 09-12: Maycol subió la 0.34.0 y Claude la revisó en producción (fila 57 ✔): la página, el buscador y los enlaces del panel, de la app y del celular.
  - [ ] Enviar el Word a RR.HH. y a gerencia, y el enlace de la ayuda a los trabajadores cuando activen su celular.
- [ ] **Probar con un celular lo que falta:**
  - pedir un cambio de feriado y aprobarlo;
  - ver el calendario de cumpleaños y ocultar el propio.

### Etapa 3 — Piloto con todos (martes 15 a jueves 31 de diciembre)
El lunes 14 es la cena de Navidad y no se trabaja; el viernes 25 es feriado.
- [ ] **(Maycol) Reiniciar las horas de todos antes de empezar**, en Seguridad y reglas → Prueba piloto. Así se borran las marcas, las solicitudes y las tardanzas de noviembre y diciembre. El 09-12 Maycol prefirió no cambiar la herramienta; al usarla:
  - **Desmarcar "Terminar la prueba piloto"**, que viene marcado. Si no, la herramienta se cierra para siempre y no se puede volver a usar el 31.
  - No marcar a nadie en "Personas de prueba" ni en "Usuarios del panel de prueba". Ahí salen Maycol, Reyna, Marcos y Brigitte, y los usuarios de Reyna y Marcos. Una persona marcada se borra con su celular y su honorario, y un usuario marcado se borra de WordPress.
  - "Pagos marcados y descuentos" viene marcado: se borran. Los recibos por honorarios no se tocan, porque esa casilla viene sin marcar.
  - En "El registro cuenta desde el", poner el día en que empieza el piloto.
  - Se conservan las personas con su celular activado, los usuarios y roles, los horarios, los feriados, las redes, las pantallas, los ajustes, los honorarios y la auditoría.
- Todos marcan con el sistema y **en paralelo se sigue con el método actual**, que es el oficial en diciembre.
- **Cada día (unos 10 minutos, RR.HH. o Maycol):** revisar "Requiere tu atención" en el Dashboard y resolver lo del día anterior: salidas sin marcar, faltas y solicitudes de "olvidé marcar".
- [ ] **Viernes 18, primer corte:**
  - ¿Marcan todos?
  - ¿Cuántos días quedaron incompletos?
  - ¿Cuadran las horas de la semana con las del método actual?
- [ ] **Miércoles 23, segundo corte:** lo mismo.
- [ ] **Miércoles 30, decidir si se arranca el 1 de enero.** Se arranca si se cumple todo esto:
  - todos marcan y menos de 1 de cada 10 días queda incompleto;
  - las horas del sistema cuadran con las del método actual, o las diferencias tienen explicación;
  - el correo funciona y el aviso de datos está revisado.

  Si algo no se cumple, el piloto sigue en enero y el arranque pasa al 1 de febrero.

### Etapa 4 — Arranque (jueves 31 de diciembre y enero)
- [ ] **Jueves 31, al cerrar el día (Maycol, o Claude con su OK),** en Seguridad y reglas → Prueba piloto:
  - Descargar el registro de noviembre y el de diciembre, y el Resumen mensual de diciembre en Excel. Sirven para la comparación final con la planilla de diciembre.
  - Borrar la asistencia del piloto.
  - Quitar solo a las personas de prueba (Julia, Ana, Beto y Carla) y sus usuarios. En esa lista también salen las personas reales: no marcarlas. Las 4 personas de prueba están cesadas (fecha 30-11). El 09-12 sus 4 usuarios (`prueba.jefe`, `prueba.rrhh`, `prueba.gerencia`, `carla.prueba`) quedaron sin perfil, por pedido de Maycol: ya no entran al panel. Ojo: sin perfil ya no salen en la lista de "Usuarios del panel de prueba" de la limpieza. Si se quieren borrar del todo, se borran desde Usuarios de WordPress.
  - No borrar los recibos por honorarios si son reales.
  - Terminar la prueba piloto.
- [ ] **Viernes 1 de enero:** desde este día todo cuenta, y el registro oficial de asistencia es el del sistema.
- [ ] **Primera semana de enero:** pagar diciembre con el método actual y compararlo con el Excel de diciembre del sistema.
- [ ] **Primera semana de febrero:** la planilla de enero sale de la Calculadora de pagos, y los recibos por honorarios se revisan en el sistema.

**Puede esperar hasta después del arranque:** WhatsApp, los avisos push, las vistas para trabajadores en tablet o computadora, y las filas de la guía de despliegue que no están en este plan.

---

## MVP

### 0. Preparación
- [x] Plan técnico — `docs/plan-tecnico.md`
- [x] Repositorio local y remoto `origin` en GitHub (primer push el 13-11)
- [x] Decidir el stack → **WordPress + plugin propio**, con la lógica de negocio en PHP puro
- [ ] Revisar la IP WAN del router del taller (¿CGNAT? ¿IP fija?)
- [ ] Revisar qué mide el 77 % de "Uso de recursos" del plan de Hostinger antes de agregar otro sitio
- [x] Preparar el despliegue:
  - `scripts/empaquetar.php` genera un zip con las librerías de producción (sin pruebas ni PHPUnit), que se sube desde wp-admin sin necesidad de SSH. Probado: el plugin empaquetado pasó la prueba de punta a punta;
  - guía paso a paso en `docs/despliegue-hostinger.md`;
  - "Estado del sistema" en Ajustes, que revisa 13 puntos.
- [~] **(Maycol)** Crear el sitio en Hostinger, aparte del staging. Pasos 1 a 9 de la guía
  - [x] WordPress instalado desde cero. Por ahora está en el dominio temporal `papayawhip-caribou-477306.hostingersite.com`
  - [x] `asistencia.pekokis.com` conectado y con SSL:
    - Cloudflare: registro A a `157.173.214.139` y CNAME `www.asistencia`, los dos con nube gris;
    - certificado Let's Encrypt para los dos nombres, válido hasta el 12-02-2027;
    - `http` y `www` redirigen a `https://asistencia.pekokis.com`, y WordPress ya usa ese dominio.
  - [x] Pasos 3 a 6: PHP 8.3, caché apagada, plugins de Hostinger fuera, `wp-config.php` (secreto, `DISABLE_WP_CRON`), plugin 0.5.0 y tema vacío. "Estado del sistema" en verde en 11 de 13 puntos
  - [x] Paso 7: cron de hPanel `*/5 * * * *` con `/usr/bin/php /home/u412994707/domains/asistencia.pekokis.com/public_html/wp-cron.php`. Al principio la hora estaba en `0`, lo que hacía que solo corriera entre las 00:00 y las 00:55; se corrigió a `*`
  - [x] Paso 8: correo SMTP y correo de RR.HH. en Exportar. **Hecho el 04-12** con un buzón del cPanel de Bluehost, la opción (a) de abajo (ver bitácora). Falta probar "Enviar respaldo". Antes estuvo **APLAZADO (18-11):** Maycol lo coordina con los encargados de los correos. Esto es lo que hay que decidir y hacer:
    - **Quién envía.** Hay tres opciones:
      - (a) una cuenta nueva en el cPanel de Bluehost, por ejemplo `asistencia@pekokis.com`, con `mail.pekokis.com`, 465 SSL. Funciona porque hay DKIM `default._domainkey` y el SPF incluye websitewelcome.com, pero el buzón no recibe nada porque el MX apunta a Google;
      - (b) Mailjet, que ya está en el SPF y tiene DKIM `mailjet._domainkey`; hay que averiguar quién tiene la cuenta;
      - (c) Google Workspace, que necesitaría agregar `include:_spf.google.com` al SPF y activar DKIM en Workspace.
    - **Si se elige (a):** revisar en cPanel → Email Routing que pekokis.com esté en "Remote Mail Exchanger". Si está en "Local", Bluehost se queda con los correos que van a @pekokis.com.
    - **WP Mail SMTP en producción:** hoy está en "Otro SMTP", sin terminar y sin sus tablas. La contraseña la escribe Maycol. Después hay que mandar el correo de prueba a admin1@ y a un Gmail.
    - **Mientras tanto:** no salen los avisos por correo ni los correos para elegir contraseña. El respaldo sí puede salir por el webhook de Make si el cron funciona.
  - [ ] Paso 9: usuarios de RR.HH. y jefes, y Two Factor
  - [ ] Paso 10: en el taller, agregar la red del WiFi y activar la pantalla
- [x] **(Maycol)** Subdominio `asistencia.pekokis.com` en Cloudflare en modo solo DNS, más SSL de Hostinger. Paso 2 de la guía
- [ ] **(Maycol)** En el taller: agregar la red del WiFi y activar la pantalla. Paso 10 de la guía
- [x] Entorno local con Laragon:
  - WordPress 7.1 en español en `C:\laragon\www\asistencia` (`https://asistencia.test`; las passkeys exigen HTTPS, así que hay que activar el SSL de Laragon para abrirlo en el navegador), con base de datos `pka_asistencia` y WP-CLI en `C:\laragon\bin\wp-cli\wp-cli.phar`.
  - El plugin está enlazado (junction) a esta carpeta, así que los cambios se ven al instante.
  - El usuario de prueba está en `.env.local`, que no se sube al repositorio.
- [ ] Conseguir la tablet para la pantalla QR y su soporte en la entrada

### 1. Base
- [x] Núcleo en PHP puro (`src/Nucleo`) con 59 pruebas automáticas: estados, validación de marcas, presencia por IP y QR, pase de presencia, cadena de hashes y día laboral
- [x] Esqueleto del plugin, tema vacío, instalador (13 tablas, roles `pka_jefe` y `pka_rrhh`, motivos y horario base) y endurecimiento básico. Probado en WordPress 7.1 local
- [x] Perfiles de trabajadores (Asistencia → Trabajadores):
  - alta y edición con motivo, todo registrado en la auditoría;
  - cese, que revoca el celular y la llave;
  - búsqueda y lista de activos y cesados.
- [x] Horarios (Asistencia → Horarios):
  - crear y editar: días laborables, entrada y salida por día, tolerancia y refrigerio (mínimo legal de 45 min, o 0);
  - muestra las horas por semana (el máximo legal es 48) y cuántos trabajadores usa cada horario;
  - editar exige un motivo y queda en el historial como "Sábado: 09:00–13:00 → 08:00–13:00";
  - no se puede desactivar un horario en uso;
  - avisa que editar cambia también los días anteriores; para un cambio "desde una fecha", conviene crear otro horario.
- [x] Motivos de salida por defecto (catálogo en el núcleo; se cargan al instalar)

### 2. Identidad (passkeys)
- [x] Enlace de activación de un solo uso: vence en 24 h y el token va después de `#`. Con él se registra la passkey, con verificación del usuario obligatoria y attestation "none"
- [x] Identificación con huella y ticket de marca (2 min, un solo uso). Límite de 10 fallos por IP cada 15 min
- [x] Un celular por trabajador. Al cesar se revocan el celular y la passkey; para cambiar de celular se genera un enlace nuevo
- [x] Al activar un celular nuevo se revocan solos la llave y el celular anteriores; queda en la auditoría cuántas llaves se revocaron

### 3. Presencia
- [x] Redes autorizadas y modo de presencia (Asistencia → Ajustes): muestra tu IP, avisa si es CGNAT, permite agregar, activar y desactivar redes, y elegir uno de los 4 modos
- [x] Pantalla QR en `/pantalla/`:
  - se activa desde la misma tablet, con un administrador con sesión iniciada;
  - muestra el QR (SVG generado en el servidor con `chillerlan/php-qrcode`), el código de 6 dígitos, la cuenta regresiva y la hora;
  - mantiene la pantalla encendida (Wake Lock);
  - las pantallas se pueden desactivar en Ajustes.
- [x] Pase de presencia: `/m?q=…` (el QR escaneado) o el código de 6 dígitos que se escribe en la app cuando no está en el WiFi; luego se reintenta la marca sin volver a poner la huella. Límite de 5 códigos fallidos por IP cada 15 min
- [x] Alertas en el panel: pantalla sin conexión (más de 5 min) e **IP nueva**:
  - si hoy llegan 3 o más marcas por QR de 2 o más personas desde una red no autorizada, "Hoy" lo avisa;
  - Ajustes ofrece el botón "Sí, es la nueva IP del taller" (o desaconseja agregarla si es CGNAT);
  - en IPv6 agrupa por prefijo /64;
  - nunca la agrega sola.

### 4. Marcas
- [x] Máquina de estados, validación en el servidor, antirrebote y cadena de hashes. Usa un candado por trabajador y otro para la cadena en MySQL. API: `/identificar`, `/marcas` y `/presencia`
- [~] App del trabajador en `/` y `/activar/`: estado, botones válidos, motivos, nota, marcas de hoy, aviso de presencia y código de la pantalla. Ya se vio en el navegador (pantallas de inicio y de la tablet). Falta probar la huella real
- [x] "Mis marcas del mes" en la app:
  - días con marcas, horas en el taller, tardanzas con sus minutos, días sin salida y solicitudes pendientes;
  - se ve el mes actual y el anterior;
  - no gasta el ticket, así que después se puede marcar sin volver a poner la huella.
- [~] App instalable (PWA):
  - el manifest está en `/manifest.webmanifest`, con íconos de 192 y 512 px, incluido el adaptable de Android, y el ícono de iPhone;
  - el service worker en `/sw.js` solo guarda en caché los archivos estáticos, nunca la API ni las páginas.

  Falta comprobar en Chrome y en el celular que se instala: el navegador integrado de Claude no admite service workers, ni siquiera uno de prueba de una línea
- [x] Salida por emergencia sin presencia, marcada para revisión

### 5. Revisión y auditoría
- [x] Panel del día (Asistencia → Hoy):
  - muestra ausentes, quién llegó tarde (con los minutos), en refrigerio (avisa si se pasó del tiempo), fuera con motivo, presentes, por llegar y quién terminó;
  - se actualiza cada minuto;
  - el jefe ve solo a su equipo y RR.HH. ve a todos.
- [x] Revisión de marcas: aprobar o rechazar emergencias y salidas personales o de salud. Para rechazar hay que escribir una nota; queda en la auditoría
- [x] Solicitud "olvidé marcar":
  - el trabajador la pide desde la app (hoy o ayer, hora, marca y qué pasó), y la app le avisa si ayer quedó sin salida;
  - el jefe la aprueba o la rechaza con nota en "Hoy".
- [x] Marca manual del jefe y anulación de marcas, desde el detalle del día de cada trabajador:
  - antes de aplicar, se revisa que el día quede lógico (no dos entradas seguidas, no salidas sin entrada);
  - no se aceptan horas futuras ni de hace más de un mes;
  - la marca anulada queda en la tabla, tachada.
- [x] Visor del historial (Asistencia → Historial, rol RR.HH. o administrador):
  - quién hizo qué, cuándo, sobre quién, qué cambió ("antes → después", con horas de Lima y nombres en lugar de claves) y el motivo;
  - filtros por fechas, tipo, trabajador, quién lo hizo y texto, con páginas de 50 registros;
  - avisa si la cadena del historial fue alterada;
  - descarga en CSV para Excel (UTF-8, separado por punto y coma), y la descarga también queda registrada;
  - enlaces desde la lista de Trabajadores y desde el detalle del día.
- [x] ~~Cierre del día por cron~~ → se reemplazó por "Días anteriores por revisar" en Hoy (últimos 7 días, sin salida o laborables sin marcas). Se calcula al momento, así que nunca queda desactualizado cuando se aprueba una corrección

### 5-bis. Feriados, ausencias y permisos del panel (versión 0.6.0)
- [x] Calendario (Asistencia → Calendario):
  - feriados y días no laborables de la empresa;
  - botón para cargar la lista sugerida de los 16 feriados nacionales del año, con Jueves y Viernes Santo calculados;
  - en esos días nadie figura ausente ni con falta, y el Excel los lista.
- [x] Ausencias justificadas (Asistencia → Ausencias):
  - vacaciones, descanso médico, licencia, permiso u otra, por rango de fechas, sin cruces;
  - se anulan con motivo; el panel las muestra como "Ausencia justificada" y no cuentan como falta;
  - aparecen en "Mis marcas del mes" y en una hoja nueva del Excel;
  - no se suben certificados médicos: son datos de salud, así que solo se anota su número.
- [x] Rol **Gerencia** (solo lectura): ve el panel de todos, el historial y descarga el Excel; no aprueba, no corrige ni gestiona personal. Nueva capacidad `pka_exportar`.
- [x] **Nadie se aprueba a sí mismo:** el perfil se enlaza con su usuario de wp-admin, y ese usuario no puede revisar, aprobar, registrar ni anular sus propias marcas. Tampoco puede ser su propio jefe.

### 6. Exportes y respaldo
- [x] Export mensual del registro (Asistencia → Exportar), en Excel con tres hojas:
  - "Registro": empleador, RUC, ingreso y salida por día, refrigerio, salidas y tiempo en el taller;
  - "Marcas": todas, incluidas las anuladas, con prueba, origen, revisión y hash;
  - "Integridad": estado de la cadena y último hash.

  Cada descarga queda en la auditoría con el SHA-256 del archivo.
- [~] Respaldo mensual: el día 1 a las 06:00 se envía por correo el Excel del mes anterior (destino configurable), y también se puede enviar a mano. En Hostinger hace falta que el correo del sitio funcione (SMTP) y el cron real.
- [x] **Copia en la nube:** el Excel también se envía firmado (HMAC) a un webhook. El escenario de Make **"Respaldo asistencia → Google Drive"** (webhook → Google Drive, carpeta "Respaldos asistencia Pekokis" de admin1@pekokis.com) está activo, conectado en producción y probado el 14-11.

### 7. Calidad y puesta en marcha
- [x] Pruebas automáticas:
  - 129 del núcleo (`composer test`);
  - 188 de todo el flujo contra el WordPress local, con un autenticador simulado (`tests/integracion/flujo-marcas.php`);
  - `tests/integracion/datos-demo.php` carga 5 trabajadores de ejemplo, con casos de hoy y de ayer, para ver el panel.
- [ ] Pruebas en celulares reales: Android (Chrome) e iPhone (Safari)
- [~] Aviso de datos personales (Ley 29733):
  - hecho: un borrador con placeholders del empleador, que se acepta con una casilla al activar el celular;
  - si cambia el texto se pide aceptarlo de nuevo, y queda la versión y la fecha en el perfil más el registro en el historial;
  - se puede leer en `/privacidad/` y se edita en Ajustes.
  - **Falta que lo revise el abogado** antes de activar a nadie.
- [ ] Piloto: una semana con 3 o 4 trabajadores y una semana con todos, en paralelo con el método actual

---

## Después del MVP (según lo que pida gerencia)

- [x] **Fase 2 — Horas y pagos** (versión 0.7.0, rehecha en la 0.10.0 para pagar por recibos por honorarios, como piden las maquetas):
  - [x] Varios horarios, calendario y feriados, ausencias justificadas (de la 0.4.0 y la 0.6.0).
  - [x] **Cálculo del día** (`CalculoJornada`):
    - mide las horas trabajadas, la comida (y descuenta 60 min si no la marcó en un día laborable), la tardanza, la salida anticipada y las salidas pagadas;
    - clasifica el día (laborable, libre, sábado, domingo o feriado) y saca las horas extra (lo que pasa de 9 h 30 de lunes a viernes, sin autorizar) y las de sábado, domingo y feriado;
    - estado del día: completo, incompleto, por revisar, falta, justificado o descanso.
  - [x] **Honorario y tarifas** (ficha del trabajador): honorario mensual más tarifa extra, de sábado, de domingo y de feriado, con historial. Un cambio cierra el anterior y un error se anula. El historial de cambios oculta los montos a quien no puede ver sueldos, y nadie registra los suyos.
  - [x] **Pago del mes** (`PrePlanilla`): honorario + horas × tarifa, sin descuentos, con estado "Listo para pagar", "Resolver incidencia" o "Falta su honorario", y la explicación en palabras para "Ver cálculo".
  - [x] **Planilla de pagos** en Excel (Exportar): una fila por persona con horas, tarifa y monto de cada tipo, total y estado; el detalle por día; las reglas.
  - [x] **Se quitó** la autorización de horas extra de la 0.7.0 (pantalla Horas extra, aviso "sin autorizar", sobretasas 25/35 %, valor hora). La tabla `sobretiempo` queda sin uso.
  - [x] **Calculadora de pagos** (Asistencia → Pagos, versión 0.11.0, G10 y G10B de las maquetas):
    - el total y lo que falta antes de pagar;
    - una fila por persona con honorario, horas adicionales, total, recibo ("Coincide" / "Difiere"), estado y "Ver cálculo" en palabras;
    - casilla "Pagado" y planilla de las listas o de todas.
  - [x] **Recibos por honorarios** (versión 0.11.0, T8 y G11 de las maquetas):
    - el trabajador envía, ve y anula su recibo desde la app ("Mi recibo");
    - gerencia lo revisa por mes, lo marca recibido u observado, recuerda a quien falta y ve el historial de cada persona;
    - los PDF van a una carpeta privada.
  - [ ] Por confirmar con el responsable: los 60 min de comida no marcada, si las faltas o tardanzas descuentan algo, y cómo se pagan las horas de madrugada que caen en sábado, domingo o feriado.
  - [ ] Guardar los días calculados (`pka_dias`) si el cálculo al vuelo se vuelve lento.
- [x] **Fase 3 — Dashboard e informes** (versión 0.8.0):
  - [x] **Resumen del mes** (Asistencia → Resumen del mes):
    - tarjetas con horas trabajadas, horas extra, sábado, domingo y feriado, tardanzas, faltas, puntualidad, total a pagar (si ve sueldos) y días por revisar;
    - comparación con los 5 meses anteriores, con flechas ▲▼ (en rojo lo que empeoró);
    - tabla por trabajador. Un jefe solo ve a su equipo.
  - [x] **Informe por trabajador** (Asistencia → Informe):
    - calendario del mes con colores por estado (completo, tarde, falta, justificado, descanso, descanso trabajado, por revisar, incompleto);
    - el detalle de cada día con sus marcas (las anuladas tachadas, y si es manual o corrección);
    - totales.
  - [x] Exportes del informe: Excel (resumen, días y marcas) y una vista para imprimir o "Guardar como PDF" desde el navegador. Las dos descargas quedan en el historial.
  - [x] **Calendario en la app del trabajador** ("Mis marcas del mes", versión 0.8.1):
    - los mismos estados y colores que el informe del panel, con rótulos cortos para que entren en el celular (OK, Tarde, Falta, Just., Desc.) y la leyenda abajo;
    - hoy va con borde rosa, y hay modo oscuro;
    - cada día dice su estado completo a los lectores de pantalla.
  - [x] **Gráficos en el Resumen del mes** (0.8.1):
    - horas trabajadas, horas extra autorizadas y faltas de los últimos 6 meses, cada uno con su propio eje;
    - horas trabajadas por persona en el mes;
    - SVG propio sin librerías, un solo color validado (azul #2a78d6) y un tooltip al pasar el mouse o con el teclado;
    - la tabla de comparación sigue debajo como vista de datos.
- [~] **Fase 4 — Notificaciones** (versión 0.9.0):
  - [x] **Qué se avisa y a quién** (`ReglasAvisos`, en el núcleo):
    - al jefe: no llegó (pasada la tolerancia y un margen), refrigerio que se alarga, salida temporal larga, marca por revisar, solicitud de "olvidé marcar", y fuera de horario sin autorizar (el día siguiente);
    - al trabajador: sigue sin marcar la salida a las 20:00 (o 30 min después del fin de su horario), y su solicitud fue aprobada o rechazada;
    - a RR.HH.: pantalla QR sin conexión y posible IP nueva del taller (de lunes a sábado, de 7 a 20 h, sin feriados).
  - [x] **Cola de avisos** (tabla `avisos`, base de datos versión 4) y cron cada 5 minutos:
    - cada aviso sale una sola vez, gracias a una clave única;
    - se agrupa por persona ("No llegaron a su hora" con la lista);
    - se reintenta 3 veces y se borra a los 90 días;
    - marcar o aprobar nunca espera a un correo.
  - [x] **Canales:**
    - correo con `wp_mail`, que en producción sale por WP Mail SMTP;
    - webhook JSON firmado con HMAC, con nombre, teléfono y mensaje, para mandarlo por WhatsApp desde Make o el bot.
  - [x] **Ajustes → Avisos:** interruptores por tipo (todo empieza apagado), márgenes, hora límite, webhook, "Enviarme un correo de prueba" y la lista de los últimos 25 avisos con su estado. Los cambios quedan en el historial.
  - [ ] **WhatsApp de verdad:** un escenario de Make o un flujo del bot que reciba el webhook y mande el mensaje con la API de Meta. Necesita una plantilla aprobada por Meta, porque son mensajes que inicia la empresa.
  - [ ] Push web: solo si hace falta (en iPhone solo funciona con la app instalada).

---

- [~] **App del trabajador con el diseño de las maquetas** (T0 a T9):
  - [x] **Etapa A** (versión 0.12.0):
    - diseño de la marca: letra Poligon, rosa #F048A5, logo, aros de las esquinas y pestañas abajo (Marcar, Mis horas, Mi recibo, Perfil);
    - **sesión**: entra una vez con su huella y queda 30 días en ese celular; **cada marca pide otra vez la huella** (la huella de entrar sirve para la primera marca durante 2 min). La sesión se corta si se revoca la llave o la persona cesa;
    - **Marcar**: botón único que sigue el camino de la maqueta (Marcar entrada → Salir a comer → Volver de comer → Marcar salida), la tarjeta grande con lo que lleva y lo que falta, "Tu día" con los 4 pasos, "Otra salida (encargo, salud…)" aparte, y el bloque "Para marcar tienes que estar en el taller" con el botón Escanear (cámara en Android; en iPhone, el código de 6 números);
    - **confirmación** con la hora grande y, al terminar el día, lo trabajado y las horas extra;
    - **Mis horas**: horas, extra y días completos del mes; "Te falta marcar" (los 3 más recientes); calendario donde cada día se toca para ver sus marcas, otras salidas y correcciones pedidas con su respuesta; **Pedir corrección** con la hora, "¿Qué pasó?" (Olvidé marcar, Falló el WiFi, Se cerró la página, Otro) y un comentario;
    - **Perfil**: DNI oculto (•••• 4040) con "Ver", que queda en el historial; teléfono, celular registrado y "Cerrar sesión";
    - **Mi recibo** ya no pide la huella (usa la sesión).
  - [x] **Etapa B** (versión 0.13.0):
    - **PIN de ingreso** (T0B, T0C, T7C): 6 números, creado desde el perfil, guardado con hash; solo inicia sesión y solo en el celular registrado; **nunca marca**; 5 errores bloquean 15 min; gerencia lo puede quitar; se activa o desactiva y se elige el largo en Ajustes;
    - **registro propio** (T1A–T1F): "Es mi primera vez", en el taller (WiFi o QR): nombre, apellido, celular, DNI, cumpleaños (día y mes) y aviso de datos → llave → "Registro enviado". Hasta que gerencia lo aprueba no entra ni marca;
    - **cambio de celular** (T1G–T1K, T4D): "Cambié de celular" o "Recuperar mi perfil": buscar el perfil (solo nombres), confirmar con DNI completo y cumpleaños (5 errores, 15 min), llave del celular nuevo → "Cambio pedido". Sigue marcando con el anterior hasta la aprobación; al aprobar, el anterior queda de baja;
    - **liberar el celular** (T0D, T0E): desde la entrada o el perfil; gerencia lo aprueba, o libera un celular directamente;
    - **Asistencia → Celulares** (G13): lo que espera aprobación (aprobar o rechazar con motivo, que la persona ve) y el celular de cada persona (liberar, quitar PIN). Nadie aprueba su propio celular. Todo en el historial y con avisos nuevos ("Celular por aprobar" a RR.HH.; "Tu celular fue revisado" a la persona);
    - **cumpleaños en la ficha** del trabajador: sin él, quien fue dado de alta por RR.HH. no puede cambiar de celular solo (se le pide un enlace de activación, como antes);
    - **QR de hasta 30 min**, **jornadas que pasan la medianoche** y **recordatorio de campaña** (ver la bitácora del 15-11).
  - [ ] Por confirmar con el responsable (maquetas 5.7 y 6.3): que gerencia apruebe cada registro y cada cambio (así está), el límite de 16 h, y si el QR pasa a 30 min (hoy 30 s por defecto).
- [x] **Panel de gerencia con el diseño de las maquetas** (versión 0.14.0, dentro de wp-admin):
  - **estilo Pekokis** (`assets/admin.css` y `Admin\Tema`): letra Poligon, franja rosa con aros, estrella y onda en cada título, tarjetas pastel, tablas con encabezado rosado, botones píldora y pestañas. Se carga en las pantallas de Asistencia y, para quien solo usa Asistencia (RR.HH., gerencia, jefes, delegados), en todo wp-admin: se le esconden el Escritorio y lo demás de WordPress y entra directo al Dashboard;
  - **menú por grupos** como la maqueta: Dashboard y Asistencia de hoy; Control (Solicitudes, Registros por persona, Horarios, Feriados, Ausencias, Auditoría); Pagos (Calculadora, Recibos); Personas (Perfiles, Celulares, Delegar permisos); Sistema (Resumen del mes, Exportar, Ajustes). Con el número de pendientes en Solicitudes y Celulares;
  - **Dashboard (G1):** en el taller hoy, llegaron tarde, sin marcar, por decidir; por pagar del mes anterior, horas y horas extra del mes, recibos; gráfico de horas por día (normales y extra) y "Requiere tu atención" con un botón para cada cosa (no marcó entrada, sin salida, solicitudes, marcas por revisar, celulares, recibos, pantalla sin conexión);
  - **Solicitudes (G6):** pantalla propia (antes al final de Hoy) con marcas por revisar, "olvidé marcar" y días por revisar. **Aprobar con otra hora (G6B):** "Hora final" en cada solicitud; si se cambia, se guarda la hora pedida (base de datos versión 8, `correcciones.hora_pedida_utc`) y el trabajador ve "Aprobada con corrección (pediste 19:30)";
  - **Perfiles (G12) y ficha (G3):** la lista con iniciales, celular, DNI oculto, cumpleaños y celular para marcar; la ficha con cabecera, "Ver su asistencia", "Ver cálculo de pago" y pestañas Resumen (datos con "Mostrar" el DNI, que queda en la auditoría; el mes; el celular; el pago; los recibos; los últimos cambios), Asistencia (el informe del mes con selector), Pagos y recibos, Celular y Cambios;
  - **Delegar permisos (G17):** a un trabajador se le encienden permisos sueltos (horarios; revisar la asistencia de todos; corregir y aprobar; sueldos y pagos; recibos). Sueldos y recibos, solo a propósito. Si no tiene acceso al panel se le crea uno (rol "Supervisor delegado") y le llega un correo para elegir su contraseña. En la auditoría figura como "(supervisor delegado)". Permisos nuevos: `pka_horarios` y `pka_recibos` (RR.HH. y el administrador los tienen).
  - [x] **Registros y revisión (G4) y editar en panel lateral (G4B)** y **Sueldos y tarifas (G8)**, en la 0.15.0 (ver la bitácora).
  - [x] **Filtros en Hoy (G2), Seguridad y reglas en pestañas (G14), inicio de sesión con la marca y Face ID (G0) y gerencia en el celular (M1–M9)**, en la 0.16.0 (ver la bitácora).
  - [ ] **Lo que falta de las maquetas** (revisado el 20-11 contra `PANTALLAS.md`, 116 pantallas; copia en `Downloads/asistencia_pekokis_para_programador/`):
    - [x] **Gerencia en tablet (TG0–TG8)**, en la 0.19.0: barra de íconos con pendientes, tarjetas de a dos, Pagos apilado y tablas reducidas.
    - [x] **G7 Horarios por persona**, en la 0.18.0: tabla semanal por persona, horario base por fila y cambios por un día o un periodo.
    - [ ] **G12B Nuevo trabajador con acceso inicial**: al guardar, la persona recibe su acceso; hoy RR.HH. genera el enlace a mano (o la persona se registra en el taller).
    - [x] **G16 Informes en Excel o PDF**, en la 0.18.0: cinco informes del mes en Excel y PDF, con las descargas recientes.
    - [x] **G5 Auditoría como la maqueta**, en la 0.18.0: tipo en chip, lo anterior tachado y lo nuevo en verde.
    - [x] **G9 Feriados como la maqueta**, en la 0.18.0: tipo, regla de pago y estado de cada día, y "Editar". La regla en sí (cómo paga la ley un feriado) sigue por confirmar con el contador; hoy se paga con la tarifa de feriado de cada persona.
    - [ ] Propuestas sin conversar: **trabajador en tablet (TP1–TP3)** y **trabajador en computadora (C1–C4)**, con entrada escaneando un QR con el celular. Solo consulta y recibo.
    - [x] Todo lo demás está hecho: T0–T9, P1–P2, G0–G4B, G6–G6C, G8, G10–G11B, G13–G15, G17 y M1–M9.
  - [ ] Queda fuera (por decidir): un panel propio fuera de wp-admin.

## Decisiones pendientes

Vienen de la sección 16 del plan; se resuelven con gerencia y el contador.

- [ ] Jornada: ¿lunes a viernes? ¿Sábados? ¿Cuánto dura el refrigerio y en qué franja?
- [ ] Tolerancia y desde cuándo se cuenta la tardanza (ya es configurable en Ajustes)
- [ ] Qué salidas cuentan como tiempo trabajado
- [x] Cómo se paga: recibos por honorarios, con honorario más tarifas por hora de cada persona (decidido en las maquetas; en la 0.10.0)
- [x] Horas extra: automáticas, lo que pase de 9 h 30 de lunes a viernes (maquetas; en la 0.10.0)
- [ ] Qué jefe aprueba las solicitudes de quién
- [ ] ¿Todos tienen smartphone con bloqueo de pantalla?
- [ ] Texto del aviso de datos personales
- [ ] Método actual de asistencia y fecha del piloto

---

## Bitácora

### 18-12-2026 — 0.35.0: lo pedido hoy cuenta para seguir marcando
- **Observación del 16-12 (audio de WhatsApp, transcrito en la PC):** una persona olvidó marcar su salida a comer y la pidió con **¿Olvidaste marcar algo?**. Al volver, el botón seguía diciendo **Salir a comer** y no **Volver de comer**: el botón solo contaba las marcas aprobadas.
- **Arreglo:** el botón grande y la validación al marcar ahora cuentan también lo pedido para ese día que espera respuesta. Solo cuenta lo que ya pasó y solo si el día cuadra con eso (lo «enviado igual» que no cuadra no cambia nada). El cálculo está en `DiaConPedidos`.
  - También cubre «olvidé la entrada, la pedí»: ya no ofrece marcar la entrada otra vez.
- **En la app:**
  - en *Tu día*, lo pedido lleva la etiqueta ámbar «pedida»;
  - un aviso dice «Ya cuenta lo que pediste a gerencia: …»;
  - al enviar un pedido de hoy, la pantalla de confirmación avisa que las siguientes marcas ya lo toman en cuenta.
- **Gerencia:**
  - al aprobar, si el día cuadra con todos los pedidos pendientes de ese día, se puede aprobar en cualquier orden (olvidó entrada y comida, y marcó el regreso);
  - en Solicitudes (computadora y celular) sale «Después marcó en el taller contando con este pedido»: si lo rechaza, el día deja de cuadrar.
- **Ayuda:** 1 punto nuevo en «Si te olvidaste de marcar», 1 pregunta frecuente nueva (son 30) y una nota en Solicitudes. También se actualizaron el manual y el documento compartido (rev 54).
- **Pruebas:**
  - 209 unitarias (6 nuevas en `DiaConPedidosTest`);
  - 465 de punta a punta (sección 38, 12 nuevas);
  - vista en celular en local.
  - Nota: la prueba de punta a punta falla en 2 comprobaciones (secciones 28 y 30) si corre antes de las 9:00, porque registran una marca de las 09:00 de hoy. No es un error del sistema.
- **Word:** regenerado con `scripts/manual-word.js` (`documentos/asistencia/Manual-de-uso-Asistencia-Pekokis.docx`); ya trae la pregunta nueva.
- **Pendiente:** Maycol sube el zip y Claude revisa producción (fila 58 de la guía de despliegue).

### 09-12-2026 (noche, 3) — 0.34.0: ayuda y preguntas frecuentes
- **Pedido de Maycol:** un manual en Word y una sección en la web sobre cómo usar el sistema, con preguntas frecuentes. Debe cubrir todas las secciones y todo lo que se puede hacer, y servirle a cualquier persona, sin cosas técnicas.
- **Página `/ayuda/`:** pública (no muestra datos de nadie) y sin buscadores. Tiene tres partes:
  - *Lo básico* (2 temas);
  - *Para trabajadores* (12 temas);
  - *Para gerencia, RR.HH. y jefes* (30 temas: cada pantalla del panel).
- **Preguntas frecuentes:** 29, en 5 grupos.
- **Uso de la página:** cada tema se abre al tocarlo. El buscador no distingue tildes, y un enlace con `#tema` abre ese tema. En el celular, las tablas se ven como tarjetas.
- **Dónde se abre:**
  - el pie de la app;
  - **Perfil → Ayuda y preguntas frecuentes**;
  - **Sistema → Ayuda** en el panel, para todos los roles; lleva a la parte de gerencia;
  - el riel de la tablet;
  - **Más** en el panel del celular.
- **Un solo texto:** está en `contenido/ayuda.json` y lo revisa `ContenidoAyuda`: ids únicos, negritas cerradas, sin HTML, tablas completas y ninguna palabra técnica.
- **Word:** sale de ese mismo texto con `scripts/manual-word.js` (instrucciones al inicio del archivo; usa la librería `docx` de npm, que no va en el plugin). Tiene portada, índice con enlaces, tablas, pasos numerados y número de página. Se guardó en `documentos/asistencia/Manual-de-uso-Asistencia-Pekokis.docx`. En esta PC, Word no se deja abrir en segundo plano, así que el Word se revisó dibujándolo en el navegador.
- **Pruebas:**
  - 203 unitarias, 5 de ellas nuevas para el contenido de la ayuda;
  - de punta a punta, el flujo completo, con la sección 37 (ayuda) incluida;
  - en pantalla, en local, en celular y en computadora.
- **Manual:** nueva sección "Ayuda para el equipo".
- **En producción el 09-12:** Maycol la subió y Claude la revisó (fila 57 ✔).

### 09-12-2026 (noche, 2) — avisos encendidos y repaso del plan
- **Modo de marcar:** en la Auditoría consta que Marcos lo cambió a "Solo WiFi del taller" el 09-12 a las 09:39. Sin la tablet, "WiFi y QR" no dejaba marcar a nadie. Maycol decidió dejarlo así para el piloto.
- **Avisos encendidos** con el OK de Maycol: No llegó, Solicitud nueva de "olvidé marcar" y Jornada muy larga. Van a admin1@pekokis.com. Quedó en la Auditoría (11:46).
- **Redes de la casa de Maycol** (.128 y .129): siguen activas porque él lo decidió. Hay que quitarlas antes del martes 15.
- **Herramienta de reinicio:** no borra personas, usuarios ni redes salvo que se marquen una por una. Pero en sus listas salen las personas reales y sus usuarios (un usuario marcado se borra de WordPress), y "Terminar la prueba piloto" viene marcado. Maycol prefirió no cambiarla, así que queda anotado qué desmarcar (Etapa 3) y el manual lo advierte (manual y Claude Doc, rev 51).
- **Manual:** se quitó el "Pendiente de configurar: SMTP", que ya está configurado desde el 04-12.
- **Sin cambios:** las 3 pantallas del QR siguen sin conexión. `admin1` no ha activado huella ni rostro, y el panel no guarda quién inició sesión, así que no se puede comprobar si entró.

### 09-12-2026 (noche) — usuarios de prueba sin acceso
- **Decisión de Maycol:** no se corrigen los días de Marcos (27/11) ni de Reyna (30/11 y 03/12). En unos días se reinician las horas de todos con la herramienta de la prueba piloto, que borra también esas 5 solicitudes.
- **Personas de prueba:** Julia, Ana, Beto y Carla ya estaban cesadas, con fecha 30-11. En la limpieza siguen saliendo para quitarlas del todo.
- **Usuarios de prueba** (`prueba.jefe`, `prueba.rrhh`, `prueba.gerencia` y `carla.prueba`): quedaron sin perfil, desde Usuarios de WordPress con "Cambiar perfil a… → No hay perfil para este sitio". Se comprobó que no les quedan permisos sueltos. No se borraron.
- Siguen igual `admin`, `admin1`, Reyna y Marcos.

### 09-12-2026 (tarde) — 0.33.4: revisar el día al pedir "olvidé marcar"
- **Por qué:** el celular enviaba la solicitud sin revisar nada, y la regla de entradas y salidas recién se aplicaba al aprobar. Así llegaron a gerencia los dos pedidos de Marcos del 27/11, que no se podían aprobar.
- **Celular:**
  - Debajo del día salen las marcas que ya tiene, y lo que pidió y espera respuesta, como "(pedida)".
  - Viene elegida la marca que más probablemente falta: la salida si quedó dentro; si no, la entrada o el regreso.
  - Al enviar, si no cuadra, lo explica con sus palabras y sugiere qué quiso pedir. Por ejemplo: "A las 15:00 ya habías salido (tu «Salida · Refrigerio» de las 14:03). ¿Querías marcar tu regreso?".
  - Si una marca suya quedó mal, puede tocar "Enviar igual a gerencia", pero solo con un comentario.
- **Gerencia:** en Solicitudes (computadora y /gerencia/), lo que no cuadra sale en rojo, "No cuadra con su día", con el motivo y el enlace "Abrir su día".
- **Código:** `Nucleo/RevisionPedido` (la regla, con 10 pruebas unitarias con los casos reales), `Correcciones::problemaAlPedir`, `pedidasDelDia` y `problemaDe`, y el error `pka_no_cuadra` en `POST /correcciones` (se salta con `igual`).
- **Pruebas:** 198 unitarias, y de punta a punta con todo el flujo funcionando, incluida la sección 36. Se vio en pantalla en local: el celular con el día de Marcos y Solicitudes con el aviso. Manual actualizado. En producción el 09-12: versión 0.33.4, `app.js` nuevo y las 5 solicitudes en rojo.

### 09-12-2026 — "No se puede aprobar" en Solicitudes y fallo de "Hoy/Ayer" en la app
- **Por qué sale el aviso:** antes de aprobar, el sistema junta la marca pedida con las del día y revisa que entradas y salidas se alternen. Marcos pidió, para el 27/11, dos "Salida · Refrigerio" (14:00 y 15:00), pero ya tenía su salida de las 14:03. La de las 15:00 era su regreso: ese día marcó la entrada y el fin de jornada juntos a las 22:20.
- **Fallo encontrado (corregido en la 0.33.3, ver abajo):** en "¿Olvidaste marcar algo?", si la jornada de ayer sigue abierta, la app toma ese día como "Hoy" y el anterior como "Ayer", así que la solicitud cae un día antes. Es la fecha `fecha` de `Api.php`, que es el día de la jornada, y no la del reloj (`vistaOlvido` en `app.js`). Le pasó dos veces a Reyna: pidió 29/11 por 30/11, y 02/12 (08:00 y 20:00) por 03/12.
- **Jornada de 17 h aprobada:** el 30/11 de Reyna va de 15:47 a 09:05 del 01/12, porque marcó el fin de jornada a la mañana siguiente. Marcos la aprobó hoy a las 09:47 y ahora cuenta 17 h, con madrugada. Seguramente salió a las 20:30, como pidió.
- **Pendiente:** confirmar las horas con Marcos y Reyna; corregir sus días 27/11, 30/11 y 03/12 desde "Ver y corregir" y rechazar las 5 solicitudes con una respuesta; corregir el fallo de la app.
- **0.33.3:** el servidor manda `olvido_dias`, con el hoy y el ayer del calendario (no del día de la jornada), y la app los muestra con su fecha: "Hoy, miércoles 9" y "Ayer, martes 8". Si la jornada de ayer quedó abierta, viene elegido ese día. Se probó en pantalla de celular con una persona de prueba local. 188 pruebas unitarias y 2 nuevas de punta a punta (todo el flujo funciona). Manual actualizado. En producción el 09-12: versión 0.33.3 y `app.js` con el arreglo; falta verlo en un celular real.

### 07-12-2026 (noche) — 0.33.2 en producción y `admin` enlazado
- Maycol subió la 0.33.2. El perfil de Maycol quedó enlazado con `admin` y sin jefe; guardó sin error y la auditoría lo registró ("Íntegra").
- En Solicitudes, los días de Maycol dicen "Ver". Al abrir uno sale "Son tus marcas: las corrige otra persona con permiso", sin botones.
- Quedan 8 solicitudes o marcas por decidir (4 de Reyna y 4 de Marcos).
- **Ojo con 2 de Reyna, del 02-12:** pide "Fin de jornada" a las 08:00 y a las 20:00, pero ese día ya tiene sus 4 marcas (09:00, 14:16, 14:59 y 22:54). Preguntarle antes de aprobarlas.

### 07-12-2026 (noche) — etapa 1 del arranque y versión 0.33.2
- **Preparado para otros:** el Excel del equipo (RR.HH.), las 6 decisiones (gerencia) y el aviso de datos corregido con sus preguntas (abogado). Los enlaces están en el plan de arranque.
- **En producción, con el OK de Maycol:**
  - Ana, Beto y Carla (de prueba) cesadas con fecha 30-11, para que no salgan como faltas en diciembre. Quedan las 4 personas reales.
  - "Horario diciembre" desactivado: no lo usaba nadie y tenía horas de prueba.
  - Feriados de 2027: no hizo falta, ya estaban.
- **Error encontrado:** al enlazar `admin` con el perfil de Maycol salía "Revisa los datos del trabajador", sin decir qué. Su perfil guardaba a `admin` como jefe, de cuando las áreas tenían uno, y el formulario ya no muestra ese campo.
- **0.33.2:** si el jefe guardado es la misma persona, se quita y el perfil se guarda. 188 pruebas unitarias y 435 de punta a punta.
- **Para gerencia:** la madrugada de un domingo o un feriado se paga a valor hora × 1,5, que puede ser menos que la tarifa de ese día. Está explicado con un ejemplo en su documento.

### 07-12-2026 (tarde, 5) — 0.33.1 en producción, verificada por Claude
- El pie y sw.js dicen 0.33.1, y 13 pantallas del panel cargan sin avisos de PHP.
- Con "Ver como" Reyna y como Marcos: en lo suyo no hay botones y dice que lo decide otra persona. En lo del otro siguen "Aprobar" y "Rechazar".
- Abrir un día propio dice "Son tus marcas" y no deja corregir; el día del otro sí se corrige.
- Reyna ya entró al panel (16:38) y su perfil sigue enlazado a su cuenta. La cadena de la Auditoría está íntegra.

### 07-12-2026 (tarde, 4) — versión 0.33.1: lo propio, sin botones
- **Solicitudes (computadora):** en las solicitudes y marcas propias ya no salen "Aprobar" ni "Rechazar". Dice "Es tuya: la decide otra persona".
- **El día de cada persona** tenía el mismo detalle: en el propio ya no salen "Anular" ni "Registrar marca manual".
- No cambia ningún permiso: el servidor ya rechazaba todo esto, y ahora hay una prueba que lo confirma enviando la petición directa en Solicitudes.
- **Pruebas:** 188 unitarias y 435 de punta a punta (3 nuevas). Las dos pantallas, vistas en el sitio local con el rol Control y personas.
- `admin1` es la cuenta de gerencia.

### 07-12-2026 (tarde, 3) — 0.33.0 en producción, verificada por Claude
- El pie y sw.js dicen 0.33.0, y 13 pantallas del panel cargan sin avisos de PHP.
- Los perfiles de Reyna y de Marcos siguen enlazados a su cuenta.
- **"Ver como" Reyna (Control y personas):** entra a Asistencia de hoy. Resumen, Informes, Pagos, Recibos, Sueldos, Ajustes, Roles y Eventos no le abren.
- **"Ver como" Marcos (Control, personas y sistema):** suma Dashboard, Cumpleaños, Resumen, Informes y Seguridad y reglas. Sueldos, Pagos, Simulador, Recibos, Roles y Eventos no le abren.
- En las dos vistas sale la franja, también en `/gerencia/`, y "Salir de la vista" devuelve a `admin`. El intento de guardar se probó con la vista de Reyna y se detuvo.
- En Auditoría quedaron las dos vistas a nombre de `admin`, y la cadena está íntegra.
- **Detalle visual encontrado:** en Solicitudes (computadora), cada uno ve "Aprobar" y "Rechazar" en lo suyo. No es un hueco, porque el servidor lo rechaza (revisado en el código), pero confunde. Queda para la próxima versión.
- **Para saber:** con Seguridad y reglas, Marcos también puede cambiar el correo y la dirección de la copia en la nube del respaldo (en Informes). Ese respaldo lleva asistencia, no sueldos.

### 07-12-2026 (tarde, 2) — versión 0.33.0: "Ver como" y arreglo del enlace
- **"Ver como"**, en Personas → Roles y permisos, solo para administradores: muestra el panel (y `/gerencia/`) como lo ve otra persona, sin su contraseña.
  - Una franja dice de quién es la vista. Dura hasta 30 minutos y solo en ese navegador.
  - Es solo para mirar: guardar, aprobar, descargar, su perfil y las pantallas de WordPress se detienen en el servidor.
  - En la auditoría queda a nombre del administrador; nada queda a nombre de la persona.
- **Arreglo:** guardar el perfil de alguien con rol ya no borra el enlace con su cuenta. Ese enlace solo lo cambia el administrador; los demás lo ven sin poder editarlo.
- **Pruebas:** 188 unitarias y 432 de punta a punta (10 nuevas).
  - Con peticiones reales en local, 19 pantallas con el rol de Reyna: "Ver como" dio lo mismo que entrar con la cuenta. Solo cambió la cuenta de la Auditoría, que suma la línea de la vista.
  - Franja revisada en computadora, tablet y celular.
- **Dos pruebas de pagos dependían de la fecha** y fallaban hoy también en la 0.32.2. El cálculo estaba bien: se corrigieron las pruebas, no el sistema.
- **Visto al pasar, sin hacer:** cesar a un trabajador no le quita el acceso al panel. Si tenía un rol, hay que usar "Quitar acceso".

### 07-12-2026 (tarde) — cuentas de Reyna, Marcos y admin1
- **Reyna Gonzales:** rol Control y personas. **Marcos Gutierrez:** rol Control, personas y sistema. Se crearon con "Dar acceso", así que quedaron enlazados a su perfil de trabajador.
- **admin1:** administrador de WordPress, creado en Usuarios. Sin enlazar: falta saber de quién es.
- A los tres se les envió el correo para elegir su contraseña, y WP Mail SMTP no registró errores. Falta que confirmen que les llegó.
- **Permisos comprobados en la API de WordPress:** los de Reyna y Marcos son los de su rol, sin sueldos ni recibos; Reyna tampoco tiene ajustes ni exportar.
- **Error encontrado, sin corregir:** en el perfil del trabajador, la lista "Usuario de wp-admin" no incluye a quienes tienen un rol de asistencia (`pka_delegado`). Por eso Reyna y Marcos salen como "No entra al panel", y al guardar el perfil se borra el enlace. Sin enlace, podrían aprobar sus propias marcas. Está en `PantallaTrabajadores.php`, en la consulta de `$jefes`. Al corregirlo, impedir también que alguien con rol cambie el enlace de su propio perfil.
- **Idea en consulta:** "Ver como", para que el administrador vea el panel como lo ve otra persona, en solo lectura.

### 07-12-2026 — dos roles creados en producción
- **Control y personas:** Asistencia de hoy; Registros, solicitudes e informe por persona (ver y corregir); Horarios y feriados; Ausencias, tardanzas y contabilidad de horas; Perfiles, áreas y celulares; Auditoría.
- **Control, personas y sistema:** lo anterior, más Dashboard, resumen del mes y cumpleaños; Informes y exportación; Seguridad y reglas.
- Los dos con **todo el taller**. Ninguno ve sueldos, calculadora, simulador ni recibos. Eventos, Roles y permisos y Prueba piloto siguen siendo solo del administrador.
- Todavía no los tiene nadie. **Falta** crear las tres cuentas (una por rol y un administrador) y comprobar lo que ve cada una al entrar.
- **Cómo se enlazan:** los dos primeros, con "Dar acceso" eligiendo a la persona en Trabajadores (crea el usuario y lo enlaza solo). El administrador se crea en Usuarios y se enlaza en su perfil, en "Usuario de wp-admin". Sin el enlace, el sistema no sabe que es la misma persona y le dejaría aprobar sus propias marcas.
- **El QR no se pide en cada marca, y es a propósito:** al escanear, el celular queda habilitado 30 minutos. Maycol decidió dejarlo así.

### 04-12-2026 — correo del sistema (SMTP) configurado
- **Buzón:** Maycol creó `asistencia@pekokis.com` en el cPanel de Bluehost. Solo sirve para enviar: el correo que llega a @pekokis.com entra por Google.
- **Enrutamiento de pekokis.com en cPanel:** pasó de "Local" a **"Remote Mail Exchanger"**.
  - Con "Local", lo que se enviaba desde Bluehost a @pekokis.com se quedaba en Bluehost y no llegaba a Google.
  - Antes del cambio se revisaron los buzones de Bluehost (administracion@, info@, katia@ y pekokis1): solo había avisos viejos de WordPress, publicidad y rebotes. La tienda no les envía nada.
- **DNS:**
  - el MX va a Google;
  - el SPF cubre la salida de Bluehost (`include:websitewelcome.com`);
  - hay DKIM `default` y DMARC p=none;
  - el certificado SSL de `mail.pekokis.com:465` es válido (AutoSSL, vence el 04-01-2027 y se renueva solo).
- **WP Mail SMTP en asistencia** (Claude llenó los campos y Maycol escribió la contraseña):
  - remitente `asistencia@pekokis.com`, "Asistencia Pekokis", los dos forzados, con Return Path;
  - Otro SMTP: `mail.pekokis.com`, SSL, puerto 465, con identificación.
  - Antes el remitente era el Gmail personal de Maycol y no había servidor.
- **Prueba:** llegó a la bandeja de entrada de admin1@pekokis.com, no a spam.
- **Ojo:** el registro `mail` de pekokis.com en Cloudflare tiene que seguir en nube gris. Si pasa a naranja, deja de enviar.
- **Siguiente:**
  - encender los avisos a gerencia (etapa 2 del plan);
  - opcional: "Enviar respaldo" en Informes. Va a admin1@ y además sube el Excel a Drive con Make.

### 03-12-2026 — plan de arranque
- Maycol preguntó si el sistema ya está listo para ponerlo en marcha. Se revisó producción:
  - El software está listo.
  - Faltan la gente, la configuración y la revisión legal: hay 4 trabajadores reales que casi no marcan bien, la red de pruebas sigue activa, no hay correo SMTP, el aviso de datos no tiene revisión del abogado y no hay feriados de 2027.
- Se armó el **plan de arranque** (arriba), en 4 etapas, para empezar oficialmente el viernes 1 de enero de 2027:
  1. preparar;
  2. cargar y activar;
  3. piloto con todos en paralelo;
  4. arranque.

### 03-12-2026 — 0.32.2 en producción, verificada por Claude
- sw.js dice pka-0.32.2 y el Dashboard carga sin errores.
- **El gráfico dibuja los 31 días de diciembre.** El 1 y el 2 tienen barra, y el resto está vacío. La escala va hasta 20 h, con una línea en 10 h.
  - **1 de diciembre:** 8,23 h. Reyna y Marcos no marcaron salida.
  - **2 de diciembre:** 12,87 h, con 3,37 h extra. Es solo Reyna, de 09:00 a 22:54, y el día está "Fuera de reglas": falta revisar en Registros si esa salida es real.

### 02-12-2026 — versión 0.32.2: gráfico de horas por día
- Maycol vio que el gráfico del Dashboard era un solo bloque rosado. El dato estaba bien: el 1 de diciembre sumó 8,23 h, porque Reyna y Marcos no marcaron salida. El problema era el dibujo: solo pintaba los días cerrados, así que el día 1 ocupaba todo el ancho y todo el alto.
- **Ahora dibuja todo el mes:**
  - Los días que aún no pasan quedan vacíos, con el número apagado.
  - A la izquierda está la escala en horas redondas (por ejemplo 10 h y 5 h), con una línea a la mitad.
  - Las horas extra van arriba de las normales, con la punta redondeada.
  - En el celular se ven solo los días impares, para que los números no se monten.
- **Pruebas:** 188 unitarias y 421 de punta a punta (nueva: el gráfico tiene todos los días del mes y la escala redonda).

- Maycol subió la 0.32.1. sw.js dice pka-0.32.1, y las 27 pantallas del panel cargan sin errores.
- **Informes vuelve a abrir.** "Descargas recientes" muestra bien la descarga por fechas que lo había tumbado ("del 01/11/2026 al 30/11/2026").
- **Auditoría:** las acciones nuevas salen con su tipo (Área, Permisos, Evento, Feriado). Ninguna sale como "Otro".
- **Dashboard:** "Por decidir" respeta el filtro de áreas: 7 en total, 7 en Producción, 0 en TI y 0 en Ventas. Los filtros quedaron limpios.
- **Sigue faltando probar con un celular:** el cambio de feriado, el calendario de cumpleaños y aceptar el aviso nuevo.

### 02-12-2026 — 0.32.0 en producción, probada por Claude
- Maycol la subió. Verificado:
  - sw.js dice pka-0.32.0 y "Estado del sistema" está en orden.
  - Cargan sin errores 91 páginas, entre ellas todas las nuevas.
  - El catálogo de áreas se llenó solo: Producción (4), TI (2) y Ventas (1).
- Probado en producción con datos de prueba:
  - **Áreas:** crear (rechaza un duplicado aunque cambien mayúsculas o tildes), unir, renombrar (no deja usar el nombre de otra área) y archivar. Producción no se deja archivar.
    - Queda archivada "Prueba Claude (borrar)", porque las áreas no se borran.
  - **Roles:** pide al menos un módulo y un área. Se le dio el rol a Carla (de prueba) y sus permisos reales (vistos en la API de WordPress) fueron solo ver el equipo.
    - Al editar el rol se actualizaron.
    - Al quitarle el acceso quedó sin permisos, y el rol se borró.
    - Carla perdió sus permisos sueltos anteriores; es de prueba.
  - **Filtros:** el Dashboard pasó de 7 a 4 personas con Producción, y el filtro se mantuvo en la Calculadora y en Perfiles. El Excel y el PDF por fechas salen con el periodo y el filtro. Los filtros quedaron limpios.
  - **Eventos:** pide horario y fecha futura. Con un evento para Beto (de prueba) hoy, Asistencia de hoy lo mostró como "Ausencia justificada · Evento: …". Anularlo pide motivo, y Beto volvió a "Sin marcar".
    - Queda en la lista como anulado.
  - **Cambio de feriado y cumpleaños, en el panel:**
    - Están la sección de Solicitudes, el calendario y la tarjeta del Dashboard, y el aviso "Cumpleaños de mañana" en Ajustes.
    - Las rutas de la app responden 401 sin sesión, como deben.
  - **Aviso de datos:** es el texto de fábrica y ya menciona el cumpleaños. Pasó a la versión 2 ("la aceptaron 0 de 7"), así que todos lo vuelven a aceptar al marcar.
- **Error encontrado:** Informes cae con "error crítico" desde que se bajó un informe por fechas. Lo arregla la 0.32.1, ya en producción (verificada el mismo día).
- **Falta probar con un celular:**
  - pedir un cambio de feriado desde la app y aprobarlo;
  - ver el calendario de cumpleaños y ocultar el propio;
  - aceptar el aviso nuevo.

### 02-12-2026 — versión 0.32.1: arreglos de la prueba en producción
- **Informes caía con "error crítico"** después de bajar un informe por fechas. La Auditoría guardaba el periodo ("del 01/11 al 30/11") donde va el mes, y "Descargas recientes" lo leía como un mes.
  - Ahora se guardan por separado.
  - "Descargas recientes" tolera los registros que ya quedaron, porque la Auditoría no se edita.
  - Nueva comprobación de punta a punta.
- **Dashboard:** "Por decidir" ahora respeta los filtros.
- **Auditoría:** las acciones nuevas tienen su tipo (Área, Permisos, Evento, Feriado, Prueba piloto). Antes salían como "Otro".
- **Pruebas:** 188 unitarias y 420 de punta a punta.

### 02-12-2026 — versión 0.32.0: horario del evento
- Maycol decidió que un evento en el día libre de alguien cuente con el horario del evento.
- **Cómo se registra ahora un evento:** además de la fecha, lleva su horario (de qué hora a qué hora) y los minutos de comida. Por defecto, de 9:00 a 19:30 con 60 minutos.
- **Cómo se cuenta:**
  - En un día laborable sigue contando el horario de cada persona, sin extra.
  - En su día libre (sábado, domingo o feriado) cuentan las horas del evento menos la comida, pagadas como las de ese día. Ejemplo: un domingo de 10:00 a 18:00 son 7 h de domingo.
- BD v20.
- **Pruebas:** la sección 9 de punta a punta fallaba los primeros días del mes, porque los días sin marcas de la última semana caían en dos meses. Ahora usa los del mes que tenga más.
- **Resultado:** 188 unitarias y 419 de punta a punta.

### 01-12-2026 — versión 0.31.0: cumpleaños
- **En la app:**
  - Perfil → Cumpleaños: el calendario del mes, solo con el día y sin el año.
  - La casilla "Mostrar mi cumpleaños a mis compañeros" viene marcada.
  - La pantalla de marcar saluda el día del cumpleaños y avisa de los cumpleaños de los compañeros.
- **En el panel:**
  - Cumpleaños, en el menú bajo Asistencia de hoy. Quien lo ocultó aparece igual, con la marca "oculto".
  - La tarjeta de los próximos 7 días en el Dashboard.
- **Aviso "Cumpleaños de mañana" a gerencia:** sale desde las 8:00. Empieza apagado, como todos.
- **Aviso de datos personales:** ahora menciona el cumpleaños (antes no lo nombraba) y el calendario. Si en producción se usa el texto de fábrica, al subir esta versión todos lo vuelven a aceptar al marcar. BD v19.
- **Arreglo en las pruebas:** las pruebas de punta a punta mandaban el cumpleaños con nombres de campo que el formulario no usa ("cumpleanos_dia"), así que nunca se guardaba. La sección nueva usa los correctos ("cumple_dia").
- **Pruebas:** 186 unitarias y 418 de punta a punta (sección 34, nueva).

### 01-12-2026 — versión 0.30.0: cambio de feriado
- **Desde la app** (Perfil → "Usar un feriado otro día"), la persona elige el feriado que trabajará y el día que descansará. Se pide antes del feriado, y el otro día no tiene plazo. Puede cancelar mientras no se revise.
- **Gerencia aprueba o rechaza** al final de Solicitudes, que suma estos pedidos a su número. Se le avisa a la persona.
- **Aprobado:**
  - El feriado es para esa persona un día normal: se paga normal y, si no viene, es falta.
  - El día elegido queda como su feriado.
  - Se puede anular con motivo. BD v18.
- **Pruebas:** 186 unitarias y 412 de punta a punta (sección 33, nueva).
- **Falta:** mostrarlo en la versión celular de gerencia.

### 01-12-2026 — versión 0.29.0: días de evento
- **Control → Eventos**, solo gerencia. Se registra antes: nombre, fecha y quiénes van (áreas enteras o personas).
- **Ese día cuenta su horario:** sin tardanza, sin comida descontada y sin extra. Las marcas reales se guardan igual.
- **No se cuenta como falta ni tardanza:** no hay aviso de "no llegó" ni falta en el seguimiento. En Asistencia de hoy sale como Justificado, con el nombre del evento.
- **Anular:** con motivo; vuelven a contar las marcas reales. BD v17.
- **Por decidir con gerencia:** si el evento cae en el día libre de alguien (sábado, domingo o feriado), hoy no suma horas y se ajusta a mano.
- **Arreglo durante la prueba:** en Asistencia de hoy, quien marcaba tarde en un evento salía "tarde". Ahora ese día se ignoran sus marcas.
- **Pruebas:** 186 unitarias (`DiaDeEventoTest`, nueva) y 404 de punta a punta (sección 32, nueva).

### 01-12-2026 — versión 0.28.0: filtros
- **Barra de filtros** en ocho pantallas: Dashboard, Asistencia de hoy, Registros, Resumen del mes, Informes, Calculadora, Contabilidad de horas y Perfiles.
  - Filtra por áreas (varias), persona, cargo, horario y forma de pago.
  - Muestra un chip con lo filtrado, se recuerda entre pantallas y se borra con "Quitar filtros".
  - Siempre dentro de lo que el rol de cada uno permite ver.
- **Informes:** además del mes, se pueden pedir por fechas (hasta un año). Los recibos siguen por mes. El Excel y el PDF anotan el periodo y los filtros.
- No se agregó el filtro por estado (activos o cesados): Perfiles ya tiene sus pestañas, y las demás pantallas incluyen a quien cesó en ese periodo.
- **Pruebas:** 183 unitarias y 396 de punta a punta (sección 31, nueva).

### 01-12-2026 — versión 0.27.0: roles y permisos
- **Personas → Roles y permisos**, solo para el administrador. Reemplaza a "Delegar permisos".
  - **Roles con nombre:** se elige qué módulos ve cada rol, entre 11. En Registros se elige además "Solo ver" o "Ver y corregir".
  - **Alcance:** todo el taller o solo ciertas áreas.
  - **Dar acceso:** a un trabajador (si no entra al panel, se le crea el acceso por correo) o a otro usuario. También se cambia el rol o se quita el acceso.
- **Con un rol:**
  - El menú muestra solo sus pantallas, y las demás se niegan.
  - Con áreas: solo ve a esas personas en las listas, informes, Excel y pagos.
  - No puede corregir, aprobar, justificar ni editar a personas de otras áreas.
  - El administrador sigue viendo todo.
- **Quien tenía permisos sueltos** (versión anterior) aparece para elegirle un rol.
- **Pruebas:** 183 unitarias y 390 de punta a punta (sección 30, nueva).
- **Guía para Maycol:** manual → "Roles y permisos". Fila 46 de la guía de despliegue.

### 01-12-2026 — versión 0.26.0: áreas
- Gerencia pidió seis cambios. Maycol respondió las preguntas del análisis (detalle en "Pedidos de gerencia del 01-12"). Se hacen en este orden:
  1. Áreas.
  2. Roles.
  3. Filtros.
  4. Evento.
  5. Feriado.
  6. Cumpleaños.
- **Personas → Áreas:** crear, renombrar (se aplica a todos los perfiles), unir dos áreas y archivar (solo si nadie activo la tiene).
  - Las casillas del perfil y los filtros salen de esta lista.
  - "Otra área" en un perfil también la agrega.
  - Al instalar, la lista se llena con las áreas que ya tienen las personas. Base de datos v16.
- **Arreglo de fecha:** el día 1 de cada mes, el Simulador abría el mes en curso, que aún no tiene días terminados. Por eso el pago real salía en S/ 0. Ahora abre el último mes con días terminados. Lo detectaron 3 pruebas de punta a punta que solo fallan el día 1.
- **Pruebas:** 183 unitarias y 380 de punta a punta (sección 29, nueva).

### 28-11-2026 — 0.25.0 en producción
- Maycol la subió. Verificado sin tocar datos:
  - sw.js dice pka-0.25.0 y "Estado del sistema" está en orden.
  - Cargan sin errores 83 páginas: panel, las 7 pestañas de Seguridad y reglas, fichas de las 7 personas y /gerencia/. La cadena de la auditoría está íntegra.
- **Pestaña Prueba piloto:** está en curso y muestra lo que hay hoy (10 marcas, 3 correcciones y 1 recibo, todo de noviembre).
  - Listas para elegir al terminar la prueba: las 4 personas y los 4 usuarios de prueba, y la red "Casa de Maycol". No se borró nada.
- **Ojo con el hosting:** al pedir varias páginas a la vez, a veces una responde 500. Pedida sola carga bien (pasó con la 0.24.0 y otra vez ahora). Con el uso normal no debería notarse; si se repite, revisar los límites de procesos del plan de Hostinger.
- **GitHub al día:** main local = origin/main, sin cambios sueltos ni stash. Los zip de dist/ no se suben a propósito.

### 28-11-2026 — versión 0.25.0: borrar la prueba piloto
- **Seguridad y reglas → Prueba piloto**, solo para el administrador. Mientras dura la prueba se puede borrar lo registrado:
  - **Siempre:** la asistencia (marcas, correcciones, revisiones, tardanzas, ajustes de horas, ausencias terminadas, avisos y solicitudes de celular).
  - **Marcado de entrada:** pagos y descuentos.
  - **Opcional:** recibos y constancias con sus PDF.
  - **Uno por uno:** personas, usuarios del panel y redes de prueba.
- **Lo que se conserva:**
  - Las personas reales, con su celular activado.
  - Horarios, feriados, redes, pantalla, ajustes y honorarios.
  - La auditoría, con una entrada que dice qué se borró.
- **Respaldo:** un botón por mes para descargar el registro. Al borrar, además, se envía una copia de cada mes a la nube (si está configurada).
- **Inicio del registro:** se elige desde qué día cuenta (de hoy a 31 días). Antes de ese día no hay jornadas ni faltas.
- **Al terminar la prueba piloto,** la herramienta se cierra para siempre: el registro se conserva 5 años.
- **Pruebas:** 183 unitarias (`ValidacionPilotoTest`, nueva) y 372 de punta a punta (sección 28, nueva). La pestaña se revisó en el navegador local.
- **Pendiente:**
  - Subirla.
  - Usarla al terminar la prueba (fila 44 de la guía). Esa misma limpieza quita los datos de prueba (Julia, Ana, Beto, Carla, sus usuarios y la red de la casa).

### 28-11-2026 — 0.24.0 en producción
- Maycol la subió. Verificado sin tocar datos:
  - sw.js dice pka-0.24.0 y "Estado del sistema" está en orden.
  - Cargan sin errores 80 páginas (panel, fichas y edición de las 7 personas, Contabilidad de horas por persona) y 11 de /gerencia/.
  - Cuatro páginas de Brigitte dieron 500 al pedir 6 a la vez. Pedidas de a una, cargan bien: fue la carga del hosting.
- **Honorario por días:** en noviembre a nadie le cambia.
  - Los trabajadores de prueba ingresaron el 01-11, Maycol el 20-11-2025 y Marcos en 2024.
  - Brigitte sigue sin honorario.
- **Maycol pasó a pago por horas desde el 20-11**, a su pedido. Lo hizo Claude en producción:
  - Se anuló el sueldo fijo con el motivo "Pasa a pago por horas desde el 20-11".
  - Nuevo registro: base S/ 1,800 (valor hora S/ 9.38). Van aparte, con su tarifa: extra y sábado (S/ 15) y madrugada (× 1,5). Domingo y feriado van a valor hora, aunque su tarifa de S/ 15 queda registrada.
  - En noviembre sale **0 h / S/ 0**: no tiene horas marcadas. El 20 figura completo pero sin horas; del 23 al 25 y el 27 son faltas, y el 26 está incompleto.
  - Su recibo E001-482 de S/ 850 sale como "Difiere".
  - Para que se pague, hay que cargar sus horas en Registros y revisión o con "Ajustar" en Contabilidad de horas, y marcar de aquí en adelante.

### 28-11-2026 — versión 0.24.0: reincorporar y honorario por días
- **Reincorporar** (Perfiles → Cesados, o la ficha): se pone el día en que vuelve, que va del día siguiente al cese hasta hoy, y el motivo.
  - Vuelve a estar activo. Los días entre el cese y la vuelta no cuentan: no hay jornadas, ni faltas, ni honorario.
  - Si el cese fue un error, se pone el día siguiente al cese y no queda ningún día fuera.
  - El celular y la llave siguen desactivados: hay que enviarle un enlace de activación.
  - Queda en la Auditoría ("Reincorporación"), y la ficha muestra "Cesó el… y volvió el…".
  - Un cese posterior no puede tener una fecha anterior a la vuelta.
- **Honorario por días:** en el mes en que alguien ingresa, cesa o vuelve, el honorario es honorario × días en que trabajó aquí ÷ días del mes.
  - Para el ingreso se usa la fecha de ingreso del perfil. Si está vacía, se paga el mes completo, como antes.
  - Lo explican "Ver cálculo" y las Observaciones del Excel. El simulador cuenta igual.
  - Quien estuvo cesado todo el mes no sale en la Calculadora de ese mes.
- Base de datos v15 (tabla `reingresos`).
- **Pruebas:** pasan 181 unitarias (`VinculoTest`, nueva) y 362 comprobaciones de punta a punta (sección 27, nueva).
- **Al subirla:** quien tenga su fecha de ingreso en un mes ya calculado verá su honorario por días en ese mes. Hay que revisar en producción si a alguien le pasa en noviembre.
- **Pendiente:** fila 43 de la guía de despliegue.

### 28-11-2026 — 0.23.2 en producción
- Maycol la subió. Verificado:
  - sw.js dice pka-0.23.2 y "Estado del sistema" está en orden.
  - Cargan sin errores 102 páginas (panel, fichas de las 7 personas y /gerencia/).
  - El filtro de área con "produccion" (sin tilde) encuentra a quienes están en Producción.
- **Correo (SMTP), revisado en otra sesión:**
  - Sirve un buzón del cPanel de Bluehost: servidor box5347.bluehost.com, puertos 465/587.
  - pekokis.com ya publica DKIM, y el DMARC es p=none.
  - En el cPanel hay que poner el enrutamiento de correo en "Remote" para que lo que llega a @pekokis.com siga yendo a Google.

### 28-11-2026 — revisión general y versión 0.23.2
- **Pruebas automáticas:** pasan 176 unitarias y las 354 comprobaciones de punta a punta (sección 26 nueva).
- **Producción (0.23.1), solo lectura:** cargan sin errores 114 páginas del panel, 96 de la versión celular de gerencia, la app, `/activar/` y `/privacidad/`.
- **Seguridad en producción:**
  - Los PDF de recibos y constancias no se abren por dirección (403).
  - La API sin sesión responde 401.
  - Siguen pendientes: `readme.html` está visible (200) y `xmlrpc.php` sigue activo (405 por GET).
- **Revisión independiente del código nuevo (0.21.0 a 0.23.1).** Lo corregido en la 0.23.2:
  - **Cambio entre sueldo fijo y por horas en el mismo mes:** el honorario se cuenta solo por los días con sueldo fijo. Antes se pagaban dos veces las horas normales, o nunca.
  - **Día con ausencia justificada y algunas marcas:** cuenta como cumplido para la semana. Antes dejaba el sábado a valor hora.
  - **Gerencia sobre su propio registro:** no puede justificar ni reiniciar sus tardanzas, anular ajustes de sus horas ni registrar sus ausencias.
  - **Las tardanzas se vuelven a revisar** al crear o anular un cambio de horario y al agregar, editar o quitar un feriado (hasta 120 días atrás).
  - **Áreas sin distinguir mayúsculas ni tildes.** Una nueva que ya existe con otra forma usa la existente, y el filtro de la Calculadora incluye a quien cesó.
  - **Constancias:** el vencimiento se mira en la última **recibida**, aunque haya otra nueva por revisar u observada. La app y el panel muestran las dos.
  - **Ajustes negativos de horas:** pueden quitar madrugada (por ejemplo, una entrada mal marcada a las 4:00).
  - **App:** un corte de internet al subir un recibo o una constancia ya no deja el botón trabado.
  - **Auditoría:** etiquetas repetidas.
- **Celular (panel a 375 px):** ninguna pantalla se desborda. Las tablas se desplazan dentro y las etiquetas ocultas ya no ensanchan la página.
- **Comportamiento que se deja así (por decidir con gerencia):** el número de una tardanza (1.ª, 2.ª…) se fija al registrarla. Si una tardanza anterior se corrige, las siguientes no se renumeran, y la amonestación ya registrada queda.

### 28-11-2026 — 0.23.1 en producción
- Maycol la subió. Verificado:
  - sw.js dice pka-0.23.1 y "Estado del sistema" está en orden.
  - La pantalla de Avisos tiene los 3 grupos y los 18 avisos, sin textos de jefes ni RR.HH.
- El correo de gerencia ya está puesto: admin1@pekokis.com.
- El celular de gerencia está vacío.
- Los avisos siguen apagados: falta el SMTP.

### 28-11-2026 — versión 0.23.1: avisos a gerencia
- **Cómo estaba en producción:**
  - Los 15 avisos estaban apagados y el webhook vacío.
  - WP Mail SMTP no tenía servidor ni usuario.
  - Nunca se envió un aviso.
- **Destinatarios:**
  - Ya no hay jefes ni RR.HH.: todo lo que no es para el trabajador va a **gerencia**.
  - El "jefe que aprueba" guardado ya no se usa.
  - En Avisos hay campos nuevos: **Correo de gerencia** (es el mismo del respaldo, `correo_rrhh`) y **Celular de gerencia** para WhatsApp (`telefono_gerencia`).
- **Avisos nuevos:**
  - **4.ª tardanza o más**, a gerencia, al registrarse.
  - **Constancia por vencer o vencida**, a gerencia y al trabajador. Uno por estado, de 8 a 20 h.
  - Los recibos enviados u observados ahora también cubren las constancias.
- **Pantalla de Avisos:** tres grupos ("A gerencia: el día a día", "A gerencia: celulares, taller, recibos y constancias", "Al trabajador"), sin textos de jefes ni RR.HH.
- **Pruebas:** pasan 174 unitarias y las 347 comprobaciones de punta a punta (sección 25 nueva).
- **Para que salgan los avisos:**
  1. Configurar el SMTP (Maycol).
  2. Probar con "Enviarme un correo de prueba".
  3. Poner el correo de gerencia y prender los avisos.
- **Para WhatsApp:** el flujo en el bot (n8n), el segundo número y una plantilla aprobada por Meta.

### 28-11-2026 — 0.23.0 en producción
- Maycol subió la 0.23.0, que trae la 0.21.0 y la 0.22.0.
- Lo verificado:
  - sw.js dice pka-0.23.0 y "Estado del sistema" está en orden.
  - Sin errores en: Contabilidad de horas, Constancias de retención, Sueldos y tarifas (valor hora), Calculadora, Reglas (multiplicador de madrugada) y Dashboard.
- Áreas unificadas el 28-11: Marcos pasó de "Produccion" a "Producción" (motivo en el historial). Ahora las áreas son Producción, TI y Ventas.
- Ya hay 3 redes del WiFi del taller. La pantalla del QR sigue sin conexión desde el 26/11.
- Brigitte sigue sin honorario.
- Siguen los datos de prueba (Julia, Ana, Beto, Carla y la red "Casa de Maycol"). Borrarlos antes del piloto.
- Faltan las pruebas de las filas 37–42 de la guía de despliegue.

### 27-11-2026 — versión 0.23.0: áreas y constancias de retención (bloque 3 de los cambios de gerencia)
- **Varias áreas por persona**, sin jefe:
  - `trabajadores.area` guarda la lista separada por coma (varchar 255, BD v14).
  - `ValidacionTrabajador::unirAreas()` y `areas()`.
  - Perfil con casillas y *Otra área*.
  - Filtro *Todas las áreas* (`Admin\FiltroArea`) en Perfiles, Asistencia de hoy, Calculadora de pagos (totales del área) y Contabilidad de horas.
  - En las listas, las áreas salen como chips.
- **Constancia de retención de 4.ª o 5.ª:**
  - Tabla `constancias` (tipo, número, vigente hasta, PDF en la carpeta privada de los recibos y estado como los recibos).
  - El trabajador la sube en la app, en *Mi recibo* (API `yo/constancia/enviar` y `anular`, con el permiso de 15 minutos).
  - Gerencia la revisa en Recibos → pestaña **Constancias de retención** (Recibida u Observar, ver PDF auditado).
  - Avisos: por revisar y por vencer (30 días) o vencida en el Dashboard; aviso en la app; correo o WhatsApp con los mismos interruptores que los recibos.
  - El estado sale en la ficha → *Pagos y recibos*.
- **Auditoría:** `constancia.*`, oculto para quien no ve sueldos.
- **Pruebas:** pasan 174 unitarias y las 339 comprobaciones de punta a punta (sección 24 nueva).
- **Con esto quedan hechos los 4 bloques de cambios de gerencia.**
- **Siguiente:** subir la 0.23.0 a producción (incluye 0.21.0 y 0.22.0) y probar las filas 37–42 de la guía de despliegue.

### 27-11-2026 — versión 0.22.0: pagos (bloque 2 de los cambios de gerencia)
- **Valor hora** = honorario ÷ 192. Sale en Sueldos y tarifas (se recalcula al escribir), en el perfil, en la ficha y en la Contabilidad de horas.
- **Cálculo del día** (`CalculoJornada`):
  - Primero se completa el horario: lo que faltó se cubre con lo de después de la salida y luego con lo de antes de la entrada.
  - Extra después de la salida por minutos; antes de la entrada solo horas completas (los minutos quedan en `minutosTemprano`).
  - La comida cuenta mínimo 60 min aunque sea más corta.
  - **Madrugada**: de 00:00 a 6:00, y hasta su entrada si llegó antes de las 6. Se calcula también en domingo y feriado y no completa el horario.
  - **Ajuste de gerencia** en minutos (+ o −). Si el día no tenía marcas y se le reconocen horas, queda completo.
- **Pago del mes** (`PrePlanilla`):
  - **Sábado**: tarifa extra si completó las horas de lunes a viernes de su semana (total semanal; los feriados y los justificados cuentan como cumplidos); si no, valor hora. Se quitó la tarifa de sábado (la columna queda con la extra).
  - **Madrugada**: valor hora × multiplicador (ajuste nuevo, 1,5 por defecto).
  - **Descuentos** de monto libre. El total nunca baja de 0.
  - **Modo por horas** (opcional): horas × valor hora, y extra, madrugada o domingo y feriado con su tarifa si se marcan.
  - `Jornadas::delMes` trae la semana completa aunque empiece en el mes anterior.
- **Base de datos v13:**
  - Tablas `descuentos` y `horas_ajustes`.
  - Columna `sueldos.opciones`; `modalidad` puede ser `horas`.
- **Panel:**
  - Página nueva **Contabilidad de horas**, solo gerencia: equipo, persona por semana, y ajustar o anular las horas de un día.
  - Ficha → **Pagos y recibos**: selector de mes, **Descuentos** (agregar o anular) e **Historial de pagos**.
  - Perfil: **Cómo se le paga** (fijo o por horas).
  - Reglas: el **multiplicador de la madrugada**.
  - Actualizados la Calculadora, la planilla en Excel (valor hora, sábado con y sin semana, madrugada y descuentos), los Registros por persona en Excel, la gerencia en el celular y el simulador (tipos nuevos y descuentos).
  - Auditoría: `descuento.*` y `horas.*`.
- **Pruebas:** pasan 170 unitarias y las 321 comprobaciones de punta a punta (sección 23 nueva).
- **Siguiente:** bloque 3 (varias áreas por persona y documento de retención de 4.ª o 5.ª).

### 27-11-2026 — versión 0.21.0: tardanzas y justificaciones (bloque 1 de los cambios de gerencia)
- **Pedido de gerencia, 26-11. Son 16 cambios en 4 bloques**; ver "Cambios pedidos por gerencia" en Pendientes. Este es el **bloque 1**.
- **Registro de tardanzas** (tabla nueva `tardanzas`, base de datos v12):
  - Cuándo es tardanza: si la primera entrada pasa la tolerancia (5 min). Se guardan los minutos desde la hora de entrada.
  - Se recalcula sola al marcar, al aprobar una corrección, al anular una marca y al editar un día (`Tardanzas::sincronizar`). Si la entrada se corrige y ya no fue tarde, queda como "Ya no fue tarde"; el historial no se borra.
- **Contador acumulativo:**
  - En la 2.ª y la 3.ª se registra sola una amonestación (solo un registro, en la ficha y la auditoría).
  - Desde la 4.ª, el Dashboard (y el celular) avisa "lleva N tardanzas, debe conversar con gerencia".
  - Gerencia **reinicia el conteo** con motivo (`trabajadores.tardanzas_desde_id`); el historial se conserva.
- **Aviso al trabajador:** al marcar una entrada tarde, la app muestra un mensaje según el número de tardanza (1.ª, 2.ª, 3.ª y desde la 4.ª), y lo repite en la pantalla de marcar ese día. Los textos se editan en Seguridad y reglas → Reglas de horas, con {minutos} y {numero}.
- **Justificar:**
  - Permiso nuevo `pka_justificar`, **solo para el administrador** (gerencia). RR.HH., jefes y delegados no lo tienen.
  - Una tardanza justificada no cuenta.
  - Ausencias pasó a este permiso y tiene el tipo nuevo **"Falta justificada"**. En Registros, los días con falta tienen el botón "Justificar falta".
- **Panel:**
  - Ficha → pestaña **Tardanzas**: conteo, amonestaciones, historial, Justificar y Reiniciar conteo; y el chip "N tardanzas" en la cabecera.
  - En Hoy, junto a la hora de llegada, el número de tardanza.
- **Sin jefes:** se quitó "Jefe que aprueba" del perfil (se conserva el valor guardado). Los textos de la app dicen "gerencia" en vez de "tu jefe".
- **Pruebas:** pasan 159 unitarias y todas las de punta a punta, con la sección 22 nueva de 11 comprobaciones.
- **Siguiente:** bloque 2 (pagos). Quedan 2 dudas: hasta qué hora es "madrugada" y si quedarse después de la salida cuenta por minutos.

## Cambios pedidos por gerencia (26-11)
- [x] **Bloque 1**, en la 0.21.0: avisos de tardanza 1.ª–4.ª, contador acumulativo con reinicio, amonestaciones registradas, justificar tardanzas y faltas solo gerencia, sin RR.HH. ni jefes.
- [x] **Bloque 2 · Pagos**, en la 0.22.0:
  - Valor hora informativo = honorario ÷ 192.
  - Sábado: hora extra si completó las horas de L–V de la semana (total semanal; los feriados y las faltas justificadas cuentan como cumplidos), y si no, hora normal. Se quita la tarifa de sábado.
  - Madrugada = hora normal × multiplicador (también en domingo y feriado).
  - Extra antes de la entrada: solo horas completas y solo si completa el horario.
  - La comida corta no suma a extra (cuenta mínimo 60 min).
  - Contabilidad de horas del mes (solo gerencia) y ajuste de horas de un día (puede sumar extra).
  - Descuentos de monto libre.
  - Historial de pagos por persona.
  - Modo opcional "pago por horas" (horas × honorario ÷ 192, con extra, madrugada y domingo o feriado opcionales).
- [x] **Bloque 3**, en la 0.23.0: varias áreas por persona (sin jefe) con filtros; constancia de retención de 4.ª o 5.ª que sube el trabajador, aprobada como los recibos y con aviso de vencimiento.
- [x] **Bloque 4:** la comida flexible ya funciona así; no hay cambios.
- [x] **Pedidos de gerencia del 01-12** (decididos con Maycol el 01-12):
  - [x] **Áreas:** pantalla Personas → Áreas, en la 0.26.0.
  - [x] **Roles y permisos** por módulo y por área, en la 0.27.0.
  - [x] **Filtros** en reportes y dashboards, en la 0.28.0: áreas (varias), persona, cargo, horario y forma de pago; los informes también por rango de fechas.
  - [x] **Día de evento**, en la 0.29.0: se registra antes, solo gerencia, sin horas extra. En la 0.32.0, si cae en el día libre de alguien, cuenta con el horario del evento (decidido por Maycol el 02-12).
  - [x] **Cambio de feriado**, en la 0.30.0: se pide antes, sin plazo, para cualquier feriado, día completo; lo aprueba gerencia. Falta mostrarlo en la versión celular de gerencia.
  - [x] **Cumpleaños**, en la 0.31.0: calendario en la app y el panel. Se muestra por defecto, con opción de ocultarlo, y avisa a gerencia el día anterior.
- [x] **Prueba piloto (pedido de Maycol, 28-11)**, en la 0.25.0: Seguridad y reglas → *Prueba piloto* para borrar lo registrado en la prueba y empezar de cero, con respaldo por mes, confirmación y cierre definitivo al pasar al uso real.
- [x] **Cese (pedido de Maycol, 28-11)**, en la 0.24.0: **Reincorporar** a quien cesó, y el honorario del mes de ingreso, cese o vuelta se cuenta solo por los días en que trabajó aquí. Eliminar personas sigue sin existir, a propósito (registro laboral).

### 24-11-2026 — revisión general antes de la presentación
- **Pruebas automáticas:** pasan las 159 unitarias y las 290 comprobaciones de punta a punta, en 27 áreas (perfil, activación, marcas, QR, revisión, aviso de datos, correcciones, sesión, exportes, cese, integridad, historial, IP nueva, horarios, feriados y ausencias, permisos, horas y pagos, dashboard, avisos, recibos, medianoche, registro propio y PIN, panel, registros y sueldos, acceso de gerencia y celular, G5/G7/G9/G16, tablet y simulador).
- **Producción (0.20.0), revisada sin tocar datos:**
  - Estado del sistema: 13 de 13 puntos en verde (PHP 8.3, HTTPS, secreto, cron real, errores ocultos, presencia…).
  - Las 29 pantallas del panel y las 30 pestañas de las 6 fichas cargan sin errores, en menos de 0,6 s.
  - La app, `/activar/`, `/privacidad/`, las 7 vistas de `/gerencia/` y los servicios (manifest, sw, API) responden, con la CSP activa.
- **Seguridad (sin sesión):**
  - El panel, `/gerencia/` y la API de la app piden sesión.
  - Las carpetas del plugin, `vendor/`, `src/`, `.git`, `debug.log` y la lista de usuarios de WordPress están bloqueadas.
  - Por mejorar (menor): `xmlrpc.php` sigue activo y `readme.html` muestra la versión.
- **Formularios probados en el navegador local:**
  - Alta de trabajador → enlace de activación → pantalla "Activa tu celular" con el aviso de datos.
  - Editar un día (salida con motivo, queda en la auditoría).
  - Marcar pagado.
  - Aprobar una marca de emergencia.
  - Aprobar un "olvidé marcar" de una salida que ya existía: el sistema lo impide ("Ya hay una marca exactamente a esa hora").
- **Arreglo (0.20.1):** al generar el enlace de activación desde la ficha, vuelve a la ficha (pestaña Celular) y no a la lista de perfiles.
- **Falta para el piloto (configuración, no código):**
  - Red del WiFi del taller (hoy solo está la de la casa de Maycol) y la tablet del taller activada como pantalla (la de prueba está sin conexión desde el 20/11). Con "WiFi del taller y QR", sin pantalla nadie puede marcar.
  - Borrar o cesar los 4 trabajadores de prueba y los 4 usuarios de prueba.
  - Honorario y tarifas de cada persona (Brigitte no tiene).
  - Correo (WP Mail SMTP sin configurar).
  - Cambiar `PKA_SECRETO`.
  - Confirmar las reglas con el responsable y el aviso de datos con el abogado.
  - Revisar las 22 actualizaciones de WordPress y los plugins de Hostinger.

### 22-11-2026 (noche, 2) — 0.20.0 en producción
- **Maycol subió la 0.20.0. Revisado en producción, sin tocar datos:**
  - El plugin dice 0.20.0 y está activo; `sw.js` sirve `pka-0.20.0`, y Estado del sistema dice "✔ todo en orden". Siguen "WiFi del taller y QR" y el QR cada 30 min.
  - Auditoría (50 filas con su tipo), Horarios por persona (5 personas y la pestaña de horarios base; la base de datos v11 funciona), Feriados (16 días con tipo, regla y estado), Informes (los 5 bajan en Excel y en PDF sin errores) y el Simulador (las 3 pestañas; desde cero da S/ 1,934).
  - El total real de noviembre en el simulador (S/ 7,600.00) es igual al de la Calculadora.
  - El riel de tablet tiene 21 entradas, y la pantalla a 820 px se ve bien.
- **0.20.1 (local):** en tablet, los resultados del simulador van debajo de los campos (antes quedaban apretados en dos columnas). Es solo de estilo; se sube cuando convenga.

### 22-11-2026 (noche) — versión 0.20.0: simulador de pagos
- **Pagos → Simulador de pagos** (solo quien ve sueldos). No guarda nada. Tiene tres pestañas:
  - **¿Y si…?:** una persona y un mes con sus horas reales y su honorario y tarifas actuales. Se cambia cualquier valor y se suman o restan horas por tipo, y se ve lo real, lo simulado y la diferencia por concepto.
  - **Todo el equipo:** sube o baja en S/ el honorario y cada tarifa a todos, o suma horas a cada uno. Muestra el total real contra el simulado y una fila por persona; quien no tiene honorario no entra.
  - **Desde cero:** honorario, tarifas y horas escritos a mano.
- **Cálculo:** `Nucleo\SimulacionPago` usa `PrePlanilla::calcular` con un honorario y unas tarifas simulados, así que redondea igual que la planilla. Con los valores reales da exactamente lo mismo (hay una prueba).
- **La pantalla:** se recalcula al escribir (admin.js pide la misma pantalla con `parcial=1` y cambia el bloque de resultados). Al cambiar de persona o de mes, recarga con los valores reales.
- **Excel y auditoría:** "Descargar simulación (Excel)". En la auditoría quedan `simulador.usar` (una vez al día por persona) y `simulador.descargar`; quien no ve sueldos no los ve.
- **Pruebas:** 159 unitarias (6 nuevas de `SimulacionPagoTest`, entre ellas el ejemplo de las maquetas, S/ 1,934) y todas las de punta a punta, con la sección 21 nueva de 6 comprobaciones (igual a lo real sin cambios, +S/ 2 y +3 h, +S/ 100 a todos, desde cero, no guarda nada, pantalla).
- **En el navegador local:** probé "¿Y si…?" escribiendo tarifa extra 14 y 6,5 h más (+S/ 91.00 al instante), "Todo el equipo" con +S/ 2 al sábado y 4 h (+S/ 320) y el Excel.

### 22-11-2026 (tarde) — versión 0.19.0: gerencia en tablet (TG0–TG8)
- **Barra de íconos** (`Admin\Riel`): entre 600 y 1024 px de ancho (iPad en vertical) el menú de WordPress se cambia por una barra a la izquierda.
  - Tiene un ícono por pantalla, en el orden y los grupos del menú, y la activa en rosa.
  - Muestra el número de pendientes encima: Solicitudes y Celulares, tomado del mismo menú.
  - Abajo están "Mi perfil y huella o rostro" y, para el administrador, WordPress.
  - El logo de arriba la abre para ver los nombres; se cierra tocando fuera o con Esc. En la computadora sigue el menú de siempre, y en el celular está `/gerencia/`.
- **Pantallas en tablet:**
  - TG1: Dashboard con las cifras de a dos.
  - TG3: el panel lateral se hace más angosto (340 px).
  - TG4: en la Calculadora, el total y "Antes de pagar" se apilan y la tabla deja horas, total, estado y pagado; honorario y recibo siguen en "Ver cálculo".
  - TG6: Recibos esconde la columna del cálculo.
  - TG7: la ficha va en dos columnas (`.pk-tres` pasa a dos hasta 1180 px y a una bajo 700 px).
  - TG8: el calendario y el detalle del día se apilan.
  - TG0: la página de acceso ya era la misma en el iPad.
- `admin.js` carga en todo wp-admin cuando el tema está activo, para el botón del riel.
- **Pruebas:** 153 unitarias y todas las de punta a punta pasan, con la sección 20 nueva (el riel tiene cada pantalla con su ícono y los grupos, y toma el número de pendientes).
- **En el navegador local:** probado a 820×1180 en Hoy, Pagos, Ficha (Resumen y Asistencia) y Solicitudes, con el riel abierto y cerrado; a 1280 px sigue el menú de WordPress. No probado en un iPad real.

### 22-11-2026 — versión 0.18.0: G5, G7, G9 y G16 con el diseño de las maquetas
- **G5 · Auditoría de cambios:**
  - Columnas Cuándo, Quién, Tipo (chip: Perfil, Registro, Solicitud, Tarifa, Pago, Recibo, Horario, Feriado, Permisos, Acceso, Celular, Reglas, Descarga), Qué cambió, Antes (tachado), Después (en verde) y Motivo.
  - Filtros Quién, Tipo de cambio, Persona, fechas y búsqueda, más "Exportar" (CSV).
  - Aviso al pie: nadie puede borrarla ni editarla.
  - `Historial::describir()` trae ahora `tipo` y `detalle` (campo, antes, después); las acciones de huella o rostro de gerencia ya tienen nombre.
- **G7 · Horarios:**
  - Pestaña nueva **Por persona**: una tabla de la semana (‹ › cambia de semana), con el horario base de cada persona en un desplegable (lo cambiado se resalta y se cuenta; al guardar pide motivo).
  - **+ Cambio por un día o un periodo**: un horario distinto o un día libre para una persona entre dos fechas, con motivo. Sale en azul y se anula con motivo.
  - Tabla nueva `horario_cambios` (base de datos v11).
  - `Horarios::deTrabajador()` aplica el cambio en todo: Hoy, Dashboard, la app, avisos, seguimiento, jornadas y pagos. En un feriado el día sigue siendo feriado para el pago.
  - Los horarios tipo pasan a la pestaña **Horarios base**.
- **G9 · Feriados y calendario:** cada día lleva Tipo (*Nacional* / *Del taller*), Regla de pago (*Según ley* / *No se trabaja*), Estado (*Pasado* / *Hoy* / *Próximo*) y **Editar** (nombre y tipo, o quitarlo; `Calendario::editar`). El aviso del pie explica que, si alguien trabaja ese día, se le paga con su tarifa de feriado.
- **G16 · Informes y exportación** (el menú pasa de "Exportar" a "Informes"):
  - Selector de mes.
  - **Descargar un informe**: Resumen mensual por persona, Detalle diario, Horas extra, Incidencias (faltas, incompletos, por revisar, tardanzas, salidas anticipadas y correcciones) y Recibos por honorarios (solo con permiso de recibos), cada uno en **Excel** y **PDF** (página lista para imprimir). Clase nueva `Reportes`; cada jefe baja solo a su equipo.
  - **Descargas recientes**, desde la auditoría (`reporte.descargar`).
  - Debajo siguen el registro oficial, la planilla de pagos y el respaldo.
- **Pruebas:** 153 unitarias y todas las de punta a punta pasan, con una sección 19 nueva de 12 comprobaciones. Corregí la prueba "filtro por fecha": de madrugada fallaba porque tomaba el día laboral y no el día calendario de Lima.
- **En el navegador local:** las cuatro pantallas a 1280 px; un cambio de sábado 9:00–14:00 sale en azul en la semana. Los 5 informes bajan en Excel y en PDF con datos de demostración.

### 22-11-2026 — 0.17.0 en producción
- Maycol subió la 0.17.0. Revisado en producción: el plugin dice 0.17.0 y está activo, `sw.js` sirve `pka-0.17.0` y Estado del sistema dice "✔ todo en orden". La presencia está en modo "WiFi del taller y QR" con el QR cada 30 min. El contador "0 cambios" ya no se ve. Los archivos nuevos de la pantalla cargan, `/pantalla/` responde y la API de la pantalla pide un equipo activado (401, lo esperado). La página de acceso dice "Entrar con huella o rostro" y `/gerencia/` responde.
- **Falta ver la pantalla nueva en la tablet activada** ("Pantalla de la entrada", última conexión 20/11 12:34): abrir `/pantalla/` en ese equipo.

### 20-11-2026 (tarde) — versión 0.17.0: pantalla del QR como la maqueta y QR cada 30 minutos
- **Pantalla del QR (maquetas P1A, P1B, P1C y P2):** ahora es apaisada como la maqueta. Arriba va el logo con "Registro de asistencia". A la izquierda, "Escanea para marcar · tu asistencia" y 3 pasos; si el modo es "WiFi del taller y QR", el primer paso es "Conéctate al Wi-Fi del taller". A la derecha, la tarjeta del QR con su barra ("Se actualiza en 24 min", en ámbar al final) y el código de 6 números para iPhone (la maqueta no lo trae, pero hace falta). Abajo, el pie con onda, la fecha ("Viernes 20 de noviembre") y la hora.
- Al cambiar de código, la pantalla se pone turquesa y dice "Actualizando…" (P1C). Sin internet dice "Sin conexión · no se puede marcar", con "El código no se está actualizando" y la hora del último código (P2). En vertical, el QR va debajo del título. Probado en local a 1280×800 y 768×1024, y cortando el servidor.
- **QR cada 30 minutos (acordado):** el valor de fábrica pasa de 30 s a 30 min. Al actualizar (base de datos v10), si el sitio tenía 30 s, pasa solo a 30 min; si alguien eligió otro periodo, se respeta. El enlace que deja el QR dura lo mismo.
- `pantalla/codigo` devuelve también `fecha` y `con_wifi`. 153 pruebas unitarias y todas las de punta a punta pasan, con una comprobación nueva.
- **Modo "WiFi del taller y QR" (decidido por Maycol el 20-11):** con un QR de 30 min, en el modo "o" una foto del QR reenviada serviría desde fuera. Ya está puesto en producción desde Seguridad y reglas, junto con el QR a 30 min. Es el valor de fábrica desde la 0.17.0. Para probar en casa hay que estar en el WiFi de casa (registrado como taller) **y** escanear una pantalla activada.

### 20-11-2026 — manual de uso y revisión de las maquetas
- **Manual de uso** en `docs/manual-de-uso.md`, copia del documento "Manual de uso · Asistencia Pekokis" de Claude Docs. Tiene 12 secciones: roles, la app del trabajador, el panel y `/gerencia/`, pagos, informes, administración, la pantalla del QR y problemas frecuentes.
- **Maquetas contra lo hecho:** de las 116 pantallas de `PANTALLAS.md` faltan la gerencia en tablet (TG0–TG8) y algunos detalles: G7 por persona, G12B con acceso inicial, G16 en PDF, el estilo de G5 y G9. Además, las propuestas de trabajador en tablet y en computadora. La lista está en "Lo que falta de las maquetas".

### 18-11-2026 (noche) — 0.16.0 en producción y 0.16.1
- **Maycol subió la 0.16.0 a producción.** Revisado: el plugin dice 0.16.0 y está activo, `sw.js` sirve `pka-0.16.0`, y Estado del sistema dice "✔ todo en orden". "Seguridad y reglas" tiene sus 6 pestañas. Hoy muestra los filtros ("Todos 4", "Sin marcar 4"). `wp-login.php` carga `login.css`, `login.js` y el botón de Face ID con la tarjeta "Gerencia · Iniciar sesión". `/gerencia/` dibuja Inicio, Hoy (las 4 personas de prueba), Solicitudes y Pagos con la barra de abajo.
- **Falta probar en producción:** activar Face ID en un iPhone o iPad real y entrar con él (fila 34 del checklist).
- **0.16.1:** en pantallas de menos de 782 px (celular, iPad vertical) se veía "0 cambios sin guardar" sin haber cambiado nada, porque el CSS angosto ponía `display: inline-block` encima de `hidden`. Se agregó `.pk-h1-der[hidden] { display: none; }`. Revisado en local a 375 px. Además, los textos del acceso de gerencia ya no hablan solo de iPhone/iPad: "Entrar con huella o rostro" y "celular iPhone o Android". Las passkeys siempre sirvieron en Android (Chrome, con bloqueo de pantalla); era solo el texto. Hay que subirla cuando convenga.
- No pude subir el zip yo: Hostinger rechaza la llave SSH de este equipo, el navegador integrado no deja leer archivos locales y Chrome no tenía la sesión iniciada.

### 18-11-2026 (tarde) — versión 0.16.0: G2, G14, G0 y gerencia en el celular (M1–M9)
- **Producción:** el cron ya corre con PHP 8.3 (`/opt/alt/php83/usr/bin/php`) y Estado del sistema dice "✔ todo en orden". La 0.15.1 no quedó subida (el plugin dice 0.15.0); su freno de PHP viene en la 0.16.0.
- **G2 · Asistencia de hoy:** pestañas para filtrar por situación ("Todos", "Sin marcar", "Llegó tarde", "En comida"…), cada una con su cuenta. El filtro se mantiene en la recarga de cada minuto. Los datos salen de `PantallaHoy::datos()`, que también usa el celular. Arreglé el título roto de "Marcas por revisar" y otros `<h class="pk-mt"2>` en Ajustes, Calendario, Celulares, Día, Exportar y Trabajadores.
- **G14 · Seguridad y reglas** (antes "Ajustes"): seis pestañas (Presencia en el taller, Reglas de horas, Avisos, Avisos de campaña, PIN de ingreso, Empresa y datos personales) y cada guardado vuelve a su pestaña. Los formularios `.pk-sigue` resaltan lo cambiado, lo cuentan arriba ("2 cambios sin guardar"; un grupo de opciones cuenta como un cambio) y avisan antes de salir sin guardar.
- **G0 · Iniciar sesión:**
  - La página de acceso de WordPress lleva la marca: fondo rosa con aros, tarjeta con el logo y la etiqueta "Gerencia", y "Iniciar sesión · Desde la laptop, el iPad o el iPhone de gerencia".
  - **Entrar con Face ID o huella:** cada usuario del panel lo activa en su perfil ("Activar Face ID o huella en este equipo") después de entrar una vez con la contraseña. Las llaves van en la tabla nueva `llaves_gerencia` (base v9), aparte de las de los trabajadores, así que la llave de un trabajador no abre el panel.
  - Entrar con la llave suma intentos fallidos igual que la contraseña (5 en 15 min) y queda en la auditoría al activarla o quitarla.
  - En el celular, gerencia entra directo a la versión para celular.
- **Gerencia en el celular (M1–M9)** en `/gerencia/`, con una barra abajo (Inicio, Hoy, Pagos, Solicitudes con su número, Más):
  - **Inicio (M1):** las cuatro cifras, lo que hay por pagar y "Requiere tu atención", que abre cada cosa en el celular.
  - **Hoy (M2):** tarjetas con filtros y el aviso de quien pasó la medianoche.
  - **Solicitudes (M3/M4):** una hoja que sube con el día como está, lo que pide y la decisión entre tres opciones: tal cual, con otra hora (`decision=otra` + `hora_otra`) o rechazar. Incluye las marcas por revisar.
  - **Pagos (M5/M6):** mes, "Antes de pagar", personas con su estado, "Cómo se calculó" (horas × tarifa), "Marcar como pagado" y la planilla de las listas.
  - **Recibos (M7):** por mes y estado; Recibido, Observar y Recordar.
  - **Persona (M8):** el calendario del mes, el detalle del día y "Editar este día", que abre el panel de Registros.
  - **Más (M9):** el menú agrupado, Face ID, la versión de computadora y Cerrar sesión.
  - Los formularios usan los mismos admin-post y vuelven al celular con `pk_volver` (`Menu::volverA` solo acepta URL de `/gerencia/`).
- **Pruebas:** pasan las 153 pruebas unitarias y las 269 comprobaciones de punta a punta (14 nuevas), entre ellas filtros, pestañas, activar, entrar, quitar y rechazar la llave de un trabajador con el autenticador simulado, y cada vista del celular.
- **En el navegador local:** Hoy con filtros; Ajustes con "2 cambios sin guardar"; la página de acceso; las 7 vistas del celular en 375 px; aprobé una solicitud "con otra hora" desde el celular (quedó a las 19:15 en vez de 19:30, con la respuesta) y volvió a la lista.

### 18-11-2026 — versión 0.15.1: freno de versión de PHP
- Si el plugin carga con un PHP menor que 8.2, se detiene antes de cargar las librerías, así que WordPress ya no se cae con "error crítico". Muestra un aviso a los administradores y, si es el cron, deja anotada la versión (`pka_php_viejo`). Estado del sistema la nombra en el punto Cron ("El cron se ejecuta con PHP 8.1… créalo como Personalizado…"). Cuando el cron corre con el PHP bueno, la nota se borra.
- **Pruebas:** en local simulé un PHP viejo (sin error fatal, el plugin no carga, la nota queda anotada); el diagnóstico muestra el mensaje nuevo; con el PHP bueno la nota se borra. Pasan las 153 pruebas unitarias y el flujo completo de punta a punta.

### 18-11-2026 — por qué no corría el cron de producción
- El cron de hPanel existe (`*/5`, ruta correcta), pero `/usr/bin/php` es **PHP 8.1.34** y el plugin pide 8.2 o más. La comprobación de plataforma de Composer corta la carga ("Ha habido un error crítico"), así que wp-cron no ejecuta ninguna tarea.
- **Arreglo:** borrar ese cron y crear uno "Personalizado" con PHP 8.3: `/opt/alt/php83/usr/bin/php /home/u412994707/domains/asistencia.pekokis.com/public_html/wp-cron.php`, cada 5 min. Después, "Ver resultado" vacío y Estado del sistema sin el aviso de Cron.

### 17-11-2026 — datos de prueba en producción (borrarlos antes del piloto real)
- **Red WiFi de prueba:** 187.102.208.128, "Casa de Maycol (solo pruebas, quitar)". El dominio solo tiene IPv4, así que los celulares conectados a ese WiFi salen con esa IP. Si el proveedor cambia la IP de la casa, hay que agregar la nueva.
- **Usuarios del panel**, todos con correo `admin1+…@pekokis.com` (Google Workspace entrega las variantes con `+` en admin1). No se mandó el correo de bienvenida y las contraseñas las pone Maycol:
  - `prueba.jefe` (2), con rol Jefe de área;
  - `prueba.rrhh` (3), con rol RR.HH.;
  - `prueba.gerencia` (4), con rol Gerencia (solo lectura);
  - `carla.prueba`, supervisor delegado con "horarios" y "asistencia".
- **Trabajadores** (Horario base, ingreso 01-11-2026, sueldos vigentes desde 01-11 con nota "Datos de prueba", tarifas 10/12/20/20):
  - 1: Julia Jefa (prueba), DNI 90000001, cumple 5 de marzo, enlazada a `prueba.jefe`, sin jefe, S/ 1800;
  - 2: Ana Prueba Uno, DNI 90000002, cumple 12 de marzo, jefa Julia, S/ 1300;
  - 3: Beto Prueba Dos, DNI 90000003, cumple 20 de julio, jefa Julia, S/ 1300;
  - 4: Carla Prueba Tres, DNI 90000004, cumple 8 de septiembre, sin jefe, área Ventas, S/ 1400, delegada.
- **Correo de RR.HH. (Exportar):** admin1@pekokis.com.
- **Antes del piloto real:** cesar o borrar estos 4 trabajadores, borrar los 4 usuarios, quitar la red de la casa y poner el correo real de RR.HH.

### 15-11-2026 (noche, 3) — 0.15.0 en producción; revisión antes de configurar el piloto
- Producción ya tiene la **0.15.0** (sw.js `pka-0.15.0`) y el Dashboard se ve bien.
- Estado del sistema dice 3 puntos:
  - **Cron:** el respaldo diario (`pka_diario`) lleva más de 2 h atrasado, y Salud del sitio dice "Un evento programado ha fallado" (`wp_version_check`). `DISABLE_WP_CRON` sí está, así que lo que falta es la tarea de hPanel (`php wp-cron.php` cada 5 minutos) o está mal puesta. Si no se arregla, no salen el respaldo ni los recordatorios.
  - **Correo del respaldo:** falta el correo de RR.HH. en Exportar.
  - **Presencia:** no hay red WiFi ni pantalla.
- **WP Mail SMTP está incompleto:** dice "Otro SMTP" sin terminar de configurar y sus tablas no existen, así que los correos (respaldo, avisos, usuarios delegados) probablemente no salen. Lo configura Maycol, porque lleva la contraseña SMTP, y luego manda el correo de prueba.
- Todavía no hay trabajadores activos. Falta la lista para el piloto.

### 15-11-2026 (noche, 2) — versión 0.15.0: Registros y revisión (G4, G4B) y Sueldos y tarifas (G8)
- **Registros y revisión** (Asistencia → Control): una fila por persona y día con entrada, comida, salida, horas y estado. Los días con problemas van primero ("Incompleto", "Falta", "Por revisar", "Fuera de reglas" = comida no marcada), y también se marcan "Pasó de medianoche", "Editado" (corregido por gerencia) y "En curso". Filtros por persona, fechas (hasta 31 días) y estado. El "Informe por persona" sigue igual.
- **Editar en panel lateral (G4B):** los cuatro pasos del día (entrada, salida a comer, vuelta, salida) con el valor anterior debajo, lo cambiado resaltado y el motivo obligatorio. `Correcciones::editarDia` arma el día como quedaría y lo valida entero antes de tocar nada; después anula las marcas que cambian y agrega las nuevas (nunca edita ni borra). Una hora menor que la entrada se toma del día siguiente. Queda una sola entrada en la auditoría ("Día editado") con antes, después y motivo. Nadie edita sus propias marcas; un jefe, solo las de su equipo. Las salidas temporales se siguen corrigiendo en el día completo.
- **Sueldos y tarifas (G8, Asistencia → Pagos):** el honorario y las cuatro tarifas de todos en una tabla; los campos cambiados se resaltan y arriba se cuentan "N cambios sin guardar" (y avisa si se sale sin guardar). Se guardan solo las personas con cambios, desde la fecha elegida; lo anterior queda en el historial de cada una. Los errores se dicen por persona.
- **Núcleo:** `PasosDelDia` (qué marca es cada paso; 3 pruebas, 153 en total).
- **Prueba de punta a punta:** 255 comprobaciones (11 nuevas): sin motivo no; completar los 4 pasos; auditoría con antes y después; cambiar una hora; si el día queda mal no se toca nada; sin cambios; salida de madrugada; la lista y el panel; sueldos en lote (solo lo que cambia, error por persona, fecha posterior).
- **En el navegador:** la lista, el panel (completé un día con salida a la 01:12: quedó "día siguiente", "Pasó de medianoche", 15 h 17 min) y Sueldos (2 cambios resaltados y contados; "2 personas actualizadas").

### 15-11-2026 (noche) — versión 0.14.1: estilos unificados
- **Por qué:** la app y el panel tenían cada uno sus colores, su letra y sus componentes con nombres distintos, y el panel tenía 128 `style="…"` y 4 bloques `<style>` (y un `<script>`) dentro del PHP. Cambiar el rosa obligaba a tocarlo en tres sitios.
- **Base compartida** (la cargan la app, la pantalla del QR, el panel y el informe impreso):
  - `assets/tokens.css`: la letra Poligon y todos los colores, sombras y radios con un solo nombre (`--pk-rosa`, `--pk-verde`…);
  - `assets/componentes.css`: `.pk-chip`, `.pk-kpis`/`.pk-kpi` (tarjeta de cifra), `.pk-caja`, `.pk-datos` (filas etiqueta–valor), `.pk-aviso`, `.pk-av` (iniciales), `.pk-cal` con los colores por estado `.pk-est-*` y `.pk-leyenda`, `.pk-estado`, `.pk-barras`, `.pk-viz` (gráficos) y utilidades (`.pk-fila`, `.pk-mt`, `.pk-txt-error`…).
- **Encima, solo lo propio:** `app.css` (la app: tarjeta grande, Tu día, teclado del PIN, pestañas…), `admin.css` (lo que viste a WordPress y el panel: menú, franja, tablas, pestañas, interruptores), `imprimir.css` (el informe en papel) y `admin.js` (tooltip de los gráficos y el botón de imprimir).
- **Panel:** de 128 `style="…"` queda 1 (el alto de cada barra del Dashboard, que es un dato) y no queda ningún `<style>` ni `<script>` en el PHP. Un solo prefijo de clases, `pk-` (los `pka-` que quedan son ids de campos).
- **Lo que cambió a la vista, a propósito:** Resumen del mes con las tarjetas y los gráficos de la marca (rosa en vez de azul); el calendario del informe y de la ficha es el mismo de la app (con cada día que se toca para corregirlo); Hoy, Pagos y Resumen con chips de estado ("En el taller", "Sin marcar", "Listo para pagar"…); el total de Pagos en tarjeta rosa. En la app, las cifras de "Mis horas" y de la confirmación usan la tarjeta compartida (rótulo en rosa, igual que antes).
- Pruebas: 150 del núcleo y 244 de punta a punta, sin cambios de lógica. Revisado en el navegador: app (Marcar, Mis horas, Perfil, entrada) y panel (Dashboard, Hoy, Resumen, ficha, informe impreso, Pagos).

### 15-11-2026 (tarde) — versión 0.14.0: panel de gerencia con el diseño de las maquetas
- Maycol eligió "vestir wp-admin" en vez de un panel aparte, y sumar el Dashboard (G1), aprobar con otra hora (G6B), delegar permisos (G17) y la ficha con pestañas (G3).
- **Nuevo:** `Admin\Tema`, `PantallaDashboard`, `PantallaSolicitudes`, `PantallaFicha`, `PantallaDelegar`, `assets/admin.css`; menú por grupos; permisos `pka_horarios` y `pka_recibos`; rol `pka_delegado`; base de datos versión 8 (`hora_pedida_utc`).
- **Cambios:** "olvidé marcar" y las marcas por revisar se pasaron de Hoy a Solicitudes (Hoy muestra un aviso con el enlace); Horarios y Feriados piden `pka_horarios`, Recibos pide `pka_recibos` (y sin `pka_ver_sueldos` no muestra el cálculo); el DNI se ve oculto en Perfiles, la ficha y el informe en pantalla (en el impreso, completo, porque es el registro oficial).
- **Prueba de punta a punta:** 244 comprobaciones (12 nuevas): aprobar con otra hora (la corrección y la marca), delegar (sin correo no, crea el acceso con el rol y el correo, solo lo encendido, cambiar y quitar, auditoría), permisos nuevos de RR.HH., y que el Dashboard, Solicitudes y las 5 pestañas de la ficha se dibujen (sin el DNI).
- **En el navegador:** Dashboard, Solicitudes (aprobé una con 18:45 en vez de 19:30), Perfiles, ficha (5 pestañas), Delegar, Pagos en iPad. No probé entrar al panel como un delegado con su correo (en local no salen correos).

### 15-11-2026 — versión 0.13.0: etapa B de la app (maquetas)
- **QR con vigencia configurable** (Ajustes → "El QR de la pantalla cambia cada": 30 s, 5, 15 o 30 min; las maquetas piden 30 min). Al escanear, el enlace dura lo mismo que el QR ("Enlace vigente · 24 min"). La pantalla muestra una barra que pasa a ámbar en los últimos minutos, y con el enlace vencido el botón principal de la app es "Escanear el QR". Durante el primer minuto del QR nuevo se sigue aceptando el anterior. El periodo va en la firma: un token de 30 s no sirve como si fuera de 30 min. **Queda en 30 s por defecto**, para no cambiar lo que está en producción; con 15 o 30 min conviene "WiFi del taller y QR", porque un QR largo se puede reenviar por WhatsApp.
- **Jornadas que pasan la medianoche** (`JornadaAbierta` en el núcleo, `Jornadas::diaActual`):
  - la jornada no se corta: si la de ayer sigue abierta, hoy no hay marcas y no pidió una corrección para ayer, lo que marque va al día de ayer (antes se cortaba a las 4 a. m.);
  - en la app, de madrugada: "Pasó la medianoche: sigues en tu jornada del jueves 12" (T2F). Pasada la hora de corte: "Tu jornada del jueves 12 sigue abierta", con "Sigo aquí: marcar salida" o "Salí ayer y olvidé marcar", que lleva a pedir la corrección (T2G);
  - la salida de madrugada dice a qué jornada pertenece (T3E);
  - si al cerrarla pasa de **16 h** (Ajustes → Reglas, "Revisar jornadas de más de"), se acepta igual, queda por revisar y se avisa al jefe con el aviso nuevo "Jornada muy larga" (T3F);
  - Hoy muestra "Sigue en la jornada de ayer" en vez de "no llegó", y el cron no avisa "no llegó" a quien sigue trabajando desde ayer.
  - Prueba de punta a punta: 6 comprobaciones nuevas. Se ajustó la prueba de avisos, que usaba "el próximo lunes": hoy es domingo, y la jornada de hoy de Luis seguía abierta.
- **PIN, registro propio, cambio y liberar celular** (`Pines`, `Celulares`, `ValidacionIdentidad` con 4 pruebas; base de datos versión 7: cumpleaños, PIN y origen en `trabajadores`, llaves `pendiente`, tabla `solicitudes_celular`):
  - API: `pin/estado`, `pin/entrar`, `yo/pin`, `yo/pin/quitar`, `registro/estado`, `registro/nuevo`, `registro/buscar`, `registro/confirmar`, `registro/completar`, `celular/liberar`. `identificar` responde "Tu registro está esperando…" o "Tu cambio de celular está esperando…" en vez de "no reconocimos tu llave";
  - app: entrada con las alternativas, teclado del PIN, liberar, bienvenida que comprueba el taller (con "Escanear el QR" si hace falta), tus datos con errores por campo, crear la llave, buscar mi perfil, confirmar que soy yo, crear o cambiar el PIN en el perfil;
  - panel: Asistencia → Celulares (con el número de pendientes en el menú), cumpleaños en la ficha, "PIN de ingreso" en Ajustes;
  - prueba de punta a punta: 25 comprobaciones nuevas (232 en total): fuera del taller no se registra, errores por campo, DNI repetido, pendiente no entra, aprobar, PIN (escalera, hash, intentos, desde otro celular no, no marca), buscar sin DNI, cumpleaños equivocado, sin cumpleaños, cambio pendiente con el anterior funcionando, aprobar el cambio, liberar, rechazar con motivo y volver a registrarse, historial;
  - en el navegador (tamaño celular): la entrada, "Tus datos" con errores, buscar y confirmar perfil, crear y cambiar el PIN; en el panel: Celulares (aprobar, rechazar sin motivo) y las secciones nuevas de Ajustes. **No probé** crear la llave del registro ni entrar con PIN en pantalla: necesitan la huella y la cookie del celular de verdad (están cubiertas por la prueba de punta a punta).
- **Recordatorio de campaña** (T9A y G15; `RecordatorioCampana` en el núcleo, 4 pruebas): "Aún no marcas tu entrada…" arriba de Marcar, solo si gerencia lo activó, dentro de las fechas (por defecto del 4-1 al 31-3-2027), en un día laborable de la persona, pasada la hora (09:15) y si todavía no marcó; desaparece al marcar. Se configura en Ajustes → "Avisos de campaña", con la vista previa del texto. **Empieza apagado.** No manda correos. El E2E solo comprobó el lado "no sale" (hoy es domingo); el día laborable lo cubren las pruebas del núcleo.

### 14-11-2026 (noche, 8) — versión 0.12.0: app del trabajador con el diseño de las maquetas (etapa A)
- **Núcleo:** `VistaDia` arma la pantalla de marcar: los 4 pasos de "Tu día", el botón principal y las otras salidas, lo trabajado (con el tramo abierto), lo que falta, la comida y la salida en curso. 6 pruebas nuevas, 135 en total.
- **WordPress:**
  - `SesionTrabajador` (cookie `pka_sesion` HttpOnly, 30 días, del lado del servidor);
  - API nueva: `GET yo`, `GET yo/perfil`, `POST yo/dni` (queda en el historial como `trabajador.ver_dni`) y `POST yo/salir`;
  - `yo/mes`, `yo/recibos` y `correcciones` aceptan la sesión; `yo/mes` trae además el detalle de cada día y el resumen sin dinero;
  - marcar sigue exigiendo el ticket de la huella;
  - `Ajustes::local()` ahora traduce los meses ("14 de noviembre").
- **App:** `app.js`, `app.css` y la plantilla rehechos con la letra Poligon y el logo. Siguen igual la activación, el aviso de datos, la pantalla del QR y la página de privacidad. Sin estilos en línea, por la CSP.
- **Prueba de punta a punta:** 195 comprobaciones (7 nuevas): sin sesión pide entrar; con sesión trae estado, día, presencia y los 4 pasos; mis horas sin ticket con el detalle; DNI oculto y "Ver" en el historial; la sesión no sirve para marcar; cerrar sesión.
- **En el navegador (tamaño celular, con una sesión de prueba creada por WP-CLI):** revisé Marcar (en comida, trabajando, fuera del taller), Mis horas (calendario, detalle del día, pedir corrección y verla "Esperando respuesta"), Mi recibo y Perfil (ver y ocultar el DNI). **No vi en pantalla** la confirmación después de marcar ni el escáner: necesitan la huella y la cámara de un celular de verdad.

### 14-11-2026 (noche, 7) — versión 0.11.0: calculadora de pagos y recibos por honorarios
- **Núcleo:** `ValidacionRecibo` (número serie-número, monto, PDF no vacío de hasta 5 MB, comparación con el cálculo con 5 céntimos de tolerancia, cuándo se puede enviar o anular). 4 pruebas nuevas, 129 en total.
- **Base de datos versión 6:** tablas `pagos` (la casilla "Pagado"; desmarcar anula) y `recibos`.
- **WordPress:**
  - `Recibos`: enviar, anular, recibir, observar, el último del mes, el historial y lo que ve la app. Los PDF van a `uploads/pka-recibos/` con nombre aleatorio y `.htaccess`.
  - `Pagos`.
  - `Admin/PantallaPagos`: la calculadora, con "Ver cálculo", "Pagado" y las planillas.
  - `Admin/PantallaRecibos`: pestañas por mes, filtros, revisión, "Recordar", el historial y el PDF solo desde wp-admin.
  - API `yo/recibos`, `yo/recibos/enviar` (multipart) y `yo/recibos/anular`, con un permiso de 15 min.
  - Avisos nuevos: recibo enviado (a gerencia), observado (al trabajador) y "Recordar".
  - El historial oculta `pago.*` y `recibo.*` a quien no ve sueldos.
- **App:** "Mi recibo", con la lista de meses, el formulario (el botón se activa con número, monto y un PDF no vacío), los errores por campo y anular con confirmación.
- **Prueba de punta a punta:** 188 comprobaciones (22 nuevas). Prueba, por REST con archivos, el PDF vacío o que no es PDF, el número mal escrito, sin permiso, el doble envío (409), anular, observar, recordar, corregir, recibir, la comparación, el pago, desmarcar, la planilla de las listas y el historial.
- **En el navegador:** revisé la calculadora (Ver cálculo, marcar pagado, "Ya puedes pagar a 3 personas") y Recibos (Coincide o Difiere, Recibido, PDF por wp-admin). **No vi en pantalla** la vista "Mi recibo" de la app: necesita la passkey; su API está probada.
- **Pendiente de verificar en Hostinger:** que la carpeta `pka-recibos` dé 403 (en local el servidor de PHP no aplica `.htaccess`).

### 14-11-2026 (noche, 6) — versión 0.10.0: pago por recibos por honorarios
- **Por qué:** las maquetas que entregó Pekokis (`asistencia_pekokis_para_programador.zip`) deciden que se paga por recibos por honorarios, con honorario más tarifas por hora de cada persona y horas extra automáticas. Maycol: "es una recomendación… hay que seguir sus recomendaciones si las vemos factibles"; empezamos por esta.
- **Núcleo:**
  - se rehicieron `CalculoJornada`, `PrePlanilla`, `Sueldo` (honorario y 4 tarifas), `ReglasPago` (comida no marcada, tardanza) y `ValidacionPago`;
  - `HorarioDelDia` ahora sabe si el día es feriado del calendario;
  - se borró `AutorizacionSobretiempo`;
  - 125 pruebas, con el ejemplo de las maquetas: 1,800 + 6,5 h × 12 + 4 h × 14 = S/ 1,934.
- **WordPress:**
  - base de datos versión 5, con las columnas `tarifa_extra`, `tarifa_sabado`, `tarifa_domingo` y `tarifa_feriado` en `sueldos`;
  - nueva sección "Honorario y tarifas" en la ficha, y "Planilla de pagos" en Exportar;
  - la regla de comida no marcada está en Ajustes;
  - el resumen, el informe, el detalle del día y el calendario (estado nuevo "Con horas extra") usan los nuevos tipos de hora;
  - se borraron `Sobretiempo` y `Admin/PantallaHorasExtra`, y el aviso "sin autorizar" de Hoy y de los correos.
- **Pruebas y revisión:**
  - prueba de punta a punta: 166 comprobaciones; la sección 11 se rehízo para honorarios y tarifas;
  - en el navegador revisé la ficha (historial y formulario prellenado), el resumen (total a pagar S/ 8,520.87 con los datos de prueba; cuadra a mano) y la descarga de `pagos-2026-11.xlsx`.

### 14-11-2026 (noche, 5) — versión 0.9.0 (fase 4: avisos)
- **Núcleo:** `ReglasAvisos`, que decide qué avisos tocan según la hora y el estado del día, con la clave única de cada uno. 6 pruebas nuevas, 129 en total.
- **WordPress:**
  - `Notificaciones`: la cola, las revisiones del cron, los avisos que disparan los hechos (solicitud, resuelta, revisión), el envío agrupado por correo y webhook, los reintentos y la limpieza.
  - Base de datos versión 4: tabla `avisos`. Cron `pka_avisos` cada 5 minutos.
  - Llamadas desde `Correcciones` (solicitar, aprobar, rechazar) y desde la API de marcas (cuando una marca queda por revisar). Van con try/catch: un aviso nunca rompe una marca.
  - En Ajustes, la sección "Avisos por correo y WhatsApp".
- **Arreglo:** las fechas UTC de la base se mostraban con la zona horaria de WordPress (en local es Europe/Madrid), no con la de Lima. Ahora se usa `Ajustes::local()`, también en `Jornadas`, `Seguimiento` y la lista de pantallas.
- **Prueba de punta a punta:** 174 comprobaciones (13 nuevas). Los correos y el webhook se capturan con `pre_wp_mail` y `pre_http_request`, así que no sale nada de verdad. Revisa: apagado no encola, solicitud al jefe, resuelta al trabajador, que no se repita, ausentes del lunes a las 9:20, agrupado en un solo correo, webhook con teléfono y firma, y 3 reintentos hasta "fallido".
- En el navegador revisé la sección de avisos y la lista de los últimos avisos, con la hora de Lima.

### 14-11-2026 (noche, 4) — 0.8.1 en producción
- Maycol subió `pekokis-asistencia-0.8.1.zip` por wp-admin, encima de la 0.5.0. La base de datos pasa sola a la versión 3.
- Lo verifiqué desde fuera: `sw.js` dice `pka-0.8.1`; `/`, `/activar/`, `/privacidad/`, el manifest y `wp-json/asistencia/v1/aviso` responden 200; el `app.js` publicado ya trae el calendario.
- Después lo hice desde el Chrome de Maycol, con su sesión de wp-admin:
  - **Estado del sistema:** 11 puntos en verde. Siguen pendientes "Correo del respaldo" (falta el correo de RR.HH.) y "Presencia" (no hay red ni pantalla).
  - **Webhook de Make** guardado en Exportar. "Enviar respaldo" de 2026-11 respondió "Correo enviado a maycolacunadiaz@gmail.com. Copia enviada a la nube". En Make, el escenario lo procesó bien (2 operaciones, 16 KB), así que el Excel llegó a la carpeta "Respaldos asistencia Pekokis" de Drive.
  - **Feriados:** se cargaron los 16 sugeridos de 2026 y los 16 de 2027.
- **Pendiente:** cambiar `PKA_SECRETO` (se pegó en el chat), el correo de RR.HH., la red del WiFi o la pantalla QR del taller, que el abogado revise el aviso y que el contador revise las reglas.

### 14-11-2026 (noche, 3) — versión 0.8.1: calendario en la app y gráficos
- **App:** `yo/mes` devuelve `calendario` (los días vacíos al inicio de la semana, cada día con su estado, rótulo corto, horas y tardanza, y la leyenda).
  - `app.js` lo pinta como una grilla de 7 columnas, y `app.css` le da los colores con clases, porque la CSP de la app no permite estilos en línea. Tiene modo oscuro.
  - Lo revisé en una página temporal con los datos reales de la API (vista de celular, en claro y oscuro). La primera versión cortaba palabras ("Desca nso"), así que pasé a rótulos cortos.
- **Panel:** `Admin/Graficos` (columnas y barras en SVG) en el Resumen del mes.
  - Validé el color con el script de la guía de visualización: pasa todas las comprobaciones contra la superficie clara.
  - Arreglé un desborde horizontal de la tabla "Por trabajador" a 1024 px: ahora se desplaza dentro de su caja.
- Prueba de punta a punta: 161 comprobaciones (una nueva, para el calendario de `yo/mes`).

### 14-11-2026 (noche, 2) — versión 0.8.0 (fase 3)
- **Dashboard e informes:**
  - En el núcleo, `PrePlanilla` ahora cuenta los días con tardanza y los minutos trabajados, y tiene `sumar()`, `puntualidad()` y `costoExtra()`. Una prueba nueva, 123 en total.
  - En WordPress: `Informes` (mes, comparación, días y marcas del mes, Excel por trabajador, colores por estado), `Admin/PantallaResumen` y `Admin/PantallaInforme` (con la vista para imprimir en admin-post). No hay tablas nuevas: todo se calcula a partir de `Jornadas`.
  - El detalle del día tiene un enlace a "Informe del mes". El historial registra `informe.descargar`.
  - Prueba de punta a punta: 160 comprobaciones (8 nuevas).
  - En el navegador revisé el Resumen del mes, el Informe de Carlos (calendario, Excel de 6 KB) y la vista para imprimir. También corregí los plurales ("1 día justificado").
- **PDF:** sale de "Imprimir → Guardar como PDF" del navegador, sin librerías en el servidor (dompdf pesaba demasiado para un PDF opcional).

### 14-11-2026 (noche) — escenario de Make y versión 0.7.0 (fase 2)
- **Make:** carpeta "Respaldos asistencia Pekokis" en el Drive de admin1@pekokis.com (creada con un escenario temporal que luego se borró), webhook "Respaldo asistencia Pekokis" y escenario **"Respaldo asistencia → Google Drive"** (Custom webhook → Upload a file, nombre y datos del campo `archivo`), activo. Prueba desde el WordPress local: llegó y se subió (2 operaciones). Dejé un Excel de demostración en esa carpeta: se puede borrar.
  - La URL del webhook es el secreto. Make no verifica la firma `X-PKA-Firma`, porque para eso tendría que conocer la clave del plugin.
- **Fase 2, versión 0.7.0:**
  - En el núcleo: `ReglasPago`, `AutorizacionSobretiempo`, `CalculoJornada`, `Sueldo`, `ValidacionPago` y `PrePlanilla`. 23 pruebas nuevas, 122 en total.
  - Base de datos versión 3: tablas `sueldos` y `sobretiempo`, más 8 reglas nuevas en los ajustes.
  - En WordPress: `Jornadas` (junta marcas, horarios, calendario, ausencias, revisiones y sobretiempo), `Sueldos`, `Sobretiempo` y `PrePlanillas`. Las salidas que no pasaron por revisión, como las manuales del jefe, cuentan como aprobadas.
  - Pantallas: Horas extra, Remuneración en la ficha, reglas en Ajustes, pre-planilla en Exportar, aviso en Hoy y resumen del cálculo en el detalle del día.
  - El historial oculta los sueldos a quien no puede verlos, y tiene un grupo nuevo, "Horas extra y sueldos".
  - Un día incompleto (sin salida) no se descuenta hasta corregirlo: se avisa en Observaciones.
  - Prueba de punta a punta: 152 comprobaciones (22 nuevas).
  - En el navegador revisé: Horas extra (con "Autorizar" rellenando la franja), detalle del día, Remuneración (un cambio cierra el sueldo anterior), reglas en Ajustes (queda en el historial), el aviso de Hoy y la descarga de la pre-planilla.
- Zip `dist/pekokis-asistencia-0.7.0.zip` (226 archivos). La guía tiene el paso 10.7 actualizado, el 10.8 nuevo y las filas 15 y 16 del checklist.
  - **Ojo:** `scripts/empaquetar.php` solo toma lo que está en git (`git ls-files`). El primer zip salió sin las clases nuevas: hay que hacer `git add` antes de empaquetar.

### 14-11-2026 (tarde) — versión 0.6.0
- **Feriados, ausencias, aviso de datos, Gerencia, "nadie se aprueba a sí mismo" y respaldo en la nube.**
  - Base de datos versión 2: tablas `calendario` y `ausencias`, y columnas `aviso_version` y `aviso_aceptado_en` en trabajadores. Al subir el zip se actualiza sola.
  - En el núcleo: `FeriadosPeru` (lista sugerida, Pascua calculada sin la extensión calendar), `ValidacionAusencia`, y `ResumenDia` con el estado JUSTIFICADO y el detalle. 8 pruebas nuevas, 99 en total.
  - En WordPress: `Calendario`, `Ausencias`, `Aviso`, `Admin/PantallaCalendario` y `Admin/PantallaAusencias`. `Horarios::delDia` respeta el calendario y `Respaldo` envía a un webhook. Rol `pka_gerencia` y `Trabajadores::esPropio`.
  - Prueba de punta a punta: 130 comprobaciones (32 nuevas). Ahora deja los ajustes como estaban al terminar; antes dejaba el aviso de prueba guardado.
  - En el navegador se revisaron Hoy (Milagros como "Ausencia justificada · Vacaciones"), Calendario, Ausencias, el aviso en `/activar/` (con la casilla habilitando el botón) y la sección del aviso en Ajustes.
  - **Pendientes nuevos:** que el abogado revise el aviso, cargar los feriados en producción y crear el escenario de Make.
- Zip `dist/pekokis-asistencia-0.6.0.zip`; se borró el 0.5.0. La guía tiene los pasos nuevos del 10 y las filas 13 y 14 del checklist.

### 14-11-2026
- **Las tres mejoras para el piloto (versión 0.3.0)**:
  - **Cambio de celular:** al activar uno nuevo se revocan la llave y el celular anteriores (`Dispositivos::revocarOtros`). Probado: la llave vieja recibe 401.
  - **"Mis marcas del mes":** `POST /yo/mes` y una pantalla en la app con el resumen y la lista por día. Se puede ver el mes actual o el anterior, y no gasta el ticket. En el núcleo se separó `ResumenDia::minutosTardanza` para reutilizarlo.
  - **PWA:** `/manifest.webmanifest`, `/sw.js` (solo guarda estáticos) e íconos generados con `scripts/generar-iconos.php` (reloj blanco a las 9:00 sobre rosa Pekokis).
- **Pruebas:**
  - 81 del núcleo y 75 de punta a punta (7 nuevas), todas en verde, con `debug.log` vacío;
  - el manifest, el service worker y los 3 íconos responden bien.
- **Sin probar:**
  - la instalación de la PWA, porque el navegador integrado de Claude no admite service workers (falla incluso con uno de una línea);
  - la pantalla "Mis marcas" vista con una huella real.

  Las dos cosas quedan en el checklist del piloto (filas 2, 11 y 12).
- Zip nuevo: `dist/pekokis-asistencia-0.3.0.zip` (203 archivos). Se borró el 0.2.0 y la guía apunta al nuevo.

- **Visor del historial (versión 0.4.0)**:
  - Clases `Historial` (consulta y texto legible) y `Admin/PantallaHistorial` (pantalla y CSV).
  - El filtro por trabajador incluye lo que hizo él mismo, lo que se hizo sobre su perfil y sobre sus marcas y solicitudes.
  - **Bug encontrado por la prueba:** lo que el trabajador hace desde su celular quedaba a nombre del usuario de wp-admin si en ese navegador había una sesión abierta. Ahora siempre queda a nombre del trabajador.
  - Pruebas: 86 de punta a punta (11 nuevas, del historial), 81 del núcleo y `debug.log` vacío.
  - En el navegador se revisaron la pantalla, el filtro por trabajador y el CSV, que trae BOM para que Excel lea bien las tildes.
  - Zip `dist/pekokis-asistencia-0.4.0.zip`; se borró el 0.3.0.

- **IP nueva y horarios (versión 0.5.0)**:
  - En el núcleo: `DeteccionRedNueva` y `ValidacionHorario` (10 pruebas). `RedAutorizada` ahora guarda los rangos como dirección de red (`190.42.10.77/24` → `190.42.10.0/24`).
  - En WordPress: `Presencia::redesCandidatas`, `Horarios` (listar, completo, guardar, cambiarEstado) y `Admin/PantallaHorarios`. El historial reconoce `horario.*`.
  - Pruebas: 91 del núcleo y 98 de punta a punta (12 nuevas), con `debug.log` vacío. La prueba de punta a punta ahora borra el horario que crea.
  - En el navegador se revisaron el aviso en Hoy, el botón en Ajustes (agrega la red) y la lista y el formulario de Horarios.
  - Zip `dist/pekokis-asistencia-0.5.0.zip`; se borró el 0.4.0.

- **Hostinger: el sitio ya existe**:
  - Al instalar WordPress, Hostinger respondió "You cannot create any more databases": el plan permite **2 bases de datos** y estaban ocupadas.
    - `u412994707_dObeD`: la del staging pekokis.com.mx; no se tocó.
    - `u412994707_SotTt` (889 MB): no estaba asignada a ningún sitio y era de la landing antigua **cuponesvueltaalcole.com**. Maycol la borró.
  - Con esa base libre, WordPress se instaló desde cero. Por ahora responde en el dominio temporal de Hostinger.
  - Con esto el plan queda con sus 2 bases ocupadas (staging y asistencia): un sitio más con base de datos exigiría liberar otra o subir de plan.
  - **Las passkeys se atan al dominio:** no se activa ningún celular hasta tener `asistencia.pekokis.com` con SSL.
- **Dominio y SSL listos**:
  - Los 3 primeros intentos de SSL fallaron porque el subdominio todavía no existía en el DNS.
  - El sitio venía con el **CDN de Hostinger activado**: se apaga y se deja apagado, porque ocultaría la IP real de los celulares y el control del WiFi no funcionaría. Lo mismo con la caché de LiteSpeed.
  - La IP del servidor sale en Hosting → Detalles del plan → "Dirección IP del sitio web": `157.173.214.139`.
  - Comprobado desde aquí: certificado válido para `asistencia` y `www.asistencia`, redirecciones a https y WordPress con el dominio correcto.
  - La portada carga un script de `cdn-reach.hostinger.com` (plugin "Reach" de Hostinger): se quita al borrar los plugins de Hostinger en el paso 4.
- **Plugin instalado en producción (0.5.0)**:
  - "Estado del sistema" en verde en 11 de 13 puntos; faltan el correo del respaldo y la presencia.
  - El primer secreto de `PKA_SECRETO` quedó escrito en el chat, así que se recomendó generar otro antes de usar el sistema.
  - Solo hay registro A (IPv4) para el subdominio, así que todos los celulares llegan por IPv4 y la red del taller es una sola IPv4.

### 13-11-2026
- Plan técnico escrito en `docs/plan-tecnico.md`: 7 módulos, 4 fases, modelo de datos, API, seguridad y aspectos legales.
- Se decidió hacer primero un MVP (fases 0 y 1) y mejorar después según gerencia.
- Se creó el repositorio con el remoto `origin` (https://github.com/MaycolPGR-aduch/Pekokis-asistencia.git). Todavía no tiene commits.
- Se comparó WordPress + plugin con PHP sin WordPress. La propuesta es WordPress con la lógica en PHP puro; falta la confirmación de Maycol.
- Aclaraciones sobre el stack:
  - Con WordPress basta el plugin. El tema es uno vacío de 2 archivos, solo porque WordPress exige tener uno activo.
  - Laravel funciona en Hostinger con la opción "Sitio web PHP/HTML" (SSH + Composer). Node.js no está incluido en el plan, así que los assets se compilan en local.
- El panel de Hostinger muestra 77 % de "Uso de recursos". Hay que revisarlo antes de crear el sitio.
- **Stack confirmado: WordPress + plugin.** Empezó el MVP:
  - Estructura: `src/Nucleo` (PHP puro) y `src/WordPress` (capa de WordPress), con PHP 8.2 como mínimo.
  - El tema vacío vive dentro del plugin (`temas/pka-vacio`) y se registra con `register_theme_directory`, así todo se despliega como una sola pieza.
  - Núcleo hecho: estados y botones, validación de marcas (4 modos de presencia, antirrebote de 2 min, emergencia sin presencia), redes autorizadas con IPv6 y CGNAT, código QR y de 6 dígitos cada 30 s, pase de presencia de 3 min, cadena de hashes y día laboral con corte a las 04:00.
  - 59 pruebas automáticas en verde.
  - Instalador escrito: 13 tablas, roles, motivos, horario base, ajustes (razón social y RUC tomados del Libro de Reclamaciones) y secreto. Falta probarlo en WordPress.
  - El esquema se actualiza solo cuando cambia la versión de la base de datos, porque el despliegue con `git pull` no ejecuta el hook de activación.
- Decisión de diseño: los trabajadores no son usuarios de WordPress, se identifican solo con su passkey. Se actualizó el plan (secciones 3, 4, 6.1 y 7).
- Primer commit `e842da8` subido a GitHub (`origin/main`).
- Entorno local con Laragon:
  - MySQL 8.4 arranca bien y se creó la base `pka_asistencia`.
  - La descarga de WordPress y WP-CLI desde internet quedó bloqueada por los permisos de Claude Code. Maycol dio permiso y se instaló WordPress 7.1 en español.
- **Instalador probado en WordPress local**:
  - El plugin se activa sin errores ni avisos en `debug.log`.
  - Están las 13 tablas `wp_pka_*` con sus índices.
  - Los 7 motivos tienen sus reglas, y el horario base es de lunes a viernes, de 9:00 a 19:30, con 5 min de tolerancia y 60 min de refrigerio.
  - Los roles tienen sus capacidades, y el administrador las tiene todas.
  - Los ajustes están cargados, y el secreto tiene 64 caracteres y no se autocarga.
  - Volver a ejecutar el instalador (al desactivar y activar, o al cambiar la versión) no duplica nada.
  - El tema vacío se activa desde la carpeta del plugin.
  - Endurecimiento: XML-RPC y las contraseñas de aplicación están apagados, `/wp/v2/users` devuelve 404 a los anónimos y `blog_public` vale 0.
- Detalle: `stylesheet_root` guarda la ruta real del plugin. En local apunta a la carpeta de Downloads por el junction; en Hostinger el plugin estará dentro de `wp-content`.
- Notas del entorno:
  - `wp db query` no funciona en esta PC porque `mysql` no está en el PATH; se usa el cliente de Laragon.
  - MySQL se arrancó desde Claude con `mysqld --standalone`; también se puede arrancar desde Laragon.
- **Perfiles, passkeys y marcas**:
  - Se agregó la librería `lbuchs/webauthn` 2.2 (Composer).
  - Clases nuevas en `src/WordPress`: `Trabajadores`, `Activaciones`, `Dispositivos`, `Passkeys`, `Marcas`, `Motivos`, `Presencia`, `Auditoria`, `InsercionEncadenada`, `Temporales`, `Peticion`, `Api` y `Rutas`. En `Admin/` van las pantallas Trabajadores y Ajustes.
  - En el núcleo, `ValidacionTrabajador` valida los datos del perfil, y `Base64Url` ahora también decodifica.
  - App del trabajador sin dependencias (`assets/app.js` y `app.css`), con CSP estricta.
- **Bug encontrado por la prueba de punta a punta**: el reto de la passkey es binario y se perdía al guardarlo en un transient (columna de texto utf8mb4). Ahora se guarda en base64url. Sin la prueba habría fallado en producción.
- El sitio local ahora es `https://asistencia.test`. Para abrirlo en el navegador hay que activar el SSL de Laragon (Menú → Apache → SSL).
- **Sin probar todavía**:
  - la app y las pantallas de wp-admin en un navegador real (la lógica ya se probó por la API);
  - una passkey real con huella, en Windows Hello o en un celular.
- Decisión: el refrigerio y el fin de jornada no piden elegir motivo, porque cada uno tiene uno solo.
- **Pantalla QR, panel del día y revisión**:
  - Se agregó la librería `chillerlan/php-qrcode` 6.0.
  - Clases nuevas: `Pantallas`, `Horarios`, `Revisiones` y `Admin/PantallaHoy`. En el núcleo, `HorarioDelDia` y `ResumenDia` (9 pruebas).
  - El menú Asistencia ahora abre en "Hoy"; Trabajadores pasó a `page=pka-trabajadores`.
  - Rutas nuevas: `/pantalla/`, `/m`, `POST /presencia/codigo`, `GET /pantalla/codigo` y `POST /pantalla/activar` (solo administradores, con nonce).
- **Revisión en el navegador** (WordPress local servido con `php -S` en `http://localhost:8080`, con un ajuste solo local en `wp-config.php`):
  - Hoy, Trabajadores, Ajustes, la app y la pantalla se ven bien.
  - La pantalla rota el código cada 30 s.
  - **Bug encontrado:** Ajustes daba error fatal porque `checked()` no acepta enums de PHP. Corregido.
- Pendiente de decidir: la tardanza se cuenta desde las 9:00 cuando se pasa la tolerancia; está por confirmar con gerencia.
- **Correcciones, export y respaldo**:
  - Se agregó la librería `shuchkin/simplexlsxgen` 1.5.
  - Clases nuevas: `Correcciones`, `Seguimiento`, `Exportes`, `Respaldo`, `Admin/PantallaDia` y `Admin/PantallaExportar`. En el núcleo, `TotalesDia` y `MaquinaEstados::problemaEnSecuencia` (7 pruebas).
  - Rutas nuevas: `POST /correcciones`. La app tiene "Olvidé marcar" y el aviso de que ayer quedó sin salida.
  - Ajustes: nuevo `correo_rrhh`. Cron diario `pka_diario`, que se desprograma al desactivar el plugin.
- **Probado en el navegador**: aprobar una solicitud y anular una marca desde los formularios, el detalle del día, la página Exportar y la descarga del Excel (7 KB, con SHA-256 en la cabecera).
- **Sin probar todavía**: el formulario "Olvidé marcar" de la app en pantalla, porque hace falta una passkey real (por la API sí está probado), y el envío real de correo (se probó interceptando `wp_mail`).
- **Preparación del despliegue (versión 0.2.0)**:
  - `Diagnostico`: "Estado del sistema" en Ajustes revisa PHP, extensiones, librerías, HTTPS, secreto en wp-config, enlaces permanentes, tema, plugins de caché, errores visibles, cron, cron real, correo y presencia.
  - Límite de acceso a wp-admin: 5 contraseñas equivocadas desde una IP la bloquean 15 minutos; desde otra IP se sigue entrando. Probado.
  - Si falta `vendor/`, el plugin muestra un aviso en lugar de un error fatal.
  - `scripts/empaquetar.php` arma `dist/pekokis-asistencia-0.2.0.zip` (200 archivos, 1,3 MB). Se probó instalando el paquete en el WordPress local: pasó la prueba de punta a punta sin PHPUnit.
  - Guía `docs/despliegue-hostinger.md`: 11 pasos, del sitio en hPanel al checklist del piloto en Android e iPhone.
- **Corrección de un dato:** la prueba de punta a punta tiene **68** comprobaciones, no 70 como se anotó antes. Se contaron directamente en el archivo.
- **Bug del entorno local (lo encontró Maycol):** `http://localhost:8080/wp-admin/` salía en blanco.
  - Causa: el router del servidor de PHP no buscaba el `index.php` de las carpetas, así que mandaba esa dirección a la parte pública, donde el tema vacío responde con una página vacía. En las pruebas siempre se había entrado por `/wp-admin/admin.php?...`, por eso no se notó.
  - Corrección: router nuevo dentro del proyecto, en `scripts/servidor-local.php` (antes estaba en una carpeta temporal). Ahora `/wp-admin` redirige a `/wp-admin/` y sirve su `index.php`.
  - Se comprobaron 9 rutas: inicio, wp-admin con y sin barra, login, activar, pantalla, API, CSS y estilos del panel.
  - No afecta a Hostinger, donde Apache o LiteSpeed resuelven las carpetas solos.

### 12-11-2026
- Se definió el enfoque:
  - marca desde el celular propio con passkey;
  - presencia por WiFi del taller o por QR que cambia cada 30 s en una pantalla;
  - salidas con motivo; las correcciones nunca editan la marca original.
- Se eligió Hostinger con PHP y MySQL; Supabase y Neon quedaron descartados.
- Se descartaron el enlace que rota cada 30 minutos, el GPS como bloqueo y el reconocimiento facial.
