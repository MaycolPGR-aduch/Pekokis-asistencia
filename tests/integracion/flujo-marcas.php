<?php
/**
 * Prueba de punta a punta contra un WordPress LOCAL:
 *   alta del trabajador → enlace → passkey → identificación → marcas → auditoría.
 *
 * Uso (vacía las tablas del plugin, por eso solo corre con WP_ENVIRONMENT_TYPE = local):
 *   php wp-cli.phar --path=C:/laragon/www/asistencia eval-file tests/integracion/flujo-marcas.php
 */

use Pekokis\Asistencia\WordPress\Activaciones;
use Pekokis\Asistencia\WordPress\Dispositivos;
use Pekokis\Asistencia\WordPress\InsercionEncadenada;
use Pekokis\Asistencia\WordPress\Passkeys;
use Pekokis\Asistencia\WordPress\Presencia;
use Pekokis\Asistencia\WordPress\Tablas;
use Pekokis\Asistencia\WordPress\Trabajadores;

if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Esta prueba vacía tablas: solo corre en un WordPress local.' );
}

require __DIR__ . '/AutenticadorSimulado.php';

global $wpdb;

$fallos = 0;

$comprobar = static function ( string $que, bool $ok, string $detalle = '' ) use ( &$fallos ): void {
	$fallos += $ok ? 0 : 1;
	WP_CLI::line( ( $ok ? '  ✔ ' : '  ✘ ' ) . $que . ( $ok || '' === $detalle ? '' : ' → ' . $detalle ) );
};

$api = static function ( string $metodo, string $ruta, array $cuerpo = array() ): array {
	$peticion = new WP_REST_Request( $metodo, '/asistencia/v1/' . $ruta );

	if ( $cuerpo ) {
		$peticion->set_header( 'Content-Type', 'application/json' );
		$peticion->set_body( wp_json_encode( $cuerpo ) );
	}

	$respuesta = rest_do_request( $peticion );

	return array( $respuesta->get_status(), json_decode( wp_json_encode( rest_get_server()->response_to_data( $respuesta, false ) ), true ) );
};

// ---- Preparación: tablas vacías, una red autorizada y la IP del "WiFi del taller".
foreach ( array( 'trabajadores', 'marcas', 'auditoria', 'credenciales', 'dispositivos', 'activaciones', 'redes', 'correcciones', 'pantallas', 'revisiones', 'calendario', 'ausencias', 'sueldos', 'avisos', 'pagos', 'recibos', 'solicitudes_celular', 'llaves_gerencia', 'horario_cambios', 'tardanzas', 'descuentos', 'horas_ajustes', 'constancias', 'reingresos', 'areas', 'eventos', 'evento_personas', 'feriado_cambios' ) as $tabla ) {
	$wpdb->query( 'TRUNCATE TABLE ' . Tablas::nombre( $tabla ) ); // phpcs:ignore
}
delete_option( \Pekokis\Asistencia\WordPress\PruebaPiloto::OPCION );
delete_option( \Pekokis\Asistencia\WordPress\Roles::OPCION );
delete_user_meta( 1, 'pka_filtros' );
foreach ( array( 'prueba28', 'supervisa.produccion' ) as $login ) { // De una corrida anterior que se cortó.
	if ( $u = get_user_by( 'login', $login ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $u->ID );
	}
}
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_pka\\_%' OR option_name LIKE '\\_transient\\_timeout\\_pka\\_%'" ); // phpcs:ignore
$_COOKIE = array();
$ajustesPrueba = get_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array() );
// Las pruebas del QR parten de 30 s (el valor de fábrica ahora es 30 min).
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'aviso_texto' => '', 'aviso_version' => 1, 'webhook_respaldo' => '', 'qr_segundos' => 30, 'modo_presencia' => 'wifi_o_qr' ) + ( is_array( $ajustesPrueba ) ? $ajustesPrueba : array() ) );

$wpdb->insert( Tablas::nombre( 'redes' ), array( 'red' => '203.0.113.10', 'nombre' => 'WiFi de prueba', 'activa' => 1, 'creada_por' => 1, 'creado_en' => gmdate( 'Y-m-d H:i:s' ) ) );
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
wp_set_current_user( 1 );

WP_CLI::line( 'Origen: ' . Passkeys::origen() . ' · rpId: ' . Passkeys::rpId() );

// ---- 1. Alta del trabajador.
WP_CLI::line( '1. Perfil' );
$horario = (int) array_key_first( Trabajadores::horarios() );
$id      = Trabajadores::guardar( array( 'dni' => '45678912', 'nombres' => 'Ana', 'apellidos' => 'Quispe', 'horario_id' => $horario, 'area' => 'Taller' ) );
$comprobar( 'se crea el trabajador', is_int( $id ), is_wp_error( $id ) ? $id->get_error_message() : '' );
$dup = Trabajadores::guardar( array( 'dni' => '45678912', 'nombres' => 'Otra', 'apellidos' => 'Persona', 'horario_id' => $horario ) );
$comprobar( 'no se repite el DNI', is_wp_error( $dup ) && isset( $dup->get_error_data()['errores']['dni'] ) );
Trabajadores::guardar( array( 'dni' => '45678912', 'nombres' => 'Ana', 'apellidos' => 'Quispe Rojas', 'horario_id' => $horario, 'area' => 'Taller' ), $id, 'Segundo apellido' );

// ---- 2. Activación con passkey.
WP_CLI::line( '2. Activación' );
$url   = Activaciones::generar( $id );
$token = substr( $url, strpos( $url, '#' ) + 1 );
$comprobar( 'el token va después de #', 32 === strlen( $token ) && str_contains( $url, '/activar/#' ) );

$celular = new AutenticadorSimulado( Passkeys::rpId(), Passkeys::origen() );
[ $st, $op ] = $api( 'POST', 'activacion/opciones', array( 'token' => $token ) );
$comprobar( 'opciones de registro', 200 === $st && 'required' === $op['publicKey']['authenticatorSelection']['userVerification'], wp_json_encode( $op ) );
$comprobar( 'el userHandle no lleva el DNI', ! str_contains( (string) base64_decode( strtr( $op['publicKey']['user']['id'], '-_', '+/' ) ), '45678912' ) );

$comprobar( 'las opciones traen el aviso de datos con el empleador', str_contains( $op['aviso']['texto'] ?? '', 'FUSION ART SAC' ) && 1 === ( $op['aviso']['version'] ?? 0 ) );
[ $st, $r ] = $api( 'POST', 'activacion/completar', array( 'token' => $token, 'reto' => $op['reto'], 'credencial' => $celular->crear( $op['publicKey']['challenge'] ) ) );
$comprobar( 'sin aceptar el aviso no se activa', 422 === $st && 'pka_aviso' === $r['code'], wp_json_encode( $r ) );
[ , $op ] = $api( 'POST', 'activacion/opciones', array( 'token' => $token ) );
[ $st, $r ] = $api( 'POST', 'activacion/completar', array( 'token' => $token, 'reto' => $op['reto'], 'acepta_aviso' => $op['aviso']['version'], 'credencial' => $celular->crear( $op['publicKey']['challenge'] ) ) );
$comprobar( 'passkey registrada', 200 === $st && 'Ana' === $r['nombre'], wp_json_encode( $r ) );
$comprobar( 'queda registrado que aceptó el aviso', 1 === (int) Trabajadores::buscar( $id )['aviso_version'] && null !== Trabajadores::buscar( $id )['aviso_aceptado_en'] );
$comprobar( 'el celular queda vinculado', null !== Dispositivos::actual() );

[ $st ] = $api( 'POST', 'activacion/opciones', array( 'token' => $token ) );
$comprobar( 'el enlace no sirve dos veces', 404 === $st );

// Otro trabajador intenta activarse en el mismo celular.
$id2    = Trabajadores::guardar( array( 'dni' => '40404040', 'nombres' => 'Luis', 'apellidos' => 'Pérez', 'horario_id' => $horario ) );
$token2 = substr( Activaciones::generar( $id2 ), -32 );
[ $st, $r ] = $api( 'POST', 'activacion/opciones', array( 'token' => $token2 ) );
$comprobar( 'un celular = un trabajador', 409 === $st, (string) $st );

// Cambio de celular: un enlace nuevo y otra llave. La anterior deja de servir sola.
$celularViejo = $celular;
$celular      = new AutenticadorSimulado( Passkeys::rpId(), Passkeys::origen() );
$tokenNuevo   = substr( Activaciones::generar( $id ), -32 );
[ , $op ]     = $api( 'POST', 'activacion/opciones', array( 'token' => $tokenNuevo ) );
[ $st ]       = $api( 'POST', 'activacion/completar', array( 'token' => $tokenNuevo, 'reto' => $op['reto'], 'acepta_aviso' => $op['aviso']['version'], 'credencial' => $celular->crear( $op['publicKey']['challenge'] ) ) );
$comprobar( 'cambio de celular: se activa la llave nueva', 200 === $st );
[ , $op ] = $api( 'POST', 'identificar/opciones' );
[ $st ]   = $api( 'POST', 'identificar', array( 'reto' => $op['reto'], 'credencial' => $celularViejo->firmar( $op['publicKey']['challenge'] ) ) );
$comprobar( 'la llave del celular anterior ya no entra', 401 === $st, (string) $st );
$comprobar( 'queda una sola llave activa', 1 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'credenciales' ) . ' WHERE trabajador_id = %d AND revocada_en IS NULL', $id ) ) ); // phpcs:ignore

// ---- 3. Identificación y marcas.
WP_CLI::line( '3. Marcas' );
$identificar = static function ( bool $verificado = true ) use ( $api, $celular ): array {
	[ , $op ] = $api( 'POST', 'identificar/opciones' );

	return $api( 'POST', 'identificar', array( 'reto' => $op['reto'], 'credencial' => $celular->firmar( $op['publicKey']['challenge'], $verificado ) ) );
};

[ $st, $r ] = $identificar( false );
$comprobar( 'sin verificación del usuario (sin huella) no entra', 401 === $st, (string) $st );

[ $st, $id1 ] = $identificar();
$comprobar( 'identificación con huella', 200 === $st && 'fuera' === $id1['estado']['clave'] && 'entrada' === $id1['acciones'][0]['clave'], wp_json_encode( $id1 ) );

[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $id1['ticket'], 'accion' => 'entrada' ) );
$comprobar( 'entrada aceptada por WiFi', 200 === $st && 'aceptada' === $r['resultado'] && str_contains( $r['mensaje'], 'WiFi' ), wp_json_encode( $r ) );
[ $st ] = $api( 'POST', 'marcas', array( 'ticket' => $id1['ticket'], 'accion' => 'entrada' ) );
$comprobar( 'el ticket es de un solo uso', 401 === $st );

[ , $id2r ] = $identificar();
$comprobar( 'ahora está trabajando con 3 botones', 'trabajando' === $id2r['estado']['clave'] && 3 === count( $id2r['acciones'] ) );

$_SERVER['REMOTE_ADDR'] = '198.51.100.7'; // Fuera del taller.
[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $id2r['ticket'], 'accion' => 'fin_jornada' ) );
$comprobar( 'fuera del WiFi se rechaza y ofrece el QR', 422 === $st && ! empty( $r['data']['acepta_qr'] ), wp_json_encode( $r ) );

[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $id2r['ticket'], 'accion' => 'salida_temporal', 'motivo' => 'emergencia', 'nota' => 'Mi hijo se enfermó' ) );
$comprobar( 'emergencia sin presencia se acepta (mismo ticket) y queda para revisión', 200 === $st && true === $r['revision'] && str_contains( $r['mensaje'], 'fuera del taller' ), wp_json_encode( $r ) );

$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
[ , $id3 ] = $identificar();
$comprobar( 'después de la emergencia: fuera temporalmente → Volver', 'fuera_temporal' === $id3['estado']['clave'] && 'regreso' === $id3['acciones'][0]['clave'] );
[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $id3['ticket'], 'accion' => 'salida_temporal', 'motivo' => 'personal' ) );
$comprobar( 'acción que no corresponde al estado se rechaza', 422 === $st && 'pka_accion_invalida' === $r['code'], wp_json_encode( $r ) );
[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $id3['ticket'], 'accion' => 'regreso' ) );
$comprobar( 'regreso aceptado', 200 === $st && 2 === count( array_filter( $r['hoy'], static fn( $m ) => 'Entrada' === $m['texto'] ) ) );

[ , $id4 ] = $identificar();
[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $id4['ticket'], 'accion' => 'salida_refrigerio' ) );
$comprobar( 'refrigerio sin elegir motivo (tiene uno solo)', 200 === $st && str_starts_with( $r['mensaje'], 'Refrigerio' ), wp_json_encode( $r ) );

// ---- 3b. Pantalla QR (fuera del WiFi).
WP_CLI::line( '3b. Pantalla QR' );
$_SERVER['REMOTE_ADDR'] = '198.51.100.7';
$cookiesCelular         = $_COOKIE;
$_COOKIE                = array(); // La tablet es otro navegador.
[ $st ] = $api( 'GET', 'pantalla/codigo' );
$comprobar( 'un equipo sin activar no recibe códigos', 401 === $st );
$pantalla = \Pekokis\Asistencia\WordPress\Pantallas::activarEsteEquipo( 'Entrada' );
[ $st, $cod ] = $api( 'GET', 'pantalla/codigo' );
$comprobar( 'la pantalla recibe token, código de 6 dígitos y QR', 200 === $st && preg_match( '/^\d{6}$/', $cod['codigo'] ) && str_starts_with( (string) $cod['qr'], 'data:image/svg+xml' ), wp_json_encode( array_diff_key( $cod, array( 'qr' => 1 ) ) ) );
$peticion = new WP_REST_Request( 'GET', '/asistencia/v1/pantalla/codigo' );
$comprobar( 'la pantalla trae la fecha larga y si el modo pide WiFi (maqueta P1A); el QR de fábrica cambia cada 30 min', preg_match( '/^[A-ZÁÉÍÓÚ][a-záéíóú]+ \d{1,2} de [a-z]+$/u', (string) ( $cod['fecha'] ?? '' ) ) && is_bool( $cod['con_wifi'] ?? null ) && 1800 === \Pekokis\Asistencia\WordPress\Ajustes::porDefecto()['qr_segundos'] && 'wifi_y_qr' === \Pekokis\Asistencia\WordPress\Ajustes::porDefecto()['modo_presencia'], wp_json_encode( array( $cod['fecha'] ?? null, $cod['con_wifi'] ?? null ) ) );
$peticion->set_param( 'actual', $cod['token'] );
$comprobar( 'si el token no cambió, no reenvía el QR', null === rest_do_request( $peticion )->get_data()['qr'] );
$_COOKIE = $cookiesCelular; // Vuelve el celular.

[ , $id5 ] = $identificar();
[ $st ] = $api( 'POST', 'presencia/codigo', array( 'codigo' => '000000' === $cod['codigo'] ? '111111' : '000000' ) );
$comprobar( 'código equivocado se rechaza', 422 === $st );
[ $st, $r ] = $api( 'POST', 'presencia/codigo', array( 'token' => $cod['token'] ) );
$comprobar( 'el QR escaneado deja un pase de presencia', 200 === $st && '' !== ( $_COOKIE[ Presencia::COOKIE_PASE ] ?? '' ), wp_json_encode( $r ) );
[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $id5['ticket'], 'accion' => 'regreso' ) );
$comprobar( 'regreso del refrigerio por QR, sin WiFi', 200 === $st && str_ends_with( $r['mensaje'], 'QR' ), wp_json_encode( $r ) );

unset( $_COOKIE[ Presencia::COOKIE_PASE ] );
[ , $id6 ] = $identificar();
[ $st ] = $api( 'POST', 'presencia/codigo', array( 'codigo' => $cod['codigo'] ) );
$comprobar( 'el código de 6 dígitos también sirve', 200 === $st );
\Pekokis\Asistencia\WordPress\Pantallas::cambiarEstado( $pantalla, false );
[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $id6['ticket'], 'accion' => 'salida_temporal', 'motivo' => 'personal' ) );
$comprobar( 'si se desactiva la pantalla, su pase deja de valer', 422 === $st && 'pka_sin_presencia' === $r['code'], wp_json_encode( $r ) );
\Pekokis\Asistencia\WordPress\Pantallas::cambiarEstado( $pantalla, true );
[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $id6['ticket'], 'accion' => 'salida_temporal', 'motivo' => 'personal' ) );
$comprobar( 'salida personal por QR, queda para aprobación', 200 === $st && true === $r['revision'] );

// QR de 30 minutos (maquetas): el código dura media hora y el pase también.
$ajQr                = get_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array() );
$ajQr['qr_segundos'] = 1800;
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, $ajQr );
$filaPantalla = array_values( array_filter( \Pekokis\Asistencia\WordPress\Pantallas::listar(), static fn( $p ) => (int) $p['id'] === $pantalla ) )[0];
$largo        = \Pekokis\Asistencia\WordPress\Pantallas::codigoVigente( $filaPantalla, '' );
unset( $_COOKIE[ Presencia::COOKIE_PASE ] );
[ $st ] = $api( 'POST', 'presencia/codigo', array( 'token' => $largo['token'] ) );
$comprobar( 'QR de 30 min: dura media hora y deja un pase igual de largo', 1800 === $largo['total'] && $largo['segundos'] <= 1800 && 200 === $st && Presencia::segundosDelPase() > 1790, wp_json_encode( array( $largo['total'], $largo['segundos'], Presencia::segundosDelPase() ) ) );
[ $st ] = $api( 'POST', 'presencia/codigo', array( 'token' => $cod['token'] ) );
$comprobar( 'un token del QR de 30 s no sirve con el de 30 min', 422 === $st );
$ajQr['qr_segundos'] = 30;
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, $ajQr );
unset( $_COOKIE[ Presencia::COOKIE_PASE ] );
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';

// ---- 3c. Revisión del jefe.
WP_CLI::line( '3c. Revisión' );
$pendientes = \Pekokis\Asistencia\WordPress\Revisiones::pendientes( null );
$comprobar( 'hay 2 marcas por revisar (emergencia y personal)', 2 === count( $pendientes ), (string) count( $pendientes ) );
$comprobar( 'un jefe sin equipo no ve nada', array() === \Pekokis\Asistencia\WordPress\Revisiones::pendientes( array() ) );
$comprobar( 'rechazar sin nota no se permite', is_wp_error( \Pekokis\Asistencia\WordPress\Revisiones::resolver( (int) $pendientes[0]['id'], 'rechazada', '' ) ) );
$comprobar( 'aprobar', true === \Pekokis\Asistencia\WordPress\Revisiones::resolver( (int) $pendientes[0]['id'], 'aprobada', 'Avisó por WhatsApp' ) );
$comprobar( 'no se revisa dos veces', is_wp_error( \Pekokis\Asistencia\WordPress\Revisiones::resolver( (int) $pendientes[0]['id'], 'aprobada', '' ) ) );
$comprobar( 'queda 1 pendiente', 1 === count( \Pekokis\Asistencia\WordPress\Revisiones::pendientes( null ) ) );

$hoy     = \Pekokis\Asistencia\WordPress\Ajustes::diaLaboral()->de( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) );
$resumen = \Pekokis\Asistencia\Nucleo\ResumenDia::calcular(
	\Pekokis\Asistencia\WordPress\Marcas::delDia( $id, $hoy ),
	\Pekokis\Asistencia\WordPress\Horarios::delDia( $horario, $hoy ),
	$hoy,
	\Pekokis\Asistencia\WordPress\Ajustes::zona(),
	new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) )
);
$comprobar( 'el panel del día la ve fuera por motivo personal', 'fuera' === $resumen->situacion && 'personal' === $resumen->motivoActual?->clave, $resumen->situacion );

// ---- 3c-bis. Aviso de datos: si cambia el texto, se acepta de nuevo.
WP_CLI::line( '3c-bis. Aviso de datos' );
[ , $idAv ] = $identificar();
$comprobar( 'con el aviso al día no se pide nada', null === $idAv['aviso'] );
\Pekokis\Asistencia\WordPress\Aviso::guardar( \Pekokis\Asistencia\WordPress\Aviso::borrador() . "\n\nCambio de prueba." );
[ , $idAv ] = $identificar();
$comprobar( 'después de cambiar el texto se pide aceptar la versión 2', 2 === ( $idAv['aviso']['version'] ?? 0 ) && str_contains( $idAv['aviso']['texto'], 'Cambio de prueba' ) );
[ $st ] = $api( 'POST', 'aviso/aceptar', array( 'ticket' => $idAv['ticket'], 'version' => 1 ) );
$comprobar( 'aceptar una versión vieja se rechaza', 409 === $st );
[ $st, $r ] = $api( 'POST', 'aviso/aceptar', array( 'ticket' => $idAv['ticket'], 'version' => 2 ) );
$comprobar( 'aceptar la versión nueva devuelve el estado para seguir', 200 === $st && isset( $r['acciones'] ) );
[ , $idAv ] = $identificar();
$comprobar( 'ya no se vuelve a pedir', null === $idAv['aviso'] );
[ $st, $av ] = $api( 'GET', 'aviso' );
$comprobar( 'el aviso público responde con la versión vigente', 200 === $st && 2 === $av['version'] );

// ---- 3d. Correcciones: "olvidé marcar", marca manual y anulación.
WP_CLI::line( '3d. Correcciones' );
$zonaLima = \Pekokis\Asistencia\WordPress\Ajustes::zona();
$ayer     = ( new DateTimeImmutable( $hoy ) )->modify( '-1 day' )->format( 'Y-m-d' );
// El perfil "existe" desde hace 10 días, para que haya días anteriores que revisar.
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => gmdate( 'Y-m-d H:i:s', time() - 10 * DAY_IN_SECONDS ) ), array( 'id' => $id ) );

[ , $id7 ] = $identificar();
[ $st, $r ] = $api( 'POST', 'correcciones', array( 'ticket' => $id7['ticket'], 'fecha' => $ayer, 'hora' => '25:00', 'accion' => 'entrada', 'justificacion' => 'x' ) );
$comprobar( 'hora inválida se rechaza', 422 === $st, wp_json_encode( $r ) );
[ $st, $r ] = $api( 'POST', 'correcciones', array( 'ticket' => $id7['ticket'], 'fecha' => $ayer, 'hora' => '09:00', 'accion' => 'entrada', 'justificacion' => 'Se me descargó el celular' ) );
$comprobar( 'el trabajador pide agregar la entrada de ayer', 200 === $st, wp_json_encode( $r ) );
$sol = \Pekokis\Asistencia\WordPress\Correcciones::pendientes( null );
$comprobar( 'queda pendiente para el jefe', 1 === count( $sol ) );
$comprobar( 'rechazar sin nota no se permite', is_wp_error( \Pekokis\Asistencia\WordPress\Correcciones::rechazar( (int) $sol[0]['id'], '' ) ) );
$comprobar( 'el jefe la aprueba', true === \Pekokis\Asistencia\WordPress\Correcciones::aprobar( (int) $sol[0]['id'], 'Ok' ) );

$tipos = static fn( string $d ) => array_column( array_filter( \Pekokis\Asistencia\WordPress\Seguimiento::pendientes( null, $hoy ), static fn( $p ) => $p['dia'] === $d && (int) $p['trabajador']['id'] === $id ), 'tipo' );
$comprobar( 'ayer aparece "sin marca de salida"', array( 'incompleto' ) === $tipos( $ayer ), wp_json_encode( $tipos( $ayer ) ) );
[ , $id8 ] = $identificar();
$comprobar( 'la app avisa que ayer no marcó salida', isset( $id8['ayer']['fecha'] ) && $ayer === $id8['ayer']['fecha'] );

[ $st, $r ] = $api( 'POST', 'correcciones', array( 'ticket' => $id8['ticket'], 'fecha' => $ayer, 'hora' => '10:00', 'accion' => 'entrada', 'justificacion' => 'Otra entrada' ) );
$comprobar(
	'al pedir una segunda entrada, el celular avisa que ya estaba dentro y no llega a gerencia',
	422 === $st && 'pka_no_cuadra' === ( $r['code'] ?? '' ) && str_contains( (string) ( $r['message'] ?? '' ), 'ya estabas dentro' ) && ! empty( $r['data']['enviar_igual'] ) && array() === \Pekokis\Asistencia\WordPress\Correcciones::pendientes( null ),
	wp_json_encode( $r )
);
[ $st ] = $api( 'POST', 'correcciones', array( 'ticket' => $id8['ticket'], 'fecha' => $ayer, 'hora' => '10:00', 'accion' => 'entrada', 'justificacion' => 'Otra entrada: la de las 9 no fue mía', 'igual' => true ) );
$comprobar( 'si insiste con un comentario ("enviar igual"), llega a gerencia', 200 === $st );
$mal = \Pekokis\Asistencia\WordPress\Correcciones::pendientes( null );
$comprobar( 'y gerencia ve que no cuadra antes de tocar Aprobar', str_contains( (string) \Pekokis\Asistencia\WordPress\Correcciones::problemaDe( $mal[0] ), 'dos entradas seguidas' ) );
$res = \Pekokis\Asistencia\WordPress\Correcciones::aprobar( (int) $mal[0]['id'], '' );
$comprobar( 'no se aprueba una segunda entrada seguida', is_wp_error( $res ) && str_contains( $res->get_error_message(), 'dos entradas seguidas' ), is_wp_error( $res ) ? $res->get_error_message() : 'se aprobó' );
$comprobar( 'se rechaza con nota', true === \Pekokis\Asistencia\WordPress\Correcciones::rechazar( (int) $mal[0]['id'], 'Ya tenía entrada' ) );

$fin = \Pekokis\Asistencia\WordPress\Correcciones::marcaManual( $id, $ayer, '19:30', \Pekokis\Asistencia\Nucleo\Accion::FIN_JORNADA, null, 'Olvidó marcar la salida' );
$comprobar( 'el jefe registra la salida manual', is_int( $fin ), is_wp_error( $fin ) ? $fin->get_error_message() : '' );
$comprobar( 'ayer ya no está pendiente', array() === $tipos( $ayer ) );
$doble = \Pekokis\Asistencia\WordPress\Correcciones::marcaManual( $id, $ayer, '13:00', \Pekokis\Asistencia\Nucleo\Accion::SALIDA_REFRIGERIO, null, 'Refrigerio' );
$comprobar( 'una salida que deja dos salidas seguidas se rechaza', is_wp_error( $doble ) );
$futuro = \Pekokis\Asistencia\WordPress\Correcciones::marcaManual( $id, ( new DateTimeImmutable( $hoy ) )->modify( '+1 day' )->format( 'Y-m-d' ), '09:00', \Pekokis\Asistencia\Nucleo\Accion::ENTRADA, null, 'x' );
$comprobar( 'no se registran horas futuras', is_wp_error( $futuro ) );

$entradaAyer = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Tablas::nombre( 'marcas' ) . " WHERE trabajador_id = %d AND dia_laboral = %s AND tipo = 'entrada'", $id, $ayer ) ); // phpcs:ignore
$comprobar( 'anular la entrada dejaría la salida sola: se rechaza', is_wp_error( \Pekokis\Asistencia\WordPress\Correcciones::anular( $entradaAyer, 'Error' ) ) );
$comprobar( 'anular la salida manual sí se puede', true === \Pekokis\Asistencia\WordPress\Correcciones::anular( $fin, 'Hora equivocada' ) );
$comprobar( 'la marca anulada sigue en la tabla', 1 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'marcas' ) . ' WHERE id = %d', $fin ) ) ); // phpcs:ignore
$comprobar( 'y ayer vuelve a estar sin salida', array( 'incompleto' ) === $tipos( $ayer ) );
$fin2 = \Pekokis\Asistencia\WordPress\Correcciones::marcaManual( $id, $ayer, '19:35', \Pekokis\Asistencia\Nucleo\Accion::FIN_JORNADA, null, 'Hora correcta' );
$comprobar( 'se registra la salida con la hora correcta', is_int( $fin2 ) );

// ---- 3d-bis. "Mis marcas del mes".
[ , $id9 ] = $identificar();
[ $st, $mes ] = $api( 'POST', 'yo/mes', array( 'ticket' => $id9['ticket'], 'mes' => substr( $ayer, 0, 7 ) ) );
$diaAyer      = array_values( array_filter( $mes['dias'] ?? array(), static fn( $d ) => $ayer === $d['fecha'] ) )[0] ?? array();
$comprobar( 'mis marcas: ayer con ingreso 09:00, salida 19:35 y sin tardanza', 200 === $st && '09:00' === ( $diaAyer['ingreso'] ?? '' ) && '19:35' === ( $diaAyer['salida'] ?? '' ) && 0 === ( $diaAyer['tardanza'] ?? -1 ), wp_json_encode( $diaAyer ) );
$comprobar( 'mis marcas: 10 h 35 min en el taller ayer', '10:35' === ( $diaAyer['tiempo'] ?? '' ), (string) ( $diaAyer['tiempo'] ?? '' ) );
$comprobar( 'mis marcas no gasta el ticket', null !== \Pekokis\Asistencia\WordPress\Temporales::leer( 'ticket', $id9['ticket'] ) );
[ $st, $viejo ] = $api( 'POST', 'yo/mes', array( 'ticket' => $id9['ticket'], 'mes' => '2020-01' ) );
$comprobar( 'un mes muy antiguo devuelve el mes actual', 200 === $st && substr( $hoy, 0, 7 ) === $viejo['mes'], (string) ( $viejo['mes'] ?? '' ) );
$cal    = $viejo['calendario'] ?? array();
$diaHoy = array_values( array_filter( $cal['dias'] ?? array(), static fn( $d ) => $hoy === $d['fecha'] ) )[0] ?? array();
$comprobar( 'mis marcas trae el calendario del mes, con hoy marcado', (int) ( new DateTimeImmutable( $hoy ) )->format( 't' ) === count( $cal['dias'] ?? array() ) && 'hoy' === ( $diaHoy['estado'] ?? '' ) && (int) ( new DateTimeImmutable( substr( $hoy, 0, 7 ) . '-01' ) )->format( 'N' ) - 1 === ( $cal['vacios'] ?? -1 ), wp_json_encode( $diaHoy ) );

// ---- 3d-ter. Sesión de la app (T0): entra una vez con la huella; para marcar se pide otra vez.
WP_CLI::line( '3d-ter. Sesión de la app' );
unset( $_COOKIE[ \Pekokis\Asistencia\WordPress\SesionTrabajador::COOKIE ] );
[ $st, $r ] = $api( 'GET', 'yo' );
$comprobar( 'sin sesión, "yo" pide entrar', 401 === $st && 'pka_sesion' === $r['code'], wp_json_encode( $r ) );

$identificar();
[ $st, $yo ] = $api( 'GET', 'yo' );
$comprobar( 'con la sesión: estado, día, presencia y los 4 pasos de "Tu día"', 200 === $st && isset( $yo['presencia']['cumple'], $yo['dia']['texto'] ) && 4 === count( $yo['vista']['pasos'] ?? array() ) && '' !== $yo['iniciales'], wp_json_encode( $yo ) );

[ $st, $mesS ] = $api( 'POST', 'yo/mes', array( 'mes' => substr( $ayer, 0, 7 ) ) );
$detAyer       = $mesS['detalle'][ $ayer ] ?? array();
$comprobar( 'mis horas sin ticket: resumen y detalle de ayer (entrada 09:00, salida 19:35)', 200 === $st && isset( $mesS['resumen']['horas'] ) && '09:00' === ( $detAyer['pasos'][0]['hora'] ?? '' ) && '19:35' === ( $detAyer['pasos'][3]['hora'] ?? '' ), wp_json_encode( $detAyer ) );

$dniReal = (string) Trabajadores::buscar( $id )['dni'];
[ $st, $perfil ] = $api( 'GET', 'yo/perfil' );
$comprobar( 'el perfil muestra el DNI oculto', 200 === $st && '•••• ' . substr( $dniReal, -4 ) === $perfil['dni'] && ! str_contains( wp_json_encode( $perfil ), $dniReal ), wp_json_encode( $perfil ) );
[ $st, $dni ] = $api( 'POST', 'yo/dni' );
$comprobar( 'ver el DNI completo queda en el historial', 200 === $st && $dniReal === $dni['dni'] && 1 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'auditoria' ) . " WHERE accion = 'trabajador.ver_dni' AND entidad_id = %d", $id ) ) ); // phpcs:ignore

[ $st, $r ] = $api( 'POST', 'marcas', array( 'accion' => 'entrada' ) );
$comprobar( 'la sesión no sirve para marcar: pide la huella', 401 === $st && 'pka_ticket' === $r['code'] );

[ $st ] = $api( 'POST', 'yo/salir' );
[ $st2, $r ] = $api( 'GET', 'yo' );
$comprobar( 'cerrar sesión', 200 === $st && 401 === $st2 );

// ---- 3e. Export y respaldo.
WP_CLI::line( '3e. Export y respaldo' );
$mesAyer = substr( $ayer, 0, 7 );
$xls     = \Pekokis\Asistencia\WordPress\Exportes::registroMensual( $mesAyer, 'Prueba' );
$comprobar( 'el Excel se genera', str_starts_with( $xls['contenido'], 'PK' ) && 64 === strlen( $xls['hash'] ) );

if ( class_exists( 'ZipArchive' ) ) {
	$tmp = wp_tempnam( 'pka.xlsx' );
	file_put_contents( $tmp, $xls['contenido'] ); // phpcs:ignore
	$zip = new ZipArchive();
	$zip->open( $tmp );
	$textos = (string) $zip->getFromName( 'xl/sharedStrings.xml' );
	for ( $i = 1; $i <= 4; $i++ ) {
		$textos .= (string) $zip->getFromName( 'xl/worksheets/sheet' . $i . '.xml' );
	}
	$zip->close();
	wp_delete_file( $tmp );
	$comprobar( 'trae empleador, RUC, la marca anulada y la integridad', str_contains( $textos, 'FUSION ART SAC' ) && str_contains( $textos, '20523257146' ) && str_contains( $textos, 'Anulada: Hora equivocada' ) && str_contains( $textos, 'Íntegra' ) );
	$comprobar( 'el registro de ayer muestra ingreso 09:00 y salida 19:35', str_contains( $textos, '09:00' ) && str_contains( $textos, '19:35' ) );
}

