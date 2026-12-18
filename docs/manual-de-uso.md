# Manual de uso · Asistencia Pekokis

_Actualizado: 20-11-2026 · versión 0.16. Copia del documento "Manual de uso · Asistencia Pekokis" en Claude Docs; si se cambia allá, actualizar este archivo._

Cómo usar el sistema de asistencia del taller (asistencia.pekokis.com): qué hace cada persona, paso a paso, desde marcar la entrada hasta pagar el mes. Versión del sistema: 0.16.

## Quién usa qué

Hay dos lugares: la **app del trabajador**, en el celular, y el **panel de gerencia**, en la computadora o el celular. Los trabajadores no tienen usuario ni contraseña: entran con la huella, el rostro o el bloqueo de su propio celular.

| Quién | Dónde entra | Qué puede hacer |
| --- | --- | --- |
| Trabajador | `asistencia.pekokis.com` en su celular (Android con Chrome, iPhone con Safari) | Marcar, ver sus horas, pedir correcciones, enviar su recibo por honorarios |
| Jefe de área | Panel: `asistencia.pekokis.com/wp-admin` o `/gerencia/` en el celular | Ver a su equipo, aprobar o rechazar sus solicitudes y marcas |
| RR.HH. | Panel | Todo lo del jefe, para todos, más personal, sueldos, pagos, recibos, reglas, exportar y auditoría |
| Gerencia (solo lectura) | Panel | Ve todo, el historial y descarga el Excel; no corrige nada |
| Persona con un rol | Panel | Solo los módulos de su rol, de todo el taller o de ciertas áreas (ver *Roles y permisos*) |
| Administrador | Panel | Lo mismo que RR.HH. y, además, WordPress (usuarios, plugins) |

Nada se borra ni se edita a escondidas: cada marca queda guardada tal como se hizo, y cada corrección o aprobación queda en la **Auditoría** con el nombre de quien la hizo.

## Ayuda para el equipo

Desde la versión 0.34 hay una ayuda pensada para cualquier persona, sin palabras técnicas: **asistencia.pekokis.com/ayuda**. Tiene tres partes (*Lo básico*, *Para trabajadores* y *Para gerencia, RR.HH. y jefes*), 29 preguntas frecuentes y un buscador. Se abre desde el pie de la app, desde **Perfil → Ayuda y preguntas frecuentes**, desde **Sistema → Ayuda** en el panel y desde **Más** en el panel del celular. No hace falta entrar para leerla.

La misma ayuda está en Word, para imprimirla o enviarla: **Manual-de-uso-Asistencia-Pekokis.docx**. La web y el Word salen del mismo texto, así que siempre dicen lo mismo. Este manual sigue siendo la guía completa para quien administra el sistema.

## Trabajador · la primera vez

Cada persona registra **su propio celular, una sola vez**. Necesita Chrome (Android) o Safari (iPhone) y el celular con bloqueo de pantalla (huella, rostro o PIN). Un celular sirve para una sola persona.

**Camino A · con enlace de activación** (gerencia ya creó su perfil)

1. RR.HH. entra a **Asistencia → Perfiles**, abre a la persona → pestaña **Celular** → **Enlace de activación**.
2. Copia el enlace y se lo envía por WhatsApp. Vence en **24 horas**, sirve **una sola vez** y no se vuelve a mostrar.
3. La persona lo abre **en su propio celular**, lee el aviso de datos personales y marca la casilla.
4. Toca **Crear mi llave**: el celular pide la huella, el rostro o su PIN. Listo, ya está dentro.

**Camino B · registro propio** (persona nueva; se hace **dentro del taller**)

1. En el celular abre `asistencia.pekokis.com` → **Es mi primera vez**.
2. Llena nombre, apellido, celular o WhatsApp, DNI y cumpleaños, y acepta el aviso de datos.
3. Toca **Crear mi llave** → sale **Registro enviado**.
4. Gerencia lo aprueba en **Asistencia → Celulares y llaves** (*Esperando aprobación* → **Aprobar**). Desde ese momento puede entrar.

Si la persona ya estaba registrada pero cambió de celular, usa **Cambié de celular** en el taller: busca su perfil, confirma DNI y cumpleaños y crea la llave nueva. El celular anterior sigue marcando hasta que gerencia apruebe el cambio; después ya no entra.

**Instalar la app** (recomendado, para tener el ícono en la pantalla):

- Android: en Chrome, menú ⋮ → **Instalar app**.
- iPhone: en Safari, **Compartir → Agregar a inicio**.

## Trabajador · marcar cada día

Para marcar hay que **estar en el taller** y poner la huella o el rostro en **cada marca**. La app dice arriba si se puede: *Estás en el WiFi del taller · Puedes marcar*.

1. Abre la app → **Entrar con mi huella** (o **Entrar con PIN**, si lo creó; el PIN solo abre la app, para marcar igual pide la huella).
2. En la pestaña **Marcar**, el botón grande muestra lo que toca: **Marcar entrada**.
3. Al almorzar: **Salir a comer** y, al regresar, **Volver de comer**.
4. Si sale por otra cosa: **Otra salida (encargo, salud…)** → elige el motivo y, si quiere, una nota → **Marcar con mi huella**. Al regresar: **Volver al taller**.
5. Al terminar el día: **Marcar salida**. Si vuelve a trabajar después, aparece **Volví a trabajar: marcar entrada**.

Debajo, **Tu día** muestra los pasos (Entrada, Inicio de comida, Fin de comida, Salida) con su hora, y cuánto trabajó y cuánto falta.

**Cómo se comprueba que está en el taller** (lo elige gerencia en *Seguridad y reglas*):