$correo = null;
add_filter(
	'pre_wp_mail',
	static function ( $nulo, $atts ) use ( &$correo ) {
		$correo = array( 'para' => $atts['to'], 'asunto' => $atts['subject'], 'adjunto' => isset( $atts['attachments'][0] ) && file_exists( $atts['attachments'][0] ) ? filesize( $atts['attachments'][0] ) : 0 );
		return true;
	},
	10,
	2
);
$envio = \Pekokis\Asistencia\WordPress\Respaldo::enviar( $mesAyer, 'Prueba' );
$comprobar( 'el respaldo se envía por correo con el Excel adjunto', true === $envio['correo'] && null === $envio['nube'] && $correo && $correo['adjunto'] > 1000, wp_json_encode( $correo ) );

$llamada = null;
add_filter(
	'pre_http_request',
	static function ( $nulo, $args, $url ) use ( &$llamada ) {
		$llamada = array( 'url' => $url, 'firma' => $args['headers']['X-PKA-Firma'] ?? '', 'cuerpo' => $args['body'] );
		return array( 'headers' => array(), 'body' => 'Accepted', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array() );
	},
	10,
	3
);
$aj = \Pekokis\Asistencia\WordPress\Ajustes::todos();
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'webhook_respaldo' => 'https://hook.example.test/respaldo' ) + $aj );
$envio = \Pekokis\Asistencia\WordPress\Respaldo::enviar( $mesAyer, 'Prueba' );
$comprobar(
	'con webhook, el Excel también se envía a la nube firmado',
	true === $envio['nube'] && 'https://hook.example.test/respaldo' === $llamada['url'] && 64 === strlen( $llamada['firma'] )
		&& str_contains( $llamada['cuerpo'], 'filename="registro-asistencia-' . $mesAyer . '.xlsx"' ) && str_contains( $llamada['cuerpo'], 'name="hash"' ),
	wp_json_encode( array( 'envio' => $envio, 'url' => $llamada['url'] ?? '' ) )
);
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'webhook_respaldo' => '' ) + $aj );
$comprobar( 'y el archivo temporal se borra', ! glob( wp_upload_dir()['basedir'] . '/pka-respaldos/*.xlsx' ) );

// ---- 4. Cese.
WP_CLI::line( '4. Cese' );
$comprobar( 'cese sin motivo se rechaza', is_wp_error( Trabajadores::cesar( $id, gmdate( 'Y-m-d' ), '' ) ) );
$comprobar( 'cese con motivo', true === Trabajadores::cesar( $id, gmdate( 'Y-m-d' ), 'Fin de contrato' ) );
[ $st ] = $identificar();
$comprobar( 'ya no puede identificarse', 401 === $st, (string) $st );

// ---- 5. Integridad.
WP_CLI::line( '5. Integridad' );
$marcas = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'marcas' ) ); // phpcs:ignore
$comprobar( '9 marcas guardadas (6 de hoy, 3 de ayer con una anulada)', 9 === $marcas, (string) $marcas );
$comprobar( 'cadena de marcas íntegra', null === InsercionEncadenada::verificar( 'marcas' ) );
$comprobar( 'cadena de auditoría íntegra', null === InsercionEncadenada::verificar( 'auditoria' ) );
$acciones = $wpdb->get_col( 'SELECT accion FROM ' . Tablas::nombre( 'auditoria' ) . ' ORDER BY id' ); // phpcs:ignore
$comprobar( 'auditoría registra alta, edición, enlace, passkey y cese', array( 'trabajador.crear', 'trabajador.editar', 'activacion.generar', 'aviso.aceptar', 'passkey.registrar' ) === array_slice( $acciones, 0, 5 ) && in_array( 'trabajador.cesar', $acciones, true ), implode( ', ', $acciones ) );

$wpdb->query( $wpdb->prepare( 'UPDATE ' . Tablas::nombre( 'marcas' ) . " SET marcado_utc = DATE_SUB(marcado_utc, INTERVAL 30 MINUTE) WHERE id = %d", 1 ) ); // phpcs:ignore
$comprobar( 'si alguien edita una marca en la base, la cadena lo detecta', 1 === InsercionEncadenada::verificar( 'marcas' ) );

// ---- 6. Historial (visor de auditoría).
WP_CLI::line( '6. Historial' );
$H = \Pekokis\Asistencia\WordPress\Historial::class;
[ $deAna, $totalAna ] = $H::buscar( array( 'trabajador' => $id ), 1, 500 );
$accionesAna          = array_column( $deAna, 'accion' );
$comprobar( 'por trabajador: perfil, celular, marcas, solicitudes y cese', ! array_diff( array( 'trabajador.crear', 'passkey.registrar', 'marca.manual', 'marca.anular', 'correccion.solicitar', 'correccion.aprobar', 'trabajador.cesar' ), $accionesAna ), implode( ', ', array_unique( $accionesAna ) ) );
[ , $totalLuis ] = $H::buscar( array( 'trabajador' => $id2 ) );
$comprobar( 'no mezcla trabajadores', $totalLuis > 0 && $totalLuis < $totalAna, $totalLuis . ' / ' . $totalAna );

$legible = $H::describir( $deAna );
$porAccion = array();
foreach ( $legible as $i => $item ) {
	$porAccion[ $deAna[ $i ]['accion'] ][] = $item;
}
$comprobar( 'acciones en español', 'Marca anulada' === $porAccion['marca.anular'][0]['accion'] && 'Cese' === $porAccion['trabajador.cesar'][0]['accion'] );
$comprobar( 'la solicitud la hizo Ana desde su celular', str_contains( $porAccion['correccion.solicitar'][0]['quien'], '(desde su celular)' ), $porAccion['correccion.solicitar'][0]['quien'] );
$comprobar( 'la marca manual muestra la hora en Lima y el motivo', (bool) array_filter( $porAccion['marca.manual'], static fn( $x ) => in_array( 'Motivo: Fin de jornada', $x['cambios'], true ) && (bool) preg_grep( '/^Hora: \d\d\/\d\d 19:3[05]$/', $x['cambios'] ) ), wp_json_encode( $porAccion['marca.manual'][0]['cambios'] ) );
$comprobar( 'la edición muestra antes → después', in_array( 'Apellidos: Quispe → Quispe Rojas', $porAccion['trabajador.editar'][0]['cambios'], true ), wp_json_encode( $porAccion['trabajador.editar'][0]['cambios'] ) );
$comprobar( 'enlaza la marca con el día del trabajador', str_contains( $porAccion['marca.anular'][0]['url'], 'vista=dia' ) );

[ , $deAjustes ] = $H::buscar( array( 'grupo' => 'ajustes' ) );
$comprobar( 'filtro por tipo (pantallas y redes)', $deAjustes >= 2, (string) $deAjustes );
// Día calendario de Lima (no el día laboral: de madrugada todavía es "ayer").
$manana = ( new DateTimeImmutable( 'now', \Pekokis\Asistencia\WordPress\Ajustes::zona() ) )->modify( '+1 day' )->format( 'Y-m-d' );
[ , $futuro ] = $H::buscar( array( 'desde' => $manana ) );
$comprobar( 'filtro por fecha', 0 === $futuro );
[ $conTexto ] = $H::buscar( array( 'texto' => 'Hora equivocada' ) );
$comprobar( 'búsqueda en motivos', 1 === count( $conTexto ) && 'marca.anular' === $conTexto[0]['accion'] );
[ $pag, $totalPag ] = $H::buscar( array(), 2, 3 );
$comprobar( 'paginación', 3 === count( $pag ) && $totalPag > 6 );

// ---- 7. IP nueva del taller.
WP_CLI::line( '7. IP nueva' );
$comprobar( 'con marcas por QR de una sola persona no se sugiere nada', array() === Presencia::redesCandidatas(), wp_json_encode( Presencia::redesCandidatas() ) );
$_SERVER['REMOTE_ADDR'] = '198.51.100.7'; // La misma red desde la que Ana marcó por QR.
foreach ( array( 'entrada', 'salida' ) as $tipo ) {
	\Pekokis\Asistencia\WordPress\Marcas::registrar(
		array(
			'trabajador_id' => $id2, 'tipo' => \Pekokis\Asistencia\Nucleo\TipoMarca::from( $tipo ), 'motivo_clave' => 'salida' === $tipo ? 'refrigerio' : null, 'nota' => '',
			'marcado' => new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ), 'prueba' => \Pekokis\Asistencia\Nucleo\PruebaPresencia::QR, 'requiere_revision' => false,
			'dispositivo_id' => null, 'credencial_id' => null, 'pantalla_id' => $pantalla, 'origen' => 'trabajador',
		)
	);
}
$candidatas = Presencia::redesCandidatas();
$comprobar( 'con 4 marcas por QR de 2 personas desde la misma red, se sugiere', 1 === count( $candidatas ) && '198.51.100.7' === $candidatas[0]['red'] && 2 === $candidatas[0]['trabajadores'], wp_json_encode( $candidatas ) );
$wpdb->insert( Tablas::nombre( 'redes' ), array( 'red' => '198.51.100.7', 'nombre' => 'IP nueva', 'activa' => 1, 'creada_por' => 1, 'creado_en' => gmdate( 'Y-m-d H:i:s' ) ) );
$comprobar( 'una vez autorizada, deja de sugerirse', array() === Presencia::redesCandidatas() );
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';

// ---- 8. Horarios.
WP_CLI::line( '8. Horarios' );
$H2   = \Pekokis\Asistencia\WordPress\Horarios::class;
$dias = array();
for ( $n = 1; $n <= 7; $n++ ) {
	$dias[ $n ] = 6 === $n ? array( 'laborable' => '1', 'entrada' => '13:00', 'salida' => '09:00' ) : array();
}
$mal = $H2::guardar( array( 'nombre' => 'Sábados', 'tolerancia_min' => 5, 'refrigerio_min' => 0, 'dias' => $dias ), null );
$comprobar( 'horario con salida antes de la entrada se rechaza', is_wp_error( $mal ) && isset( $mal->get_error_data()['errores']['dia_6'] ) );
$dias[6] = array( 'laborable' => '1', 'entrada' => '09:00', 'salida' => '13:00' );
$sab     = $H2::guardar( array( 'nombre' => 'Sábados', 'tolerancia_min' => 5, 'refrigerio_min' => 0, 'dias' => $dias ), null );
$comprobar( 'se crea un horario de sábados', is_int( $sab ) );
$sabado = ( new DateTimeImmutable( 'next saturday', $zonaLima ) )->format( 'Y-m-d' );
$comprobar( 'el sábado es laborable de 9 a 13', $H2::delDia( $sab, $sabado )->laborable && '09:00:00' === $H2::delDia( $sab, $sabado )->entrada );
$dias[6] = array( 'laborable' => '1', 'entrada' => '08:00', 'salida' => '13:00' );
$sinMotivo = $H2::guardar( array( 'nombre' => 'Sábados', 'tolerancia_min' => 10, 'refrigerio_min' => 0, 'dias' => $dias ), $sab );
$comprobar( 'editar exige motivo', is_wp_error( $sinMotivo ) );
$comprobar( 'se edita con motivo', $sab === $H2::guardar( array( 'nombre' => 'Sábados', 'tolerancia_min' => 10, 'refrigerio_min' => 0, 'dias' => $dias ), $sab, 'Entran más temprano' ) );
$comprobar( 'el cambio se aplica al momento', '08:00:00' === $H2::delDia( $sab, $sabado )->entrada );
[ $deHorario ] = \Pekokis\Asistencia\WordPress\Historial::buscar( array( 'grupo' => 'ajustes', 'texto' => 'Entran más temprano' ) );
$cambiosHorario = \Pekokis\Asistencia\WordPress\Historial::describir( $deHorario )[0]['cambios'] ?? array();
$comprobar( 'el historial muestra el cambio legible', in_array( 'Sábado: 09:00–13:00 → 08:00–13:00', $cambiosHorario, true ) && in_array( 'Tolerancia (min): 5 → 10', $cambiosHorario, true ), wp_json_encode( $cambiosHorario ) );
$comprobar( 'no se desactiva un horario en uso', is_wp_error( $H2::cambiarEstado( $horario, false ) ) );
$comprobar( 'sí se desactiva uno sin trabajadores', true === $H2::cambiarEstado( $sab, false ) );
// Limpieza: la tabla de horarios no se vacía al empezar, así que no se deja el de prueba.
$wpdb->delete( Tablas::nombre( 'horario_dias' ), array( 'horario_id' => $sab ) );
$wpdb->delete( Tablas::nombre( 'horarios' ), array( 'id' => $sab ) );

// ---- 9. Feriados y ausencias.
WP_CLI::line( '9. Feriados y ausencias' );
$Cal = \Pekokis\Asistencia\WordPress\Calendario::class;
$Aus = \Pekokis\Asistencia\WordPress\Ausencias::class;
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => gmdate( 'Y-m-d H:i:s', time() - 10 * DAY_IN_SECONDS ) ), array( 'id' => $id2 ) );
$faltasLuis = static fn() => array_values( array_map( static fn( $p ) => $p['dia'], array_filter( \Pekokis\Asistencia\WordPress\Seguimiento::pendientes( null, $hoy ), static fn( $p ) => (int) $p['trabajador']['id'] === $id2 && 'falta' === $p['tipo'] ) ) );
$antes = $faltasLuis();
// Los días que se usan abajo tienen que caer en el mismo mes (a comienzos de mes, la última semana toca dos meses).
$porMes = array_count_values( array_map( static fn( string $d ): string => substr( $d, 0, 7 ), $antes ) );
arsort( $porMes );
$antes = array_values( array_filter( $antes, static fn( string $d ): bool => str_starts_with( $d, (string) array_key_first( $porMes ) ) ) );
$comprobar( 'Luis tiene días laborables sin marcas', count( $antes ) >= 2, wp_json_encode( $antes ) );
[ $diaFeriado, $diaVacaciones ] = array( $antes[0], $antes[1] );

$comprobar( 'se agrega un feriado', true === $Cal::agregar( $diaFeriado, 'Feriado de prueba', 'feriado' ) );
$comprobar( 'no se repite la fecha', is_wp_error( $Cal::agregar( $diaFeriado, 'Otro', 'feriado' ) ) );
$comprobar( 'el feriado deja de contar como falta', ! in_array( $diaFeriado, $faltasLuis(), true ) );
$comprobar( 'el horario de ese día no es laborable y dice por qué', ! \Pekokis\Asistencia\WordPress\Horarios::delDia( $horario, $diaFeriado )->laborable && 'Feriado: Feriado de prueba' === \Pekokis\Asistencia\WordPress\Horarios::delDia( $horario, $diaFeriado )->descanso );

$vac = $Aus::crear( array( 'trabajador_id' => $id2, 'tipo' => 'vacaciones', 'desde' => $diaVacaciones, 'hasta' => $diaVacaciones, 'nota' => 'Papeleta 12' ) );
$comprobar( 'se registran vacaciones', is_int( $vac ) );
$comprobar( 'no se cruzan dos ausencias', is_wp_error( $Aus::crear( array( 'trabajador_id' => $id2, 'tipo' => 'permiso', 'desde' => $diaVacaciones, 'hasta' => $diaVacaciones ) ) ) );
$comprobar( 'las vacaciones dejan de contar como falta', ! in_array( $diaVacaciones, $faltasLuis(), true ) && 'Vacaciones' === $Aus::delDia( $id2, $diaVacaciones ) );
$resLuis = \Pekokis\Asistencia\Nucleo\ResumenDia::calcular( array(), \Pekokis\Asistencia\WordPress\Horarios::delDia( $horario, $diaVacaciones ), $diaVacaciones, $zonaLima, new DateTimeImmutable( $diaVacaciones . ' 23:00', $zonaLima ), $Aus::delDia( $id2, $diaVacaciones ) );
$comprobar( 'el panel lo muestra como ausencia justificada', 'justificado' === $resLuis->situacion && 'Vacaciones' === $resLuis->detalle );

$xlsAus = \Pekokis\Asistencia\WordPress\Exportes::registroMensual( substr( $diaVacaciones, 0, 7 ), 'Prueba' );
if ( class_exists( 'ZipArchive' ) ) {
	$tmp = wp_tempnam( 'pka2.xlsx' );
	file_put_contents( $tmp, $xlsAus['contenido'] ); // phpcs:ignore
	$zip = new ZipArchive();
	$zip->open( $tmp );
	$textos = (string) $zip->getFromName( 'xl/sharedStrings.xml' ) . (string) $zip->getFromName( 'xl/worksheets/sheet3.xml' );
	$zip->close();
	wp_delete_file( $tmp );
	$comprobar( 'el Excel trae la hoja de ausencias y feriados', str_contains( $textos, 'Papeleta 12' ) && str_contains( $textos, 'Feriado de prueba' ) );
}

$comprobar( 'anular sin motivo no se permite', is_wp_error( $Aus::anular( $vac, '' ) ) );
$comprobar( 'al anular las vacaciones vuelve a figurar la falta', true === $Aus::anular( $vac, 'Se canceló' ) && in_array( $diaVacaciones, $faltasLuis(), true ) );
$comprobar( 'al quitar el feriado vuelve a figurar la falta', true === $Cal::quitar( $diaFeriado ) && in_array( $diaFeriado, $faltasLuis(), true ) );
$comprobar( 'carga los 16 feriados nacionales sugeridos de un año', 16 === $Cal::cargarFeriadosPeru( 2030 ) && 0 === $Cal::cargarFeriadosPeru( 2030 ) );
[ $histAus ] = \Pekokis\Asistencia\WordPress\Historial::buscar( array( 'trabajador' => $id2, 'texto' => 'Se canceló' ) );
$comprobar( 'el historial del trabajador incluye sus ausencias', 1 === count( $histAus ) && 'ausencia.anular' === $histAus[0]['accion'] );

// ---- 10. Gerencia y "nadie se aprueba a sí mismo".
WP_CLI::line( '10. Gerencia y permisos' );
$gerente = wp_insert_user( array( 'user_login' => 'gerente_prueba_' . wp_rand(), 'user_pass' => wp_generate_password( 20 ), 'role' => 'pka_gerencia' ) );
$jefe    = wp_insert_user( array( 'user_login' => 'jefe_prueba_' . wp_rand(), 'user_pass' => wp_generate_password( 20 ), 'role' => 'pka_jefe' ) );
$C       = \Pekokis\Asistencia\WordPress\Capacidades::class;
$comprobar( 'gerencia ve todo, el historial y descarga', user_can( $gerente, $C::VER_TODO ) && user_can( $gerente, $C::AUDITORIA ) && user_can( $gerente, $C::EXPORTAR ) );
$comprobar( 'gerencia no aprueba, no corrige ni gestiona personal', ! user_can( $gerente, $C::APROBAR ) && ! user_can( $gerente, $C::MARCA_MANUAL ) && ! user_can( $gerente, $C::GESTIONAR_PERSONAL ) && ! user_can( $gerente, $C::AJUSTES ) );
$datosLuis = Trabajadores::buscar( $id2 );
$mismo     = Trabajadores::guardar( array( 'user_id' => $jefe, 'jefe_user_id' => $jefe ) + $datosLuis, $id2, 'Prueba' );
$comprobar( 'nadie es su propio jefe: al enlazar su usuario, ese jefe se quita y el perfil se guarda', $id2 === $mismo && (int) Trabajadores::buscar( $id2 )['user_id'] === $jefe && 0 === (int) Trabajadores::buscar( $id2 )['jefe_user_id'] );
$comprobar( 'se enlaza el perfil con su usuario de wp-admin', $id2 === Trabajadores::guardar( array( 'user_id' => $jefe, 'jefe_user_id' => 1 ) + $datosLuis, $id2, 'Luis también es jefe' ) );
$otro = Trabajadores::guardar( array( 'dni' => '47474747', 'nombres' => 'Eva', 'apellidos' => 'Ruiz', 'horario_id' => $horario, 'user_id' => $jefe ) );
$comprobar( 'un usuario solo se enlaza con un trabajador', is_wp_error( $otro ) && isset( $otro->get_error_data()['errores']['user_id'] ) );
wp_set_current_user( $jefe );
$comprobar( 'para Luis, su propio perfil es "propio"', Trabajadores::esPropio( $id2 ) && ! Trabajadores::esPropio( $id ) );
wp_set_current_user( 1 );
$comprobar( 'para el administrador no lo es', ! Trabajadores::esPropio( $id2 ) );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $gerente );
wp_delete_user( $jefe );

// ---- 11. Horas y pagos por recibos por honorarios.
WP_CLI::line( '11. Horas y pagos (honorarios y tarifas)' );
$J  = \Pekokis\Asistencia\WordPress\Jornadas::class;
$SU = \Pekokis\Asistencia\WordPress\Sueldos::class;
$A  = \Pekokis\Asistencia\Nucleo\Accion::class;
$diaExtra = $antes[0];
$CM = \Pekokis\Asistencia\WordPress\Correcciones::class;
$CM::marcaManual( $id2, $diaExtra, '09:20', $A::ENTRADA, null, 'Prueba de pagos' );
$CM::marcaManual( $id2, $diaExtra, '13:00', $A::SALIDA_REFRIGERIO, 'refrigerio', 'Prueba de pagos' );
$CM::marcaManual( $id2, $diaExtra, '14:00', $A::REGRESO, null, 'Prueba de pagos' );
$CM::marcaManual( $id2, $diaExtra, '21:30', $A::FIN_JORNADA, 'fin_jornada', 'Prueba de pagos' );
$luis = Trabajadores::buscar( $id2 );
$j    = $J::delDia( $luis, $diaExtra );
$comprobar( 'el día: 11 h 10 trabajadas, 20 min de tardanza y 1 h 40 de extra automática', $j && 670 === $j->minutosTrabajados && 20 === $j->minutosTardanza && 100 === $j->minutosExtra, $j ? wp_json_encode( get_object_vars( $j ) ) : 'null' );

$tarifas = array( 'honorario' => '1.800,00', 'tarifa_extra' => '12', 'tarifa_domingo' => '20', 'tarifa_feriado' => '24', 'vigente_desde' => '2020-01-01', 'nota' => 'Contrato' );
$comprobar( 'un honorario de 0 no se acepta', is_wp_error( $SU::agregar( $id2, array( 'honorario' => '0' ) + $tarifas ) ) );
$comprobar( 'una tarifa vacía no se acepta', is_wp_error( $SU::agregar( $id2, array( 'tarifa_domingo' => '' ) + $tarifas ) ) );
$s1 = $SU::agregar( $id2, $tarifas );
$comprobar( 'se registran el honorario y las 3 tarifas (el sábado usa la extra)', is_int( $s1 ) && 180000 === $SU::vigente( $id2 )->honorarioCentimos && 1200 === $SU::vigente( $id2 )->tarifaExtra && 2400 === $SU::vigente( $id2 )->tarifaFeriado );
$comprobar( 'un cambio tiene que regir después del actual', is_wp_error( $SU::agregar( $id2, $tarifas ) ) );
$manana = ( new DateTimeImmutable( $hoy ) )->modify( '+1 day' )->format( 'Y-m-d' );
$s2     = $SU::agregar( $id2, array( 'honorario' => '2000', 'tarifa_extra' => '15', 'vigente_desde' => $manana, 'nota' => 'Aumento' ) + $tarifas );
$comprobar( 'un aumento cierra el registro anterior el día antes', is_int( $s2 ) && 180000 === $SU::vigente( $id2, $hoy )->honorarioCentimos && 200000 === $SU::vigente( $id2, $manana )->honorarioCentimos );
$comprobar( 'solo se anula el último', is_wp_error( $SU::anular( $s1, 'Prueba' ) ) );
$comprobar( 'al anular el aumento vuelve a regir el anterior', true === $SU::anular( $s2, 'Era de prueba' ) && 180000 === $SU::vigente( $id2, $manana )->honorarioCentimos );

$mesExtra = substr( $diaExtra, 0, 7 );
$pp       = $J::prePlanilla( array( $luis ), $mesExtra )[ $id2 ] ?? null;
$comprobar( 'pago: S/ 1,800 + 1 h 40 × S/ 12 = S/ 1,820', $pp && 100 === $pp->minutos['extra'] && 2000 === $pp->montos['extra'] && 182000 === $pp->montos['total'], $pp ? wp_json_encode( array( $pp->minutos, $pp->montos ) ) : 'null' );
$comprobar( 'las faltas y tardanzas se señalan pero no se descuentan', $pp && $pp->dias['faltas'] >= 1 && 20 === $pp->minutos['tardanza'] && 180000 === $pp->montos['honorario'] );

// Un sábado trabajado va con la tarifa de sábado.
$sabado = ( new DateTimeImmutable( $diaExtra ) )->modify( 'next saturday' )->format( 'Y-m-d' );
if ( $sabado <= $ayer ) {
	$CM::marcaManual( $id2, $sabado, '09:00', $A::ENTRADA, null, 'Sábado de prueba' );
	$CM::marcaManual( $id2, $sabado, '13:00', $A::FIN_JORNADA, 'fin_jornada', 'Sábado de prueba' );
	$js = $J::delDia( Trabajadores::buscar( $id2 ), $sabado );
	$comprobar( 'el sábado: 4 h de sábado', $js && 240 === $js->minutosSabado && 0 === $js->minutosExtra );
}

$xlsPP = \Pekokis\Asistencia\WordPress\PrePlanillas::excel( $mesExtra, 'Prueba' );
if ( class_exists( 'ZipArchive' ) ) {
	$tmp = wp_tempnam( 'pka3.xlsx' );
	file_put_contents( $tmp, $xlsPP['contenido'] ); // phpcs:ignore
	$zip = new ZipArchive();
	$zip->open( $tmp );
	$textos = (string) $zip->getFromName( 'xl/sharedStrings.xml' );
	$zip->close();
	wp_delete_file( $tmp );
	$comprobar( 'la planilla de pagos trae a Luis, el estado y la fórmula', str_contains( $textos, 'Pérez, Luis' ) && ( str_contains( $textos, 'Listo para pagar' ) || str_contains( $textos, 'Resolver incidencia' ) ) && str_contains( $textos, 'honorario + horas extra × tarifa extra' ) && 'pagos-' . $mesExtra . '.xlsx' === $xlsPP['nombre'] );
}

$gerente2 = wp_insert_user( array( 'user_login' => 'gerente2_prueba_' . wp_rand(), 'user_pass' => wp_generate_password( 20 ), 'role' => 'pka_gerencia' ) );
[ $histAdmin ] = \Pekokis\Asistencia\WordPress\Historial::buscar( array( 'trabajador' => $id2 ) );
wp_set_current_user( $gerente2 );
[ $histGerencia ] = \Pekokis\Asistencia\WordPress\Historial::buscar( array( 'trabajador' => $id2 ) );
wp_set_current_user( 1 );
$conSueldo = static fn( array $filas ): int => count( array_filter( $filas, static fn( $f ) => str_starts_with( $f['accion'], 'sueldo.' ) ) );
$comprobar( 'el historial muestra los honorarios a quien ve sueldos y no al rol de solo lectura', 3 === $conSueldo( $histAdmin ) && 0 === $conSueldo( $histGerencia ) && count( $histGerencia ) > 0 );

$jefe2 = wp_insert_user( array( 'user_login' => 'jefe2_prueba_' . wp_rand(), 'user_pass' => wp_generate_password( 20 ), 'role' => 'pka_rrhh' ) );
Trabajadores::guardar( array( 'user_id' => $jefe2, 'jefe_user_id' => 1 ) + Trabajadores::buscar( $id2 ), $id2, 'Luis en RR.HH.' );
wp_set_current_user( $jefe2 );
$propioSU = $SU::agregar( $id2, array( 'vigente_desde' => $manana ) + $tarifas );
wp_set_current_user( 1 );
$comprobar( 'nadie registra su propio honorario', is_wp_error( $propioSU ) && 'pka_propio' === $propioSU->get_error_code() );
$comprobar( 'la base de datos tiene las columnas de tarifas (versión 5 o más)', (int) get_option( 'pka_version_bd' ) >= 5 && null !== $wpdb->get_var( 'SHOW COLUMNS FROM ' . Tablas::nombre( 'sueldos' ) . " LIKE 'tarifa_feriado'" ) ); // phpcs:ignore
wp_delete_user( $gerente2 );
wp_delete_user( $jefe2 );

// ---- 12. Dashboard e informe por trabajador (fase 3).
WP_CLI::line( '12. Dashboard e informes' );
$INF   = \Pekokis\Asistencia\WordPress\Informes::class;
$datos = $INF::mes( $mesExtra, null );
$comprobar( 'el resumen del mes incluye a Luis y suma al equipo', isset( $datos['filas'][ $id2 ] ) && $datos['total']->dias['faltas'] >= $datos['filas'][ $id2 ]->dias['faltas'] && $datos['total']->minutos['trabajados'] >= 600 );
$comprobar( 'cuenta los días con tardanza y la puntualidad', 1 === $datos['filas'][ $id2 ]->dias['con_tardanza'] && 0 === $datos['filas'][ $id2 ]->puntualidad() );
$comprobar( 'compara 6 meses, el pedido primero', 6 === count( $INF::comparacion( $mesExtra, null ) ) && array_key_first( $INF::comparacion( $mesExtra, null ) ) === $mesExtra );
$comprobar( 'un jefe solo ve a su equipo', array( $id2 ) === array_map( static fn( $p ) => (int) $p['id'], $INF::personas( $mesExtra, array( $id2 ) ) ) && array() === $INF::personas( $mesExtra, array() ) );
$diasLuis = $INF::diasDe( $luis, $mesExtra );
$comprobar( 'el calendario pinta cada día según su estado', 'tarde' === $INF::estadoVisual( $diasLuis[ $diaExtra ] ?? null ) && 'falta' === $INF::estadoVisual( $diasLuis[ $antes[1] ] ?? null ) && 'pendiente' === $INF::estadoVisual( null ) );
$comprobar( 'las marcas del mes incluyen las anuladas', count( $INF::marcasDelMes( $id2, $mesExtra )[ $diaExtra ] ?? array() ) >= 4 );
$xlsInf = $INF::excelTrabajador( $luis, $mesExtra, false, 'Prueba' );
if ( class_exists( 'ZipArchive' ) ) {
	$tmp = wp_tempnam( 'pka4.xlsx' );
	file_put_contents( $tmp, $xlsInf['contenido'] ); // phpcs:ignore
	$zip = new ZipArchive();
	$zip->open( $tmp );
	$textos = (string) $zip->getFromName( 'xl/sharedStrings.xml' );
	$zip->close();
	wp_delete_file( $tmp );
	$comprobar( 'el Excel del informe trae resumen, días y marcas, sin montos si no ve sueldos', str_contains( $textos, 'Informe de asistencia' ) && str_contains( $textos, 'Entrada (manual)' ) && str_contains( $textos, 'Tarde' ) && ! str_contains( $textos, 'Costo estimado' ) );
}
$comprobar( 'el nombre del archivo no lleva tildes', str_starts_with( $xlsInf['nombre'], 'informe-perez-luis-' ), $xlsInf['nombre'] );

// ---- 13. Avisos por correo y webhook (fase 4). Nada sale de verdad: se capturan.
WP_CLI::line( '13. Avisos' );
$N  = \Pekokis\Asistencia\WordPress\Notificaciones::class;
$RA = \Pekokis\Asistencia\Nucleo\ReglasAvisos::class;
$correos  = array();
$llamadas = array();
$fallarCorreo = false;
add_filter( 'pre_wp_mail', static function ( $nulo, $atts ) use ( &$correos, &$fallarCorreo ) {
	if ( $fallarCorreo ) {
		return false;
	}
	$correos[] = $atts;
	return true;
}, 10, 2 );
add_filter( 'pre_http_request', static function ( $nulo, $args, $url ) use ( &$llamadas ) {
	if ( str_contains( $url, 'avisos.example.test' ) ) {
		$llamadas[] = array( 'url' => $url, 'args' => $args );
		return array( 'headers' => array(), 'body' => 'ok', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
	}
	return $nulo;
}, 10, 3 );
$wpdb->query( 'TRUNCATE TABLE ' . Tablas::nombre( 'avisos' ) ); // phpcs:ignore
$ajustesAvisos = \Pekokis\Asistencia\WordPress\Ajustes::todos();
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'avisos_activos' => array(), 'webhook_avisos' => '' ) + $ajustesAvisos );
$colaDe = static fn( string $tipo ): array => $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Tablas::nombre( 'avisos' ) . ' WHERE tipo = %s ORDER BY id', $tipo ), ARRAY_A ); // phpcs:ignore

$comprobar( 'con los avisos apagados no se encola nada', 0 === $N::encolar( $RA::SOLICITUD, 'prueba|1', Trabajadores::buscar( $id2 ), 'x' ) && 0 === $N::revisar( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) ) );
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'avisos_activos' => array_keys( $RA::TIPOS ), 'webhook_avisos' => '' ) + $ajustesAvisos );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'correo' => 'luis@example.test', 'telefono' => '+51 987 654 321', 'jefe_user_id' => 1 ), array( 'id' => $id2 ) );

$sol = \Pekokis\Asistencia\WordPress\Correcciones::solicitar( $id2, $ayer, '19:00', \Pekokis\Asistencia\Nucleo\Accion::FIN_JORNADA, 'fin_jornada', 'Me olvidé de marcar' );
$avSol = $colaDe( $RA::SOLICITUD );
$comprobar( 'una solicitud nueva avisa a gerencia (no hay jefes)', is_int( $sol ) && 1 === count( $avSol ) && \Pekokis\Asistencia\WordPress\Respaldo::destinatario() === $avSol[0]['destino'] && str_contains( $avSol[0]['linea'], 'Me olvidé de marcar' ), wp_json_encode( $avSol ) );
\Pekokis\Asistencia\WordPress\Correcciones::rechazar( $sol, 'Ese día no viniste' );
$avRes = $colaDe( $RA::RESUELTA );
$comprobar( 'al rechazarla se avisa al trabajador, con la nota', 1 === count( $avRes ) && 'luis@example.test' === $avRes[0]['destino'] && str_contains( $avRes[0]['linea'], 'rechazada' ) && str_contains( $avRes[0]['linea'], 'Ese día no viniste' ) );

$marcaRev = (int) $wpdb->get_var( 'SELECT id FROM ' . Tablas::nombre( 'marcas' ) . ' WHERE requiere_revision = 1 ORDER BY id LIMIT 1' ); // phpcs:ignore
$N::revision( $marcaRev );
$N::revision( $marcaRev );
$comprobar( 'una marca por revisar avisa una sola vez', $marcaRev > 0 && 1 === count( $colaDe( $RA::REVISION ) ) );

// El próximo lunes a las 9:20: nadie marcó, todos "no llegaron".
// Un lunes sin nada el domingo anterior (si hoy es domingo, la jornada de hoy seguiría abierta el lunes).
$lunes   = ( new DateTimeImmutable( 'next monday 09:20', $zonaLima ) )->modify( '+7 days' )->setTimezone( new DateTimeZone( 'UTC' ) );
$nuevos  = $N::revisar( $lunes );
$ausentes = $colaDe( $RA::AUSENTE );
$comprobar( 'a las 9:20 se encola un aviso por cada ausente', $nuevos >= 1 && count( $ausentes ) === count( Trabajadores::listar() ) && str_contains( implode( ' ', array_column( $ausentes, 'linea' ) ), 'Luis Pérez entra a las 09:00' ), $nuevos . ' / ' . count( $ausentes ) );
$comprobar( 'si el cron vuelve a pasar no se repiten', 0 === $N::revisar( $lunes ) );

// Otro ausente del mismo jefe: tienen que salir juntos en un solo correo.
$N::encolar( $RA::AUSENTE, 'ausente|prueba-otro', Trabajadores::buscar( $id2 ), 'Otra Persona entra a las 09:00 y todavía no marca.' );
$correos = array();
$envio   = $N::despachar();
$ausMail = array_values( array_filter( $correos, static fn( $c ) => str_contains( $c['subject'], 'llegaron' ) || str_contains( $c['subject'], 'llegó' ) ) );
$comprobar( 'se envían agrupados: un solo correo "No llegaron a su hora" con la lista', 0 === $envio['fallidos'] && 1 === count( $ausMail ) && str_contains( $ausMail[0]['subject'], 'No llegaron a su hora' ) && str_contains( $ausMail[0]['message'], '- Luis Pérez entra' ) && str_contains( $ausMail[0]['message'], '- Otra Persona' ), wp_json_encode( array_column( $correos, 'subject' ) ) );
$comprobar( 'después quedan como enviados', 0 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'avisos' ) . " WHERE estado = 'pendiente'" ) ); // phpcs:ignore

// Webhook para WhatsApp: JSON firmado con el teléfono del trabajador.
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'webhook_avisos' => 'https://avisos.example.test/hook' ) + \Pekokis\Asistencia\WordPress\Ajustes::todos() );
$N::encolar( $RA::SIN_SALIDA, 'sin_salida|prueba|' . $id2, Trabajadores::buscar( $id2 ), 'Hola, Luis: no has marcado tu salida de hoy.' );
$correos  = array();
$llamadas = array();
$N::despachar();
$cuerpo = $llamadas[0]['args']['body'] ?? '';
$json   = json_decode( $cuerpo, true );
$comprobar( 'el aviso al trabajador sale por correo y por el webhook con su teléfono', 1 === count( $correos ) && 1 === count( $llamadas ) && '+51987654321' === ( $json['para']['telefono'] ?? '' ) && 'sin_salida' === ( $json['evento'] ?? '' ), $cuerpo );
$comprobar( 'el webhook va firmado con HMAC', hash_hmac( 'sha256', $cuerpo, \Pekokis\Asistencia\WordPress\Secretos::clave() ) === ( $llamadas[0]['args']['headers']['X-PKA-Firma'] ?? '' ) );

// Si el correo falla, se reintenta y a la tercera queda como fallido.
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'webhook_avisos' => '' ) + \Pekokis\Asistencia\WordPress\Ajustes::todos() );
$N::encolar( $RA::PANTALLA, 'pantalla|prueba', null, 'La pantalla de prueba no se conecta.' );
$fallarCorreo = true;
$N::despachar();
$N::despachar();
$intentos = $wpdb->get_row( 'SELECT estado, intentos FROM ' . Tablas::nombre( 'avisos' ) . " WHERE clave = 'pantalla|prueba'", ARRAY_A ); // phpcs:ignore
$N::despachar();
$final = $wpdb->get_row( 'SELECT estado, intentos, error FROM ' . Tablas::nombre( 'avisos' ) . " WHERE clave = 'pantalla|prueba'", ARRAY_A ); // phpcs:ignore
$fallarCorreo = false;
$comprobar( 'un correo que falla se reintenta y a la tercera queda como fallido', 'pendiente' === $intentos['estado'] && 2 === (int) $intentos['intentos'] && 'fallido' === $final['estado'] && str_contains( $final['error'], 'SMTP' ), wp_json_encode( array( $intentos, $final ) ) );
$comprobar( 'el cron de avisos está programado cada 5 minutos', false !== wp_next_scheduled( $N::EVENTO ) && 'pka_cinco_minutos' === wp_get_schedule( $N::EVENTO ) );
$comprobar( 'la base de datos está al día', \Pekokis\Asistencia\WordPress\Instalador::VERSION_BD === get_option( 'pka_version_bd' ) );
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, $ajustesAvisos );

// ---- 14. Recibos por honorarios y calculadora de pagos.
WP_CLI::line( '14. Recibos y pagos' );
$RC = \Pekokis\Asistencia\WordPress\Recibos::class;
$PG = \Pekokis\Asistencia\WordPress\Pagos::class;
$VR = \Pekokis\Asistencia\Nucleo\ValidacionRecibo::class;
$wpdb->query( 'TRUNCATE TABLE ' . Tablas::nombre( 'recibos' ) ); // phpcs:ignore
$wpdb->query( 'TRUNCATE TABLE ' . Tablas::nombre( 'pagos' ) ); // phpcs:ignore
$pdf = static function ( string $contenido ): array {
	$ruta = wp_tempnam( 'recibo.pdf' );
	file_put_contents( $ruta, $contenido ); // phpcs:ignore
	return array( 'name' => 'recibo.pdf', 'type' => 'application/pdf', 'tmp_name' => $ruta, 'error' => 0, 'size' => strlen( $contenido ) );
};
$apiArchivo = static function ( string $ruta, array $campos, ?array $archivo ): array {
	$peticion = new WP_REST_Request( 'POST', '/asistencia/v1/' . $ruta );
	foreach ( $campos as $k => $v ) {
		$peticion->set_param( $k, $v );
	}
	if ( $archivo ) {
		$peticion->set_file_params( array( 'archivo' => $archivo ) );
	}
	$respuesta = rest_do_request( $peticion );
	return array( $respuesta->get_status(), json_decode( wp_json_encode( rest_get_server()->response_to_data( $respuesta, false ) ), true ) );
};

$ticketLuis = \Pekokis\Asistencia\WordPress\Temporales::guardar( 'ticket', array( 'trabajador_id' => $id2 ), 120 );
[ $st, $mios ] = $api( 'POST', 'yo/recibos', array( 'ticket' => $ticketLuis ) );
$mesR = $mios['meses'][0]['mes'] ?? '';
$comprobar( 'mi recibo: con la huella da un permiso de 15 min y la lista de meses', 200 === $st && 32 <= strlen( (string) ( $mios['token'] ?? '' ) ) && 900 === $mios['segundos'] && 'falta' === ( $mios['meses'][0]['estado'] ?? '' ) && true === $mios['meses'][0]['puede_enviar'], wp_json_encode( $mios ) );
$tok  = $mios['token'];
$base = array( 'token' => $tok, 'mes' => $mesR, 'numero' => 'e001-482', 'monto' => '1820.00' );

[ $st, $r ] = $apiArchivo( 'yo/recibos/enviar', $base, $pdf( '' ) );
$comprobar( 'un PDF vacío se rechaza', 400 === $st && isset( $r['data']['errores']['archivo'] ), wp_json_encode( $r ) );
[ $st, $r ] = $apiArchivo( 'yo/recibos/enviar', $base, $pdf( "\x89PNG imagen" ) );
$comprobar( 'un archivo que no es PDF se rechaza', 400 === $st && str_contains( (string) ( $r['data']['errores']['archivo'] ?? '' ), 'no es un PDF' ) );
[ $st, $r ] = $apiArchivo( 'yo/recibos/enviar', array( 'numero' => '482' ) + $base, $pdf( "%PDF-1.4\nrecibo de prueba" ) );
$comprobar( 'el número tiene que ser serie-número', 400 === $st && isset( $r['data']['errores']['numero'] ) );
[ $st, $r ] = $apiArchivo( 'yo/recibos/enviar', array( 'token' => 'falso' ) + $base, $pdf( "%PDF-1.4\nrecibo de prueba" ) );
$comprobar( 'sin el permiso de la huella no se envía', 401 === $st );

[ $st, $r ] = $apiArchivo( 'yo/recibos/enviar', $base, $pdf( "%PDF-1.4\nrecibo de prueba" ) );
$m0 = $r['meses'][0] ?? array();
$comprobar( 'se envía el recibo y queda "esperando revisión"', 200 === $st && 'enviado' === ( $m0['estado'] ?? '' ) && 'E001-482' === $m0['numero'] && true === $m0['puede_anular'] && false === $m0['puede_enviar'], wp_json_encode( $r ) );
$recibo = $RC::actual( $id2, $mesR );
$comprobar( 'el PDF queda en una carpeta privada (con .htaccess que niega el acceso)', $recibo && is_file( $RC::ruta( $recibo ) ) && str_contains( (string) file_get_contents( $RC::carpeta() . '/.htaccess' ), 'Require all denied' ) && 64 === strlen( $recibo['archivo_sha256'] ) );
[ $st ] = $apiArchivo( 'yo/recibos/enviar', $base, $pdf( "%PDF-1.4\notro" ) );
$comprobar( 'no se envían dos recibos del mismo mes', 409 === $st );

[ $st, $r ] = $api( 'POST', 'yo/recibos/anular', array( 'token' => $tok, 'id' => (int) $recibo['id'] ) );
$comprobar( 'se puede anular el envío mientras no se revise', 200 === $st && 'anulado' === ( $r['meses'][0]['estado'] ?? '' ) && true === $r['meses'][0]['puede_enviar'] && null === $RC::actual( $id2, $mesR ) );

[ $st, $r ] = $apiArchivo( 'yo/recibos/enviar', array( 'monto' => '1800' ) + $base, $pdf( "%PDF-1.4\nrecibo corregido" ) );
$recibo = $RC::actual( $id2, $mesR );
$comprobar( 'observar exige un comentario', is_wp_error( $RC::observar( (int) $recibo['id'], '' ) ) );
$comprobar( 'gerencia lo observa y el trabajador ve el comentario', true === $RC::observar( (int) $recibo['id'], 'El monto no coincide con el cálculo' ) && 'observado' === $RC::paraApp( Trabajadores::buscar( $id2 ) )[0]['estado'] && 'El monto no coincide con el cálculo' === $RC::paraApp( Trabajadores::buscar( $id2 ) )[0]['comentario'] );
$comprobar( '"Recordar" sale aunque los avisos estén apagados', 1 <= \Pekokis\Asistencia\WordPress\Notificaciones::recordarRecibo( $id2, $mesR ) );

[ $st, $r ] = $apiArchivo( 'yo/recibos/enviar', $base, $pdf( "%PDF-1.4\nrecibo bien" ) );
$recibo = $RC::actual( $id2, $mesR );
$comprobar( 'tras la observación se corrige enviando otro', 200 === $st && 'enviado' === $recibo['estado'] && 3 === count( $RC::historial( $id2 ) ) );
$comprobar( 'gerencia lo da por recibido y ya no se puede anular', true === $RC::recibir( (int) $recibo['id'] ) && is_wp_error( $RC::anular( (int) $recibo['id'], $id2 ) ) );

$luisAhora = Trabajadores::buscar( $id2 );
$fLuis     = $J::prePlanilla( array( $luisAhora ), $mesR )[ $id2 ] ?? null;
$total     = $fLuis ? $fLuis->montos['total'] : 0;
$comprobar( 'se compara el recibo con el cálculo del mes', ( $fLuis || $J::ayer() < $mesR . '-01' ) && ( $VR::comparar( 182000, $total )['coincide'] === ( abs( 182000 - $total ) <= 5 ) ) && $RC::delMes( $mesR )[ $id2 ]['enviados'] === 2 );

$comprobar( 'marcar pagado guarda el total del momento', true === $PG::marcar( $id2, $mesR, $total ) && $total === (int) $PG::delTrabajador( $id2, $mesR )['total_centimos'] );
$comprobar( 'no se marca dos veces', is_wp_error( $PG::marcar( $id2, $mesR, $total ) ) );
$comprobar( 'en la app sale como pagado', true === $RC::paraApp( Trabajadores::buscar( $id2 ) )[0]['pagado'] );
$comprobar( 'desmarcar no borra: anula', true === $PG::desmarcar( $id2, $mesR, 'Prueba' ) && null === $PG::delTrabajador( $id2, $mesR ) && 2 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'pagos' ) ) + 1 );
$xlsListos = \Pekokis\Asistencia\WordPress\PrePlanillas::excel( $mesR, 'Prueba', true );
$comprobar( 'la planilla "de las listas" tiene su propio nombre', 'pagos-' . $mesR . '-listos.xlsx' === $xlsListos['nombre'] );

$gerente3 = wp_insert_user( array( 'user_login' => 'gerente3_prueba_' . wp_rand(), 'user_pass' => wp_generate_password( 20 ), 'role' => 'pka_gerencia' ) );
wp_set_current_user( $gerente3 );
[ $histG ] = \Pekokis\Asistencia\WordPress\Historial::buscar( array( 'trabajador' => $id2 ) );
wp_set_current_user( 1 );
[ $histA ] = \Pekokis\Asistencia\WordPress\Historial::buscar( array( 'trabajador' => $id2 ) );
$conMontos = static fn( array $filas ): int => count( array_filter( $filas, static fn( $f ) => str_starts_with( $f['accion'], 'recibo.' ) || str_starts_with( $f['accion'], 'pago.' ) ) );
$comprobar( 'los recibos y pagos quedan en el historial, ocultos para el rol de solo lectura', $conMontos( $histA ) >= 8 && 0 === $conMontos( $histG ) );
$envio = array_values( array_filter( $histA, static fn( $f ) => 'recibo.enviar' === $f['accion'] ) );
$comprobar( 'el envío del recibo figura como hecho por el trabajador', $envio && $id2 === (int) $envio[0]['actor_trabajador_id'] && null === $envio[0]['actor_user_id'], wp_json_encode( $envio[0] ?? array() ) );
wp_delete_user( $gerente3 );

// ---- 3d-quater. Jornada que pasa la medianoche (maquetas T2F, T2G, T3E, T3F).
WP_CLI::line( '3d-quater. Jornada que pasa la medianoche' );
$J0     = \Pekokis\Asistencia\WordPress\Jornadas::class;
$ayerN  = $J0::ayer();
$hoyN   = \Pekokis\Asistencia\WordPress\Ajustes::diaLaboral()->de( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) );
$entrar = static function ( int $tid, string $dia, string $hora ): void {
	\Pekokis\Asistencia\WordPress\Marcas::registrar( array( 'trabajador_id' => $tid, 'tipo' => \Pekokis\Asistencia\Nucleo\TipoMarca::ENTRADA, 'motivo_clave' => null, 'nota' => '', 'marcado' => new DateTimeImmutable( $dia . ' ' . $hora, new DateTimeZone( 'America/Lima' ) ), 'prueba' => \Pekokis\Asistencia\Nucleo\PruebaPresencia::WIFI, 'requiere_revision' => false, 'dispositivo_id' => null, 'credencial_id' => null, 'pantalla_id' => null, 'origen' => 'trabajador' ) );
};
$noche = Trabajadores::guardar( array( 'dni' => '70000001', 'nombres' => 'Nora', 'apellidos' => 'Noche', 'horario_id' => $horario ) );
$entrar( $noche, $ayerN, '05:00' ); // Entró ayer de madrugada y sigue sin salida.
$comprobar( 'la jornada de ayer sin salida sigue abierta: es el día de trabajo', $ayerN === $J0::diaActual( $noche ) );
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
$tkNoche     = \Pekokis\Asistencia\WordPress\Temporales::guardar( 'ticket', array( 'trabajador_id' => $noche, 'credencial_id' => 0, 'dispositivo_id' => null ), 120 );
[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $tkNoche, 'accion' => 'fin_jornada' ) );
$filaNoche   = $wpdb->get_row( $wpdb->prepare( 'SELECT dia_laboral, requiere_revision FROM ' . Tablas::nombre( 'marcas' ) . ' WHERE id = %d', (int) ( $r['marca_id'] ?? 0 ) ), ARRAY_A ); // phpcs:ignore
$comprobar( 'la salida va a la jornada de ayer, aunque sea otro día', 200 === $st && $ayerN === ( $filaNoche['dia_laboral'] ?? '' ) && $ayerN === $r['jornada']['dia'], wp_json_encode( array( $st, $filaNoche, $r['jornada'] ?? null ) ) );
$comprobar( 'más de 16 h: se acepta, queda por revisar y lo dice', '' !== $r['larga'] && 1 === (int) $filaNoche['requiere_revision'], (string) $r['larga'] );
$comprobar( 'cerrada la de ayer, lo siguiente ya es hoy', $hoyN === $J0::diaActual( $noche ) );

$olvido = Trabajadores::guardar( array( 'dni' => '70000002', 'nombres' => 'Omar', 'apellidos' => 'Olvido', 'horario_id' => $horario ) );
$entrar( $olvido, $ayerN, '09:00' );
// "¿Olvidaste marcar algo?": hoy y ayer son los del calendario aunque la jornada de ayer siga abierta.
$diasOlv  = ( new ReflectionMethod( \Pekokis\Asistencia\WordPress\Api::class, 'estadoDe' ) )->invoke( null, $olvido )['olvido_dias'];
$relojHoy = wp_date( 'Y-m-d', null, \Pekokis\Asistencia\WordPress\Ajustes::zona() );
$elegidos = array_values( array_filter( $diasOlv, static fn( array $d ): bool => $d['elegido'] ) );
$comprobar( 'olvidé marcar: "Hoy" es la fecha del reloj y "Ayer" la anterior, con el día a la vista', $relojHoy === $diasOlv[0]['fecha'] && str_starts_with( $diasOlv[0]['texto'], 'Hoy, ' ) && gmdate( 'Y-m-d', strtotime( $relojHoy . ' -1 day' ) ) === $diasOlv[1]['fecha'] && str_starts_with( $diasOlv[1]['texto'], 'Ayer, ' ), wp_json_encode( $diasOlv ) );
$comprobar( 'con la jornada de ayer abierta, viene elegido ese día', 1 === count( $elegidos ) && $J0::diaActual( $olvido ) === $elegidos[0]['fecha'], wp_json_encode( $diasOlv ) );
$tkOlv      = \Pekokis\Asistencia\WordPress\Temporales::guardar( 'ticket', array( 'trabajador_id' => $olvido, 'credencial_id' => 0, 'dispositivo_id' => null ), 120 );
[ $st, $r ] = $api( 'POST', 'identificar/opciones' ); // Solo para no dejar el ticket sin uso: el estado sale de "yo".
\Pekokis\Asistencia\WordPress\Correcciones::solicitar( $olvido, $ayerN, '19:30', \Pekokis\Asistencia\Nucleo\Accion::FIN_JORNADA, null, 'Salí ayer y olvidé marcar' );
$comprobar( '"Salí ayer y olvidé marcar" deja empezar el día de hoy', $hoyN === $J0::diaActual( $olvido ) );
[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $tkOlv, 'accion' => 'entrada' ) );
$filaOlv    = $wpdb->get_row( $wpdb->prepare( 'SELECT dia_laboral FROM ' . Tablas::nombre( 'marcas' ) . ' WHERE id = %d', (int) ( $r['marca_id'] ?? 0 ) ), ARRAY_A ); // phpcs:ignore
$comprobar( 'y su entrada de hoy cuenta para hoy', 200 === $st && $hoyN === ( $filaOlv['dia_laboral'] ?? '' ), wp_json_encode( array( $st, $filaOlv ) ) );
// Recordatorio de campaña (T9A): a quien no marcó hoy, en día laborable, pasada la hora.
$ajCamp = get_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array() );
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'campana_activa' => true, 'campana_desde' => $ayerN, 'campana_hasta' => $hoyN, 'campana_hora' => '00:00', 'campana_texto' => '' ) + $ajCamp );
$estadoDe  = new ReflectionMethod( \Pekokis\Asistencia\WordPress\Api::class, 'estadoDe' );
$laborable = \Pekokis\Asistencia\WordPress\Horarios::delDia( $horario, $hoyN )->laborable && '' === \Pekokis\Asistencia\WordPress\Calendario::descripcion( $hoyN );
$recNoche  = $estadoDe->invoke( null, $noche )['recordatorio'];
$comprobar( 'en campaña, sin marcar hoy: "Aún no marcas tu entrada" (si hoy es laborable)', $laborable ? str_starts_with( $recNoche, 'Aún no marcas' ) : '' === $recNoche, $recNoche );
$comprobar( 'quien ya marcó no lo ve', '' === $estadoDe->invoke( null, $olvido )['recordatorio'] );
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, $ajCamp );

Trabajadores::cesar( $noche, gmdate( 'Y-m-d' ), 'Prueba' );
Trabajadores::cesar( $olvido, gmdate( 'Y-m-d' ), 'Prueba' );

// ---- 15. Registro propio, PIN, cambio y liberar celular (maquetas T0, T1, T7C, G13).
WP_CLI::line( '15. Registro propio, PIN y celulares' );
$CL       = \Pekokis\Asistencia\WordPress\Celulares::class;
$avisoV   = \Pekokis\Asistencia\WordPress\Aviso::version();
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_pka\\_lim\\_%' OR option_name LIKE '\\_transient\\_timeout\\_pka\\_lim\\_%'" ); // phpcs:ignore
$entrarCon = static function ( AutenticadorSimulado $cel ) use ( $api ): array {
	[ , $op ] = $api( 'POST', 'identificar/opciones' );

	return $api( 'POST', 'identificar', array( 'reto' => $op['reto'], 'credencial' => $cel->firmar( $op['publicKey']['challenge'] ) ) );
};
$datosRita = array( 'nombres' => 'Rita', 'apellidos' => 'Nueva', 'telefono' => '987 111 222', 'dni' => '71234567', 'cumple_dia' => 7, 'cumple_mes' => 3, 'acepta_aviso' => $avisoV );

$_COOKIE                = array(); // Celular nuevo, sin nada.
$_SERVER['REMOTE_ADDR'] = '198.51.100.9';
[ $st, $r ] = $api( 'POST', 'registro/nuevo', $datosRita );
$comprobar( 'registrarse fuera del taller no se puede', 403 === $st && 'pka_sin_presencia' === $r['code'], wp_json_encode( $r ) );
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
[ $st, $r ] = $api( 'POST', 'registro/nuevo', array( 'dni' => '123', 'nombres' => 'Rita', 'apellidos' => 'Nueva', 'acepta_aviso' => $avisoV ) );
$comprobar( 'datos con error: se dicen por campo', 422 === $st && isset( $r['data']['errores']['dni'], $r['data']['errores']['cumpleanos'], $r['data']['errores']['telefono'] ), wp_json_encode( $r['data'] ?? $r ) );
[ $st, $r ] = $api( 'POST', 'registro/nuevo', array( 'dni' => '40404040' ) + $datosRita );
$comprobar( 'un DNI que ya existe manda a "Cambié de celular"', 422 === $st && str_contains( (string) ( $r['data']['errores']['dni'] ?? '' ), 'Cambié de celular' ) );

[ $st, $op ] = $api( 'POST', 'registro/nuevo', $datosRita );
$rita        = (int) $wpdb->get_var( "SELECT id FROM " . Tablas::nombre( 'trabajadores' ) . " WHERE dni = '71234567'" ); // phpcs:ignore
$comprobar( 'persona nueva: queda pendiente, con su cumpleaños y el aviso aceptado', 200 === $st && '' !== $op['flujo'] && 'pendiente' === Trabajadores::buscar( $rita )['estado'] && '03-07' === Trabajadores::buscar( $rita )['cumpleanos'] && $avisoV === (int) Trabajadores::buscar( $rita )['aviso_version'], wp_json_encode( array( $st, $op['code'] ?? '' ) ) );
$celRita    = new AutenticadorSimulado( Passkeys::rpId(), Passkeys::origen() );
[ $st, $r ] = $api( 'POST', 'registro/completar', array( 'flujo' => $op['flujo'], 'reto' => $op['reto'], 'credencial' => $celRita->crear( $op['publicKey']['challenge'] ) ) );
$solRita    = $CL::pendienteDe( $rita );
$comprobar( 'crea su llave y la solicitud queda para gerencia', 200 === $st && 'registro' === $r['tipo'] && $solRita && 'registro' === $solRita['tipo'], wp_json_encode( $r ) );
[ $st, $r ] = $entrarCon( $celRita );
$comprobar( 'hasta que gerencia apruebe, no entra', 403 === $st && 'pka_registro_pendiente' === $r['code'], wp_json_encode( $r ) );
$comprobar( 'gerencia aprueba y queda activa', true === $CL::aprobar( (int) $solRita['id'] ) && 'activo' === Trabajadores::buscar( $rita )['estado'] );
[ $st ] = $entrarCon( $celRita );
$comprobar( 'ya entra con su huella', 200 === $st );

// PIN (solo para entrar, en su celular).
[ $st, $r ] = $api( 'POST', 'yo/pin', array( 'pin' => '123456' ) );
$comprobar( 'un PIN en escalera no sirve', 422 === $st, wp_json_encode( $r ) );
[ $st, $r ] = $api( 'POST', 'yo/pin', array( 'pin' => '482915' ) );
$comprobar( 'crea su PIN (guardado con hash)', 200 === $st && password_verify( '482915', (string) Trabajadores::buscar( $rita )['pin_hash'] ) );
$api( 'POST', 'yo/salir' );
[ , $pe ]   = $api( 'GET', 'pin/estado' );
$comprobar( 'en su celular se ofrece entrar con PIN', true === $pe['pin'] && true === $pe['registrado'] && 'Rita' === $pe['nombre'], wp_json_encode( $pe ) );
$_SERVER['REMOTE_ADDR'] = '198.51.100.20'; // El PIN sirve desde cualquier lugar.
[ $st, $r ] = $api( 'POST', 'pin/entrar', array( 'pin' => '482916' ) );
$comprobar( 'PIN equivocado: dice cuántos intentos quedan', 401 === $st && 4 === ( $r['data']['intentos'] ?? -1 ), wp_json_encode( $r ) );
[ $st ]  = $api( 'POST', 'pin/entrar', array( 'pin' => '482915' ) );
[ $st2 ] = $api( 'GET', 'yo' );
$comprobar( 'con el PIN correcto entra (desde fuera del taller)', 200 === $st && 200 === $st2 );
[ $st, $r ] = $api( 'POST', 'marcas', array( 'accion' => 'entrada' ) );
$comprobar( 'el PIN no sirve para marcar', 401 === $st && 'pka_ticket' === $r['code'] );
$cookiesRita = $_COOKIE;
$_COOKIE     = array();
[ , $pe ]   = $api( 'GET', 'pin/estado' );
[ $st ]     = $api( 'POST', 'pin/entrar', array( 'pin' => '482915' ) );
$comprobar( 'en otro celular el PIN no sirve', false === $pe['pin'] && 403 === $st );

// Cambio de celular, desde el celular nuevo y en el taller.
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
[ $st, $r ] = $api( 'POST', 'registro/buscar', array( 'texto' => 'Rit' ) );
$comprobar( 'buscar mi perfil: solo nombres', 200 === $st && in_array( 'Rita Nueva', array_column( $r['perfiles'], 'nombre' ), true ) && ! str_contains( wp_json_encode( $r ), '71234567' ), wp_json_encode( $r ) );
[ $st, $r ] = $api( 'POST', 'registro/confirmar', array( 'trabajador_id' => $rita, 'dni' => '71234567', 'cumple_dia' => 8, 'cumple_mes' => 3 ) );
$comprobar( 'DNI o cumpleaños equivocado: quedan 4 intentos', 401 === $st && 4 === ( $r['data']['intentos'] ?? -1 ), wp_json_encode( $r ) );
[ $st, $r ] = $api( 'POST', 'registro/confirmar', array( 'trabajador_id' => $id2, 'dni' => '40404040', 'cumple_dia' => 1, 'cumple_mes' => 1 ) );
$comprobar( 'sin cumpleaños en el perfil no se puede confirmar', 409 === $st && 'pka_sin_cumple' === $r['code'] );
[ $st, $op ] = $api( 'POST', 'registro/confirmar', array( 'trabajador_id' => $rita, 'dni' => '71.234.567', 'cumple_dia' => 7, 'cumple_mes' => 3 ) );
$celRita2    = new AutenticadorSimulado( Passkeys::rpId(), Passkeys::origen() );
[ $st, $r ]  = $api( 'POST', 'registro/completar', array( 'flujo' => $op['flujo'], 'reto' => $op['reto'], 'credencial' => $celRita2->crear( $op['publicKey']['challenge'] ) ) );
$solCambio   = $CL::pendienteDe( $rita );
$comprobar( 'confirma y registra el celular nuevo: cambio pedido', 200 === $st && 'cambio' === $r['tipo'] && 'cambio' === ( $solCambio['tipo'] ?? '' ) );
[ $st, $r ] = $entrarCon( $celRita2 );
[ $stV ]    = $entrarCon( $celRita );
$comprobar( 'mientras gerencia decide: el nuevo espera y el anterior sigue', 403 === $st && 'pka_cambio_pendiente' === $r['code'] && 200 === $stV, wp_json_encode( $r ) );
$CL::aprobar( (int) $solCambio['id'] );
[ $stV ] = $entrarCon( $celRita );
[ $st ]  = $entrarCon( $celRita2 );
$comprobar( 'al aprobar: el nuevo entra y el anterior queda de baja', 200 === $st && 401 === $stV );
$comprobar( 'sus datos y su PIN se conservan', '' !== (string) Trabajadores::buscar( $rita )['pin_hash'] && 'activo' === Trabajadores::buscar( $rita )['estado'] );

// Liberar este celular (T0D) y aprobación de gerencia.
[ $st, $r ] = $api( 'POST', 'celular/liberar' );
$solLib     = $CL::pendienteDe( $rita );
$comprobar( 'pide liberar este celular', 200 === $st && 'liberar' === ( $solLib['tipo'] ?? '' ), wp_json_encode( $r ) );
$CL::aprobar( (int) $solLib['id'] );
[ $st ] = $entrarCon( $celRita2 );
$comprobar( 'liberado: ese celular ya no entra', 401 === $st );

// Registro rechazado: se puede rehacer.
$_COOKIE     = array();
$datosRo     = array( 'nombres' => 'Rocío', 'apellidos' => 'Rechazo', 'dni' => '72345678', 'telefono' => '987222333' ) + $datosRita;
[ , $op ]    = $api( 'POST', 'registro/nuevo', $datosRo );
$celRo       = new AutenticadorSimulado( Passkeys::rpId(), Passkeys::origen() );
$api( 'POST', 'registro/completar', array( 'flujo' => $op['flujo'], 'reto' => $op['reto'], 'credencial' => $celRo->crear( $op['publicKey']['challenge'] ) ) );
$rocio       = (int) $wpdb->get_var( "SELECT id FROM " . Tablas::nombre( 'trabajadores' ) . " WHERE dni = '72345678'" ); // phpcs:ignore
$sinMotivo   = $CL::rechazar( (int) $CL::pendienteDe( $rocio )['id'], '' );
$CL::rechazar( (int) $CL::pendienteDe( $rocio )['id'], 'No trabaja aquí' );
[ $st ]      = $entrarCon( $celRo );
$estadoRo   = Trabajadores::buscar( $rocio )['estado'];
$_COOKIE     = array();
[ $st2 ]     = $api( 'POST', 'registro/nuevo', $datosRo );
$comprobar( 'rechazar pide motivo; rechazado no entra y puede volver a registrarse', is_wp_error( $sinMotivo ) && 'rechazado' === $estadoRo && 401 === $st && 200 === $st2 && 'pendiente' === Trabajadores::buscar( $rocio )['estado'] );
$hist = \Pekokis\Asistencia\WordPress\Historial::buscar( array( 'trabajador' => $rita ) )[0];
$comprobar( 'todo queda en el historial', 6 <= count( array_filter( $hist, static fn( $f ) => str_starts_with( $f['accion'], 'celular.' ) || str_starts_with( $f['accion'], 'trabajador.pin' ) || 'trabajador.registrarse' === $f['accion'] ) ) );
Trabajadores::cesar( $rita, gmdate( 'Y-m-d' ), 'Prueba' );

// ---- 16. Panel de gerencia (maquetas G1, G3, G6B, G17).
WP_CLI::line( '16. Panel de gerencia' );
wp_set_current_user( 1 );
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
$CO = \Pekokis\Asistencia\WordPress\Correcciones::class;