- **WiFi del taller y QR** (lo acordado): conectado al WiFi del taller, toca **Escanear el QR** y apunta a la pantalla de la entrada. En iPhone se escribe el **código de 6 números** que sale debajo del QR. El escaneo vale 30 minutos: en ese rato se marca sin volver a escanear.
- Con datos móviles, o sin escanear el QR, **no deja marcar**.

**Motivos de salida**

| Motivo | Cuenta como trabajado | Lo revisa gerencia |
| --- | --- | --- |
| Refrigerio | No | No |
| Encargo de Pekokis | Sí | No |
| Personal / trámite | No | Sí |
| Salud / cita médica | No | Sí |
| Lactancia | Sí | No |
| Emergencia | No | Sí (es la única que se puede marcar fuera del taller) |
| Fin de jornada | — | No |

**Si se olvidó de marcar**, toca **¿Olvidaste marcar algo?**, elige el día, la marca que falta y la hora → **Enviar a gerencia**. Cada día dice su fecha (por ejemplo, *Ayer, martes 8*), y si la jornada de ayer quedó abierta, ya viene elegido ese día. Debajo del día salen las marcas que ya tiene, y la app sugiere la que más probablemente falta. Antes de enviar, la app revisa que la marca quepa en el día: si no cuadra (por ejemplo, pide una salida cuando a esa hora ya había salido), lo explica y sugiere qué quiso pedir. Si una marca suya quedó mal, la persona lo cuenta en el comentario y toca **Enviar igual a gerencia**. La marca cuenta recién cuando la aprueban. Lo que pide para **hoy** ya cuenta para sus siguientes marcas: si pide su salida a comer, el botón pasa a **Volver de comer**, y en *Tu día* esa marca sale como «pedida» hasta que gerencia responda. Si ayer no marcó la salida, la app lo avisa al día siguiente (**Salí ayer y olvidé marcar**). Si la jornada pasa la medianoche, la app sigue en el día en que entró.

**Si llega tarde** (más de 5 minutos después de su hora de entrada), al marcar la app le muestra un aviso con los minutos de tardanza. Las tardanzas se acumulan: en la 2.ª y la 3.ª se registra una amonestación, y desde la 4.ª debe acercarse a conversar con gerencia. El conteo solo lo reinicia gerencia.

## Trabajador · Mis horas, Mi recibo y Perfil

La app tiene cuatro pestañas abajo: **Marcar**, **Mis horas**, **Mi recibo** y **Perfil**. Fuera del taller se puede entrar a ver todo; solo marcar exige estar en el taller.

**Mis horas**

- El calendario del mes con colores, las horas trabajadas, los días completos y las horas extra. Las flechas ‹ › cambian de mes.
- Toca un día para ver sus marcas. Si falta una o hay un error, toca **Pedir corrección**, pon la hora y un comentario.
- La respuesta de gerencia aparece en ese mismo día: aprobada, aprobada con otra hora o rechazada.

**Mi recibo** (recibo por honorarios)

1. Cuando cierra el mes, aparece el mes para enviar.
2. Escribe el **número del recibo** (serie y número, ej. E001-482), el **monto** en soles y adjunta el **PDF**.
3. Toca **Enviar recibo**. Mientras gerencia no lo revise, se puede **Anular envío** si hubo un error.
4. Gerencia lo marca como **Recibido** o lo **Observa** con un comentario; si lo observa, se corrige y se vuelve a enviar.

**Constancia de retención** (en *Mi recibo*, debajo de los meses)

- Si tiene la constancia de **suspensión de retenciones de 4.ª categoría** (SUNAT) o el documento de **5.ª categoría**, la sube en PDF: elige qué constancia es, escribe el número (opcional) y hasta cuándo vale (sale el 31 de diciembre de fábrica).
- Gerencia la marca como **Recibida** o la **Observa**, igual que el recibo. Mientras no la revise, se puede anular el envío.
- Desde 30 días antes de que venza, la app avisa arriba de *Mi recibo* que suba la nueva.

**Perfil**

- Sus datos (el DNI se ve al tocar **Ver**). Si algún dato está mal, se le pide a RR.HH.
- **PIN de ingreso:** crear o cambiar un PIN de 6 números para abrir la app sin huella. Marcar sigue pidiendo la huella. Un PIN equivocado dice cuántos intentos quedan.
- **Liberar este celular:** si la persona va a dejar de usar ese celular, lo pide y gerencia lo aprueba.
- **Cumpleaños:** el calendario del mes con los cumpleaños de los compañeros (solo el día, sin el año). Con ‹ › se cambia de mes.
  - La casilla **Mostrar mi cumpleaños a mis compañeros** viene marcada. Si se desmarca, solo lo ve gerencia.
  - El día de su cumpleaños, la pantalla de marcar le saluda. Si un compañero cumple años, lo avisa con un botón **Ver cumpleaños**.
- **Usar un feriado otro día:** se elige el feriado que trabajará y el día que descansará (completo), con una nota opcional.
  - Se pide **antes** del feriado, y gerencia lo aprueba o lo rechaza.
  - Ahí mismo se ve el estado de cada pedido, y se puede **Cancelar** mientras no se revise.
  - Si se aprueba, ese feriado trabaja normal y el día elegido es su feriado.
- **Cerrar sesión.**

**Cambio de celular:** en el celular nuevo, dentro del taller, **Cambié de celular** (ver *La primera vez*). Si no tiene su cumpleaños registrado, RR.HH. le genera un enlace de activación nuevo.

## Gerencia · entrar al panel

Gerencia, RR.HH. y los jefes entran por `asistencia.pekokis.com/wp-login.php` con su usuario y contraseña. La cuenta la crea un administrador en **Usuarios → Añadir nuevo**, con el rol que corresponde (ver *Quién usa qué*).

**Entrar con huella o rostro** (sin escribir la contraseña):

1. Entra una vez con la contraseña desde el equipo que vas a usar: celular (iPhone con Safari o Android con Chrome), tablet o laptop con huella.
2. Ve a **Perfil** (arriba a la derecha, o en el celular **Más → Entrar con huella o rostro**) → **Activar huella o rostro en este equipo**.
3. La próxima vez, en la página de acceso toca **Entrar con huella o rostro**.

Se activa una vez en cada equipo, hasta 10 por persona, y se pueden quitar desde el Perfil. La contraseña sigue sirviendo. Las llaves de los trabajadores no abren el panel.

Mientras en producción esté la versión 0.16.0, esos botones dicen *Face ID o huella*; desde la 0.16.1 dicen *huella o rostro*. Funcionan igual.

**Seguridad:** después de 5 intentos fallidos en 15 minutos, el acceso desde esa conexión se bloquea 15 minutos.

**Computadora, tablet o celular:** desde la computadora se abre el panel completo (menú **Asistencia** a la izquierda). En una tablet (iPad) el menú es una **barra de íconos** a la izquierda, con el número de pendientes encima; toca el logo de arriba para ver los nombres. Desde un celular se abre directo la **versión para celular** (`/gerencia/`). Todas muestran los mismos datos.

## Gerencia · el día a día

Todo está en el menú **Asistencia**, agrupado en Control, Pagos, Personas y Sistema. Cada jefe ve solo a su equipo; RR.HH. y gerencia ven a todos.

**Dashboard** (la primera pantalla)

- Cuatro cifras del día: en el taller, llegaron tarde, sin marcar y solicitudes por decidir.
- **Horas por día del mes:** una barra por día, con las horas normales y las extra encima.
  - Los días que aún no pasan quedan vacíos, y a la izquierda está la escala en horas.
  - Al pasar el mouse por una barra se ve el total del día.
  - Un día sin salida marcada suma solo hasta la última marca, así que la barra sale baja hasta que se corrige.
- **Requiere tu atención:** lo pendiente, con un botón para ir a resolverlo. Incluye ausentes, solicitudes, marcas por revisar, recibos sin revisar y una pantalla del QR que no se conecta.

**Asistencia de hoy**

- Una fila por persona con su situación: en el taller, sin marcar, llegó tarde, en comida, fuera, terminó o ausencia justificada.
- Las pestañas de arriba filtran por situación, cada una con su número (ej. *Todos 4 · Sin marcar 4*).
- La pantalla se actualiza sola cada minuto y conserva el filtro.

**Solicitudes y revisión**

- **Correcciones** que piden los trabajadores (olvidé marcar, hora equivocada). Cada una se resuelve de tres formas: **aprobar tal como se pidió**, **aprobar con otra hora** o **rechazar**, con una respuesta opcional que el trabajador ve en su app. Si una solicitud no cuadra con el día de la persona, se ve en rojo **No cuadra con su día**, con el motivo y el enlace **Abrir su día**: se corrige el día con **Ver y corregir** y después se rechaza la solicitud con una respuesta. Si dice **Después marcó en el taller contando con este pedido**, la persona pidió una marca de hoy y luego marcó la siguiente (por ejemplo, pidió su salida a comer y marcó su regreso): lo normal es aprobarla, porque si se rechaza su día deja de cuadrar.
- **Marcas por revisar:** emergencias, salidas personales o de salud, marcas sin comprobar que estaba en el taller y jornadas de más de 16 horas.
- No se puede aprobar una marca propia: en las tuyas, en lugar de los botones, dice que la decide otra persona.

**Registros y revisión**

- Todos los días de todas las personas, con los incompletos primero. Se filtra por persona, fechas y estado.
- **Editar** un día: agregar o corregir una marca (por ejemplo, la salida que faltó). Siempre pide el **motivo del cambio**, y queda en la Auditoría y en la app del trabajador.

**Celulares y llaves**

- **Esperando aprobación:** registros nuevos, cambios de celular y pedidos de liberar. Se resuelven con **Aprobar** o **Rechazar**.
- **Celular de cada persona:** qué equipo usa (ej. *Android · Chrome*) y desde cuándo. **Liberar celular** lo deja sin acceso; la persona tendrá que registrar otro en el taller. Sus datos y horas no se pierden.

**Tardanzas** (ficha de la persona → pestaña *Tardanzas*)

- El **conteo** de tardanzas que cuentan, las **amonestaciones** y el **historial** completo (fecha, hora de llegada y minutos tarde). Es tardanza si la entrada pasa la tolerancia de 5 min; los minutos se cuentan desde la hora de entrada.
- En la 2.ª y la 3.ª tardanza se registra sola una amonestación. Desde la 4.ª, el Dashboard avisa que la persona debe conversar con gerencia. En **Asistencia de hoy** se ve, junto a la hora de llegada, qué número de tardanza es.
- **Justificar** una tardanza (con motivo): deja de contar. **Reiniciar conteo** (con motivo, por ejemplo después de conversar): vuelve a cero, pero el historial se conserva. Las dos cosas son **solo de gerencia** y quedan en la Auditoría. Nadie puede justificar ni reiniciar sus propias tardanzas. Si después se cambia el horario de ese día o se marca como feriado, la tardanza se vuelve a revisar sola.
- Los textos que ve el trabajador se cambian en Seguridad y reglas → Reglas de horas → *Avisos de tardanza*.

## Gerencia en el celular

En el celular, el panel se abre en `asistencia.pekokis.com/gerencia/`, con una barra abajo. Usa los mismos datos y permisos que la computadora.