// G6B: aprobar con otra hora.
$g6  = Trabajadores::guardar( array( 'dni' => '70000016', 'nombres' => 'Gema', 'apellidos' => 'Seis', 'horario_id' => $horario, 'correo' => 'gema@example.test' ) );
$entrar( $g6, $ayerN, '09:00' );
$sol = $CO::solicitar( $g6, $ayerN, '19:30', \Pekokis\Asistencia\Nucleo\Accion::FIN_JORNADA, null, 'Olvidé marcar' );
$r   = $CO::aprobar( (int) $sol, '', '18:45' );
$fila = $wpdb->get_row( $wpdb->prepare( 'SELECT estado, marcado_utc, hora_pedida_utc, nota_resolucion FROM ' . Tablas::nombre( 'correcciones' ) . ' WHERE id = %d', (int) $sol ), ARRAY_A ); // phpcs:ignore
$comprobar( 'aprobar con otra hora: guarda la final y la pedida', true === $r && 'aprobada' === $fila['estado'] && '18:45' === \Pekokis\Asistencia\WordPress\Ajustes::local( $fila['marcado_utc'], 'H:i' ) && '19:30' === \Pekokis\Asistencia\WordPress\Ajustes::local( $fila['hora_pedida_utc'], 'H:i' ) && str_contains( $fila['nota_resolucion'], 'pediste 19:30' ), wp_json_encode( $fila ) );
$salidaG6 = array_values( array_filter( \Pekokis\Asistencia\WordPress\Marcas::delDia( $g6, $ayerN ), static fn( $m ) => \Pekokis\Asistencia\Nucleo\TipoMarca::SALIDA === $m->tipo ) );
$comprobar( 'y la marca queda con la hora final', 1 === count( $salidaG6 ) && '18:45' === \Pekokis\Asistencia\WordPress\Marcas::horaLocal( $salidaG6[0]->marcadoUtc ) );

// G17: delegar permisos (crea su acceso al panel con un correo para elegir contraseña).
$DE      = \Pekokis\Asistencia\WordPress\Admin\PantallaDelegar::class;
$C       = \Pekokis\Asistencia\WordPress\Capacidades::class;
$antesCorreos = count( $correos );
$sinCorreo    = $DE::delegar( $g6, array( 'corregir' ), 'no-es-correo' );
$r            = $DE::delegar( $g6, array( 'corregir', 'sueldos' ), 'gema@example.test' );
$uG6          = get_userdata( (int) Trabajadores::buscar( $g6 )['user_id'] );
$comprobar( 'delegar crea su acceso (rol delegado) y le manda el correo para elegir contraseña', is_wp_error( $sinCorreo ) && true === $r && $uG6 && in_array( $C::ROL_DELEGADO, $uG6->roles, true ) && count( $correos ) > $antesCorreos );
$comprobar( 'tiene solo lo que se encendió', user_can( $uG6, $C::APROBAR ) && user_can( $uG6, $C::MARCA_MANUAL ) && user_can( $uG6, $C::VER_SUELDOS ) && ! user_can( $uG6, $C::VER_TODO ) && ! user_can( $uG6, $C::AJUSTES ) && ! user_can( $uG6, $C::RECIBOS ) );
$comprobar( 'entra al panel con el tema y sin lo de WordPress', \Pekokis\Asistencia\WordPress\Admin\Tema::soloAsistencia( $uG6 ) && $DE::esDelegado( $uG6->ID ) );
$DE::delegar( $g6, array( 'asistencia', 'horarios' ) );
$uG6 = get_userdata( $uG6->ID );
$comprobar( 'cambiar permisos quita los que se apagan', user_can( $uG6, $C::VER_TODO ) && user_can( $uG6, $C::HORARIOS ) && ! user_can( $uG6, $C::APROBAR ) && ! user_can( $uG6, $C::VER_SUELDOS ) );
$DE::delegar( $g6, array() );
$uG6 = get_userdata( $uG6->ID );
$comprobar( 'quitar todos lo deja sin permisos', ! user_can( $uG6, $C::VER_EQUIPO ) && ! user_can( $uG6, $C::HORARIOS ) && ! $DE::esDelegado( $uG6->ID ) && 3 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'auditoria' ) . " WHERE accion = 'permiso.delegar' AND entidad_id = %d", $g6 ) ) ); // phpcs:ignore
$comprobar( 'RR.HH. tiene los permisos nuevos (horarios y recibos)', get_role( $C::ROL_RRHH )->has_cap( $C::HORARIOS ) && get_role( $C::ROL_RRHH )->has_cap( $C::RECIBOS ) );

// G1, G6, G3: las pantallas se dibujan sin errores.
$dibujar = static function ( callable $f ): string {
	ob_start();
	$f();
	return (string) ob_get_clean();
};
$htmlDash = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaDashboard::class, 'pintar' ) );
$comprobar( 'Dashboard: cifras, gráfico y "Requiere tu atención"', str_contains( $htmlDash, 'En el taller hoy' ) && str_contains( $htmlDash, 'Horas por día' ) && str_contains( $htmlDash, 'Requiere tu atención' ) && str_contains( $htmlDash, 'Por pagar de' ) );
$PD = \Pekokis\Asistencia\WordPress\Admin\PantallaDashboard::class;
$comprobar(
	'Dashboard: el gráfico dibuja todos los días del mes (los que faltan, vacíos) con la escala en horas redondas',
	( str_contains( $htmlDash, 'Todavía no hay días cerrados' ) || ( preg_match_all( '/<div class="col[ "]/', $htmlDash ) === (int) wp_date( 't', null, \Pekokis\Asistencia\WordPress\Ajustes::zona() ) && str_contains( $htmlDash, 'pk-barras-eje' ) ) )
	&& 10.0 === $PD::topeHoras( 8.23 ) && 60.0 === $PD::topeHoras( 57 ) && 1.0 === $PD::topeHoras( 0.4 ) && 2.0 === $PD::topeHoras( 1.5 ) && 8.0 === $PD::topeHoras( 8 )
);
$htmlSol = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaSolicitudes::class, 'pintar' ) );
$comprobar( 'Solicitudes: bandeja con la hora final para aprobar con otra hora', str_contains( $htmlSol, 'Solicitudes "olvidé marcar"' ) && str_contains( $htmlSol, 'Marcas por revisar' ) );
$fichaOk = true;
foreach ( array( 'resumen', 'asistencia', 'pagos', 'celular', 'cambios' ) as $pest ) {
	$_GET['pestana'] = $pest;
	$html            = $dibujar( static fn() => \Pekokis\Asistencia\WordPress\Admin\PantallaFicha::pintar( Trabajadores::buscar( $id2 ) ) );
	$fichaOk         = $fichaOk && str_contains( $html, 'Ficha de Luis' ) && str_contains( $html, 'pk-pestanas' );
}
unset( $_GET['pestana'] );
$comprobar( 'Ficha: las 5 pestañas se dibujan', $fichaOk );
$comprobar( 'la ficha oculta el DNI', ! str_contains( $dibujar( static fn() => \Pekokis\Asistencia\WordPress\Admin\PantallaFicha::pintar( Trabajadores::buscar( $id2 ) ) ), '40404040' ) );
Trabajadores::cesar( $g6, gmdate( 'Y-m-d' ), 'Prueba' );
wp_delete_user( $uG6->ID );

// ---- 17. Registros y revisión (G4, G4B) y Sueldos y tarifas (G8).
WP_CLI::line( '17. Registros y sueldos' );
wp_set_current_user( 1 );
$PD  = \Pekokis\Asistencia\Nucleo\PasosDelDia::class;
$reg = Trabajadores::guardar( array( 'dni' => '70000017', 'nombres' => 'Rebeca', 'apellidos' => 'Registro', 'horario_id' => $horario, 'fecha_ingreso' => '2026-01-05' ) );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => '2026-01-05 12:00:00' ), array( 'id' => $reg ) ); // Ya trabajaba ayer.
$entrar( $reg, $ayerN, '09:00' );
$horaPaso = static fn( string $paso ): string => ( $p = $PD::de( \Pekokis\Asistencia\WordPress\Marcas::delDia( $reg, $ayerN ) )[ $paso ] ) ? \Pekokis\Asistencia\WordPress\Marcas::horaLocal( $p->marcadoUtc ) : '';

$sinMotivo = $CO::editarDia( $reg, $ayerN, array( 'salida' => '19:30' ), '' );
$r         = $CO::editarDia( $reg, $ayerN, array( 'inicio_comida' => '13:00', 'fin_comida' => '14:00', 'salida' => '19:30' ), 'Olvidó marcar; lo confirmó su jefe' );
$comprobar( 'editar el día: sin motivo no; con motivo completa los 4 pasos de una vez', is_wp_error( $sinMotivo ) && true === $r && '13:00' === $horaPaso( 'inicio_comida' ) && '14:00' === $horaPaso( 'fin_comida' ) && '19:30' === $horaPaso( 'salida' ) && 4 === count( \Pekokis\Asistencia\WordPress\Marcas::delDia( $reg, $ayerN ) ) );
$audDia = $wpdb->get_row( $wpdb->prepare( 'SELECT antes, despues, motivo FROM ' . Tablas::nombre( 'auditoria' ) . " WHERE accion = 'marca.editar_dia' AND entidad_id = %d ORDER BY id DESC LIMIT 1", $reg ), ARRAY_A ); // phpcs:ignore
$comprobar( 'queda una sola entrada en la auditoría con antes, después y motivo', $audDia && str_contains( $audDia['antes'], 'sin marca' ) && str_contains( $audDia['despues'], '19:30' ) && str_contains( $audDia['motivo'], 'Olvidó' ), wp_json_encode( $audDia ) );
$r = $CO::editarDia( $reg, $ayerN, array( 'entrada' => '09:10' ), 'Llegó 09:10 según la cámara' );
$comprobar( 'cambiar una hora anula la marca vieja y pone la nueva', true === $r && '09:10' === $horaPaso( 'entrada' ) && 4 === count( \Pekokis\Asistencia\WordPress\Marcas::delDia( $reg, $ayerN ) ) && 1 <= (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'correcciones' ) . " WHERE trabajador_id = %d AND accion = 'anular'", $reg ) ) ); // phpcs:ignore
$malo = $CO::editarDia( $reg, $ayerN, array( 'fin_comida' => '' ), 'Prueba' );
$comprobar( 'si el día queda mal, no se toca nada', is_wp_error( $malo ) && 'pka_secuencia' === $malo->get_error_code() && '14:00' === $horaPaso( 'fin_comida' ), is_wp_error( $malo ) ? $malo->get_error_message() : '' );
$igual = $CO::editarDia( $reg, $ayerN, array( 'entrada' => '09:10' ), 'Nada' );
$comprobar( 'sin cambios avisa', is_wp_error( $igual ) && 'pka_sin_cambios' === $igual->get_error_code() );
$r = $CO::editarDia( $reg, $ayerN, array( 'salida' => '01:12' ), 'Se quedó de madrugada' );
$salidaReg = $PD::de( \Pekokis\Asistencia\WordPress\Marcas::delDia( $reg, $ayerN ) )['salida'];
$comprobar( 'una hora menor que la entrada es del día siguiente y sigue en su jornada', true === $r && $salidaReg && $salidaReg->marcadoUtc->setTimezone( new DateTimeZone( 'America/Lima' ) )->format( 'Y-m-d H:i' ) === ( new DateTimeImmutable( $ayerN ) )->modify( '+1 day' )->format( 'Y-m-d' ) . ' 01:12' );

$_GET     = array( 'page' => 'pka-registros', 'persona' => $reg, 'desde' => $ayerN, 'hasta' => $ayerN );
$htmlReg  = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaRegistros::class, 'pintar' ) );
$_GET     = array( 'page' => 'pka-registros', 'persona' => $reg, 'desde' => $ayerN, 'hasta' => $ayerN, 'editar' => $reg, 'dia' => $ayerN );
$htmlPan  = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaRegistros::class, 'pintar' ) );
$_GET     = array();
$comprobar( 'Registros: la fila con "Pasó de medianoche" y "Editado", y el panel con el valor anterior', str_contains( $htmlReg, 'Rebeca Registro' ) && str_contains( $htmlReg, 'Pasó de medianoche' ) && str_contains( $htmlReg, 'Editado' ) && str_contains( $htmlPan, 'Editar registro' ) && str_contains( $htmlPan, 'Antes: 09:10' ), wp_json_encode( array( str_contains( $htmlReg, 'Rebeca Registro' ), str_contains( $htmlReg, 'Pasó de medianoche' ), str_contains( $htmlReg, 'Editado' ), str_contains( $htmlPan, 'Editar registro' ), str_contains( $htmlPan, 'Antes: 09:10' ), mb_substr( wp_strip_all_tags( $htmlReg ), 0, 600 ) ) ) );

// G8: varias personas a la vez; solo las que cambian.
$SU  = \Pekokis\Asistencia\WordPress\Admin\PantallaSueldos::class;
$hoyL = wp_date( 'Y-m-d', null, new DateTimeZone( 'America/Lima' ) );
$vac  = array( 'honorario' => '', 'tarifa_extra' => '', 'tarifa_domingo' => '', 'tarifa_feriado' => '' );
$nuevo = array( 'honorario' => '1500', 'tarifa_extra' => '10', 'tarifa_domingo' => '20', 'tarifa_feriado' => '20' );
$r1 = $SU::aplicar( array( $reg => $nuevo, $g6 ?? 0 => $vac ), array( $reg => $vac, $g6 ?? 0 => $vac ), $hoyL, 'Alta' );
$comprobar( 'Sueldos en lote: guarda solo las filas que cambian', 1 === $r1['guardados'] && ! $r1['errores'] && 150000 === \Pekokis\Asistencia\WordPress\Sueldos::vigente( $reg )->honorarioCentimos, wp_json_encode( $r1 ) );
$r2 = $SU::aplicar( array( $reg => array( 'honorario' => '1600' ) + $nuevo ), array( $reg => $nuevo ), $hoyL, 'Aumento' );
$comprobar( 'el error se dice por persona (un cambio el mismo día del vigente no vale)', 0 === $r2['guardados'] && isset( $r2['errores'][ $reg ] ), wp_json_encode( $r2 ) );
$r3 = $SU::aplicar( array( $reg => array( 'honorario' => '1,600.00' ) + $nuevo ), array( $reg => $nuevo ), ( new DateTimeImmutable( $hoyL ) )->modify( '+1 day' )->format( 'Y-m-d' ), 'Aumento' );
$comprobar( 'y con una fecha posterior se guarda (el anterior queda en el historial)', 1 === $r3['guardados'] && 2 === count( \Pekokis\Asistencia\WordPress\Sueldos::historial( $reg ) ), wp_json_encode( $r3 ) );
$htmlSu = $dibujar( array( $SU, 'pintar' ) );
$comprobar( 'Sueldos y tarifas se dibuja con el contador de cambios', str_contains( $htmlSu, 'Rebeca Registro' ) && str_contains( $htmlSu, 'pk-sin-guardar' ) && str_contains( $htmlSu, 'data-antes="1500.00"' ) );
Trabajadores::cesar( $reg, gmdate( 'Y-m-d' ), 'Prueba' );

// ---- 18. G2, G14, G0 y gerencia en el celular (M1–M9).
WP_CLI::line( '18. Filtros de hoy, ajustes en pestañas, acceso de gerencia y celular' );
wp_set_current_user( 1 );
$_GET    = array( 'page' => 'pka-asistencia', 'filtro' => 'ausente' );
$htmlHoy = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaHoy::class, 'pintar' ) );
$_GET    = array();
$comprobar( 'G2: Asistencia de hoy con pestañas de filtro (Todos y el filtro elegido)', str_contains( $htmlHoy, 'pk-filtros' ) && str_contains( $htmlHoy, 'Todos <span class="pk-cuenta">' ) && ( str_contains( $htmlHoy, 'aria-current="page">Sin marcar' ) || str_contains( $htmlHoy, 'Nadie en esta situación' ) ) );
$comprobar( 'G2: datos() trae filas y cuentas por situación', is_array( \Pekokis\Asistencia\WordPress\Admin\PantallaHoy::datos()['cuentas'] ) );

$_GET     = array( 'page' => 'pka-ajustes', 'pestana' => 'reglas' );
$htmlAju  = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaAjustes::class, 'pintar' ) );
$_GET     = array( 'page' => 'pka-ajustes' );
$htmlAju2 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaAjustes::class, 'pintar' ) );
$_GET     = array();
$comprobar( 'G14: Seguridad y reglas en pestañas, cada una con lo suyo y los cambios contados', str_contains( $htmlAju, 'Reglas de horas y pagos' ) && ! str_contains( $htmlAju, 'Redes del WiFi del taller' ) && str_contains( $htmlAju, 'class="pk-sigue"' ) && str_contains( $htmlAju, 'pk-sin-guardar' ) && str_contains( $htmlAju2, 'Redes del WiFi del taller' ) && ! str_contains( $htmlAju2, 'Reglas de horas y pagos' ) && ! str_contains( $htmlAju . $htmlAju2, '<h class=' ) );

// G0: llave de gerencia con el autenticador simulado.
$AG     = \Pekokis\Asistencia\WordPress\AccesoGerencia::class;
$laptop = new AutenticadorSimulado( Passkeys::rpId(), Passkeys::origen() );
[ $s1, $op ] = $api( 'POST', 'gerencia/llave/opciones' );
[ $s2, $ok ] = $api( 'POST', 'gerencia/llave', array( 'reto' => $op['reto'] ?? '', 'credencial' => $laptop->crear( (string) ( $op['publicKey']['challenge'] ?? '' ) ) ) );
$comprobar( 'G0: activar huella o rostro desde el perfil (queda una llave del usuario)', 200 === $s1 && 200 === $s2 && 1 === count( $AG::llavesDe( 1 ) ) && 'none' === ( $op['publicKey']['attestation'] ?? '' ), wp_json_encode( array( $s1, $s2, $ok ) ) );
wp_set_current_user( 0 );
[ $s3 ]      = $api( 'POST', 'gerencia/llave/opciones' );
[ , $oe ]    = $api( 'POST', 'gerencia/entrar/opciones' );
[ $s4, $en ] = $api( 'POST', 'gerencia/entrar', array( 'reto' => $oe['reto'] ?? '', 'redirigir' => admin_url( 'admin.php?page=pka-registros' ), 'credencial' => $laptop->firmar( (string) ( $oe['publicKey']['challenge'] ?? '' ) ) ) );
$comprobar( 'G0: sin sesión no se activan llaves; con la llave se entra y va a lo pedido', 401 === $s3 && 200 === $s4 && 1 === get_current_user_id() && str_contains( (string) ( $en['ir'] ?? '' ), 'page=pka-registros' ), wp_json_encode( array( $s3, $s4, $en, get_current_user_id() ) ) );
wp_set_current_user( 0 );
[ , $oe2 ]   = $api( 'POST', 'gerencia/entrar/opciones' );
[ $s5, $e5 ] = $api( 'POST', 'gerencia/entrar', array( 'reto' => $oe2['reto'] ?? '', 'credencial' => $celular->firmar( (string) ( $oe2['publicKey']['challenge'] ?? '' ) ) ) );
$comprobar( 'G0: la llave de un trabajador no abre el panel', 401 === $s5 && 'pka_llave' === ( $e5['code'] ?? '' ) && 0 === get_current_user_id(), wp_json_encode( $e5 ) );
\Pekokis\Asistencia\WordPress\Temporales::limpiarFallos( 'login|' . \Pekokis\Asistencia\WordPress\Peticion::ip() );
wp_set_current_user( 1 );
[ $s6 ]    = $api( 'POST', 'gerencia/llave/quitar', array( 'id' => (int) ( $AG::llavesDe( 1 )[0]['id'] ?? 0 ) ) );
wp_set_current_user( 0 );
[ , $oe3 ] = $api( 'POST', 'gerencia/entrar/opciones' );
[ $s7 ]    = $api( 'POST', 'gerencia/entrar', array( 'reto' => $oe3['reto'] ?? '', 'credencial' => $laptop->firmar( (string) ( $oe3['publicKey']['challenge'] ?? '' ) ) ) );
$comprobar( 'G0: una llave quitada ya no entra', 200 === $s6 && 401 === $s7 && ! $AG::llavesDe( 1 ) );
\Pekokis\Asistencia\WordPress\Temporales::limpiarFallos( 'login|' . \Pekokis\Asistencia\WordPress\Peticion::ip() );
wp_set_current_user( 1 );
$comprobar( 'G0: a dónde va gerencia al entrar (lo pedido si es del sitio; si no, el panel)', admin_url() === $AG::destino( get_userdata( 1 ), 'https://otro.ejemplo/x' ) && admin_url( 'admin.php?page=pka-pagos' ) === $AG::destino( get_userdata( 1 ), admin_url( 'admin.php?page=pka-pagos' ) ) );

// M1–M9: cada vista del celular se dibuja.
$GM      = \Pekokis\Asistencia\WordPress\GerenciaMovil::class;
$vistaGM = static function ( string $v, array $get = array() ) use ( $GM ): array {
	$_GET = $get;
	$r    = $GM::vista( $v );
	$_GET = array();
	return $r;
};
[ $tIni, $hIni ] = $vistaGM( 'inicio' );
[ , $hHoyM ]     = $vistaGM( 'hoy' );
[ , $hSolM ]     = $vistaGM( 'solicitudes' );
[ $tPag, $hPag ] = $vistaGM( 'pagos' );
[ , $hRec ]      = $vistaGM( 'recibos' );
[ , $hMas ]      = $vistaGM( 'mas' );
$unaPersona      = (int) ( Trabajadores::listar()[0]['id'] ?? 0 );
[ $tPer, $hPer ] = $vistaGM( 'persona', array( 't' => $unaPersona ) );
$comprobar( 'M1: Inicio con las cuatro cifras, el pago y "Requiere tu atención"', 'Inicio' === $tIni && str_contains( $hIni, 'En el taller hoy' ) && str_contains( $hIni, 'Por pagar de' ) && str_contains( $hIni, 'Requiere tu atención' ) );
$comprobar( 'M2: Asistencia de hoy con filtros y una tarjeta por persona', str_contains( $hHoyM, 'gm-chips' ) && ( str_contains( $hHoyM, 'gm-persona' ) || str_contains( $hHoyM, 'gm-vacio' ) ) );
$comprobar( 'M3: Solicitudes (o "nada por decidir")', str_contains( $hSolM, 'gm-sol' ) || str_contains( $hSolM, 'No hay nada por decidir' ) );
$comprobar( 'M5/M7/M9: Pagos, Recibos y Más', str_starts_with( $tPag, 'Pago de ' ) && str_contains( $hPag, 'Antes de pagar' ) && str_contains( $hRec, 'gm-chips' ) && str_contains( $hMas, 'Seguridad y reglas' ) && str_contains( $hMas, 'Cerrar sesión' ) );
$comprobar( 'M8: Asistencia de una persona con calendario y detalle del día', '' !== $tPer && str_contains( $hPer, 'pk-cal' ) && str_contains( $hPer, 'gm-dia' ) );
$pend = \Pekokis\Asistencia\WordPress\Correcciones::pendientes( null );
if ( $pend ) {
	[ , $hM4 ] = $vistaGM( 'solicitudes', array( 'abrir' => 'c' . (int) $pend[0]['id'] ) );
	$comprobar( 'M4: Resolver una solicitud con las tres opciones y vuelta al celular', str_contains( $hM4, 'Aprobar tal como se pidió' ) && str_contains( $hM4, 'value="otra"' ) && str_contains( $hM4, 'name="pk_volver"' ) );
}
$comprobar( 'El celular tiene su propia URL (/gerencia/?v=…)', str_ends_with( $GM::url(), '/gerencia/' ) && str_contains( $GM::url( 'hoy', array( 'f' => 'ausente' ) ), 'v=hoy' ) );

// ---- 19. Maquetas G5 (auditoría), G7 (horarios por persona), G9 (feriados) y G16 (informes).
WP_CLI::line( '19. Auditoría, horarios por persona, feriados e informes' );
wp_set_current_user( 1 );
$H5 = \Pekokis\Asistencia\WordPress\Historial::class;
$HO = \Pekokis\Asistencia\WordPress\Horarios::class;
$p19 = Trabajadores::listar()[0];
$d19 = ( new DateTimeImmutable( 'now', \Pekokis\Asistencia\WordPress\Ajustes::zona() ) )->modify( 'next saturday' )->format( 'Y-m-d' );

// G7: cambio por un día.
$sinMotivo = $HO::crearCambio( array( 'trabajador_id' => (int) $p19['id'], 'desde' => $d19, 'entrada' => '09:00', 'salida' => '14:00', 'motivo' => '' ) );
$malHora   = $HO::crearCambio( array( 'trabajador_id' => (int) $p19['id'], 'desde' => $d19, 'entrada' => '14:00', 'salida' => '09:00', 'motivo' => 'x' ) );
$comprobar( 'G7: un cambio de horario pide motivo y una salida después de la entrada', $sinMotivo instanceof WP_Error && isset( $sinMotivo->get_error_data()['errores']['motivo'] ) && $malHora instanceof WP_Error && isset( $malHora->get_error_data()['errores']['entrada'] ) );
$idCambio = $HO::crearCambio( array( 'trabajador_id' => (int) $p19['id'], 'desde' => $d19, 'entrada' => '09:00', 'salida' => '14:00', 'motivo' => 'Refuerzo de campaña' ) );
$h19      = $HO::deTrabajador( Trabajadores::buscar( (int) $p19['id'] ), $d19 );
$comprobar( 'G7: el cambio manda sobre el horario base ese día (y queda en la auditoría)', is_int( $idCambio ) && $h19->laborable && '09:00' === substr( (string) $h19->entrada, 0, 5 ) && '14:00' === substr( (string) $h19->salida, 0, 5 ) && null !== $HO::cambioDe( (int) $p19['id'], $d19 ) && null === $HO::cambioDe( (int) $p19['id'], ( new DateTimeImmutable( $d19 ) )->modify( '+1 day' )->format( 'Y-m-d' ) ) );
$libre = $HO::crearCambio( array( 'trabajador_id' => (int) $p19['id'], 'desde' => ( new DateTimeImmutable( $d19 ) )->modify( '+2 days' )->format( 'Y-m-d' ), 'libre' => '1', 'motivo' => 'Compensa el sábado' ) );
$comprobar( 'G7: un día libre por cambio no es laborable', is_int( $libre ) && ! $HO::deTrabajador( Trabajadores::buscar( (int) $p19['id'] ), ( new DateTimeImmutable( $d19 ) )->modify( '+2 days' )->format( 'Y-m-d' ) )->laborable );
$_GET     = array( 'page' => 'pka-horarios', 'semana' => $d19 );
$htmlHor  = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaHorarios::class, 'pintar' ) );
$_GET     = array();
$comprobar( 'G7: la tabla por persona muestra el cambio en azul y la pestaña de horarios base', str_contains( $htmlHor, 'pk-horario-semana' ) && str_contains( $htmlHor, 'pk-hora nuevo' ) && str_contains( $htmlHor, 'Horarios base' ) && str_contains( $htmlHor, 'Cambios cargados' ) );
$comprobar( 'G7: anular un cambio pide motivo y devuelve el horario base', $HO::anularCambio( $idCambio, '' ) instanceof WP_Error && true === $HO::anularCambio( $idCambio, 'Ya no hace falta' ) && null === $HO::cambioDe( (int) $p19['id'], $d19 ) );
$HO::anularCambio( (int) $libre, 'Fin de la prueba' );
$otroHorario = (int) array_keys( Trabajadores::horarios() )[0];
$comprobar( 'G7: cambiar el horario base de una persona queda en la auditoría', true === $HO::asignar( (int) $p19['id'], $otroHorario, 'Prueba' ) && (int) Trabajadores::buscar( (int) $p19['id'] )['horario_id'] === $otroHorario );

// G5: auditoría con tipo, antes tachado y después en verde.
[ $f5 ] = $H5::buscar( array( 'trabajador' => (int) $p19['id'] ), 1, 10 );
$i5     = $H5::describir( $f5 );
$conCambio = array_values( array_filter( $i5, static fn( $x ) => 'Cambio de horario por un día o un periodo' === $x['accion'] ) );
$comprobar( 'G5: cada cambio trae su tipo y cada campo su valor anterior y el nuevo', $conCambio && 'Horario' === $conCambio[0]['tipo'][0] && (bool) array_filter( $conCambio, static fn( $x ) => in_array( '09:00–14:00', array_column( $x['detalle'], 'despues' ), true ) && in_array( 'Horario', array_column( $x['detalle'], 'campo' ), true ) ) );
$_GET    = array( 'page' => 'pka-historial' );
$htmlAud = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaHistorial::class, 'pintar' ) );
$_GET    = array();
$comprobar( 'G5: la pantalla tiene Tipo, Antes y Después', str_contains( $htmlAud, '<th>Antes</th>' ) && str_contains( $htmlAud, 'pk-despues-t' ) && str_contains( $htmlAud, 'pk-chip' ) );

// G9: feriados con tipo, regla de pago y estado; editar.
$f9 = ( new DateTimeImmutable( $d19 ) )->modify( '+20 days' )->format( 'Y-m-d' );
\Pekokis\Asistencia\WordPress\Calendario::agregar( $f9, 'Cierre de prueba', 'no_laborable' );
$comprobar( 'G9: editar un día cambia su nombre y tipo', true === \Pekokis\Asistencia\WordPress\Calendario::editar( $f9, 'Cierre del taller', 'feriado' ) && 'Cierre del taller' === \Pekokis\Asistencia\WordPress\Calendario::delDia( $f9 )['nombre'] );
$_GET    = array( 'page' => 'pka-calendario', 'anio' => (int) substr( $f9, 0, 4 ) );
$htmlCal = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaCalendario::class, 'pintar' ) );
$_GET    = array();
$comprobar( 'G9: la tabla muestra tipo, regla de pago y estado', str_contains( $htmlCal, 'Regla de pago' ) && str_contains( $htmlCal, 'Según ley' ) && str_contains( $htmlCal, 'Próximo' ) );
\Pekokis\Asistencia\WordPress\Calendario::quitar( $f9 );

// G16: los cinco informes en tabla (Excel y PDF salen de lo mismo).
$mes16 = substr( $hoy, 0, 7 );
$ok16  = true;
foreach ( array_keys( \Pekokis\Asistencia\WordPress\Reportes::TIPOS ) as $tipo ) {
	$d16  = \Pekokis\Asistencia\WordPress\Reportes::datos( $tipo, $mes16, null );
	$x16  = \Pekokis\Asistencia\WordPress\Reportes::excel( $tipo, $mes16, null, 'Prueba' );
	$ok16 = $ok16 && $d16['columnas'] && str_starts_with( $x16['contenido'], 'PK' );
}
$comprobar( 'G16: resumen, detalle diario, horas extra, incidencias y recibos salen en Excel', $ok16 );
$_GET    = array( 'page' => 'pka-exportar' );
$htmlInf = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaExportar::class, 'pintar' ) );
$_GET    = array();
$comprobar( 'G16: la pantalla lista los informes con Excel y PDF y las descargas recientes', str_contains( $htmlInf, 'pk-informes' ) && 5 === substr_count( $htmlInf, 'pka_reporte_pdf' ) && str_contains( $htmlInf, 'Descargas recientes' ) );

// ---- 20. Gerencia en tablet (maquetas TG0–TG8): barra de íconos con todas las pantallas.
WP_CLI::line( '20. Gerencia en tablet' );
require_once ABSPATH . 'wp-admin/includes/plugin.php';
wp_set_current_user( 1 );
$GLOBALS['menu']    = array();
$GLOBALS['submenu'] = array();
\Pekokis\Asistencia\WordPress\Admin\Menu::menu();
$riel     = \Pekokis\Asistencia\WordPress\Admin\Riel::entradas();
$items    = array_values( array_filter( $riel, static fn( $e ) => ! $e['separador'] ) );
$sinIcono = array_filter( $items, static fn( $e ) => 'dashicons-admin-page' === $e['icono'] );
$comprobar( 'TG: el riel tiene cada pantalla con su ícono y separa los grupos', count( $items ) >= 18 && ! $sinIcono && 4 === count( array_filter( $riel, static fn( $e ) => $e['separador'] ) ), wp_json_encode( array_column( $sinIcono, 'slug' ) ) );
$solic = array_values( array_filter( $items, static fn( $e ) => 'pka-solicitudes' === $e['slug'] ) )[0] ?? array();
$comprobar( 'TG: el riel toma el número de pendientes del menú (Solicitudes)', is_int( $solic['cuenta'] ?? null ) && str_contains( (string) ( array_values( array_filter( $GLOBALS['submenu']['pka-dashboard'], static fn( $i ) => 'pka-solicitudes' === $i[2] ) )[0][0] ?? '' ), (string) $solic['cuenta'] ) );