| Pestaña | Qué muestra |
| --- | --- |
| Inicio | Las cuatro cifras del día, lo que hay por pagar del mes y *Requiere tu atención*; cada aviso abre lo suyo en el celular |
| Hoy | Una tarjeta por persona con su situación y filtros arriba. Avisa si alguien pasó la medianoche sin salir |
| Pagos | Solo para quien ve sueldos. Mes, *Antes de pagar*, cada persona con su estado, *Cómo se calculó* (horas × tarifa), **Marcar como pagado** y la planilla de las listas |
| Solicitudes | Con su número. Al tocar una sube una hoja con el día como está, lo que pide y las tres opciones: tal cual, con otra hora o rechazar |
| Más | El menú completo (Recibos, Seguridad y reglas, etc.), activar huella o rostro, la versión de computadora y Cerrar sesión |

Al tocar a una persona se abre su **calendario del mes** y el detalle de cada día. Con **Editar este día** se corrige en el panel de Registros. En **Recibos** se marca cada recibo como **Recibido**, se **Observa** o se le **Recuerda** a la persona.

## Pagos y recibos

El pago del mes es el **honorario mensual** más las **horas adicionales × su tarifa**, menos los **descuentos**. Las horas salen solas de la asistencia: no se digitan. Solo lo ve gerencia.

El **valor hora** es el honorario ÷ **192** (por ejemplo, S/ 1,800 ÷ 192 = S/ 9.38). Es informativo en el sueldo fijo, y se usa para el sábado sin semana completa y para la madrugada.

**Mes incompleto:** si la persona **ingresó**, **cesó** o **volvió** (reincorporación) a mitad de mes, el honorario se cuenta solo por los días del mes en que trabajó aquí. Por ejemplo, si cesó el 10 de noviembre: S/ 1,800 × 10 ÷ 30 = S/ 600. *Ver cálculo* lo explica, y el Excel lo anota en Observaciones. Para el mes de ingreso, se usa la **fecha de ingreso** del perfil; si está vacía, se paga el mes completo.

**Sueldos y tarifas** (se configura una vez y se cambia cuando haya aumentos)

- Una fila por persona: honorario mensual, 3 tarifas por hora (extra, domingo y feriado) y el valor hora, que se recalcula al escribir el honorario. El sábado ya no tiene tarifa propia.
- Lo cambiado se resalta y se cuenta arriba (*2 cambios sin guardar*). Al guardar se elige **desde cuándo rige**; los meses anteriores no cambian.
- Cada cambio queda en el historial de la ficha de la persona.

**Sueldo fijo o por horas** (perfil de la persona → *Honorario y tarifas* → *Cómo se le paga*)

- **Sueldo fijo** (lo normal): el honorario del mes, más las horas adicionales.
- **Por horas** (opcional, para quien no tiene horario fijo): se le paga cada hora trabajada × valor hora, sin honorario. Se puede marcar qué va con su propia tarifa: horas extra y sábado, madrugada con el multiplicador, o domingo y feriado. Lo que no se marca va también a valor hora. En la tabla de Sueldos sale con la etiqueta *Por horas*.

**Cómo se cuentan las horas**

- **De lunes a viernes, primero se completa el horario.** Si faltó tiempo (llegó tarde o salió antes), se cubre con lo que se quedó después de la salida y, si no alcanza, con lo que llegó antes de la entrada.
- **Hora extra:** lo que sobra después de completar el horario. Después de la salida cuenta **por minutos**. Antes de la entrada cuentan **solo horas completas** (si llegó 7:10, 1 hora; si llegó 8:55, nada). Los minutos de antes de la entrada quedan anotados igual. Es automático, no se autoriza.
- **Comida:** cuenta como mínimo lo de su horario (60 min), aunque coma menos. Esos minutos ahorrados no suman a la extra. Si no marcó la comida, se descuentan 60 minutos.
- **Madrugada:** lo trabajado entre las 00:00 y las 6:00. Si llegó antes de las 6:00, la madrugada sigue hasta su hora de entrada. Se paga a **valor hora × multiplicador** (1,5 por defecto; se cambia en *Seguridad y reglas → Reglas de horas*), cualquier día, también domingo y feriado. No completa el horario.
- **Sábado:** si de lunes a viernes de esa semana trabajó en total todas las horas de su horario, el sábado va con la **tarifa extra**. Si no, va a **valor hora**. Los feriados y los días justificados cuentan como cumplidos.
- **Domingo y feriado:** todas las horas de ese día, con su tarifa.
- Las faltas y tardanzas se señalan, pero no se descuentan.

**Contabilidad de horas** (Asistencia → Contabilidad de horas; solo gerencia)

- **Todo el equipo:** por persona, las horas esperadas por su horario, las trabajadas, lo que faltó, la extra, el sábado, domingo y feriado, la madrugada, los ajustes y cuántas semanas completó.
- **Una persona:** la base de 192 h y su valor hora, y el mes día por día agrupado por semana, con lo que llegó antes de entrar, la madrugada y la extra. Debajo de cada semana dice si la completó (de eso depende el sábado).
- **Ajustar las horas de un día:** elige el día, las horas a sumar o restar (por ejemplo `1:30` o `-0:45`) y el motivo. Lo sumado completa primero su horario y lo que pasa es hora extra. Si el día era falta y se le reconocen las horas, queda como completo. Cada ajuste se puede **Anular** con motivo y queda en la Auditoría.

**Descuentos e historial de pagos** (ficha → *Pagos y recibos*)

- Arriba se elige el mes. *Cómo se calcula su pago* explica el monto línea por línea.
- **Descuentos:** monto libre y motivo (adelanto, préstamo, daño…). Se restan del total del mes. No se editan: se **Anulan** con motivo.
- **Historial de pagos:** cada mes marcado como pagado, con el total, los descuentos de ese mes y quién lo marcó.

**Calculadora de pagos** (Asistencia → Pagos)

1. Elige el mes. Arriba sale el **total del mes** (honorarios + horas).
2. Revisa **Antes de pagar**: personas con días por resolver, personas sin honorario y el estado de los recibos. Cada aviso lleva a donde se arregla.
3. En cada persona, **Ver** muestra *Cómo se calculó*: horas por tipo × tarifa, los descuentos, y el monto del recibo comparado con el cálculo. Quien cobra por horas sale con la etiqueta *Por horas* en vez del honorario.
4. Cuando se le paga, **Marcar pagado**. Si fue un error, **Desmarcar**.
5. **Planilla de las listas** o **Planilla de todas** descargan el Excel para pagar.

Si cambia una tarifa o se corrige un registro, el cálculo se actualiza solo. El recibo no frena el pago: puede llegar después.

**Simulador de pagos** (Asistencia → Simulador de pagos; no guarda nada)

- **¿Y si…?:** eliges a una persona y un mes. Se cargan sus horas reales, su honorario, sus tarifas y sus descuentos. Cambia cualquier valor o suma o resta horas de cada tipo (extra, sábado con o sin semana completa, domingo, feriado, madrugada), y ves lo real, lo simulado y la diferencia por concepto.
- **Todo el equipo:** sube (o baja, con signo menos) el honorario o una tarifa a todos, o suma horas a cada uno, y ves el total del mes real contra el simulado, persona por persona.
- **Desde cero:** escribe un honorario, las tarifas y las horas, y obtienes el total con su desglose. No usa datos reales.
- Se recalcula solo al escribir, con la misma fórmula de la Calculadora. **Descargar simulación (Excel)** la baja para compartirla. En la Auditoría solo queda que alguien usó el simulador.

**Recibos por honorarios** (Asistencia → Recibos por honorarios)

- Por mes, con filtros por estado: por revisar, recibidos, observados y faltan.
- Abre el **PDF** desde el panel (el archivo no se puede abrir con su dirección directa).
- **Recibido** lo da por bueno. **Observar** lo devuelve con un comentario para que lo corrija. **Recordar** le avisa a quien todavía no lo envía.

**Constancias de retención** (Recibos por honorarios → pestaña *Constancias de retención*)

- Una fila por persona con su última constancia de 4.ª o 5.ª: el tipo, el número, el **PDF**, hasta cuándo vale (en verde, ámbar si vence en 30 días o menos, rojo si venció) y el estado. Si la persona sube una nueva y todavía no se recibe (o se observa), sigue valiendo la anterior ya recibida, y su vencimiento se sigue avisando.
- **Recibida** la da por buena; **Observar** la devuelve con un comentario. El número sobre la pestaña dice cuántas esperan revisión.
- El **Dashboard** avisa las constancias por revisar y las que están por vencer o vencidas, para pedir la nueva. En la ficha → *Pagos y recibos* se ve su estado.

## Informes y exportación

| Pantalla | Para qué sirve |
| --- | --- |
| Resumen del mes | Cómo va el mes, los totales por trabajador (días, tardanzas, horas, extras) y la comparación con los meses anteriores. Cada jefe ve solo a su equipo |
| Informe por persona | Elige trabajador y mes → **Ver informe**: su calendario y el detalle de cada día. **Descargar Excel** o **Imprimir o guardar PDF** |
| Informes → Descargar un informe | Elige el **mes** o un **periodo de fechas** (*Por fechas*, hasta un año; los recibos siempre por mes), aplica los **Filtros** si quieres, y baja en **Excel** o **PDF**: Resumen mensual por persona, Detalle diario, Horas extra, Incidencias (faltas, días incompletos, tardanzas y correcciones) y Recibos por honorarios. Al lado, las **Descargas recientes** |
| Informes → Registro oficial | **Descargar Excel** del registro de asistencia del mes, con todas las marcas y la hoja de integridad. Es el que se guarda 5 años |
| Informes → Planilla de pagos | **Descargar planilla de pagos** del mes (la misma de la Calculadora) |
| Informes → Respaldo por correo | Cada mes se envía solo el Excel al correo indicado; **Enviar respaldo** lo manda ahora. Necesita el correo del sitio configurado (pendiente) |
| Informes → Copia en la nube | Guarda cada Excel en Google Drive por medio de Make. La dirección del webhook es secreta |

La planilla oficial (PLAME y demás) la sigue haciendo el contador; el sistema le entrega la pre-planilla con las horas.

## Administración

Estas pantallas las usa RR.HH. o el administrador para preparar el sistema y mantenerlo al día.

**Perfiles** (las personas)

- **+ Nuevo trabajador:** nombre, DNI, cumpleaños, teléfono, horario, áreas y honorario mensual. Con el cumpleaños registrado, la persona puede activar su celular sola en el taller.
- **Áreas:** una persona puede estar en **varias** (casillas, y *Otra área* para crear una nueva). Ninguna área tiene jefe: todo lo aprueba gerencia. Para ver solo algunas áreas, usa los **Filtros** (abajo).
- **Cumpleaños** (menú, debajo de *Asistencia de hoy*): el calendario del mes, con ‹ › para cambiar de mes.
  - Quien ocultó el suyo a sus compañeros aparece igual, con la marca *oculto*.
  - El Dashboard muestra los de los **próximos 7 días**.
  - Con el aviso **Cumpleaños de mañana** encendido (Seguridad y reglas → Avisos), a gerencia le llega un correo el día anterior, desde las 8:00.
- **Personas → Áreas:** la lista de áreas de la empresa, con cuántas personas activas tiene cada una (el número lleva a Perfiles filtrado por esa área).
  - **+ Crear área:** sin comas y sin repetir. "Producción" y "produccion" son la misma.
  - **Renombrar:** cambia el nombre en todos los perfiles.
  - **Unir con otra:** quienes estaban en un área pasan a la elegida, y la primera desaparece. Sirve para juntar dos áreas escritas distinto.
  - **Archivar:** el área deja de ofrecerse en perfiles y filtros. Solo se puede si ninguna persona activa la tiene. Se puede **Reactivar**.
  - Un área escrita en *Otra área* en un perfil también se agrega sola a esta lista.
  - Todo queda en la Auditoría.