// ---- 21. Simulador de pagos: misma fórmula que la planilla y nada se guarda.
WP_CLI::line( '21. Simulador de pagos' );
wp_set_current_user( 1 );
$SIM   = \Pekokis\Asistencia\WordPress\Admin\PantallaSimulador::class;
$mes21 = substr( \Pekokis\Asistencia\WordPress\Jornadas::ayer(), 0, 7 ); // El día 1, el mes anterior: el actual aún no tiene días terminados.
$sueldosAntes = $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'sueldos' ) );
$auditAntes   = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'auditoria' ) . " WHERE accion LIKE 'sueldo.%' OR accion LIKE 'pago.%'" );
$conSueldo    = array_values( array_filter( \Pekokis\Asistencia\WordPress\Informes::personas( $mes21, null ), static fn( $t ) => null !== \Pekokis\Asistencia\WordPress\Sueldos::vigente( (int) $t['id'] ) ) );
if ( $conSueldo ) {
	$t21  = $conSueldo[0];
	$r21  = $SIM::calcular( $SIM::entrada( array( 'pestana' => 'persona', 'mes' => $mes21, 't' => (string) $t21['id'] ) ) );
	$comprobar( '¿Y si…?: sin cambiar nada, lo simulado es igual a lo real (misma fórmula que la planilla)', null !== $r21['real'] && $r21['real']['montos'] === $r21['simulado']['montos'] );
	$base = $r21['base'];
	$r21b = $SIM::calcular( $SIM::entrada( array( 'pestana' => 'persona', 'mes' => $mes21, 't' => (string) $t21['id'], 'extra' => number_format( ( $base->tarifaExtra + 200 ) / 100, 2, '.', '' ), 'h_extra' => '3' ) ) );
	$comprobar( '¿Y si…?: +S/ 2 la hora extra y +3 h suman lo esperado', $r21b['simulado']['minutos']['extra'] === $r21['real']['minutos']['extra'] + 180 && $r21b['simulado']['montos']['extra'] > $r21['real']['montos']['extra'] );
}
$e21 = $SIM::calcular( $SIM::entrada( array( 'pestana' => 'equipo', 'mes' => $mes21, 'honorario' => '100' ) ) );
$conBase = array_filter( $e21['filas'], static fn( $f ) => null !== $f['real'] );
// Se compara el honorario: el total puede subir algo más, porque el sábado normal y la madrugada se pagan
// a valor hora, que sale del honorario. A quien cesó este mes le suma solo su parte de los días.
$cesados21 = array_map( static fn( $t ) => $t['apellidos'] . ', ' . $t['nombres'], array_filter( Trabajadores::listar( Trabajadores::CESADO ), static fn( $t ) => str_starts_with( (string) $t['fecha_cese'], $mes21 ) ) );
$sube21    = static fn( array $f, string $que ): int => $f['simulado']['montos'][ $que ] - $f['real']['montos'][ $que ];
$raros21   = array_filter( $conBase, static fn( $f ) => in_array( $f['nombre'], $cesados21, true ) ? $sube21( $f, 'honorario' ) > 10000 : 10000 !== $sube21( $f, 'honorario' ) );
$comprobar( 'Todo el equipo: +S/ 100 de honorario suma S/ 100 al honorario de cada persona (su parte, a quien cesó en el mes)', $conBase && ! $raros21 && $e21['totalSimulado'] - $e21['totalReal'] === array_sum( array_map( static fn( $f ) => $sube21( $f, 'total' ), $conBase ) ), wp_json_encode( $raros21 ) );
$l21 = $SIM::calcular( $SIM::entrada( array( 'pestana' => 'libre', 'honorario' => '1,800.00', 'extra' => '12', 'h_extra' => '6,5', 'h_sabado_extra' => '4:00' ) ) );
$comprobar( 'Desde cero: el ejemplo de las maquetas da S/ 1,926 (sábado con la semana completa a tarifa extra)', 192600 === $l21['simulado']['montos']['total'], wp_json_encode( $l21['simulado'] ) );
$comprobar( 'El simulador no guarda sueldos ni pagos', $sueldosAntes === $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'sueldos' ) ) && $auditAntes === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'auditoria' ) . " WHERE accion LIKE 'sueldo.%' OR accion LIKE 'pago.%'" ) );
$_GET    = array( 'page' => 'pka-simulador', 'pestana' => 'equipo' );
$htmlSim = $dibujar( array( $SIM, 'pintar' ) );
$_GET    = array();
$comprobar( 'La pantalla tiene las tres pestañas y el Excel', str_contains( $htmlSim, '¿Y si…?' ) && str_contains( $htmlSim, 'Todo el equipo' ) && str_contains( $htmlSim, 'Desde cero' ) && str_contains( $htmlSim, 'pka_simulador_excel' ) );

// ---- 22. Tardanzas: registro, contador acumulativo, amonestaciones, justificar y reiniciar (pedido 27-11).
WP_CLI::line( '22. Tardanzas' );
wp_set_current_user( 1 );
$TA    = \Pekokis\Asistencia\WordPress\Tardanzas::class;
$zona  = \Pekokis\Asistencia\WordPress\Ajustes::zona();
$hb    = (int) array_keys( Trabajadores::horarios() )[0];
$tTar  = Trabajadores::guardar( array( 'dni' => '77000022', 'nombres' => 'Tarda', 'apellidos' => 'Prueba', 'horario_id' => $hb, 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$diasT = array();
for ( $d = ( new DateTimeImmutable( $hoy ) )->modify( '-2 days' ); count( $diasT ) < 6; $d = $d->modify( '-1 day' ) ) {
	if ( (int) $d->format( 'N' ) <= 5 && '' === \Pekokis\Asistencia\WordPress\Calendario::descripcion( $d->format( 'Y-m-d' ) ) && \Pekokis\Asistencia\WordPress\Horarios::deTrabajador( Trabajadores::buscar( (int) $tTar ), $d->format( 'Y-m-d' ) )->laborable ) {
		$diasT[] = $d->format( 'Y-m-d' );
	}
}
$diasT   = array_reverse( $diasT );
$entrarA = static function ( string $dia, string $hora ) use ( $tTar, $zona ): int {
	return \Pekokis\Asistencia\WordPress\Marcas::registrar(
		array(
			'trabajador_id'     => (int) $tTar,
			'tipo'              => \Pekokis\Asistencia\Nucleo\TipoMarca::ENTRADA,
			'motivo_clave'      => null,
			'nota'              => '',
			'marcado'           => new DateTimeImmutable( $dia . ' ' . $hora, $zona ),
			'prueba'            => \Pekokis\Asistencia\Nucleo\PruebaPresencia::WIFI,
			'requiere_revision' => false,
			'dispositivo_id'    => null,
			'credencial_id'     => null,
			'pantalla_id'       => null,
			'origen'            => 'manual',
			'dia_laboral'       => $dia,
		)
	);
};
$m1 = $entrarA( $diasT[0], '09:12' );
$f1 = $TA::delDia( (int) $tTar, $diasT[0] );
$comprobar( 'Tardanza: 9:12 queda registrada con 12 min (desde la hora de entrada) y es la 1.ª, sin amonestación', is_int( $tTar ) && $f1 && 12 === (int) $f1['minutos'] && 1 === (int) $f1['numero'] && 0 === (int) $f1['amonestacion'] && str_contains( $TA::aviso( $f1 )['texto'], '12' ), wp_json_encode( $f1 ) );
$entrarA( $diasT[1], '09:04' );
$comprobar( 'Tardanza: dentro de los 5 min de tolerancia no cuenta', null === $TA::delDia( (int) $tTar, $diasT[1] ) && 1 === $TA::conteo( (int) $tTar ) );
$entrarA( $diasT[2], '09:20' );
$entrarA( $diasT[3], '09:30' );
$m5 = $entrarA( $diasT[4], '09:45' );
$f2 = $TA::delDia( (int) $tTar, $diasT[2] );
$f3 = $TA::delDia( (int) $tTar, $diasT[3] );
$f4 = $TA::delDia( (int) $tTar, $diasT[4] );
$comprobar( 'Tardanza: la 2.ª y la 3.ª registran amonestación; la 4.ª pide conversar con gerencia', 1 === (int) $f2['amonestacion'] && 1 === (int) $f3['amonestacion'] && 0 === (int) $f4['amonestacion'] && 4 === $TA::conteo( (int) $tTar ) && 4 === $TA::aviso( $f4 )['nivel'] && 2 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'auditoria' ) . " WHERE accion = 'tardanza.amonestacion' AND entidad_id = %d", $tTar ) ) );
$alertasT = \Pekokis\Asistencia\WordPress\Admin\PantallaDashboard::itemsAlerta( array(), null, $hoy, null, array( Trabajadores::buscar( (int) $tTar ) ), substr( $hoy, 0, 7 ) );
$comprobar( 'Tardanza: el Dashboard avisa que lleva 4 y debe conversar con gerencia', (bool) array_filter( $alertasT, static fn( $i ) => str_contains( $i[2], 'lleva 4 tardanzas' ) ) );
$comprobar( 'Tardanza: justificar pide motivo y deja de contar', $TA::justificar( (int) $f3['id'], '' ) instanceof WP_Error && true === $TA::justificar( (int) $f3['id'], 'Cita médica con sustento' ) && 3 === $TA::conteo( (int) $tTar ) && $TA::JUSTIFICADA === $TA::porId( (int) $f3['id'] )['estado'] );
$comprobar( 'Tardanza: reiniciar el conteo lo deja en cero y conserva el historial', $TA::reiniciar( (int) $tTar, '' ) instanceof WP_Error && true === $TA::reiniciar( (int) $tTar, 'Conversó con gerencia' ) && 0 === $TA::conteo( (int) $tTar ) && 4 === count( $TA::historial( (int) $tTar ) ) );
$entrarA( $diasT[5], '09:15' );
$f6 = $TA::delDia( (int) $tTar, $diasT[5] );
$comprobar( 'Tardanza: después del reinicio vuelve a ser la 1.ª', $f6 && 1 === (int) $f6['numero'] && 1 === $TA::conteo( (int) $tTar ) );
$an = \Pekokis\Asistencia\WordPress\Correcciones::anular( (int) $m5, 'Marcó por error' );
$comprobar( 'Tardanza: si se anula la entrada tarde, queda como "ya no fue tarde" (no se borra)', true === $an && $TA::ANULADA === $TA::delDia( (int) $tTar, $diasT[4] )['estado'], wp_json_encode( $an ) );
wp_set_current_user( 0 );
$comprobar( 'Tardanza: sin permiso de gerencia no se justifica ni se reinicia', $TA::justificar( (int) $f6['id'], 'x' ) instanceof WP_Error && $TA::reiniciar( (int) $tTar, 'x' ) instanceof WP_Error );
wp_set_current_user( 1 );
$comprobar( 'Justificar es solo de gerencia: RR.HH. y jefes no tienen el permiso; existe "Falta justificada"', ! get_role( 'pka_rrhh' )->has_cap( 'pka_justificar' ) && ! get_role( 'pka_jefe' )->has_cap( 'pka_justificar' ) && get_role( 'administrator' )->has_cap( 'pka_justificar' ) && isset( \Pekokis\Asistencia\Nucleo\ValidacionAusencia::TIPOS['falta'] ) );
$_GET    = array( 'page' => 'pka-trabajadores', 'vista' => 'ficha', 'id' => (int) $tTar, 'pestana' => 'tardanzas' );
$htmlTar = $dibujar( static fn() => \Pekokis\Asistencia\WordPress\Admin\PantallaFicha::pintar( Trabajadores::buscar( (int) $tTar ) ) );
$_GET    = array();
$comprobar( 'Tardanza: la ficha tiene la pestaña con el conteo, el historial, Justificar y Reiniciar', str_contains( $htmlTar, 'Conteo de tardanzas' ) && str_contains( $htmlTar, 'pka_justificar_tardanza' ) && str_contains( $htmlTar, 'Reiniciar conteo' ) && str_contains( $htmlTar, 'Ya no fue tarde' ) );

// ---- 23. Pagos (bloque 2 de gerencia, 27-11): semana completa, madrugada, ajustes, descuentos y por horas.
WP_CLI::line( '23. Pagos: sábado según la semana, madrugada, ajustes de horas, descuentos y modo por horas' );
wp_set_current_user( 1 );
$CAL  = \Pekokis\Asistencia\WordPress\Calendario::class;
$HA   = \Pekokis\Asistencia\WordPress\HorasAjustes::class;
$DE   = \Pekokis\Asistencia\WordPress\Descuentos::class;
$SUE  = \Pekokis\Asistencia\WordPress\Sueldos::class;
$hb23 = (int) array_keys( Trabajadores::horarios() )[0];
$t23  = Trabajadores::guardar( array( 'dni' => '77000023', 'nombres' => 'Semana', 'apellidos' => 'Completa', 'horario_id' => $hb23, 'fecha_ingreso' => '2020-01-01', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => '2026-01-05 12:00:00' ), array( 'id' => (int) $t23 ) ); // Ya trabajaba antes.
$SUE::agregar( (int) $t23, array( 'honorario' => '1800', 'tarifa_extra' => '12', 'tarifa_domingo' => '20', 'tarifa_feriado' => '24', 'vigente_desde' => '2020-01-01', 'nota' => 'Prueba 23' ) );

// La última semana terminada sin feriados de lunes a viernes y dentro de un solo mes (la planilla es por mes).
$semana23 = null;
for ( $sab = ( new DateTimeImmutable( $ayer ) )->modify( 'last saturday +7 days' ); null === $semana23 && $sab > ( new DateTimeImmutable( $hoy ) )->modify( '-60 days' ); $sab = $sab->modify( '-7 days' ) ) {
	if ( $sab->format( 'Y-m-d' ) > $ayer ) {
		continue;
	}
	$dias = array();
	for ( $k = 5; $k >= 1; $k-- ) {
		$dias[] = $sab->modify( '-' . $k . ' days' )->format( 'Y-m-d' );
	}
	$libres = array_filter( $dias, static fn( string $d ): bool => '' !== $CAL::descripcion( $d ) || ! \Pekokis\Asistencia\WordPress\Horarios::deTrabajador( Trabajadores::buscar( (int) $t23 ), $d )->laborable );
	if ( ! $libres && '' === $CAL::descripcion( $sab->format( 'Y-m-d' ) ) && substr( $dias[0], 0, 7 ) === $sab->format( 'Y-m' ) ) {
		$semana23 = array( 'lv' => $dias, 'sab' => $sab->format( 'Y-m-d' ) );
	}
}
$comprobar( 'Hay una semana terminada para probar el sábado', null !== $semana23 );
foreach ( $semana23['lv'] as $k => $d ) {
	$CM::marcaManual( (int) $t23, $d, 0 === $k ? '05:00' : '09:00', $A::ENTRADA, null, 'Prueba 23' );
	$CM::marcaManual( (int) $t23, $d, '13:00', $A::SALIDA_REFRIGERIO, 'refrigerio', 'Prueba 23' );
	$CM::marcaManual( (int) $t23, $d, '14:00', $A::REGRESO, null, 'Prueba 23' );
	$CM::marcaManual( (int) $t23, $d, '19:30', $A::FIN_JORNADA, 'fin_jornada', 'Prueba 23' );
}
$CM::marcaManual( (int) $t23, $semana23['sab'], '09:00', $A::ENTRADA, null, 'Prueba 23' );
$CM::marcaManual( (int) $t23, $semana23['sab'], '13:00', $A::FIN_JORNADA, 'fin_jornada', 'Prueba 23' );
$mes23  = substr( $semana23['sab'], 0, 7 );
$p23    = static fn() => $J::prePlanilla( array( Trabajadores::buscar( (int) $t23 ) ), $mes23 )[ (int) $t23 ];
$f23    = $p23();
$lunes23 = $J::delDia( Trabajadores::buscar( (int) $t23 ), $semana23['lv'][0] );
$comprobar( 'Madrugada: entró a las 5:00 → 4 h de madrugada (hasta su entrada), sin extra', 240 === $lunes23->minutosMadrugada && 0 === $lunes23->minutosExtra && 570 === $lunes23->minutosTrabajados - 240, wp_json_encode( get_object_vars( $lunes23 ) ) );
$comprobar( 'Semana completa: el sábado va con la tarifa extra (4 h × S/ 12) y la madrugada a valor hora × 1,5', 240 === $f23->minutos['sabado_extra'] && 4800 === $f23->montos['sabado'] && 5628 === $f23->montos['madrugada'] && 938 === $f23->sueldoFinal->valorHora(), wp_json_encode( array( $f23->minutos, $f23->montos ) ) );
$base23 = $f23->montos['total'];

$comprobar( 'Ajuste: valida día, horas y motivo', $HA::crear( (int) $t23, $hoy, 60, 'x' ) instanceof WP_Error && $HA::crear( (int) $t23, $semana23['lv'][1], 0, 'x' ) instanceof WP_Error && $HA::crear( (int) $t23, $semana23['lv'][1], 60, '' ) instanceof WP_Error );
$comprobar( 'Ajuste: entiende 1:30, -0:45, 2 y 1,5', 90 === $HA::aMinutos( '1:30' ) && -45 === $HA::aMinutos( '-0:45' ) && 120 === $HA::aMinutos( '2' ) && 90 === $HA::aMinutos( '1,5' ) && null === $HA::aMinutos( 'mucho' ) && '−0:45' === $HA::texto( -45 ) );
$aj1 = $HA::crear( (int) $t23, $semana23['lv'][1], -60, 'Salió antes sin marcar' );
$f23b = $p23();
$comprobar( 'Ajuste −1 h el martes: la semana queda incompleta y el sábado pasa a valor hora (4 h × S/ 9.38)', is_int( $aj1 ) && 0 === $f23b->minutos['sabado_extra'] && 240 === $f23b->minutos['sabado_normal'] && 3752 === $f23b->montos['sabado'] && 60 === $f23b->minutos['no_trabajados'] - $f23->minutos['no_trabajados'], wp_json_encode( array( $f23b->minutos, $f23b->montos ) ) );
$comprobar( 'Anular el ajuste pide motivo y devuelve la semana completa', $HA::anular( (int) $aj1, '' ) instanceof WP_Error && true === $HA::anular( (int) $aj1, 'Era un error' ) && 4800 === $p23()->montos['sabado'] );
$aj2 = $HA::crear( (int) $t23, $semana23['lv'][2], 90, 'Entrega fuera del taller' );
$comprobar( 'Ajuste +1:30 con el horario completo: es hora extra (1,5 h × S/ 12)', is_int( $aj2 ) && $base23 + 1800 === $p23()->montos['total'] );

$comprobar( 'Descuento: pide monto y motivo', $DE::crear( (int) $t23, $mes23, '0', 'x' ) instanceof WP_Error && $DE::crear( (int) $t23, $mes23, '50', '' ) instanceof WP_Error && $DE::crear( (int) $t23, '2026-13', '50', 'x' ) instanceof WP_Error );
$de1 = $DE::crear( (int) $t23, $mes23, '50', 'Adelanto' );
$f23c = $p23();
$comprobar( 'Descuento de S/ 50: se resta del total y sale en el cálculo', is_int( $de1 ) && 5000 === $f23c->montos['descuentos'] && $base23 + 1800 - 5000 === $f23c->montos['total'] && str_contains( implode( ' ', $f23c->explicacion() ), 'Descuentos: − S/ 50.00.' ) );
$comprobar( 'Anular el descuento lo saca del total', true === $DE::anular( (int) $de1, 'Ya lo devolvió' ) && $base23 + 1800 === $p23()->montos['total'] && 1 === count( $DE::deTrabajador( (int) $t23, $mes23 ) ) );
\Pekokis\Asistencia\WordPress\Pagos::marcar( (int) $t23, $mes23, $p23()->montos['total'] );
$comprobar( 'Historial de pagos de la persona', 1 === count( \Pekokis\Asistencia\WordPress\Pagos::historial( (int) $t23 ) ) );

// Modo por horas: 9 h 30 + 1 h 30 extra; la extra con su tarifa.
$t23h = Trabajadores::guardar( array( 'dni' => '77000024', 'nombres' => 'Por', 'apellidos' => 'Horas', 'horario_id' => $hb23, 'fecha_ingreso' => '2020-01-01', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => '2026-01-05 12:00:00' ), array( 'id' => (int) $t23h ) );
$s23h = $SUE::agregar( (int) $t23h, array( 'honorario' => '1800', 'tarifa_extra' => '12', 'tarifa_domingo' => '20', 'tarifa_feriado' => '24', 'vigente_desde' => '2020-01-01', 'nota' => 'Por horas', 'modo' => 'horas', 'aparte' => array( 'extra' ) ) );
$v23h = $SUE::vigente( (int) $t23h );
$comprobar( 'Por horas: se guarda el modo y lo que va aparte', is_int( $s23h ) && $v23h->porHoras() && array( 'extra' ) === $v23h->aparte && str_contains( $SUE::etiqueta( $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Tablas::nombre( 'sueldos' ) . ' WHERE id = %d', $s23h ), ARRAY_A ) ), 'Por horas: S/ 9.38 la hora' ) );
$dH = $semana23['lv'][3];
$CM::marcaManual( (int) $t23h, $dH, '09:00', $A::ENTRADA, null, 'Prueba 23' );
$CM::marcaManual( (int) $t23h, $dH, '13:00', $A::SALIDA_REFRIGERIO, 'refrigerio', 'Prueba 23' );
$CM::marcaManual( (int) $t23h, $dH, '14:00', $A::REGRESO, null, 'Prueba 23' );
$CM::marcaManual( (int) $t23h, $dH, '21:00', $A::FIN_JORNADA, 'fin_jornada', 'Prueba 23' );
$fH = $J::prePlanilla( array( Trabajadores::buscar( (int) $t23h ) ), substr( $dH, 0, 7 ) )[ (int) $t23h ];
$comprobar( 'Por horas: 9,5 h × S/ 9.38 + 1,5 h extra × S/ 12, sin honorario', 0 === $fH->montos['honorario'] && 8911 === $fH->montos['horas'] && 1800 === $fH->montos['extra'] && 10711 === $fH->montos['total'], wp_json_encode( array( $fH->minutos, $fH->montos ) ) );
$r23s = \Pekokis\Asistencia\WordPress\Admin\PantallaSueldos::aplicar( array( (int) $t23h => array( 'honorario' => '1900', 'tarifa_extra' => '12', 'tarifa_domingo' => '20', 'tarifa_feriado' => '24' ) ), array( (int) $t23h => array( 'honorario' => '1800.00', 'tarifa_extra' => '12.00', 'tarifa_domingo' => '20.00', 'tarifa_feriado' => '24.00' ) ), ( new DateTimeImmutable( $hoy ) )->modify( '+1 day' )->format( 'Y-m-d' ), 'Aumento' );
$comprobar( 'Sueldos y tarifas (G8) conserva el modo por horas al cambiar el honorario', 1 === $r23s['guardados'] && $SUE::vigente( (int) $t23h, ( new DateTimeImmutable( $hoy ) )->modify( '+1 day' )->format( 'Y-m-d' ) )->porHoras(), wp_json_encode( $r23s ) );

// Pantallas.
$_GET    = array( 'page' => 'pka-horas', 'mes' => $mes23 );
$htmlH1  = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaHoras::class, 'pintar' ) );
$_GET    = array( 'page' => 'pka-horas', 'mes' => $mes23, 't' => (string) $t23 );
$htmlH2  = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaHoras::class, 'pintar' ) );
$_GET    = array( 'page' => 'pka-trabajadores', 'vista' => 'ficha', 'id' => (int) $t23, 'pestana' => 'pagos', 'mes' => $mes23 );
$htmlF23 = $dibujar( static fn() => \Pekokis\Asistencia\WordPress\Admin\PantallaFicha::pintar( Trabajadores::buscar( (int) $t23 ) ) );
$_GET    = array();
$htmlS23 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaSueldos::class, 'pintar' ) );
$comprobar( 'Contabilidad de horas: el equipo, y la persona por semana con el ajuste', str_contains( $htmlH1, 'Semana Completa' ) && str_contains( $htmlH1, 'Semanas completas' ) && str_contains( $htmlH2, 'Semana completa' ) && str_contains( $htmlH2, 'Ajustar las horas de un día' ) && str_contains( $htmlH2, 'Entrega fuera del taller' ) && str_contains( $htmlH2, '192 h' ) );
$comprobar( 'Ficha → Pagos y recibos: descuentos del mes e historial de pagos', str_contains( $htmlF23, 'Descuentos de' ) && str_contains( $htmlF23, 'Ya lo devolvió' ) && str_contains( $htmlF23, 'Historial de pagos' ) && str_contains( $htmlF23, 'Contabilidad de horas' ) );
$comprobar( 'Sueldos y tarifas: valor hora, sin tarifa de sábado aparte y "Por horas"', str_contains( $htmlS23, 'Valor hora' ) && ! str_contains( $htmlS23, 'Hora sábado' ) && str_contains( $htmlS23, 'Por horas' ) );
[ $hist23 ] = \Pekokis\Asistencia\WordPress\Historial::buscar( array( 'trabajador' => (int) $t23 ) );
$acc23 = array_column( $hist23, 'accion' );
$comprobar( 'Auditoría: ajustes y descuentos quedan registrados', in_array( 'horas.ajustar', $acc23, true ) && in_array( 'horas.anular_ajuste', $acc23, true ) && in_array( 'descuento.crear', $acc23, true ) && in_array( 'descuento.anular', $acc23, true ) );
wp_set_current_user( 0 );
$comprobar( 'Sin permiso de gerencia no se ajustan horas ni se registran descuentos', $HA::crear( (int) $t23, $semana23['lv'][1], 30, 'x' ) instanceof WP_Error && $DE::crear( (int) $t23, $mes23, '10', 'x' ) instanceof WP_Error );
wp_set_current_user( 1 );
Trabajadores::cesar( (int) $t23, gmdate( 'Y-m-d' ), 'Prueba' );
Trabajadores::cesar( (int) $t23h, gmdate( 'Y-m-d' ), 'Prueba' );

// ---- 24. Bloque 3 de gerencia (27-11): varias áreas por persona y constancia de retención de 4.ª o 5.ª.
WP_CLI::line( '24. Áreas y constancias de retención' );
wp_set_current_user( 1 );
$FA   = \Pekokis\Asistencia\WordPress\Admin\FiltroArea::class;
$CO   = \Pekokis\Asistencia\WordPress\Constancias::class;
$VC   = \Pekokis\Asistencia\Nucleo\ValidacionConstancia::class;
$hb24 = (int) array_keys( Trabajadores::horarios() )[0];
$a24  = Trabajadores::guardar( array( 'dni' => '77000025', 'nombres' => 'Ana', 'apellidos' => 'Areas', 'horario_id' => $hb24, 'areas' => array( 'Costura' ), 'area_otra' => 'Estampado, costura', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$b24  = Trabajadores::guardar( array( 'dni' => '77000026', 'nombres' => 'Beto', 'apellidos' => 'Areas', 'horario_id' => $hb24, 'area' => 'Estampado', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$comprobar( 'Áreas: una persona en varias, sin repetir', is_int( $a24 ) && 'Costura, Estampado' === Trabajadores::buscar( (int) $a24 )['area'] && in_array( 'Costura', Trabajadores::areasEnUso(), true ) && in_array( 'Estampado', Trabajadores::areasEnUso(), true ) );
$enEst = array_map( static fn( $t ) => (int) $t['id'], $FA::aplicar( Trabajadores::listar(), 'Estampado' ) );
$enCos = array_map( static fn( $t ) => (int) $t['id'], $FA::aplicar( Trabajadores::listar(), 'Costura' ) );
$comprobar( 'Áreas: el filtro trae a quien está en esa área (aunque tenga otras)', in_array( (int) $a24, $enEst, true ) && in_array( (int) $b24, $enEst, true ) && in_array( (int) $a24, $enCos, true ) && ! in_array( (int) $b24, $enCos, true ) && null === $FA::ids( '' ) );
$e24 = Trabajadores::guardar( array( 'dni' => '77000025', 'nombres' => 'Ana', 'apellidos' => 'Areas', 'horario_id' => $hb24, 'areas' => array( 'Estampado' ), 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ), (int) $a24, 'Cambio de área' );
$comprobar( 'Áreas: al editar se puede quitar una', (int) $a24 === $e24 && 'Estampado' === Trabajadores::buscar( (int) $a24 )['area'] );
$_GET     = array( 'page' => 'pka-trabajadores', 'area' => 'Estampado' );
$htmlA24  = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaTrabajadores::class, 'pintar' ) );
$_GET     = array( 'page' => 'pka-trabajadores', 'vista' => 'editar', 'id' => (int) $a24 );
$htmlA24b = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaTrabajadores::class, 'pintar' ) );
$_GET     = array( 'page' => 'pka-pagos', 'area' => 'Estampado' );
$htmlA24c = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaPagos::class, 'pintar' ) );
$_GET     = array();
$comprobar( 'Áreas: Perfiles filtra por área, el perfil tiene casillas y la Calculadora muestra "Solo el área"', str_contains( $htmlA24, 'Todas las áreas' ) && str_contains( $htmlA24, 'Areas, Beto' ) && str_contains( $htmlA24b, 'name="areas[]" value="Estampado"  checked' ) && str_contains( $htmlA24b, 'name="area_otra"' ) && str_contains( $htmlA24c, 'Solo el área Estampado' ), wp_json_encode( array( str_contains( $htmlA24, 'Todas las áreas' ), str_contains( $htmlA24, 'Areas, Beto' ), str_contains( $htmlA24b, 'name="areas[]" value="Estampado"  checked' ), str_contains( $htmlA24b, 'name="area_otra"' ), str_contains( $htmlA24c, 'Solo el área Estampado' ) ) ) );

// Constancia: la sube el trabajador desde "Mi recibo" (con el permiso de 15 minutos).
$ticket24 = \Pekokis\Asistencia\WordPress\Temporales::guardar( 'ticket', array( 'trabajador_id' => (int) $a24 ), 120 );
[ $st, $mi24 ] = $api( 'POST', 'yo/recibos', array( 'ticket' => $ticket24 ) );
$comprobar( 'Constancia: "Mi recibo" la trae, sin constancia todavía', 200 === $st && 'falta' === ( $mi24['constancia']['estado'] ?? '' ) && true === $mi24['constancia']['puede_enviar'] && isset( $mi24['constancia']['tipos']['cuarta'] ), wp_json_encode( $mi24['constancia'] ?? null ) );
$base24 = array( 'token' => $mi24['token'], 'tipo' => 'cuarta', 'numero' => '1609-77', 'vigente_hasta' => substr( $hoy, 0, 4 ) . '-12-31' );
[ $st, $r ] = $apiArchivo( 'yo/constancia/enviar', array( 'tipo' => 'sexta' ) + $base24, $pdf( "%PDF-1.4\nconstancia" ) );
$comprobar( 'Constancia: valida el tipo', 400 === $st && isset( $r['data']['errores']['tipo'] ) );
[ $st, $r ] = $apiArchivo( 'yo/constancia/enviar', array( 'vigente_hasta' => '2020-12-31' ) + $base24, $pdf( "%PDF-1.4\nconstancia" ) );
$comprobar( 'Constancia: no acepta una vencida', 400 === $st && isset( $r['data']['errores']['vigente_hasta'] ) );
[ $st, $r ] = $apiArchivo( 'yo/constancia/enviar', $base24, $pdf( "\x89PNG" ) );
$comprobar( 'Constancia: tiene que ser PDF', 400 === $st && str_contains( (string) ( $r['data']['errores']['archivo'] ?? '' ), 'no es un PDF' ) );
[ $st, $r ] = $apiArchivo( 'yo/constancia/enviar', $base24, $pdf( "%PDF-1.4\nconstancia" ) );
$comprobar( 'Constancia: se envía y queda esperando revisión', 200 === $st && 'enviado' === ( $r['constancia']['estado'] ?? '' ) && false === $r['constancia']['puede_enviar'] && true === $r['constancia']['puede_anular'], wp_json_encode( $r ) );
[ $st ] = $apiArchivo( 'yo/constancia/enviar', $base24, $pdf( "%PDF-1.4\notra" ) );
$comprobar( 'Constancia: no se manda otra mientras espera revisión', 409 === $st );
$c24 = $CO::actual( (int) $a24 );
[ $st, $r ] = $api( 'POST', 'yo/constancia/anular', array( 'token' => $mi24['token'], 'id' => (int) $c24['id'] ) );
$comprobar( 'Constancia: se puede anular mientras no se revisa', 200 === $st && 'falta' === ( $r['constancia']['estado'] ?? '' ) );
[ $st, $r ] = $apiArchivo( 'yo/constancia/enviar', $base24, $pdf( "%PDF-1.4\nconstancia bien" ) );
$c24 = $CO::actual( (int) $a24 );
$comprobar( 'Constancia: gerencia la ve por revisar (panel y Dashboard)', 1 === $CO::porRevisar() && (bool) array_filter( \Pekokis\Asistencia\WordPress\Admin\PantallaDashboard::itemsAlerta( array(), null, $hoy, null, array(), substr( $hoy, 0, 7 ) ), static fn( $i ) => str_contains( $i[2], 'constancia de retención por revisar' ) ) );
$comprobar( 'Constancia: observar pide comentario', $CO::observar( (int) $c24['id'], '' ) instanceof WP_Error && true === $CO::observar( (int) $c24['id'], 'Falta la segunda hoja' ) && 'Falta la segunda hoja' === $CO::paraApp( Trabajadores::buscar( (int) $a24 ) )['comentario'] && true === $CO::paraApp( Trabajadores::buscar( (int) $a24 ) )['puede_enviar'] );
[ $st, $r ] = $apiArchivo( 'yo/constancia/enviar', $base24, $pdf( "%PDF-1.4\nconstancia completa" ) );
$c24 = $CO::actual( (int) $a24 );
$comprobar( 'Constancia: corregida y recibida', 200 === $st && true === $CO::recibir( (int) $c24['id'] ) && 'recibido' === $CO::actual( (int) $a24 )['estado'] && 0 === $CO::porRevisar() );
// Por vencer: se acorta la vigencia a 10 días.
$wpdb->update( Tablas::nombre( 'constancias' ), array( 'vigente_hasta' => ( new DateTimeImmutable( $hoy ) )->modify( '+10 days' )->format( 'Y-m-d' ) ), array( 'id' => (int) $c24['id'] ) );
$alertas24 = \Pekokis\Asistencia\WordPress\Admin\PantallaDashboard::itemsAlerta( array(), null, $hoy, null, array(), substr( $hoy, 0, 7 ) );
$app24     = $CO::paraApp( Trabajadores::buscar( (int) $a24 ) );
$comprobar( 'Constancia: 30 días antes de vencer avisa en el Dashboard y en la app', (bool) array_filter( $alertas24, static fn( $i ) => str_contains( $i[2], 'Constancia de retención de Ana Areas' ) && str_contains( $i[3], 'Vence en 10 días' ) ) && 'por_vencer' === $app24['vigencia'] && true === $app24['puede_enviar'] );
$wpdb->update( Tablas::nombre( 'constancias' ), array( 'vigente_hasta' => ( new DateTimeImmutable( $hoy ) )->modify( '-1 day' )->format( 'Y-m-d' ) ), array( 'id' => (int) $c24['id'] ) );
$comprobar( 'Constancia: vencida sale en rojo y la app dice "Vencida"', (bool) array_filter( \Pekokis\Asistencia\WordPress\Admin\PantallaDashboard::itemsAlerta( array(), null, $hoy, null, array(), substr( $hoy, 0, 7 ) ), static fn( $i ) => 'error' === $i[0] && str_contains( $i[3], 'Venció' ) ) && 'Vencida' === $CO::paraApp( Trabajadores::buscar( (int) $a24 ) )['texto'] );
$_GET    = array( 'page' => 'pka-recibos', 'vista' => 'constancias' );
$htmlC24 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaRecibos::class, 'pintar' ) );
$_GET    = array( 'page' => 'pka-recibos' );
$htmlR24 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaRecibos::class, 'pintar' ) );
$_GET    = array();
$comprobar( 'Constancias en el panel: pestaña en Recibos, con el PDF y la vigencia', str_contains( $htmlC24, 'Constancias de retención' ) && str_contains( $htmlC24, 'Suspensión de retenciones de 4.ª categoría' ) && str_contains( $htmlC24, 'pka_constancia_pdf' ) && str_contains( $htmlC24, 'Venció el' ) && str_contains( $htmlR24, 'Constancias de retención' ) );
[ $hist24 ] = \Pekokis\Asistencia\WordPress\Historial::buscar( array( 'trabajador' => (int) $a24 ) );
$acc24 = array_column( $hist24, 'accion' );
$comprobar( 'Constancias en la Auditoría', in_array( 'constancia.enviar', $acc24, true ) && in_array( 'constancia.anular', $acc24, true ) && in_array( 'constancia.observar', $acc24, true ) && in_array( 'constancia.recibir', $acc24, true ) );
Trabajadores::cesar( (int) $a24, gmdate( 'Y-m-d' ), 'Prueba' );
Trabajadores::cesar( (int) $b24, gmdate( 'Y-m-d' ), 'Prueba' );