- La **ficha** de cada persona tiene pestañas: **Resumen**, **Asistencia**, **Pagos y recibos** (cálculo del mes, descuentos e historial de pagos), **Tardanzas**, **Celular** y **Cambios**. El DNI se ve con **Mostrar**, y eso queda en la Auditoría.
- Si un jefe o alguien de RR.HH. también marca, se enlaza su perfil con su usuario del panel, para que no pueda aprobar sus propias marcas.
- **Cesar** a una persona desactiva su celular y su llave; su historial se conserva. Pasa a la pestaña **Cesados**. No se pueden borrar personas: sus marcas y pagos son registro laboral.
- **Reincorporar** (en *Cesados* o en su ficha): para quien vuelve a trabajar, o si el cese fue un error. Se pone el día en que vuelve y el motivo. Los días entre el cese y la vuelta no cuentan (no son faltas ni se pagan); si el cese fue un error, se pone el día siguiente al cese y no queda ningún día fuera. Su celular sigue desactivado: después se le envía un **enlace de activación**. Su ficha muestra cuándo cesó y cuándo volvió.

**Horarios:** la pestaña **Por persona** muestra el horario de cada persona en la semana (‹ › cambia de semana). Ahí se cambia el **horario base** de cada uno (pide motivo). Con **+ Cambio por un día o un periodo** se carga un horario distinto (por ejemplo, un sábado de refuerzo de 9:00 a 14:00) o un día libre: sale en azul, cuenta para tardanzas y horas, y se anula con motivo. En **Horarios base** se editan los horarios tipo: días, entrada y salida, refrigerio y tolerancia. El horario base es 9:00–19:30.

**Feriados:** la tabla del año muestra cada día con su tipo (*Nacional* o *Del taller*), la regla de pago y si ya pasó o es próximo. **Cargar los feriados** trae los nacionales (revisarlos contra el calendario oficial), **+ Agregar feriado** suma un día del taller y **Editar** cambia el nombre o el tipo, o lo quita. Si alguien trabaja ese día, se le paga con su tarifa de feriado.

**Cambios de feriado** (Control → Solicitudes, al final)

- Una persona pide, desde la app (Perfil → *Usar un feriado otro día*), trabajar un feriado y descansar otro día completo.
  - Vale para cualquier feriado, nacional o del taller.
  - Se pide antes del feriado, y el otro día no tiene plazo.
  - El otro día tiene que ser laborable en su horario.
- **Aprobar** o **Rechazar**, con motivo. Se le avisa a la persona.
- Aprobado:
  - Ese feriado es para ella un **día normal de trabajo**: sus horas se pagan normal, sin tarifa de feriado, y si no viene es falta.
  - El **día elegido** queda libre como su feriado, y cuenta como cumplido para la semana.
- Los aprobados que todavía no pasan se pueden **Anular** con motivo.
- Nadie decide sobre su propio pedido. Todo queda en la Auditoría.
- Por ahora se revisa en la computadora: la versión celular de gerencia todavía no lo muestra.

**Ausencias (solo gerencia):** registrar una **falta justificada**, vacaciones, descanso médico, licencia, permiso u otra ausencia justificada, desde y hasta qué día, con una nota. Esos días salen como *Ausencia justificada* en Hoy y en la app de la persona. Se pueden **Anular** con un motivo. En **Registros y revisión**, los días con falta tienen el botón **Justificar falta**, que abre este formulario con la persona y el día ya elegidos.

**Eventos** (Control → Eventos, solo gerencia)

Para los eventos de Pekokis donde no se puede marcar la entrada o la comida a la hora.
- Se registran **antes** del evento con **+ Nuevo evento**: el nombre, la fecha, el **horario del evento** (de qué hora a qué hora, y los minutos de comida; por defecto 9:00 a 19:30 con 60 minutos) y quiénes van (un área entera con *Toda el área …*, o personas sueltas). Opcionalmente, una nota.
- Ese día, para quienes van, la jornada cuenta como trabajada **según su horario**: sin tardanza, sin descuento de comida y sin horas extra. Las marcas que sí hagan se guardan igual en el registro.
- En **Asistencia de hoy** aparecen como *Justificado* con el nombre del evento. No salen avisos de "no llegó" ni faltas en el seguimiento.
- Si el evento cae en el **día libre** de alguien (sábado, domingo o feriado), cuentan las **horas del evento menos la comida**, y se pagan como las de ese día: el sábado según la semana, el domingo y el feriado con su tarifa. Por ejemplo, un domingo de 10:00 a 18:00 con 60 minutos de comida son 7 horas de domingo.
- Un evento se puede **Anular** con un motivo; entonces vuelven a contar las marcas reales. Todo queda en la Auditoría.

**Seguridad y reglas** (7 pestañas; lo cambiado se resalta y avisa si sales sin guardar)