// ---- 25. Avisos a gerencia (0.23.1): sin jefes, la 4.ª tardanza y las constancias por vencer.
WP_CLI::line( '25. Avisos a gerencia, tardanzas y constancias' );
wp_set_current_user( 1 );
$N25  = \Pekokis\Asistencia\WordPress\Notificaciones::class;
$RA25 = \Pekokis\Asistencia\Nucleo\ReglasAvisos::class;
$aj25 = \Pekokis\Asistencia\WordPress\Ajustes::todos();
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'avisos_activos' => array_keys( $RA25::TIPOS ), 'webhook_avisos' => 'https://avisos.example.test/hook', 'correo_rrhh' => 'gerencia@example.test', 'telefono_gerencia' => '+51 900 111 222' ) + $aj25 );
$cola25 = static fn( string $tipo ): array => $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Tablas::nombre( 'avisos' ) . ' WHERE tipo = %s ORDER BY id', $tipo ), ARRAY_A ); // phpcs:ignore
$wpdb->query( 'TRUNCATE TABLE ' . Tablas::nombre( 'avisos' ) ); // phpcs:ignore

// Alguien con un "jefe que aprueba" guardado de antes: el aviso igual va a gerencia.
$t25 = Trabajadores::guardar( array( 'dni' => '77000027', 'nombres' => 'Tere', 'apellidos' => 'Tarde', 'horario_id' => (int) array_keys( Trabajadores::horarios() )[0], 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'jefe_user_id' => 1, 'creado_en' => '2026-01-05 12:00:00' ), array( 'id' => (int) $t25 ) );
$N25::encolar( $RA25::AUSENTE, 'ausente|prueba25', Trabajadores::buscar( (int) $t25 ), 'Tere Tarde entra a las 09:00 y todavía no marca.' );
$aus25 = $cola25( $RA25::AUSENTE );
$comprobar( 'Avisos: lo de gerencia va al correo y al celular de gerencia, aunque tenga un jefe guardado', 2 === count( $aus25 ) && 'gerencia@example.test' === $aus25[0]['destino'] && 'Gerencia' === $aus25[0]['nombre'] && '+51900111222' === $aus25[1]['telefono'], wp_json_encode( $aus25 ) );
$comprobar( 'Avisos: el correo a gerencia saluda "Hola:" (sin nombre)', str_starts_with( $N25::texto( array( $aus25[0] ) ), "Hola:\n" ) );

// La 4.ª tardanza avisa a gerencia (la 1.ª a la 3.ª no).
$diasT25 = array();
for ( $d = ( new DateTimeImmutable( $hoy ) )->modify( '-1 day' ); count( $diasT25 ) < 4; $d = $d->modify( '-1 day' ) ) {
	if ( (int) $d->format( 'N' ) <= 5 && '' === \Pekokis\Asistencia\WordPress\Calendario::descripcion( $d->format( 'Y-m-d' ) ) ) {
		$diasT25[] = $d->format( 'Y-m-d' );
	}
}
foreach ( array_reverse( $diasT25 ) as $k => $dT ) {
	$CM::marcaManual( (int) $t25, $dT, '09:2' . $k, $A::ENTRADA, null, 'Prueba 25' );
	if ( 2 === $k ) {
		$comprobar( 'Avisos: hasta la 3.ª tardanza no hay aviso', 0 === count( $cola25( $RA25::TARDANZA_CONVERSAR ) ) );
	}
}
$tar25 = $cola25( $RA25::TARDANZA_CONVERSAR );
$comprobar( 'Avisos: la 4.ª tardanza avisa a gerencia que tiene que conversar', 2 === count( $tar25 ) && str_contains( $tar25[0]['linea'], '4.ª tardanza' ) && str_contains( $tar25[0]['linea'], 'Tere Tarde' ) && 'gerencia@example.test' === $tar25[0]['destino'], wp_json_encode( $tar25 ) );

// Constancia por vencer: a gerencia y al trabajador, una vez por estado.
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'correo' => 'tere@example.test' ), array( 'id' => (int) $t25 ) );
$tmp25 = wp_tempnam( 'constancia25.pdf' );
file_put_contents( $tmp25, "%PDF-1.4\nconstancia 25" ); // phpcs:ignore
$c25 = \Pekokis\Asistencia\WordPress\Constancias::enviar( (int) $t25, array( 'tipo' => 'cuarta', 'vigente_hasta' => ( new DateTimeImmutable( $hoy ) )->modify( '+5 days' )->format( 'Y-m-d' ) ), array( 'tmp_name' => $tmp25 ) );
wp_delete_file( $tmp25 );
\Pekokis\Asistencia\WordPress\Constancias::recibir( (int) $c25 );
$a10 = ( new DateTimeImmutable( 'today 10:00', $zonaLima ) )->setTimezone( new DateTimeZone( 'UTC' ) );
$N25::revisar( $a10 );
$N25::revisar( $a10 );
$cv25 = $cola25( $RA25::CONSTANCIA_VENCE );
$cr25 = $cola25( $RA25::CONSTANCIA_RENOVAR );
$comprobar( 'Avisos: constancia por vencer a gerencia y al trabajador, una sola vez', is_int( $c25 ) && 2 === count( $cv25 ) && str_contains( $cv25[0]['linea'], 'vence en 5 días' ) && 1 <= count( $cr25 ) && 'tere@example.test' === $cr25[0]['destino'] && str_contains( $cr25[0]['linea'], 'Sube la nueva' ), wp_json_encode( array( $cv25, $cr25 ) ) );
$wpdb->update( Tablas::nombre( 'constancias' ), array( 'vigente_hasta' => ( new DateTimeImmutable( $hoy ) )->modify( '-1 day' )->format( 'Y-m-d' ) ), array( 'id' => (int) $c25 ) );
$N25::revisar( $a10 );
$comprobar( 'Avisos: cuando vence, avisa otra vez ("venció")', 4 === count( $cola25( $RA25::CONSTANCIA_VENCE ) ) && str_contains( $cola25( $RA25::CONSTANCIA_VENCE )[2]['linea'], 'venció' ) );
$a22 = ( new DateTimeImmutable( 'today 22:00', $zonaLima ) )->setTimezone( new DateTimeZone( 'UTC' ) );
$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Tablas::nombre( 'avisos' ) . ' WHERE tipo IN (%s, %s)', $RA25::CONSTANCIA_VENCE, $RA25::CONSTANCIA_RENOVAR ) ); // phpcs:ignore
$N25::revisar( $a22 );
$comprobar( 'Avisos: de noche no se avisa de constancias', 0 === count( $cola25( $RA25::CONSTANCIA_VENCE ) ) );

// La pantalla de Avisos: grupos de gerencia, correo y celular de gerencia.
$_GET     = array( 'page' => 'pka-ajustes', 'pestana' => 'avisos' );
$htmlAv25 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaAjustes::class, 'pintar' ) );
$_GET     = array();
$comprobar( 'Avisos: la pantalla habla de gerencia (sin jefes ni RR.HH.) y tiene los avisos nuevos', str_contains( $htmlAv25, 'Correo de gerencia' ) && str_contains( $htmlAv25, 'Celular de gerencia' ) && str_contains( $htmlAv25, 'A gerencia: el día a día' ) && str_contains( $htmlAv25, '4.ª tardanza' ) && str_contains( $htmlAv25, 'Constancia de retención por vencer' ) && ! str_contains( $htmlAv25, 'Al jefe' ) && ! str_contains( $htmlAv25, 'A RR.HH.' ) );
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, $aj25 );
$wpdb->query( 'TRUNCATE TABLE ' . Tablas::nombre( 'avisos' ) ); // phpcs:ignore
Trabajadores::cesar( (int) $t25, gmdate( 'Y-m-d' ), 'Prueba' );

// ---- 26. Revisión general (28-11): lo que encontró la revisión del código.
WP_CLI::line( '26. Revisión: propio registro, cambios de horario, constancias y áreas' );
wp_set_current_user( 1 );
$TA26 = \Pekokis\Asistencia\WordPress\Tardanzas::class;
$hb26 = (int) array_keys( Trabajadores::horarios() )[0];
$t26  = Trabajadores::guardar( array( 'dni' => '77000028', 'nombres' => 'Gerente', 'apellidos' => 'Que Marca', 'horario_id' => $hb26, 'area' => 'Producción', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => '2026-01-05 12:00:00', 'user_id' => 1 ), array( 'id' => (int) $t26 ) );
$dia26 = null;
for ( $d = ( new DateTimeImmutable( $hoy ) )->modify( '-1 day' ); null === $dia26; $d = $d->modify( '-1 day' ) ) {
	if ( (int) $d->format( 'N' ) <= 5 && '' === \Pekokis\Asistencia\WordPress\Calendario::descripcion( $d->format( 'Y-m-d' ) ) ) {
		$dia26 = $d->format( 'Y-m-d' );
	}
}
$CM::marcaManual( (int) $t26, $dia26, '09:30', $A::ENTRADA, null, 'Prueba 26' );
$f26 = $TA26::delDia( (int) $t26, $dia26 );
$aj26 = $wpdb->insert( Tablas::nombre( 'horas_ajustes' ), array( 'trabajador_id' => (int) $t26, 'dia' => $dia26, 'minutos' => -60, 'motivo' => 'Puesto por otra persona', 'estado' => 'vigente', 'creado_por' => 2, 'creado_en' => gmdate( 'Y-m-d H:i:s' ) ) ) ? (int) $wpdb->insert_id : 0;
$comprobar( 'Gerencia no actúa sobre su propio registro: no justifica ni reinicia sus tardanzas, no anula ajustes de sus horas ni registra sus ausencias',
	$f26 && $TA26::justificar( (int) $f26['id'], 'x' ) instanceof WP_Error
	&& $TA26::reiniciar( (int) $t26, 'x' ) instanceof WP_Error
	&& \Pekokis\Asistencia\WordPress\HorasAjustes::anular( $aj26, 'x' ) instanceof WP_Error
	&& \Pekokis\Asistencia\WordPress\Ausencias::crear( array( 'trabajador_id' => (int) $t26, 'tipo' => 'falta', 'desde' => $dia26, 'hasta' => $dia26, 'nota' => 'x' ) ) instanceof WP_Error
);
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'user_id' => 0 ), array( 'id' => (int) $t26 ) );

// Si después se cambia su horario de ese día (entra a las 10), ya no fue tarde.
$cambio26 = \Pekokis\Asistencia\WordPress\Horarios::crearCambio( array( 'trabajador_id' => (int) $t26, 'desde' => $dia26, 'hasta' => $dia26, 'entrada' => '10:00', 'salida' => '19:30', 'motivo' => 'Entraba a las 10 ese día' ) );
$comprobar( 'Tardanzas: al cambiar el horario de ese día se vuelve a revisar ("ya no fue tarde")', is_int( $cambio26 ) && $TA26::ANULADA === $TA26::delDia( (int) $t26, $dia26 )['estado'], wp_json_encode( array( $cambio26, $TA26::delDia( (int) $t26, $dia26 ) ) ) );
\Pekokis\Asistencia\WordPress\Horarios::anularCambio( (int) $cambio26, 'Era un error' );
$comprobar( 'Tardanzas: al anular el cambio vuelve a contar', $TA26::VIGENTE === $TA26::delDia( (int) $t26, $dia26 )['estado'] );
\Pekokis\Asistencia\WordPress\Calendario::agregar( $dia26, 'Feriado de prueba', 'feriado' );
$comprobar( 'Tardanzas: si ese día pasa a ser feriado, ya no cuenta', $TA26::ANULADA === $TA26::delDia( (int) $t26, $dia26 )['estado'] );
\Pekokis\Asistencia\WordPress\Calendario::quitar( $dia26 );

// Constancia: la recibida sigue avisando su vencimiento aunque haya otra nueva observada.
$pdf26 = static function (): array {
	$ruta = wp_tempnam( 'c26.pdf' );
	file_put_contents( $ruta, "%PDF-1.4\nc26" ); // phpcs:ignore
	return array( 'tmp_name' => $ruta );
};
$CO26 = \Pekokis\Asistencia\WordPress\Constancias::class;
$v26  = $CO26::enviar( (int) $t26, array( 'tipo' => 'cuarta', 'vigente_hasta' => ( new DateTimeImmutable( $hoy ) )->modify( '+10 days' )->format( 'Y-m-d' ) ), $pdf26() );
$CO26::recibir( (int) $v26 );
$n26 = $CO26::enviar( (int) $t26, array( 'tipo' => 'cuarta', 'vigente_hasta' => ( (int) substr( $hoy, 0, 4 ) + 1 ) . '-12-31' ), $pdf26() );
$CO26::observar( (int) $n26, 'Ilegible' );
$pv26 = array_filter( $CO26::porVencer(), static fn( $v ) => (int) $v['t']['id'] === (int) $t26 );
$app26 = $CO26::paraApp( Trabajadores::buscar( (int) $t26 ) );
$comprobar( 'Constancias: la recibida avisa que vence aunque la nueva esté observada; la app muestra las dos', 1 === count( $pv26 ) && 'observado' === $app26['estado'] && 'por_vencer' === $app26['vigencia'] && str_contains( $app26['vigente_texto'], 'vence en 10 días' ), wp_json_encode( $app26 ) );

// Áreas: el filtro no distingue mayúsculas ni tildes, y una nueva con otra forma usa la existente.
$o26 = Trabajadores::guardar( array( 'dni' => '77000029', 'nombres' => 'Otra', 'apellidos' => 'Forma', 'horario_id' => $hb26, 'area_otra' => 'PRODUCCION', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$FA26 = \Pekokis\Asistencia\WordPress\Admin\FiltroArea::class;
$_GET = array( 'area' => 'produccion' );
$act26 = $FA26::actual();
$_GET = array();
$comprobar( 'Áreas: "PRODUCCION" se guarda como la existente "Producción" y el filtro las junta', is_int( $o26 ) && 'Producción' === Trabajadores::buscar( (int) $o26 )['area'] && 'Producción' === $act26 && 2 <= count( $FA26::aplicar( Trabajadores::listar(), 'produccion' ) ) );
Trabajadores::cesar( (int) $t26, gmdate( 'Y-m-d' ), 'Prueba' );
Trabajadores::cesar( (int) $o26, gmdate( 'Y-m-d' ), 'Prueba' );
$comprobar( 'Áreas: quien cesó sigue entrando en el filtro del mes (Calculadora)', in_array( (int) $t26, (array) $FA26::ids( 'Producción' ), true ) );

// ---- 27. Cese y reincorporación; honorario por días (28-11).
WP_CLI::line( '27. Reincorporación y honorario por los días en que trabajó aquí' );
wp_set_current_user( 1 );
$TR    = Trabajadores::class;
$mes27 = ( new DateTimeImmutable( $hoy ) )->modify( 'first day of last month' )->format( 'Y-m' );
$tot27 = (int) ( new DateTimeImmutable( $mes27 . '-01' ) )->format( 't' );
$t27   = $TR::guardar( array( 'dni' => '77000030', 'nombres' => 'Vuelve', 'apellidos' => 'Otra Vez', 'horario_id' => $hb26, 'fecha_ingreso' => '2026-01-05', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => '2026-01-05 12:00:00' ), array( 'id' => (int) $t27 ) );
\Pekokis\Asistencia\WordPress\Sueldos::agregar( (int) $t27, $tarifas );
$TR::cesar( (int) $t27, $mes27 . '-10', 'Fin de campaña' );
$vuelta27 = $mes27 . '-20';
$comprobar( 'Reincorporar: pide una fecha después del cese, no futura, y un motivo',
	$TR::reincorporar( (int) $t27, $mes27 . '-10', 'x' ) instanceof WP_Error
	&& $TR::reincorporar( (int) $t27, ( new DateTimeImmutable( $hoy ) )->modify( '+2 days' )->format( 'Y-m-d' ), 'x' ) instanceof WP_Error
	&& $TR::reincorporar( (int) $t27, $vuelta27, ' ' ) instanceof WP_Error
);
$r27 = $TR::reincorporar( (int) $t27, $vuelta27, 'Vuelve para la campaña' );
$f27 = $TR::buscar( (int) $t27 );
$comprobar( 'Reincorporar: vuelve a estar activo, sin fecha de cese, con su vuelta y la auditoría',
	true === $r27 && 'activo' === $f27['estado'] && null === $f27['fecha_cese'] && 1 === count( $TR::reingresos( (int) $t27 ) )
	&& 1 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'auditoria' ) . " WHERE accion = 'trabajador.reincorporar' AND entidad_id = %d", $t27 ) ) // phpcs:ignore
	&& $TR::reincorporar( (int) $t27, $vuelta27, 'otra vez' ) instanceof WP_Error,
	wp_json_encode( array( $r27, $f27['estado'] ?? null ) )
);
$comprobar( 'El siguiente cese no puede ser antes de la vuelta', $TR::cesar( (int) $t27, $mes27 . '-15', 'x' ) instanceof WP_Error );

$J27    = \Pekokis\Asistencia\WordPress\Jornadas::class;
$dias27 = $J27::delRango( array( $f27 ), $mes27 . '-01', $mes27 . '-' . $tot27 )[ (int) $t27 ] ?? array();
$comprobar( 'Entre el cese y la vuelta no hay días (ni faltas): del 11 al 19 no aparecen',
	isset( $dias27[ $mes27 . '-10' ], $dias27[ $vuelta27 ] ) && ! isset( $dias27[ $mes27 . '-11' ] ) && ! isset( $dias27[ $mes27 . '-19' ] ) && $tot27 - 9 === count( $dias27 ),
	(string) count( $dias27 )
);
$pp27  = $J27::prePlanilla( array( $f27 ), $mes27 )[ (int) $t27 ];
$esp27 = (int) round( 180000 * ( $tot27 - 9 ) / $tot27 );
$comprobar( 'Calculadora: el honorario del mes se cuenta por los días en que trabajó aquí',
	$esp27 === $pp27->montos['honorario'] && array( $tot27 - 9, $tot27 ) === $pp27->diasVinculo && str_contains( implode( ' ', $pp27->explicacion() ), 'y volvió el 20/' ),
	wp_json_encode( array( $esp27, $pp27->montos['honorario'], $pp27->diasVinculo ) )
);

// Seguimiento: los días en que estuvo cesado no son faltas.
$b27 = $TR::guardar( array( 'dni' => '77000031', 'nombres' => 'Pausa', 'apellidos' => 'Corta', 'horario_id' => $hb26, 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => '2026-01-05 12:00:00' ), array( 'id' => (int) $b27 ) );
$h27 = static fn( int $n ): string => ( new DateTimeImmutable( $hoy ) )->modify( '-' . $n . ' days' )->format( 'Y-m-d' );
$TR::cesar( (int) $b27, $h27( 8 ), 'Prueba' );
$TR::reincorporar( (int) $b27, $h27( 1 ), 'Prueba' );
$seg27 = array_map( static fn( array $p ): string => $p['dia'], \Pekokis\Asistencia\WordPress\Seguimiento::pendientes( array( (int) $b27 ), $hoy ) );
$comprobar( 'Seguimiento: los días en que estuvo cesado no salen como faltas (el día que volvió, sí)',
	! array_intersect( $seg27, array( $h27( 7 ), $h27( 6 ), $h27( 5 ), $h27( 4 ), $h27( 3 ), $h27( 2 ) ) )
	&& ( ! \Pekokis\Asistencia\WordPress\Horarios::deTrabajador( $TR::buscar( (int) $b27 ), $h27( 1 ) )->laborable || in_array( $h27( 1 ), $seg27, true ) ),
	wp_json_encode( $seg27 )
);
$c27 = $TR::guardar( array( 'dni' => '77000032', 'nombres' => 'Todo', 'apellidos' => 'El Mes Fuera', 'horario_id' => $hb26, 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => '2026-01-05 12:00:00' ), array( 'id' => (int) $c27 ) );
$TR::cesar( (int) $c27, ( new DateTimeImmutable( $mes27 . '-01' ) )->modify( '-1 day' )->format( 'Y-m-d' ), 'Prueba' );
$TR::reincorporar( (int) $c27, $hoy, 'Prueba' );
$ids27 = array_map( static fn( array $t ): int => (int) $t['id'], \Pekokis\Asistencia\WordPress\PrePlanillas::trabajadoresDelMes( $mes27 ) );
$comprobar( 'Planilla del mes: quien estuvo cesado todo el mes no entra; quien volvió en el mes, sí', ! in_array( (int) $c27, $ids27, true ) && in_array( (int) $t27, $ids27, true ) );
$TR::cesar( (int) $c27, $hoy, 'Prueba' );

// Pantallas.
$TR::cesar( (int) $t27, $hoy, 'Prueba' );
$_GET    = array( 'vista' => 'reincorporar', 'id' => (int) $t27 );
$htmlR27 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaTrabajadores::class, 'pintar' ) );
$_GET    = array( 'estado' => 'cesado' );
$htmlL27 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaTrabajadores::class, 'pintar' ) );
$_GET    = array();
$htmlF27 = $dibujar( static fn() => \Pekokis\Asistencia\WordPress\Admin\PantallaFicha::pintar( $TR::buscar( (int) $t27 ) ) );
$comprobar( 'Pantallas: formulario para reincorporar, enlace en la lista de cesados y la ficha con su cese y su vuelta',
	str_contains( $htmlR27, 'Reincorporar a Vuelve Otra Vez' ) && str_contains( $htmlR27, 'min="' . \Pekokis\Asistencia\Nucleo\Vinculo::siguiente( $hoy ) . '"' )
	&& str_contains( $htmlL27, '>Reincorporar</a>' )
	&& str_contains( $htmlF27, 'y volvió el ' . $TR::fechaCorta( $vuelta27 ) ) && str_contains( $htmlF27, '>Reincorporar</a>' ),
	wp_strip_all_tags( substr( $htmlR27, 0, 300 ) )
);
$TR::cesar( (int) $b27, $hoy, 'Prueba' );

// ---- 28. Prueba piloto: borrar lo registrado y empezar de cero (28-11).
WP_CLI::line( '28. Prueba piloto: borrar lo registrado y empezar de cero' );
wp_set_current_user( 1 );
$PP     = \Pekokis\Asistencia\WordPress\PruebaPiloto::class;
$hoyL28 = wp_date( 'Y-m-d', null, \Pekokis\Asistencia\WordPress\Ajustes::zona() );
$p28    = Trabajadores::guardar( array( 'dni' => '77000033', 'nombres' => 'Persona', 'apellidos' => 'De Prueba', 'horario_id' => $hb26, 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
\Pekokis\Asistencia\WordPress\Sueldos::agregar( (int) $p28, $tarifas );
$wpdb->insert( Tablas::nombre( 'redes' ), array( 'red' => '198.51.100.0/24', 'nombre' => 'Casa de prueba', 'activa' => 1, 'creada_por' => 1, 'creado_en' => gmdate( 'Y-m-d H:i:s' ) ) );
$red28 = (int) $wpdb->insert_id;
$u28   = wp_insert_user( array( 'user_login' => 'prueba28', 'user_pass' => wp_generate_password(), 'user_email' => 'prueba28@example.test', 'role' => \Pekokis\Asistencia\WordPress\Capacidades::ROL_GERENCIA ) );
$cuenta28 = static fn( string $tabla, int $id ): int => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( $tabla ) . ' WHERE trabajador_id = %d', $id ) ); // phpcs:ignore
$credL28  = $cuenta28( 'credenciales', $id2 );
$antes28  = $PP::conteos();
$html28   = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaPiloto::class, 'pintar' ) );
$comprobar( 'Prueba piloto: en curso, con datos que borrar; la pestaña muestra lo que hay, el respaldo por mes y las personas, usuarios y redes de prueba',
	$PP::activa() && $antes28['marcas'] > 0 && str_contains( $html28, 'Lo que hay ahora' ) && str_contains( $html28, 'name="mes"' ) && str_contains( $html28, 'De Prueba, Persona' ) && str_contains( $html28, 'prueba28' ) && str_contains( $html28, 'Casa de prueba' ),
	wp_json_encode( $antes28 )
);
$ayer28 = ( new DateTimeImmutable( $hoyL28 ) )->modify( '-1 day' )->format( 'Y-m-d' );
$comprobar( 'Pide escribir BORRAR y un día de inicio desde hoy; si no, no borra nada',
	$PP::borrar( array( 'palabra' => 'no', 'inicio' => $hoyL28 ) ) instanceof WP_Error
	&& $PP::borrar( array( 'palabra' => 'BORRAR', 'inicio' => $ayer28 ) ) instanceof WP_Error
	&& $antes28['marcas'] === $PP::conteos()['marcas']
);
$r28 = $PP::borrar( array( 'palabra' => 'borrar', 'inicio' => $hoyL28, 'pagos' => true, 'trabajadores' => array( (int) $p28 ), 'usuarios' => array( (int) $u28 ), 'redes' => array( $red28 ) ) );
$d28 = $PP::conteos();
$comprobar( 'Borra toda la actividad: marcas, correcciones, revisiones, tardanzas, ajustes de horas, pagos y descuentos',
	is_array( $r28 ) && $antes28['marcas'] === $r28['borrado']['marcas'] && 0 === $d28['marcas'] + $d28['correcciones'] + $d28['revisiones'] + $d28['tardanzas'] + $d28['horas_ajustes'] + $d28['pagos'] + $d28['descuentos'] + $d28['solicitudes_celular'],
	wp_json_encode( array( $r28 instanceof WP_Error ? $r28->get_error_message() : $r28['borrado'], $d28 ) )
);
$comprobar( 'Recibos y constancias se quedan si no se marcan', $antes28['recibos'] === $d28['recibos'] && $antes28['constancias'] === $d28['constancias'] );
$comprobar( 'Quita a la persona, el usuario y la red de prueba; las personas reales siguen con su celular y su honorario',
	null === Trabajadores::buscar( (int) $p28 ) && 0 === $cuenta28( 'sueldos', (int) $p28 ) && false === get_userdata( (int) $u28 )
	&& null === $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Tablas::nombre( 'redes' ) . ' WHERE id = %d', $red28 ) ) // phpcs:ignore
	&& null !== Trabajadores::buscar( $id2 ) && $credL28 === $cuenta28( 'credenciales', $id2 ) && null !== \Pekokis\Asistencia\WordPress\Sueldos::vigente( $id2 )
);
$comprobar( 'Queda en la auditoría quién borró y qué',
	1 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . Tablas::nombre( 'auditoria' ) . " WHERE accion = 'piloto.borrar'" ) // phpcs:ignore
	&& null === InsercionEncadenada::verificar( 'auditoria' )
);
$J28 = \Pekokis\Asistencia\WordPress\Jornadas::class;
$comprobar( 'El registro cuenta desde el día indicado: antes no hay jornadas ni faltas',
	$hoyL28 === $PP::inicio() && $hoyL28 === $J28::periodoDe( Trabajadores::buscar( $id2 ), '2026-01-01', $hoyL28 )[0]
	&& array() === \Pekokis\Asistencia\WordPress\Seguimiento::pendientes( array( $id2 ), $hoy )
);
$CM::marcaManual( $id2, $hoy, '09:00', $A::ENTRADA, null, 'Primera marca del uso real' );
$comprobar( 'La cadena de marcas empieza de nuevo y está sana', 1 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'marcas' ) ) && null === InsercionEncadenada::verificar( 'marcas' ) ); // phpcs:ignore
$pdf28 = array_merge(
	array_map( array( \Pekokis\Asistencia\WordPress\Recibos::class, 'ruta' ), (array) $wpdb->get_results( 'SELECT * FROM ' . Tablas::nombre( 'recibos' ), ARRAY_A ) ), // phpcs:ignore
	array_map( array( \Pekokis\Asistencia\WordPress\Constancias::class, 'ruta' ), (array) $wpdb->get_results( 'SELECT * FROM ' . Tablas::nombre( 'constancias' ), ARRAY_A ) ) // phpcs:ignore
);
$r28b = $PP::borrar( array( 'palabra' => 'BORRAR', 'inicio' => $hoyL28, 'terminar' => true, 'documentos' => true ) );
$comprobar( 'Con "Recibos y constancias" marcado, se borran también sus PDF', $pdf28 && 0 === $PP::conteos()['recibos'] + $PP::conteos()['constancias'] && ! array_filter( $pdf28, 'is_file' ), (string) count( $pdf28 ) );
$comprobar( 'Al terminar la prueba, la herramienta deja de estar disponible',
	is_array( $r28b ) && ! $PP::activa() && $PP::borrar( array( 'palabra' => 'BORRAR', 'inicio' => $hoyL28 ) ) instanceof WP_Error
	&& str_contains( $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaPiloto::class, 'pintar' ) ), 'La prueba piloto terminó' )
	&& str_contains( \Pekokis\Asistencia\WordPress\Admin\PantallaPiloto::resumen( $r28b ), 'desde ahora es el uso real' )
);
delete_option( $PP::OPCION );

// ---- 29. Áreas: catálogo en Personas → Áreas (0.26.0).
WP_CLI::line( '29. Áreas: crear, renombrar, unir y archivar' );
wp_set_current_user( 1 );
$AR = \Pekokis\Asistencia\WordPress\Areas::class;
$AR::sincronizar();
$comprobar( 'El catálogo empieza con las áreas que ya tienen las personas', in_array( 'Producción', $AR::nombres( true ), true ), wp_json_encode( $AR::nombres( true ) ) );
$corte29 = $AR::crear( '  Corte ' );
$comprobar( 'Crear un área: sin repetir (sin mirar mayúsculas ni tildes), sin comas y con nombre',
	is_int( $corte29 ) && $AR::crear( 'CORTE' ) instanceof WP_Error && $AR::crear( '' ) instanceof WP_Error && $AR::crear( 'Corte, Confección' ) instanceof WP_Error
);
$w29 = Trabajadores::guardar( array( 'dni' => '77000034', 'nombres' => 'Area', 'apellidos' => 'Movida', 'horario_id' => $hb26, 'areas' => array( 'Producción' ), 'area_otra' => 'Bordado', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$comprobar( '"Otra área" en un perfil la agrega al catálogo', is_int( $w29 ) && in_array( 'Bordado', $AR::nombres(), true ) );
$bord29 = (int) array_values( array_filter( $AR::todas(), static fn( $a ) => 'Bordado' === $a['nombre'] ) )[0]['id'];
$ren29  = $AR::renombrar( $bord29, 'Bordado fino' );
$comprobar( 'Renombrar cambia el nombre en todos los perfiles y no deja usar el nombre de otra área',
	1 === $ren29 && 'Producción, Bordado fino' === Trabajadores::buscar( (int) $w29 )['area'] && $AR::renombrar( $bord29, 'produccion' ) instanceof WP_Error,
	wp_json_encode( array( $ren29, Trabajadores::buscar( (int) $w29 )['area'] ) )
);
$prod29 = (int) array_values( array_filter( $AR::todas(), static fn( $a ) => 'Producción' === $a['nombre'] ) )[0]['id'];
$uni29  = $AR::unir( $bord29, $prod29 );
$comprobar( 'Unir pasa a todos al área elegida sin repetirla, y la otra desaparece',
	1 === $uni29 && 'Producción' === Trabajadores::buscar( (int) $w29 )['area'] && ! in_array( 'Bordado fino', $AR::nombres( true ), true )
);
$comprobar( 'Archivar: no si alguien activo la tiene; archivada sale de la lista y se puede reactivar',
	$AR::archivar( $prod29 ) instanceof WP_Error && true === $AR::archivar( (int) $corte29 ) && ! in_array( 'Corte', $AR::nombres(), true ) && in_array( 'Corte', $AR::nombres( true ), true )
	&& str_contains( $AR::crear( 'corte' )->get_error_message(), 'archivada' ) && true === $AR::archivar( (int) $corte29, false ) && in_array( 'Corte', $AR::nombres(), true )
);
$comprobar( 'Queda en la auditoría', 5 <= (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . Tablas::nombre( 'auditoria' ) . " WHERE accion LIKE 'area.%'" ) ); // phpcs:ignore
$htmlA29 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaAreas::class, 'pintar' ) );
$_GET    = array( 'vista' => 'editar' );
$htmlP29 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaTrabajadores::class, 'pintar' ) );
$_GET    = array();
$comprobar( 'Pantallas: Áreas con su tabla, y el perfil ofrece las áreas del catálogo aunque nadie las tenga',
	str_contains( $htmlA29, '+ Crear área' ) && str_contains( $htmlA29, '>Producción<' ) && str_contains( $htmlA29, 'Unir' ) && str_contains( $htmlP29, 'value="Corte"' )
);
Trabajadores::cesar( (int) $w29, $hoy, 'Prueba' );

// ---- 30. Roles y permisos por módulo y por área (0.27.0).
WP_CLI::line( '30. Roles y permisos' );
wp_set_current_user( 1 );
$RO = \Pekokis\Asistencia\WordPress\Roles::class;
$AL = \Pekokis\Asistencia\WordPress\Alcance::class;
delete_option( $RO::OPCION );
$comprobar( 'Un rol pide nombre, al menos un módulo y, si es por áreas, al menos un área',
	$RO::guardar( array( 'nombre' => '', 'modulos' => array( 'hoy' => 'si' ) ) ) instanceof WP_Error
	&& $RO::guardar( array( 'nombre' => 'Vacío', 'modulos' => array() ) ) instanceof WP_Error
	&& $RO::guardar( array( 'nombre' => 'Sin área', 'modulos' => array( 'hoy' => 'si' ), 'alcance' => 'areas', 'areas' => array() ) ) instanceof WP_Error
);
$rol30 = $RO::guardar( array( 'nombre' => 'Supervisor de producción', 'modulos' => array( 'hoy' => 'si', 'registros' => 'cambiar', 'sueldos' => '' ), 'alcance' => 'areas', 'areas' => array( 'Producción' ) ) );
$p30   = Trabajadores::guardar( array( 'dni' => '77000035', 'nombres' => 'Supervisa', 'apellidos' => 'Produccion', 'horario_id' => $hb26, 'areas' => array( 'Producción' ), 'correo' => 'sup30@example.test', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$q30   = Trabajadores::guardar( array( 'dni' => '77000036', 'nombres' => 'Trabaja', 'apellidos' => 'Produccion', 'horario_id' => $hb26, 'areas' => array( 'Producción' ), 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$o30   = Trabajadores::guardar( array( 'dni' => '77000037', 'nombres' => 'Trabaja', 'apellidos' => 'Ventas', 'horario_id' => $hb26, 'area_otra' => 'Ventas', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$asig30 = \Pekokis\Asistencia\WordPress\Admin\PantallaRoles::asignarPersona( 't:' . $p30, (string) $rol30, 'sup30@example.test' );
$uid30  = (int) Trabajadores::buscar( (int) $p30 )['user_id'];
$u30    = get_userdata( $uid30 );
$comprobar( 'Dar acceso a un trabajador le crea su usuario con solo los permisos del rol (sin sueldos ni "ver todo")',
	is_string( $rol30 ) && true === $asig30 && $uid30 && user_can( $u30, $C::VER_EQUIPO ) && user_can( $u30, $C::APROBAR ) && ! user_can( $u30, $C::VER_TODO ) && ! user_can( $u30, $C::VER_SUELDOS ) && in_array( $C::ROL_DELEGADO, (array) $u30->roles, true ),
	wp_json_encode( array( $rol30, $asig30 instanceof WP_Error ? $asig30->get_error_message() : $asig30 ) )
);
$comprobar( 'A un administrador o a uno mismo no se le asigna rol', $RO::asignar( 1, (string) $rol30 ) instanceof WP_Error );

wp_set_current_user( $uid30 );
$lista30 = array_map( static fn( $t ) => (int) $t['id'], Trabajadores::listar() );
$comprobar( 'Con rol por área solo ve a las personas de Producción (listas, alcance e informes)',
	$AL::limitado() && in_array( (int) $q30, $lista30, true ) && ! in_array( (int) $o30, $lista30, true )
	&& ! in_array( (int) $o30, (array) \Pekokis\Asistencia\WordPress\Admin\PantallaHoy::alcance(), true )
	&& ! in_array( (int) $o30, array_map( static fn( $t ) => (int) $t['id'], \Pekokis\Asistencia\WordPress\Informes::personas( substr( $hoy, 0, 7 ), null ) ), true )
);
$fuera30  = $CM::marcaManual( (int) $o30, $hoy, '09:00', $A::ENTRADA, null, 'Prueba de alcance' );
$dentro30 = $CM::marcaManual( (int) $q30, $hoy, '09:00', $A::ENTRADA, null, 'Prueba de alcance' );
$comprobar( 'Corrige a alguien de su área, pero no de otra; tampoco edita perfiles de otra área',
	$fuera30 instanceof WP_Error && 'pka_alcance' === $fuera30->get_error_code() && is_int( $dentro30 )
	&& Trabajadores::guardar( array( 'dni' => '77000037', 'nombres' => 'X', 'apellidos' => 'Y', 'horario_id' => $hb26, 'area_otra' => 'Ventas' ), (int) $o30 ) instanceof WP_Error,
	wp_json_encode( array( $fuera30 instanceof WP_Error ? $fuera30->get_error_code() : $fuera30, $dentro30 instanceof WP_Error ? $dentro30->get_error_message() : $dentro30 ) )
);
$GLOBALS['menu']    = array();
$GLOBALS['submenu'] = array();
\Pekokis\Asistencia\WordPress\Admin\Menu::menu();
$slugs30 = array_column( $GLOBALS['submenu']['pka-dashboard'] ?? array(), 2 );
$comprobar( 'El menú muestra solo sus pantallas (Hoy, Solicitudes, Registros, Informe) y el Dashboard lo lleva a la primera',
	in_array( 'pka-asistencia', $slugs30, true ) && in_array( 'pka-registros', $slugs30, true ) && ! in_array( 'pka-dashboard', $slugs30, true ) && ! in_array( 'pka-pagos', $slugs30, true ) && ! in_array( 'pka-roles', $slugs30, true )
	&& ! $RO::pantallaPermitida( 'pka-resumen' ) && str_contains( $RO::primeraPantalla(), 'page=pka-asistencia' )
	&& 'Más' === \Pekokis\Asistencia\WordPress\GerenciaMovil::vista( 'pagos' )[0],
	wp_json_encode( $slugs30 )
);

wp_set_current_user( 1 );
$RO::guardar( array( 'nombre' => 'Supervisor de producción', 'modulos' => array( 'hoy' => 'si', 'registros' => 'ver' ), 'alcance' => 'todo' ), (string) $rol30 );
$u30 = get_userdata( $uid30 );
$comprobar( 'Al editar el rol se actualizan sus permisos: ahora todo el taller y solo ver', user_can( $u30, $C::VER_TODO ) && ! user_can( $u30, $C::APROBAR ) && user_can( $u30, $C::VER_EQUIPO ) );
$comprobar( 'Un rol en uso no se borra; al quitar el acceso se queda sin permisos y ya se puede borrar',
	$RO::borrar( (string) $rol30 ) instanceof WP_Error && true === $RO::quitar( $uid30 ) && ! user_can( get_userdata( $uid30 ), $C::VER_EQUIPO ) && null === $RO::delUsuario( $uid30 ) && true === $RO::borrar( (string) $rol30 )
);
$comprobar( 'Queda en la auditoría', 5 <= (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . Tablas::nombre( 'auditoria' ) . " WHERE accion LIKE 'rol.%'" ) ); // phpcs:ignore
$RO::guardar( array( 'nombre' => 'Contabilidad', 'modulos' => array( 'sueldos' => 'si', 'recibos' => 'si', 'informes' => 'si' ), 'alcance' => 'todo' ) );
$htmlR30 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaRoles::class, 'pintar' ) );
$_GET    = array( 'rol' => 'nuevo' );
$htmlN30 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaRoles::class, 'pintar' ) );
$_GET    = array();
$comprobar( 'Pantalla Roles y permisos: los roles con su resumen, dar acceso y el formulario con módulos y áreas',
	str_contains( $htmlR30, 'Contabilidad' ) && str_contains( $htmlR30, 'Dar acceso' ) && str_contains( $htmlN30, 'Qué partes del panel ve' ) && str_contains( $htmlN30, 'Solo las personas de estas áreas' ) && str_contains( $htmlN30, 'Solo a propósito' )
);
delete_option( $RO::OPCION );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $uid30 );
foreach ( array( $p30, $q30, $o30 ) as $x30 ) {
	Trabajadores::cesar( (int) $x30, $hoy, 'Prueba' );
}

// ---- 31. Filtros en reportes y dashboards (0.28.0).
WP_CLI::line( '31. Filtros: áreas, persona, cargo, horario, forma de pago y periodo' );
wp_set_current_user( 1 );
delete_user_meta( 1, \Pekokis\Asistencia\WordPress\Admin\Filtros::META );
$FI  = \Pekokis\Asistencia\WordPress\Admin\Filtros::class;
$a31 = Trabajadores::guardar( array( 'dni' => '77000038', 'nombres' => 'Filtro', 'apellidos' => 'Produccion', 'cargo' => 'Costurera', 'horario_id' => $hb26, 'areas' => array( 'Producción' ), 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$b31 = Trabajadores::guardar( array( 'dni' => '77000039', 'nombres' => 'Filtro', 'apellidos' => 'Ventas', 'cargo' => 'Vendedora', 'horario_id' => $hb26, 'area_otra' => 'Ventas', 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
\Pekokis\Asistencia\WordPress\Sueldos::agregar( (int) $b31, array( 'modo' => 'horas' ) + $tarifas );
$f31 = $FI::desde( array( 'f_areas' => array( 'produccion', 'No existe' ), 'f_pago' => 'raro' ) );
$comprobar( 'Los filtros toman el nombre del área sin importar tildes y descartan lo que no existe', array( 'Producción' ) === $f31['areas'] && '' === $f31['pago'] && 1 === $FI::cuantos( $f31 ) );
$ids31 = (array) $FI::ids( $f31 );
$pago31 = (array) $FI::ids( $FI::desde( array( 'f_pago' => 'horas' ) ) );
$cargo31 = (array) $FI::ids( $FI::desde( array( 'f_cargo' => 'costurera' ) ) );
$comprobar( 'Filtran por área, forma de pago y cargo; sin filtros no limitan',
	in_array( (int) $a31, $ids31, true ) && ! in_array( (int) $b31, $ids31, true ) && in_array( (int) $b31, $pago31, true ) && ! in_array( (int) $a31, $pago31, true )
	&& array( (int) $a31 ) === $cargo31 && null === $FI::ids( $FI::vacios() ) && array( (int) $a31 ) === $FI::alcance( array( (int) $a31, (int) $b31 ), $f31 ) && 'Solo el área Producción' === $FI::resumen( $f31 )
);
$_GET = array( 'f' => '1', 'f_areas' => array( 'Producción' ), 'f_persona' => (string) $a31 );
$FI::actuales();
$_GET = array();
$guard31 = $FI::actuales();
$_GET = array( 'f' => '0' );
$FI::actuales();
$_GET = array();
$comprobar( 'Se recuerdan al pasar de una pantalla a otra (sin la persona) y "Quitar filtros" los borra', array( 'Producción' ) === $guard31['areas'] && 0 === $guard31['persona'] && 0 === $FI::cuantos( $FI::actuales() ) );

$_GET   = array( 'f' => '1', 'f_areas' => array( 'Producción' ) );
$htmlD31 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaDashboard::class, 'pintar' ) );
$_GET   = array();
$htmlE31 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaExportar::class, 'pintar' ) );
$_GET   = array( 'f' => '0' );
$FI::actuales();
$_GET   = array();
$comprobar( 'La barra sale en el Dashboard e Informes, con el chip de lo filtrado y las descargas con los filtros',
	str_contains( $htmlD31, 'Aplicar filtros' ) && str_contains( $htmlD31, 'Solo el área Producción' ) && str_contains( $htmlE31, 'f_areas' ) && str_contains( $htmlE31, 'Por fechas' )
);
$ay31  = \Pekokis\Asistencia\WordPress\Jornadas::ayer();
$de31  = ( new DateTimeImmutable( $ay31 ) )->modify( '-40 days' )->format( 'Y-m-d' );
$RP    = \Pekokis\Asistencia\WordPress\Reportes::class;
$res31 = $RP::datos( 'resumen', substr( $ay31, 0, 7 ), null, array( $de31, $ay31 ), 'Solo el área Producción' );
$dia31 = $RP::datos( 'diario', substr( $ay31, 0, 7 ), null, array( $ay31, $ay31 ) );
$rec31 = $RP::datos( 'recibos', substr( $ay31, 0, 7 ), null, array( $de31, $ay31 ) );
$xls31 = $RP::excel( 'extra', substr( $ay31, 0, 7 ), null, 'Prueba', array( $de31, $ay31 ), 'Solo el área Producción' );
$comprobar( 'Informes por fechas: el título dice el periodo, el diario trae solo esos días, los recibos siguen por mes y el Excel lleva los filtros',
	str_contains( $res31['titulo'], 'del ' ) && 'Solo el área Producción' === $res31['filtros'] && $res31['filas']
	&& ! array_filter( $dia31['filas'], static fn( $f ) => $f[0] !== $ay31 ) && ! str_contains( $rec31['titulo'], 'del ' ) && str_contains( $xls31['nombre'], '-a-' ),
	wp_json_encode( array( $res31['titulo'], count( $res31['filas'] ), $rec31['titulo'], $xls31['nombre'] ) )
);
$EX = \Pekokis\Asistencia\WordPress\Admin\PantallaExportar::class;
$_GET = array( 'desde' => $ay31, 'hasta' => $de31 );
$mal31 = $EX::rangoPedido();
$_GET = array( 'desde' => $de31, 'hasta' => ( new DateTimeImmutable( $hoy ) )->modify( '+5 days' )->format( 'Y-m-d' ) );
$fut31 = $EX::rangoPedido();
$_GET = array( 'desde' => $de31, 'hasta' => $ay31 );
$ok31 = $EX::rangoPedido();
$_GET = array();
// Una descarga por fechas queda en "Descargas recientes" sin tumbar la pantalla (0.32.1).
\Pekokis\Asistencia\WordPress\Auditoria::registrar( 'reporte.descargar', 'registro', null, null, array( 'reporte' => 'Resumen mensual por persona', 'mes' => 'del 01/11/2026 al 30/11/2026', 'formato' => 'Excel' ) );
\Pekokis\Asistencia\WordPress\Auditoria::registrar( 'reporte.descargar', 'registro', null, null, array( 'reporte' => 'Horas extra', 'mes' => '2026-11', 'periodo' => 'del 01/11/2026 al 15/11/2026', 'formato' => 'Excel' ) );
$rec31 = \Pekokis\Asistencia\WordPress\Reportes::recientes();
$comprobar( 'Descargas recientes muestra las de periodo por fechas (también las guardadas con el formato anterior)',
	str_contains( $rec31[0]['titulo'], 'del 01/11/2026 al 15/11/2026' ) && str_contains( $rec31[1]['titulo'], 'del 01/11/2026 al 30/11/2026' ) && str_contains( $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaExportar::class, 'pintar' ) ), 'Descargas recientes' ),
	wp_json_encode( array_slice( $rec31, 0, 2 ) )
);
$comprobar( 'El periodo pide las dos fechas en orden, hasta hoy', $mal31 instanceof WP_Error && $fut31 instanceof WP_Error && array( $de31, $ay31 ) === $ok31 );
Trabajadores::cesar( (int) $a31, $hoy, 'Prueba' );
Trabajadores::cesar( (int) $b31, $hoy, 'Prueba' );

// ---- 32. Días de evento (0.29.0).
WP_CLI::line( '32. Días de evento' );
wp_set_current_user( 1 );
$EV  = \Pekokis\Asistencia\WordPress\Eventos::class;
$e32 = Trabajadores::guardar( array( 'dni' => '77000040', 'nombres' => 'Va Al', 'apellidos' => 'Evento', 'horario_id' => $hb26, 'areas' => array( 'Producción' ), 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'creado_en' => '2026-01-05 12:00:00' ), array( 'id' => (int) $e32 ) );
$hoyL32 = wp_date( 'Y-m-d', null, \Pekokis\Asistencia\WordPress\Ajustes::zona() );
$comprobar( 'Un evento pide nombre, fecha que no haya pasado y quiénes van',
	$EV::crear( array( 'nombre' => '', 'fecha' => $hoyL32, 'personas' => array( (int) $e32 ) ) ) instanceof WP_Error
	&& $EV::crear( array( 'nombre' => 'Feria', 'fecha' => ( new DateTimeImmutable( $hoyL32 ) )->modify( '-1 day' )->format( 'Y-m-d' ), 'personas' => array( (int) $e32 ) ) ) instanceof WP_Error
	&& $EV::crear( array( 'nombre' => 'Feria', 'fecha' => $hoyL32, 'entrada' => '09:00', 'salida' => '19:30' ) ) instanceof WP_Error
	&& $EV::crear( array( 'nombre' => 'Feria', 'fecha' => $hoyL32, 'personas' => array( (int) $e32 ), 'entrada' => '18:00', 'salida' => '10:00' ) ) instanceof WP_Error
);
$ev32 = $EV::crear( array( 'nombre' => 'Feria escolar', 'fecha' => $hoyL32, 'entrada' => '09:00', 'salida' => '19:30', 'personas' => array( (int) $e32 ), 'nota' => 'Stand 12' ) );
$porArea32 = $EV::crear( array( 'nombre' => 'Inventario', 'fecha' => ( new DateTimeImmutable( $hoyL32 ) )->modify( '+3 days' )->format( 'Y-m-d' ), 'entrada' => '09:00', 'salida' => '19:30', 'areas' => array( 'Producción' ) ) );
$comprobar( 'Se registra para personas o para un área entera', is_int( $ev32 ) && is_int( $porArea32 ) && in_array( (int) $e32, $EV::personas( (int) $porArea32 ), true ) && count( $EV::personas( (int) $porArea32 ) ) === count( \Pekokis\Asistencia\WordPress\Admin\FiltroArea::aplicar( Trabajadores::listar(), 'Producción' ) ) );
$CM::marcaManual( (int) $e32, $hoyL32, '10:40', $A::ENTRADA, null, 'Llegó tarde al stand' );
$h32  = \Pekokis\Asistencia\WordPress\Horarios::deTrabajador( Trabajadores::buscar( (int) $e32 ), $hoyL32 );
$j32  = \Pekokis\Asistencia\WordPress\Jornadas::delRango( array( Trabajadores::buscar( (int) $e32 ) ), $hoyL32, $hoyL32 )[ (int) $e32 ][ $hoyL32 ] ?? null;
$t32  = \Pekokis\Asistencia\WordPress\Tardanzas::delDia( (int) $e32, $hoyL32 );
$comprobar( 'Ese día cuenta su horario: sin tardanza, sin extra ni comida descontada (o nada si es su día libre)',
	$j32 && 'Feria escolar' === $j32->evento && 0 === $j32->minutosTardanza && 0 === $j32->minutosExtra
	&& ( $h32->laborable ? $j32->minutosEsperados === $j32->minutosTrabajados : 0 === $j32->minutosTrabajados )
	&& ( null === $t32 || \Pekokis\Asistencia\WordPress\Tardanzas::VIGENTE !== $t32['estado'] ),
	$j32 ? wp_json_encode( array( $j32->estado, $j32->minutosTrabajados, $j32->minutosEsperados, $j32->minutosTardanza, $t32 ) ) : 'null'
);
$hoyD32 = \Pekokis\Asistencia\WordPress\Admin\PantallaHoy::datos();
$fila32 = array_values( array_filter( $hoyD32['filas'], static fn( $f ) => (int) $f['t']['id'] === (int) $e32 ) )[0] ?? null;
$comprobar( 'Asistencia de hoy lo muestra en el evento, no como falta ni tardanza', $fila32 && \Pekokis\Asistencia\Nucleo\ResumenDia::JUSTIFICADO === $fila32['r']->situacion && str_contains( $fila32['r']->detalle, 'Feria escolar' ), $fila32 ? $fila32['r']->situacion : 'sin fila' );
$comprobar( 'Anular el evento vuelve a contar sus marcas reales', true === $EV::anular( (int) $ev32, 'Se suspendió' ) && '' === ( \Pekokis\Asistencia\WordPress\Jornadas::delRango( array( Trabajadores::buscar( (int) $e32 ) ), $hoyL32, $hoyL32 )[ (int) $e32 ][ $hoyL32 ]->evento ?? 'x' ) && $EV::anular( (int) $ev32, 'otra vez' ) instanceof WP_Error );
// Un evento de hace unos días (registrado antes): sin faltas en el seguimiento.
$p32 = ( new DateTimeImmutable( $hoy ) )->modify( '-2 days' )->format( 'Y-m-d' );
$wpdb->insert( Tablas::nombre( 'eventos' ), array( 'nombre' => 'Evento pasado', 'fecha' => $p32, 'estado' => 'vigente', 'creado_por' => 1, 'creado_en' => gmdate( 'Y-m-d H:i:s' ) ) );
$wpdb->insert( Tablas::nombre( 'evento_personas' ), array( 'evento_id' => (int) $wpdb->insert_id, 'trabajador_id' => (int) $e32 ) );
$seg32 = array_map( static fn( $p ) => $p['dia'], \Pekokis\Asistencia\WordPress\Seguimiento::pendientes( array( (int) $e32 ), $hoy ) );
$comprobar( 'El día del evento no sale como falta en el seguimiento', ! in_array( $p32, $seg32, true ), wp_json_encode( $seg32 ) );
// Un evento en su día libre (el domingo pasado): cuenta el horario del evento menos la comida.
$dom32 = ( new DateTimeImmutable( $hoy ) )->modify( 'last sunday' )->format( 'Y-m-d' );
$wpdb->insert( Tablas::nombre( 'eventos' ), array( 'nombre' => 'Feria de domingo', 'fecha' => $dom32, 'entrada' => '10:00:00', 'salida' => '18:00:00', 'comida_min' => 60, 'estado' => 'vigente', 'creado_por' => 1, 'creado_en' => gmdate( 'Y-m-d H:i:s' ) ) );
$wpdb->insert( Tablas::nombre( 'evento_personas' ), array( 'evento_id' => (int) $wpdb->insert_id, 'trabajador_id' => (int) $e32 ) );
$jd32 = \Pekokis\Asistencia\WordPress\Jornadas::delRango( array( Trabajadores::buscar( (int) $e32 ) ), $dom32, $dom32 )[ (int) $e32 ][ $dom32 ] ?? null;
$hd32 = \Pekokis\Asistencia\WordPress\Horarios::deTrabajador( Trabajadores::buscar( (int) $e32 ), $dom32 );
$comprobar( 'Si el evento cae en su día libre, cuenta el horario del evento menos la comida (como horas de ese día)',
	$jd32 && 'Feria de domingo' === $jd32->evento && ( $hd32->laborable ? $jd32->minutosEsperados === $jd32->minutosTrabajados : ( 420 === $jd32->minutosTrabajados && 420 === $jd32->minutosDomingo ) ),
	$jd32 ? wp_json_encode( array( $hd32->laborable, $jd32->minutosTrabajados, $jd32->minutosDomingo ) ) : 'null'
);
$comprobar( 'Queda en la auditoría', 2 <= (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . Tablas::nombre( 'auditoria' ) . " WHERE accion LIKE 'evento.%'" ) ); // phpcs:ignore
$htmlE32 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaEventos::class, 'pintar' ) );
$comprobar( 'Pantalla Eventos: registrar con su horario y la lista con su estado', str_contains( $htmlE32, '+ Nuevo evento' ) && str_contains( $htmlE32, 'Horario del evento' ) && str_contains( $htmlE32, 'Toda el área Producción' ) && str_contains( $htmlE32, 'Inventario' ) && str_contains( $htmlE32, '09:00 a 19:30' ) && str_contains( $htmlE32, 'Anulado' ) );
$EV::anular( (int) $porArea32, 'Prueba' );
Trabajadores::cesar( (int) $e32, $hoy, 'Prueba' );

// ---- 33. Cambio de feriado (0.30.0).
WP_CLI::line( '33. Cambio de feriado' );
wp_set_current_user( 1 );
$FC  = \Pekokis\Asistencia\WordPress\FeriadoCambios::class;
$HO  = \Pekokis\Asistencia\WordPress\Horarios::class;
$f33 = Trabajadores::guardar( array( 'dni' => '77000041', 'nombres' => 'Cambia', 'apellidos' => 'Feriado', 'horario_id' => $hb26, 'areas' => array( 'Producción' ), 'cumpleanos_dia' => '1', 'cumpleanos_mes' => '1' ) );
$t33 = Trabajadores::buscar( (int) $f33 );
$hoyL33 = wp_date( 'Y-m-d', null, \Pekokis\Asistencia\WordPress\Ajustes::zona() );
$lab33  = static function ( string $desde, int $saltar ) use ( $HO, $hb26 ): string {
	for ( $d = new DateTimeImmutable( $desde ); ; $d = $d->modify( '+1 day' ) ) {
		$x = $d->format( 'Y-m-d' );
		if ( $HO::delDiaBase( $hb26, $x )->laborable && '' === \Pekokis\Asistencia\WordPress\Calendario::descripcion( $x ) && --$saltar < 0 ) {
			return $x;
		}
	}
};
$F33 = $lab33( ( new DateTimeImmutable( $hoyL33 ) )->modify( '+3 days' )->format( 'Y-m-d' ), 0 );
$D33 = $lab33( ( new DateTimeImmutable( $F33 ) )->modify( '+1 day' )->format( 'Y-m-d' ), 2 );
$libre33 = ( new DateTimeImmutable( $F33 ) )->modify( 'next sunday' )->format( 'Y-m-d' );
\Pekokis\Asistencia\WordPress\Calendario::agregar( $F33, 'Feriado de prueba 33', 'feriado' );
$err33 = static fn( $r ): array => $r instanceof WP_Error ? (array) ( $r->get_error_data()['errores'] ?? array() ) : array();
$comprobar( 'El pedido valida: un feriado de verdad y futuro, y otro día laborable que no sea feriado',
	isset( $err33( $FC::pedir( $t33, $D33, ( new DateTimeImmutable( $D33 ) )->modify( '+1 day' )->format( 'Y-m-d' ) ) )['feriado'] )
	&& isset( $err33( $FC::pedir( $t33, $F33, $F33 ) )['dia'] )
	&& ( $HO::delDiaBase( $hb26, $libre33 )->laborable || isset( $err33( $FC::pedir( $t33, $F33, $libre33 ) )['dia'] ) )
);
$antes33 = \Pekokis\Asistencia\WordPress\Admin\PantallaSolicitudes::pendientes();
$p33     = $FC::pedir( $t33, $F33, $D33, 'Viaje familiar' );
$app33   = $FC::paraApp( $t33 );
$fila33  = array_values( array_filter( $app33['feriados'], static fn( $f ) => $f['fecha'] === $F33 ) )[0] ?? array();
$comprobar( 'Se pide (queda por aprobar, cuenta en Solicitudes) y no se repite para el mismo feriado',
	is_int( $p33 ) && 'pendiente' === $app33['cambios'][0]['estado'] && $app33['cambios'][0]['puede_cancelar'] && false === ( $fila33['puede'] ?? true )
	&& $antes33 + 1 === \Pekokis\Asistencia\WordPress\Admin\PantallaSolicitudes::pendientes() && isset( $err33( $FC::pedir( $t33, $F33, $lab33( $D33, 1 ) ) )['feriado'] ),
	wp_json_encode( array( $p33 instanceof WP_Error ? $p33->get_error_data() : $p33, $fila33 ) )
);
$htmlS33 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaSolicitudes::class, 'pintar' ) );
$comprobar( 'Gerencia lo ve en Solicitudes con Aprobar y Rechazar', str_contains( $htmlS33, 'Cambios de feriado' ) && str_contains( $htmlS33, 'Feriado, Cambia' ) && str_contains( $htmlS33, 'value="aprobar"' ) );
$comprobar( 'Rechazar pide motivo', $FC::rechazar( (int) $p33, ' ' ) instanceof WP_Error );
$apr33 = $FC::aprobar( (int) $p33 );
$hF33  = $HO::deTrabajador( $t33, $F33 );
$hD33  = $HO::deTrabajador( $t33, $D33 );
$comprobar( 'Aprobado: el feriado es día normal de trabajo y el día elegido queda libre como su feriado',
	true === $apr33 && $hF33->laborable && ! $hF33->feriado && ! $hD33->laborable && $hD33->feriado && str_contains( $hD33->descanso, 'Feriado cambiado' )
	&& ! $HO::deTrabajador( Trabajadores::buscar( $id2 ), $F33 )->laborable,
	wp_json_encode( array( $apr33 instanceof WP_Error ? $apr33->get_error_message() : $apr33, $hF33->laborable, $hD33->descanso ) )
);
$comprobar( 'Anular lo deshace', true === $FC::anular( (int) $p33, 'Se necesita ese día' ) && ! $HO::deTrabajador( $t33, $F33 )->laborable && $HO::deTrabajador( $t33, $D33 )->laborable );
$q33 = $FC::pedir( $t33, $F33, $D33 );
$comprobar( 'La persona puede cancelar su pedido mientras no se revise', is_int( $q33 ) && true === $FC::cancelar( (int) $q33, (int) $f33 ) && $FC::cancelar( (int) $q33, (int) $f33 ) instanceof WP_Error );
$comprobar( 'Queda en la auditoría', 5 <= (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . Tablas::nombre( 'auditoria' ) . " WHERE accion LIKE 'feriado.%'" ) ); // phpcs:ignore
\Pekokis\Asistencia\WordPress\Calendario::quitar( $F33 );
Trabajadores::cesar( (int) $f33, $hoy, 'Prueba' );

// ---- 34. Calendario de cumpleaños (0.31.0).
WP_CLI::line( '34. Cumpleaños' );
wp_set_current_user( 1 );
$CU    = \Pekokis\Asistencia\WordPress\Cumpleanos::class;
$zon34 = \Pekokis\Asistencia\WordPress\Ajustes::zona();
$hoy34 = new DateTimeImmutable( wp_date( 'Y-m-d', null, $zon34 ) );
$man34 = $hoy34->modify( '+1 day' );
$cd34  = static fn( DateTimeImmutable $d ): array => array( 'cumple_dia' => $d->format( 'j' ), 'cumple_mes' => $d->format( 'n' ) );
$base34 = array( 'horario_id' => $hb26, 'areas' => array( 'Producción' ) );
$a34 = Trabajadores::guardar( array( 'dni' => '77000042', 'nombres' => 'Celebra', 'apellidos' => 'Manana Prueba' ) + $cd34( $man34 ) + $base34 );
$b34 = Trabajadores::guardar( array( 'dni' => '77000043', 'nombres' => 'Oculta', 'apellidos' => 'Manana Prueba' ) + $cd34( $man34 ) + $base34 );
$c34 = Trabajadores::guardar( array( 'dni' => '77000044', 'nombres' => 'Cumple', 'apellidos' => 'Hoy Prueba' ) + $cd34( $hoy34 ) + $base34 );
$d34 = Trabajadores::guardar( array( 'dni' => '77000045', 'nombres' => 'Bisiesto', 'apellidos' => 'Prueba', 'cumple_dia' => '29', 'cumple_mes' => '2' ) + $base34 );
$CU::mostrar( (int) $b34, false );
$vis34 = array_column( $CU::delMes( $man34->format( 'Y-m' ), true ), 'id' );
$tod34 = array_column( $CU::delMes( $man34->format( 'Y-m' ), false ), 'id' );
$feb34 = array_values( array_filter( $CU::delMes( '2027-02', false ), static fn( $p ) => $p['id'] === (int) $d34 ) )[0] ?? array();
$comprobar( 'El calendario muestra a quien no lo ocultó; gerencia ve a todos; el 29 de febrero se celebra el 28 si el año no es bisiesto',
	in_array( (int) $a34, $vis34, true ) && ! in_array( (int) $b34, $vis34, true ) && in_array( (int) $b34, $tod34, true ) && 28 === ( $feb34['dia'] ?? 0 )
	&& 29 === ( array_values( array_filter( $CU::delMes( '2028-02', false ), static fn( $p ) => $p['id'] === (int) $d34 ) )[0]['dia'] ?? 0 )
);
$aj34 = get_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array() );
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'avisos_activos' => array( 'cumpleanos' ) ) + $aj34 );
$NO = \Pekokis\Asistencia\WordPress\Notificaciones::class;
$cl34 = static fn(): int => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'avisos' ) . ' WHERE clave IN (%s, %s, %s)', 'cumple|' . $a34 . '|' . $man34->format( 'Y-m-d' ), 'cumple|' . $b34 . '|' . $man34->format( 'Y-m-d' ), 'cumple|' . $c34 . '|' . $man34->format( 'Y-m-d' ) ) ); // phpcs:ignore
$NO::revisarCumpleanos( new DateTimeImmutable( $hoy34->format( 'Y-m-d' ) . ' 07:30', $zon34 ), $zon34 );
$antes8 = $cl34();
$NO::revisarCumpleanos( new DateTimeImmutable( $hoy34->format( 'Y-m-d' ) . ' 09:00', $zon34 ), $zon34 );
$NO::revisarCumpleanos( new DateTimeImmutable( $hoy34->format( 'Y-m-d' ) . ' 15:00', $zon34 ), $zon34 );
$comprobar( 'A gerencia le avisa el día anterior (desde las 8, una vez, también de quien lo ocultó)', 0 === $antes8 && 2 === $cl34(), (string) $cl34() );
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, $aj34 );
$tk34 = \Pekokis\Asistencia\WordPress\Temporales::guardar( 'ticket', array( 'trabajador_id' => (int) $c34 ), 600 );
[ $st34, $r34 ] = $api( 'POST', 'yo/cumpleanos', array( 'ticket' => $tk34, 'mes' => $man34->format( 'Y-m' ) ) );
$nom34 = implode( ' ', array_map( static fn( $d ) => implode( ' ', array_column( $d['personas'], 'nombre' ) ), $r34['dias'] ?? array() ) );
$comprobar( 'En la app: el calendario del mes sin quien lo ocultó, y su opción de mostrarlo', 200 === $st34 && str_contains( $nom34, 'Celebra Manana' ) && ! str_contains( $nom34, 'Oculta' ) && true === $r34['visible'] && true === $r34['tengo'], wp_json_encode( $r34 ) );
[ $st34b, $r34b ] = $api( 'POST', 'yo/cumpleanos', array( 'ticket' => $tk34, 'visible' => '0' ) );
$comprobar( 'La persona oculta el suyo desde la app (queda en la auditoría)', 200 === $st34b && false === $r34b['visible'] && 1 === (int) Trabajadores::buscar( (int) $c34 )['cumple_oculto'] && 1 <= (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . Tablas::nombre( 'auditoria' ) . " WHERE accion = 'trabajador.cumple_visible'" ) ); // phpcs:ignore
$CU::mostrar( (int) $c34, true );
$_GET    = array( 'mes' => $man34->format( 'Y-m' ) );
$htmlC34 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaCumpleanos::class, 'pintar' ) );
$_GET    = array();
$htmlD34 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaDashboard::class, 'pintar' ) );
$comprobar( 'En el panel: el calendario con la marca "oculto" y la tarjeta de los próximos 7 días en el Dashboard',
	str_contains( $htmlC34, 'Oculta Manana' ) && str_contains( $htmlC34, '>oculto<' ) && str_contains( $htmlD34, 'próximos 7 días' ) && str_contains( $htmlD34, 'Celebra Manana' )
);
$comprobar( 'El aviso de datos personales menciona el cumpleaños y cómo ocultarlo', str_contains( \Pekokis\Asistencia\WordPress\Aviso::texto(), 'calendario de cumpleaños' ) );
foreach ( array( $a34, $b34, $c34, $d34 ) as $x34 ) {
	Trabajadores::cesar( (int) $x34, $hoy, 'Prueba' );
}