| Pestaña | Qué se configura |
| --- | --- |
| Presencia en el taller | Cómo se prueba que están en el taller: *WiFi del taller y QR* (lo acordado), *WiFi del taller o QR*, *Solo QR* o *Solo WiFi*. Cada cuánto cambia el QR. Las redes del WiFi del taller (se agregan conectado a ese WiFi). Las pantallas del QR activas |
| Reglas de horas | Minutos de comida que se descuentan si no la marcan (60), desde cuándo cuenta la tardanza y las horas a partir de las que una jornada queda por revisar (16) |
| Avisos | Avisos por correo, y por WhatsApp si se configura el webhook. Todos empiezan apagados y necesitan el correo del sitio (SMTP) configurado. Arriba van el **correo** y el **celular de gerencia**. **A gerencia:** no llegó, refrigerio o salida que se alarga, marca o solicitud por revisar, jornada muy larga, **4.ª tardanza**, celular por aprobar, pantalla del QR sin conexión, posible IP nueva, recibo o constancia nueva, y **constancia por vencer o vencida**. **Al trabajador:** no marcó su salida, su solicitud o su celular fue revisado, su recibo o constancia fue observado, el recordatorio de recibo, y **su constancia por vencer**. *Enviarme un correo de prueba* sirve para comprobar el correo |
| Avisos de campaña | Un recordatorio en la app antes de marcar, entre dos fechas y a partir de una hora (ej. temporada escolar) |
| PIN de ingreso | Si el PIN está permitido y cuántos números tiene (6) |
| Empresa y datos personales | Razón social, RUC y domicilio, y el texto del aviso de datos personales (Ley 29733). Si se cambia el texto, todos lo vuelven a aceptar al marcar |
| Prueba piloto | Solo el administrador: borrar lo registrado en la prueba y empezar de cero (ver abajo) |

Arriba de esta pantalla está **Estado del sistema**: si dice *✔ todo en orden*, el cron, la base de datos y la configuración funcionan.

**Filtros** (Dashboard, Asistencia de hoy, Registros, Resumen del mes, Informes, Calculadora de pagos, Contabilidad de horas y Perfiles)

- Toca **Filtros** para abrir la barra. Se puede filtrar por:
  - **áreas**, varias a la vez (si no marcas ninguna, salen todas las áreas);
  - **persona**;
  - **cargo**;
  - **horario**;
  - **forma de pago** (sueldo fijo o por horas), solo quien ve sueldos.
- **Aplicar filtros:** arriba queda un chip con lo filtrado, por ejemplo *Solo el área Producción*. Las cifras, tablas y gráficos de la pantalla se recalculan.
- Los filtros **se recuerdan** al pasar de una pantalla a otra. **Quitar filtros** los borra.
- En **Informes**, el Excel y el PDF salen con los filtros elegidos y los anotan.
- Los filtros siempre quedan dentro de lo que cada uno puede ver según su rol.

**Prueba piloto** (Seguridad y reglas → pestaña *Prueba piloto*, solo el administrador)

Mientras dura la prueba piloto, se puede borrar lo registrado para empezar de cero.

1. **Lo que hay ahora:** cuántas marcas, correcciones, tardanzas, pagos, recibos y demás hay.
2. **Respaldo:** un botón por mes para descargar el registro en Excel. Hay que guardarlo fuera del sistema. Al borrar, si está configurada la copia a la nube (Exportar), también se envía una copia de cada mes.
3. **Qué borrar:**
   - **Asistencia**, siempre: marcas, correcciones y revisiones, tardanzas, ajustes de horas, ausencias ya terminadas, avisos y solicitudes de celular. Las ausencias de hoy en adelante, como vacaciones ya planeadas, se quedan.
   - **Pagos marcados y descuentos**, marcado de entrada.
   - **Recibos y constancias, con sus PDF**, sin marcar: son documentos reales de SUNAT.
   - **Personas, usuarios del panel y redes de prueba**, opcional: se eligen uno por uno. Nunca aparece un administrador ni tu propio usuario.
   - **Cuidado:** en esas listas también salen las personas reales y sus usuarios del panel. No los marques: una persona marcada se borra con su celular, su honorario y su historial, y un usuario marcado se borra de WordPress.
4. **El registro cuenta desde el:** antes de ese día no hay jornadas, faltas ni horas. Lo ideal es el día 1 de un mes.
5. **Terminar la prueba piloto**, marcado de entrada: desde ese momento la herramienta desaparece y ya no se puede borrar nada. Para reiniciar las horas y seguir con la prueba, **desmárcalo**.
6. Para confirmar se escribe **BORRAR**.

Se conservan:
- las personas, con su celular ya activado, así nadie vuelve a activar;
- horarios, feriados, redes del taller y la pantalla del QR;
- ajustes y honorarios.

La Auditoría no se borra: anota qué se borró y quién lo hizo.

**Ojo:** la norma pide conservar el registro de asistencia 5 años. Borra solo si durante la prueba la asistencia oficial se llevó de otra forma (cuaderno u otro sistema). Si no, descarga antes el registro de cada mes y guárdalo.

**Roles y permisos** (Personas → Roles y permisos, solo el administrador)

Un **rol** dice qué partes del panel ve una persona y de quiénes. El administrador lo ve todo y no necesita rol.

*Crear un rol:*
1. Entra a **Personas → Roles y permisos** y toca **+ Nuevo rol**.
2. Escribe el nombre, por ejemplo *Supervisor de producción*.
3. En **Qué partes del panel ve**, marca los módulos:
   - Dashboard y resumen del mes.
   - Asistencia de hoy.
   - Registros, solicitudes e informe por persona: *Solo ver* o *Ver y corregir* (aprobar "olvidé marcar", corregir y agregar marcas).
   - Horarios y feriados.
   - Ausencias, tardanzas y contabilidad de horas.
   - Sueldos, calculadora y simulador (*solo a propósito*).
   - Recibos y constancias (*solo a propósito*).
   - Perfiles, áreas y celulares.
   - Informes y exportación.
   - Auditoría.
   - Seguridad y reglas (*solo a propósito*).
4. En **De quiénes**, elige *Todo el taller* o *Solo las personas de estas áreas* y marca las áreas.
5. **Guardar rol.**

*Dar acceso a una persona:*
1. En **Dar acceso**, elige a la persona (un trabajador u otro usuario del panel) y el rol.
2. Si todavía no entra al panel, escribe su correo: se le crea el acceso y le llega un correo para elegir su contraseña.
3. **Dar acceso.**

*Cambiar o quitar:*
- En **Personas con acceso**, el selector cambia el rol de cada persona, y **Quitar acceso** se lo retira.
- **Editar** un rol cambia los permisos de todas las personas que lo tienen.
- Un rol solo se puede **Borrar** si nadie lo tiene.

*Ver el panel como lo ve otra persona:*
1. En **Personas con acceso**, toca **Ver como** junto a la persona. No necesitas su contraseña.
2. Ves su mismo menú y sus mismas pantallas. Una franja arriba dice de quién es la vista.
3. Toca **Salir de la vista** para volver a tu panel. Si no, se acaba sola a los 30 minutos.

Es solo para mirar: no se puede guardar, aprobar ni descargar nada. Solo lo usa el administrador, y en la Auditoría queda quién miró y a quién.

*La cuenta y el perfil van enlazados:* si la persona también marca asistencia, su perfil muestra su cuenta en **Usuario de wp-admin**. Por ese enlace no puede aprobar sus propias marcas, y solo lo cambia el administrador.

*Qué ve y qué no:*
- Solo aparecen en su menú las pantallas de su rol. Si abre otra, se le niega.
- Con un rol **por áreas**, solo ve a las personas de esas áreas en las listas, los informes, los Excel y los pagos, y solo puede corregirlas o editarlas a ellas.
- Nadie aprueba sus propias marcas ni registra su propio honorario.
- Todo lo que hace queda en la Auditoría con su nombre.

*Ejemplos:*
- **Supervisor de producción:** Asistencia de hoy + Registros (ver y corregir), solo el área Producción.
- **Contabilidad:** Sueldos + Recibos + Informes, todo el taller.

Quien tenía permisos con *Delegar permisos* (versión anterior) aparece con *Permisos sueltos*: elígele un rol.

**Auditoría:** todo lo que se hizo en el sistema (aprobaciones, días editados, cambios de tarifas y horarios, llaves activadas, DNI mostrados). Cada fila dice cuándo, quién, el tipo de cambio, qué cambió, el valor **anterior tachado** y el **nuevo en verde**, y el motivo. Se filtra por quién, tipo, persona y fechas, y se baja con **Exportar** (CSV). Nadie puede borrarla ni editarla.

## La pantalla del QR en la entrada

Una tablet o computadora en la entrada muestra un QR que cambia cada 30 minutos y un código de 6 números. Sirve para marcar a quien no está conectado al WiFi del taller.

**Activarla** (una sola vez por equipo)

1. En ese equipo, entra a `asistencia.pekokis.com/wp-login.php` con un usuario administrador o de RR.HH.
2. Abre `asistencia.pekokis.com/pantalla/`.
3. Ponle un nombre (viene *Pantalla de la entrada*) y toca **Usar este equipo como pantalla**.
4. Aparecen el QR y el código. Ya se puede cerrar la sesión: la pantalla sigue funcionando.

Las pantallas activas se ven, y se desactivan, en **Seguridad y reglas → Presencia en el taller**. Si una deja de conectarse, el Dashboard lo avisa.

**Dejarla fija**

| Equipo | Qué hacer |
| --- | --- |
| Tablet Android | Ajustes → Pantalla → tiempo de espera al máximo (o *Pantalla activa* mientras carga, en Opciones de desarrollador). Ajustes → Seguridad → **Fijar pantalla** y fijar Chrome con la página abierta |
| iPad | Ajustes → Pantalla y brillo → Bloqueo automático: **Nunca**. Ajustes → Accesibilidad → **Acceso guiado**; con la página abierta en Safari, tres toques al botón lateral |
| Computadora | Chrome con la página abierta → **F11** (pantalla completa). En Windows: Energía → apagar la pantalla: **Nunca** |

En todos los casos: enchufada, con el brillo alto y con internet. No borres los datos del navegador en ese equipo; si se borran, hay que activarla de nuevo.

## Problemas frecuentes

| Qué pasa | Qué hacer |
| --- | --- |
| *Para marcar tienes que estar en el taller* | Conectarse al WiFi del taller y tocar **Ya me conecté: revisar otra vez**, y luego **Escanear el QR** de la pantalla (en iPhone, el código de 6 números) |
| *Este navegador no sirve* o no pide la huella | Abrir en Chrome (Android) o Safari (iPhone) y activar el bloqueo de pantalla del celular |
| Cambió o perdió el celular | En el celular nuevo, dentro del taller: **Cambié de celular**. Si no tiene su cumpleaños registrado, RR.HH. genera un enlace de activación nuevo |
| El enlace de activación no funciona | Vence en 24 horas y sirve una vez. RR.HH. genera otro |
| Olvidó marcar | **¿Olvidaste marcar algo?** el mismo día, o **Mis horas → el día → Pedir corrección** para días anteriores. Gerencia lo aprueba en Solicitudes |
| No marcó la salida ayer | La app lo avisa al abrirla: **Salí ayer y olvidé marcar** |
| *Registro enviado* y no puede entrar | Falta la aprobación en **Celulares y llaves** |
| Otra persona quiere usar el mismo celular | No se puede: un celular, una persona. El dueño anterior pide **Liberar este celular** y gerencia lo aprueba |
| Gerencia no puede entrar al panel | Tras 5 intentos fallidos, esperar 15 minutos. Si olvidó la contraseña, un administrador la cambia en Usuarios |
| La pantalla del QR dice *Pantalla sin activar* | Volver a activarla (ver *La pantalla del QR*) |
| Algo no cuadra en las horas | Revisar el día en **Registros y revisión** y corregirlo con **Editar** (pide motivo). El pago se recalcula solo |

**Correo del sitio (SMTP):** configurado desde el 04-12-2026. Envía desde asistencia@pekokis.com los correos de contraseña, los avisos y el respaldo mensual.