// ---- 35. "Ver como" y el enlace del perfil con su cuenta (0.33.0).
WP_CLI::line( '35. Ver como y enlace del perfil' );
wp_set_current_user( 1 );
$VC = \Pekokis\Asistencia\WordPress\VerComo::class;
$PT = \Pekokis\Asistencia\WordPress\Admin\PantallaTrabajadores::class;
delete_option( $RO::OPCION );
$rol35   = $RO::guardar( array( 'nombre' => 'Control y personas', 'modulos' => array( 'hoy' => 'si', 'registros' => 'cambiar', 'horarios' => 'si', 'ausencias' => 'si', 'personas' => 'si', 'auditoria' => 'si' ), 'alcance' => 'todo' ) );
$datos35 = array( 'dni' => '77000051', 'nombres' => 'Mira', 'apellidos' => 'Control', 'horario_id' => $hb26, 'areas' => array( 'Producción' ) );
$p35     = Trabajadores::guardar( $datos35 );
$asig35  = \Pekokis\Asistencia\WordPress\Admin\PantallaRoles::asignarPersona( 't:' . $p35, (string) $rol35, 'mira35@example.test' );
$uid35   = (int) Trabajadores::buscar( (int) $p35 )['user_id'];
$enlace  = static fn(): int => (int) Trabajadores::buscar( (int) $p35 )['user_id'];
$_GET    = array( 'vista' => 'editar', 'id' => $p35 );
$htmlA35 = $dibujar( array( $PT, 'pintar' ) );
$_GET    = array();
$comprobar( 'El perfil de alguien con rol muestra su cuenta elegida en "Usuario de wp-admin"',
	true === $asig35 && $uid35 && 1 === preg_match( '/<option value="' . $uid35 . '"\s+selected/', $htmlA35 )
);
Trabajadores::guardar( array( 'cargo' => 'Costura' ) + $datos35, (int) $p35, 'Sin el campo' );
$sin35 = $enlace();
Trabajadores::guardar( array( 'cargo' => 'Corte', 'user_id' => $uid35 ) + $datos35, (int) $p35, 'Con el campo' );
$con35 = $enlace();
wp_set_current_user( $uid35 );
Trabajadores::guardar( array( 'cargo' => 'Control', 'user_id' => 0 ) + $datos35, (int) $p35, 'Intenta soltarse' );
$_GET    = array( 'vista' => 'editar', 'id' => $p35 );
$htmlB35 = $dibujar( array( $PT, 'pintar' ) );
$_GET    = array();
$comprobar( 'Guardar el perfil no borra el enlace, y la propia persona no puede quitárselo (solo el administrador)',
	$uid35 === $sin35 && $uid35 === $con35 && $uid35 === $enlace() && 'Control' === Trabajadores::buscar( (int) $p35 )['cargo'] && Trabajadores::esPropio( (int) $p35 ) && ! str_contains( $htmlB35, 'name="user_id"' ) && str_contains( $htmlB35, 'Solo lo cambia el administrador' )
);

// Lo propio se ve, pero sin botones; y aunque llegue la petición, el servidor la rechaza (0.33.1).
wp_set_current_user( 1 );
$ay35    = ( new DateTimeImmutable( $hoy ) )->modify( '-1 day' )->format( 'Y-m-d' );
$ant35   = ( new DateTimeImmutable( $hoy ) )->modify( '-2 days' )->format( 'Y-m-d' );
$otro35  = Trabajadores::guardar( array( 'dni' => '77000052', 'nombres' => 'Otra', 'apellidos' => 'Persona', 'horario_id' => $hb26 ) );
$sol35   = array();
$rev35   = array();
foreach ( array( (int) $p35, (int) $otro35 ) as $tid35 ) {
	$entrar( $tid35, $ay35, '09:00' );
	$sol35[ $tid35 ] = \Pekokis\Asistencia\WordPress\Correcciones::solicitar( $tid35, $ay35, '19:00', \Pekokis\Asistencia\Nucleo\Accion::FIN_JORNADA, 'fin_jornada', 'Olvidé marcar' );
	$rev35[ $tid35 ] = \Pekokis\Asistencia\WordPress\Marcas::registrar( array( 'trabajador_id' => $tid35, 'tipo' => \Pekokis\Asistencia\Nucleo\TipoMarca::ENTRADA, 'motivo_clave' => null, 'nota' => '', 'marcado' => new DateTimeImmutable( $ant35 . ' 09:00', new DateTimeZone( 'America/Lima' ) ), 'prueba' => \Pekokis\Asistencia\Nucleo\PruebaPresencia::WIFI, 'requiere_revision' => true, 'dispositivo_id' => null, 'credencial_id' => null, 'pantalla_id' => null, 'origen' => 'trabajador' ) );
}
wp_set_current_user( $uid35 );
$PDia    = \Pekokis\Asistencia\WordPress\Admin\PantallaDia::class;
$PHoy    = \Pekokis\Asistencia\WordPress\Admin\PantallaHoy::class;
$htmlS35 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaSolicitudes::class, 'pintar' ) );
$dia35   = static function ( int $tid ) use ( $dibujar, $PDia, $ay35 ): string {
	$_GET = array( 'trabajador' => $tid, 'dia' => $ay35 );
	$html = $dibujar( array( $PDia, 'pintar' ) );
	$_GET = array();
	return $html;
};
$mio35   = $dia35( (int) $p35 );
$ajeno35 = $dia35( (int) $otro35 );
$comprobar( 'Solicitudes: en lo propio no salen Aprobar ni Rechazar; en lo de los demás sí',
	str_contains( $htmlS35, 'Es tuya: la decide otra persona.' ) && str_contains( $htmlS35, 'Es tuya: la revisa otra persona.' )
	&& ! str_contains( $htmlS35, 'name="correccion" value="' . $sol35[ $p35 ] . '"' ) && str_contains( $htmlS35, 'name="correccion" value="' . $sol35[ $otro35 ] . '"' )
	&& ! str_contains( $htmlS35, 'name="marca" value="' . $rev35[ $p35 ] . '"' ) && str_contains( $htmlS35, 'name="marca" value="' . $rev35[ $otro35 ] . '"' )
);
$comprobar( 'El día propio se mira, sin Anular ni marca manual; el de los demás se corrige',
	str_contains( $mio35, 'Son tus marcas' ) && ! str_contains( $mio35, 'pka_anular_marca' ) && ! str_contains( $mio35, 'pka_marca_manual' )
	&& ! str_contains( $ajeno35, 'Son tus marcas' ) && str_contains( $ajeno35, 'pka_anular_marca' ) && str_contains( $ajeno35, 'pka_marca_manual' )
);
$alto35   = static function (): void {
	throw new RuntimeException( 'redirige' );
};
$enviar35 = static function ( callable $f, string $accion, array $datos ) use ( $alto35 ): void {
	$_POST    = $datos + array( '_wpnonce' => wp_create_nonce( $accion ) );
	$_REQUEST = $_POST;
	add_filter( 'wp_redirect', $alto35, 1 ); // Antes que el aviso de WP-CLI.
	try {
		$f();
	} catch ( RuntimeException $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
	}
	remove_filter( 'wp_redirect', $alto35, 1 );
	$_POST    = array();
	$_REQUEST = array();
};
foreach ( array( (int) $p35, (int) $otro35 ) as $tid35 ) {
	$enviar35( array( $PDia, 'resolver' ), 'pka_resolver_correccion', array( 'correccion' => $sol35[ $tid35 ], 'decision' => 'aprobar', 'nota' => '' ) );
	$enviar35( array( $PHoy, 'revisar' ), 'pka_revisar_marca', array( 'marca' => $rev35[ $tid35 ], 'decision' => 'aprobada', 'nota' => '' ) );
}
$quedanS35 = array_map( 'intval', array_column( \Pekokis\Asistencia\WordPress\Correcciones::pendientes( null ), 'id' ) );
$quedanR35 = array_map( 'intval', array_column( \Pekokis\Asistencia\WordPress\Revisiones::pendientes( null ), 'id' ) );
$comprobar( 'Si la petición llega igual, el servidor rechaza lo propio y acepta lo de los demás',
	in_array( (int) $sol35[ $p35 ], $quedanS35, true ) && ! in_array( (int) $sol35[ $otro35 ], $quedanS35, true )
	&& in_array( (int) $rev35[ $p35 ], $quedanR35, true ) && ! in_array( (int) $rev35[ $otro35 ], $quedanR35, true ),
	wp_json_encode( array( $sol35, $quedanS35, $rev35, $quedanR35 ) )
);
Trabajadores::cesar( (int) $otro35, $hoy, 'Prueba' );

$comprobar( 'Ver como: se miran las pantallas de Asistencia y /gerencia/; guardar, descargar, el perfil y WordPress se detienen',
	'mostrar' === $VC::decidir( 'GET', true, 'admin.php', 'pka-registros', '', false )
	&& 'mostrar' === $VC::decidir( 'GET', false, 'index.php', '', '', true )
	&& 'inicio' === $VC::decidir( 'GET', true, 'index.php', '', '', false )
	&& 'nada' === $VC::decidir( 'POST', true, 'admin-post.php', '', $VC::ACCION, false )
	&& 'nada' === $VC::decidir( 'GET', false, 'index.php', '', '', false )
	&& array( 'detener' ) === array_values( array_unique( array(
		$VC::decidir( 'POST', true, 'admin-post.php', '', 'pka_editar_dia', false ),
		$VC::decidir( 'GET', true, 'admin-post.php', '', 'pka_enlace_activacion', false ),
		$VC::decidir( 'POST', true, 'admin.php', 'pka-registros', '', false ),
		$VC::decidir( 'GET', true, 'admin.php', 'wp-mail-smtp', '', false ),
		$VC::decidir( 'GET', true, 'profile.php', '', '', false ),
		$VC::decidir( 'GET', true, 'users.php', '', '', false ),
		$VC::decidir( 'POST', false, 'index.php', '', '', true ),
	) ) )
);

$comprobar( 'Ver como: quien no es administrador no puede usarlo', $VC::iniciar( 1 ) instanceof WP_Error && $VC::iniciar( $uid35 ) instanceof WP_Error );
wp_set_current_user( 1 );
$sinSesion35 = $VC::iniciar( $uid35 );
$ses35       = WP_Session_Tokens::get_instance( 1 );
$tok35       = $ses35->create( time() + HOUR_IN_SECONDS );
$cookie35    = $_COOKIE[ LOGGED_IN_COOKIE ] ?? null;

$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( 1, time() + HOUR_IN_SECONDS, 'logged_in', $tok35 );
$comprobar( 'Ver como: pide una sesión de navegador y no vale para otro administrador', $sinSesion35 instanceof WP_Error && $VC::iniciar( 1 ) instanceof WP_Error && null === $VC::vigente() );

$ini35 = $VC::iniciar( $uid35 );
$vig35 = $VC::vigente();
$otra  = WP_Session_Tokens::get_instance( 1 );
$tokB  = $otra->create( time() + HOUR_IN_SECONDS );
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( 1, time() + HOUR_IN_SECONDS, 'logged_in', $tokB );
$enOtro35 = $VC::vigente();
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( 1, time() + HOUR_IN_SECONDS, 'logged_in', $tok35 );
$comprobar( 'Ver como: la vista queda en ese navegador, no en los otros, y se anota en la auditoría a nombre del administrador',
	true === $ini35 && $vig35 && $uid35 === $vig35->ID && null === $enOtro35
	&& 1 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'auditoria' ) . " WHERE accion = 'rol.ver_como' AND actor_user_id = 1 AND entidad_id = %d", $p35 ) ) // phpcs:ignore
);

update_user_meta( $uid35, \Pekokis\Asistencia\WordPress\Admin\Filtros::META, array( 'cargo' => 'Suyo' ) );
$VC::mostrarComo( $vig35 );
$GLOBALS['menu']    = array();
$GLOBALS['submenu'] = array();
\Pekokis\Asistencia\WordPress\Admin\Menu::menu();
$slugs35 = array_column( $GLOBALS['submenu']['pka-dashboard'] ?? array(), 2 );
$franja  = $dibujar( array( $VC, 'franja' ) );
$comprobar( 'Ver como: sale el menú de esa persona, sin sueldos ni ajustes, y la franja dice de quién es la vista',
	$VC::activo() && 1 === $VC::actor() && $uid35 === get_current_user_id() && ! current_user_can( 'manage_options' ) && ! current_user_can( $C::VER_SUELDOS )
	&& in_array( 'pka-registros', $slugs35, true ) && in_array( 'pka-trabajadores', $slugs35, true ) && ! in_array( 'pka-dashboard', $slugs35, true ) && ! in_array( 'pka-ajustes', $slugs35, true ) && ! in_array( 'pka-sueldos', $slugs35, true )
	&& str_contains( $franja, 'Mira Control' ) && str_contains( $franja, 'Control y personas' ) && str_contains( $franja, 'Salir de la vista' ),
	wp_json_encode( $slugs35 )
);
$_GET = array( 'f' => '1', 'f_cargo' => 'Costura' );
\Pekokis\Asistencia\WordPress\Admin\Filtros::actuales();
$_GET = array();
\Pekokis\Asistencia\WordPress\Auditoria::registrar( 'simulador.usar', 'registro', null, null, array( 'fecha' => $hoy ) );
$ult35     = $wpdb->get_row( 'SELECT accion, actor_user_id FROM ' . Tablas::nombre( 'auditoria' ) . ' ORDER BY id DESC LIMIT 1', ARRAY_A ); // phpcs:ignore
$dentro35  = $VC::iniciar( $uid35 );
$nonce35   = preg_match( '/name="_wpnonce" value="([^"]+)"/', $franja, $mm35 ) ? $mm35[1] : '';
$VC::restaurar();
$comprobar( 'Ver como: no cambia los filtros de la persona, y nada queda en la auditoría a su nombre',
	array( 'cargo' => 'Suyo' ) === get_user_meta( $uid35, \Pekokis\Asistencia\WordPress\Admin\Filtros::META, true ) && 'simulador.usar' === $ult35['accion'] && 1 === (int) $ult35['actor_user_id'] && $dentro35 instanceof WP_Error
);
$comprobar( 'Ver como: el botón de salir vale para el administrador, y al salir termina la vista',
	1 === get_current_user_id() && ! $VC::activo() && false !== wp_verify_nonce( $nonce35, $VC::ACCION ) && ( $VC::terminar() ?? true ) && null === $VC::vigente()
);
$VC::iniciar( $uid35 );
$s35 = $ses35->get( $tok35 );
$s35['pka_ver_como']['hasta'] = time() - 1;
$ses35->update( $tok35, $s35 );
$vencida35 = $VC::vigente();
$VC::iniciar( $uid35 );
$htmlR35 = $dibujar( array( \Pekokis\Asistencia\WordPress\Admin\PantallaRoles::class, 'pintar' ) );
$RO::quitar( $uid35 );
$comprobar( 'Ver como: se acaba sola al vencer o si a la persona le quitan el acceso; el botón está en Roles y permisos',
	null === $vencida35 && null === $VC::vigente() && ! isset( $ses35->get( $tok35 )['pka_ver_como'] ) && str_contains( $htmlR35, 'Ver el panel como Mira Control' )
);
$ses35->destroy( $tok35 );
$ses35->destroy( $tokB );
if ( null === $cookie35 ) {
	unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
} else {
	$_COOKIE[ LOGGED_IN_COOKIE ] = $cookie35;
}
delete_option( $RO::OPCION );
wp_delete_user( $uid35 );
Trabajadores::cesar( (int) $p35, $hoy, 'Prueba' );

// ---- 36. Revisar el día al pedir "olvidé marcar" (0.33.4): el caso de Marcos del 27/11.
WP_CLI::line( '36. Revisar el día al pedir' );
$p36    = (int) Trabajadores::guardar( array( 'dni' => '70000036', 'nombres' => 'Marco', 'apellidos' => 'Regreso', 'horario_id' => $horario ) );
$ayer36 = $J0::ayer();
$marcar36 = static function ( string $hora, \Pekokis\Asistencia\Nucleo\TipoMarca $tipo, ?string $motivo ) use ( $p36, $ayer36 ): void {
	\Pekokis\Asistencia\WordPress\Marcas::registrar( array( 'trabajador_id' => $p36, 'tipo' => $tipo, 'motivo_clave' => $motivo, 'nota' => '', 'marcado' => new DateTimeImmutable( $ayer36 . ' ' . $hora, new DateTimeZone( 'America/Lima' ) ), 'prueba' => \Pekokis\Asistencia\Nucleo\PruebaPresencia::WIFI, 'requiere_revision' => false, 'dispositivo_id' => null, 'credencial_id' => null, 'pantalla_id' => null, 'origen' => 'trabajador' ) );
};
$marcar36( '11:51', \Pekokis\Asistencia\Nucleo\TipoMarca::ENTRADA, null );
$marcar36( '14:03', \Pekokis\Asistencia\Nucleo\TipoMarca::SALIDA, 'refrigerio' );
$marcar36( '22:20', \Pekokis\Asistencia\Nucleo\TipoMarca::ENTRADA, null );
$marcar36( '22:20', \Pekokis\Asistencia\Nucleo\TipoMarca::SALIDA, 'fin_jornada' );
$tk36   = \Pekokis\Asistencia\WordPress\Temporales::guardar( 'ticket', array( 'trabajador_id' => $p36, 'credencial_id' => 0, 'dispositivo_id' => null ), 300 );
$pedir36 = static fn( array $datos ): array => $api( 'POST', 'correcciones', $datos + array( 'ticket' => $tk36, 'fecha' => $ayer36, 'justificacion' => 'Olvidé marcar' ) );

[ $st, $r ] = $pedir36( array( 'hora' => '15:00', 'accion' => 'salida_refrigerio', 'motivo' => 'refrigerio' ) );
$comprobar( 'regreso pedido como "Salida · Refrigerio": avisa que ya había salido a las 14:03 y sugiere el regreso', 422 === $st && str_contains( (string) $r['message'], 'ya habías salido' ) && str_contains( (string) $r['message'], '¿Querías marcar tu regreso?' ), wp_json_encode( $r ) );
[ $st, $r ] = $pedir36( array( 'hora' => '14:00', 'accion' => 'salida_refrigerio', 'motivo' => 'refrigerio' ) );
$comprobar( 'una salida que ya está a las 14:03: "no hace falta pedirla"', 422 === $st && str_contains( (string) $r['message'], 'no hace falta pedirla' ), wp_json_encode( $r ) );
[ $st, $r ] = $pedir36( array( 'hora' => '15:00', 'accion' => 'entrada' ) );
$comprobar( 'el regreso choca con la entrada de las 22:20 (la marcó al irse)', 422 === $st && str_contains( (string) $r['message'], 'de las 22:20' ), wp_json_encode( $r ) );
[ $st ] = $pedir36( array( 'hora' => '15:00', 'accion' => 'entrada', 'igual' => true, 'justificacion' => 'Olvidé marcar: volví a las 15:00; lo de las 22:20 fue al irme' ) );
$comprobar( 'con un comentario se envía igual', 200 === $st );
[ $st, $r ] = $pedir36( array( 'hora' => '15:00', 'accion' => 'entrada' ) );
$comprobar( 'pedirla otra vez: "Ya pediste esa marca"', 422 === $st && str_contains( (string) $r['message'], 'Ya pediste esa marca' ), wp_json_encode( $r ) );

$dias36 = array_column( ( new ReflectionMethod( \Pekokis\Asistencia\WordPress\Api::class, 'estadoDe' ) )->invoke( null, $p36 )['olvido_dias'], null, 'fecha' );
$m36    = $dias36[ $ayer36 ]['marcas'] ?? array();
$comprobar(
	'el formulario muestra las marcas de ese día, con lo pedido marcado como "pedida"',
	5 === count( $m36 ) && '11:51' === $m36[0]['hora'] && 'Salida · Refrigerio' === $m36[1]['texto'] && $m36[2]['pedida'] && '15:00' === $m36[2]['hora'] && 'entrada' === $dias36[ $ayer36 ]['sugerida'],
	wp_json_encode( $dias36 )
);

$sol36  = array_values( array_filter( \Pekokis\Asistencia\WordPress\Correcciones::pendientes( null ), static fn( array $c ): bool => (int) $c['trabajador_id'] === $p36 ) );
$html36 = $dibujar( static fn() => \Pekokis\Asistencia\WordPress\Admin\PantallaDia::bandejas( null, $hoy ) );
$comprobar( 'en Solicitudes, gerencia ve "No cuadra con su día" y el enlace para abrirlo', 1 === count( $sol36 ) && str_contains( $html36, 'No cuadra con su día' ) && str_contains( $html36, 'Abrir su día' ) );
\Pekokis\Asistencia\WordPress\Correcciones::rechazar( (int) $sol36[0]['id'], 'Prueba' );
Trabajadores::cesar( $p36, $hoy, 'Prueba' );

// ---- 37. Página de ayuda /ayuda/ (0.34.0).
WP_CLI::line( '37. Ayuda' );
$AY     = \Pekokis\Asistencia\WordPress\Ayuda::class;
$c37    = $AY::contenido();
$html37 = $AY::html();
$doc37  = $AY::documento();
$comprobar( 'el contenido de la ayuda se carga y no tiene problemas', isset( $c37['partes'] ) && array() === \Pekokis\Asistencia\Nucleo\ContenidoAyuda::problemas( $c37 ) );
$comprobar(
	'la página trae las tres partes, las preguntas frecuentes y el buscador',
	str_contains( $html37, 'id="trabajador"' ) && str_contains( $html37, 'id="gerencia"' ) && str_contains( $html37, 'id="preguntas"' )
	&& substr_count( $html37, 'class="ay-faq"' ) >= 20 && str_contains( $html37, 'id="ay-q"' )
);
$comprobar( 'las negritas se ven como negritas y nada queda con asteriscos', str_contains( $html37, '<strong>Marcar entrada</strong>' ) && ! str_contains( $html37, '**' ) );
$comprobar( 'cada sección se abre por su enlace (#marcar) y se puede buscar', str_contains( $html37, '<details class="ay-sec" id="marcar" data-buscar="' ) && str_contains( $html37, 'href="#marcar"' ) );
$comprobar( 'la página completa carga su estilo y su buscador, sin scripts en línea', str_contains( $doc37, 'ayuda.css' ) && str_contains( $doc37, 'ayuda.js' ) && ! preg_match( '/<script>(?!<\/script>)/', $doc37 ) );
$comprobar( 'la entrada "Ayuda" del panel lleva a la parte de gerencia', str_ends_with( $AY::url( 'gerencia' ), '/ayuda/#gerencia' ) );
$rol37 = $RO::guardar( array( 'nombre' => 'Solo hoy (ayuda)', 'modulos' => array( 'hoy' => 'si' ) ) );
$u37   = wp_insert_user( array( 'user_login' => 'ayuda37_' . wp_rand( 1000, 9999 ), 'user_pass' => wp_generate_password(), 'user_email' => 'ayuda37@example.test' ) );
$RO::asignar( (int) $u37, (string) $rol37 );
wp_set_current_user( (int) $u37 );
$comprobar( 'con un rol cualquiera, la ayuda se puede abrir (y lo que no es de su rol, no)', $RO::pantallaPermitida( $AY::PANTALLA ) && ! $RO::pantallaPermitida( 'pka-sueldos' ) );
wp_set_current_user( 1 );
$RO::quitar( (int) $u37 );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( (int) $u37 );

// ---- 38. Lo pedido hoy por "olvidé marcar" cuenta para el botón (0.35.0): la observación del 16-12.
WP_CLI::line( '38. Lo pedido hoy cuenta para seguir marcando' );
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array( 'modo_presencia' => 'wifi_o_qr' ) + (array) get_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, array() ) );
$CO      = \Pekokis\Asistencia\WordPress\Correcciones::class;
$lima38  = new DateTimeZone( 'America/Lima' );
$ahora38 = new DateTimeImmutable( 'now', $lima38 );
$hoy38   = \Pekokis\Asistencia\WordPress\Ajustes::diaLaboral()->de( $ahora38 );
$hace38  = static fn( int $min ): DateTimeImmutable => $ahora38->modify( '-' . $min . ' minutes' );
$ticket38 = static fn( int $p ): string => \Pekokis\Asistencia\WordPress\Temporales::guardar( 'ticket', array( 'trabajador_id' => $p, 'credencial_id' => 0, 'dispositivo_id' => null ), 300 );
$estado38 = static fn( int $p ): array => ( new ReflectionMethod( \Pekokis\Asistencia\WordPress\Api::class, 'estadoDe' ) )->invoke( null, $p );
$pedir38  = static fn( int $p, int $min, string $accion, string $motivo = '' ): array => $api( 'POST', 'correcciones', array( 'ticket' => $ticket38( $p ), 'fecha' => $hace38( $min )->format( 'Y-m-d' ), 'hora' => $hace38( $min )->format( 'H:i' ), 'accion' => $accion, 'motivo' => $motivo, 'justificacion' => 'Olvidé marcar' ) );
$suyas38  = static fn( int $p ): array => array_values( array_filter( $CO::pendientes( null ), static fn( array $c ): bool => (int) $c['trabajador_id'] === $p ) );

if ( $hace38( 150 )->format( 'Y-m-d' ) !== $hoy38 || $ahora38->format( 'Y-m-d' ) !== $hoy38 ) {
	WP_CLI::line( '   (se salta: corre muy temprano para armar un día con comida)' );
} else {
	// Como en el audio: entró, olvidó marcar su salida a comer, la pidió y al volver quiere marcar.
	$p38 = (int) Trabajadores::guardar( array( 'dni' => '70000038', 'nombres' => 'Rita', 'apellidos' => 'Refrigerio', 'horario_id' => $horario ) );
	\Pekokis\Asistencia\WordPress\Marcas::registrar( array( 'trabajador_id' => $p38, 'tipo' => \Pekokis\Asistencia\Nucleo\TipoMarca::ENTRADA, 'motivo_clave' => null, 'nota' => '', 'marcado' => $hace38( 120 ), 'prueba' => \Pekokis\Asistencia\Nucleo\PruebaPresencia::WIFI, 'requiere_revision' => false, 'dispositivo_id' => null, 'credencial_id' => null, 'pantalla_id' => null, 'origen' => 'trabajador' ) );
	$comprobar( 'antes de pedir, el botón dice "Salir a comer"', 'Salir a comer' === ( $estado38( $p38 )['vista']['siguiente']['etiqueta'] ?? '' ) );
	[ $st, $r ] = $pedir38( $p38, 60, 'salida_refrigerio', 'refrigerio' );
	$comprobar( 'pide su salida a comer de hace una hora', 200 === $st, wp_json_encode( $r ) );
	$e38 = $estado38( $p38 );
	$comprobar(
		'con el pedido enviado, el botón ya dice "Volver de comer" y la comida sale como pedida',
		'Volver de comer' === ( $e38['vista']['siguiente']['etiqueta'] ?? '' ) && true === $e38['vista']['pasos'][1]['pedida'] && false === $e38['vista']['pasos'][0]['pedida']
		&& array( 'Salida · Refrigerio a las ' . $hace38( 60 )->format( 'H:i' ) ) === $e38['pedidas_hoy'],
		wp_json_encode( array( $e38['vista']['siguiente'] ?? null, $e38['pedidas_hoy'] ?? null ) )
	);
	[ $st, $r ] = $api( 'POST', 'marcas', array( 'ticket' => $ticket38( $p38 ), 'accion' => 'regreso' ) );
	$comprobar( 'marca "Volver de comer" en el taller', 200 === $st && 'aceptada' === ( $r['resultado'] ?? '' ) && 'Marcar salida' === ( $r['vista']['siguiente']['etiqueta'] ?? '' ), wp_json_encode( $r ) );
	$sol38 = $suyas38( $p38 );
	$html38 = $dibujar( static fn() => \Pekokis\Asistencia\WordPress\Admin\PantallaDia::bandejas( null, $hoy38 ) );
	$comprobar(
		'en Solicitudes se puede aprobar y avisa que después marcó contando con ese pedido',
		1 === count( $sol38 ) && null === $CO::problemaDe( $sol38[0] ) && $CO::sostieneSuDia( $sol38[0] ) && str_contains( $html38, 'Después marcó en el taller contando con este pedido' )
	);
	$comprobar( 'al aprobarlo, el día queda entrada, comida y regreso, y cuadra', true === $CO::aprobar( (int) $sol38[0]['id'], 'Ok' ) && 3 === count( \Pekokis\Asistencia\WordPress\Marcas::delDia( $p38, $hoy38 ) ) && null === \Pekokis\Asistencia\Nucleo\MaquinaEstados::problemaEnSecuencia( \Pekokis\Asistencia\WordPress\Marcas::delDia( $p38, $hoy38 ) ) );
	$comprobar( 'ya aprobado, no queda nada "pedido"', array() === $estado38( $p38 )['pedidas_hoy'] && 'Marcar salida' === $estado38( $p38 )['vista']['siguiente']['etiqueta'] );

	// Olvidó su entrada y su salida a comer: pide las dos, vuelve y gerencia aprueba en cualquier orden.
	$q38 = (int) Trabajadores::guardar( array( 'dni' => '70000039', 'nombres' => 'Olga', 'apellidos' => 'Olvido', 'horario_id' => $horario ) );
	[ $st1 ] = $pedir38( $q38, 120, 'entrada' );
	$comprobar( 'sin marcas, pide su entrada y el botón ya no dice "Marcar entrada"', 200 === $st1 && 'Salir a comer' === ( $estado38( $q38 )['vista']['siguiente']['etiqueta'] ?? '' ) );
	[ $st2 ] = $pedir38( $q38, 60, 'salida_refrigerio', 'refrigerio' );
	[ $st3, $r3 ] = $api( 'POST', 'marcas', array( 'ticket' => $ticket38( $q38 ), 'accion' => 'regreso' ) );
	$comprobar( 'pide su salida a comer y marca su regreso en el taller', 200 === $st2 && 200 === $st3, wp_json_encode( $r3 ) );
	$sol38b = $suyas38( $q38 );
	$entrada38 = array_values( array_filter( $sol38b, static fn( array $c ): bool => 'entrada' === $c['tipo'] ) )[0] ?? array();
	$comprobar( 'gerencia aprueba primero la entrada, aunque la comida sigue pendiente', 2 === count( $sol38b ) && true === $CO::aprobar( (int) ( $entrada38['id'] ?? 0 ), 'Ok' ) );
	$resto38 = $suyas38( $q38 );
	$comprobar( 'y después la comida: el día queda completo', 1 === count( $resto38 ) && true === $CO::aprobar( (int) $resto38[0]['id'], 'Ok' ) && null === \Pekokis\Asistencia\Nucleo\MaquinaEstados::problemaEnSecuencia( \Pekokis\Asistencia\WordPress\Marcas::delDia( $q38, $hoy38 ) ) );

	// Un pedido que no cuadra ("Enviar igual") no cambia el botón.
	$r38 = (int) Trabajadores::guardar( array( 'dni' => '70000040', 'nombres' => 'Raúl', 'apellidos' => 'Raro', 'horario_id' => $horario ) );
	\Pekokis\Asistencia\WordPress\Marcas::registrar( array( 'trabajador_id' => $r38, 'tipo' => \Pekokis\Asistencia\Nucleo\TipoMarca::ENTRADA, 'motivo_clave' => null, 'nota' => '', 'marcado' => $hace38( 120 ), 'prueba' => \Pekokis\Asistencia\Nucleo\PruebaPresencia::WIFI, 'requiere_revision' => false, 'dispositivo_id' => null, 'credencial_id' => null, 'pantalla_id' => null, 'origen' => 'trabajador' ) );
	[ $st ] = $api( 'POST', 'correcciones', array( 'ticket' => $ticket38( $r38 ), 'fecha' => $hace38( 90 )->format( 'Y-m-d' ), 'hora' => $hace38( 90 )->format( 'H:i' ), 'accion' => 'entrada', 'igual' => true, 'justificacion' => 'Olvidé marcar: la de las 9 fue al llegar' ) );
	$comprobar( 'una entrada "enviada igual" que no cuadra no cambia el botón', 200 === $st && 'Salir a comer' === ( $estado38( $r38 )['vista']['siguiente']['etiqueta'] ?? '' ) && array() === $estado38( $r38 )['pedidas_hoy'] );
	$CO::rechazar( (int) ( $suyas38( $r38 )[0]['id'] ?? 0 ), 'Prueba' );

	foreach ( array( $p38, $q38, $r38 ) as $x38 ) {
		Trabajadores::cesar( $x38, $hoy, 'Prueba' );
	}
}

$comprobar( 'presencia por IP del taller', ( $_SERVER['REMOTE_ADDR'] = '203.0.113.10' ) && Presencia::enRedDelTaller() );

// Deja los ajustes como estaban (la prueba cambia el aviso y el webhook).
update_option( \Pekokis\Asistencia\WordPress\Ajustes::OPCION, is_array( $ajustesPrueba ) ? $ajustesPrueba : array() );

if ( $fallos ) {
	WP_CLI::error( $fallos . ' comprobaciones fallaron.' );
}

WP_CLI::success( 'Todo el flujo funciona.' );
