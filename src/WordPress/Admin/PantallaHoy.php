<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use DateTimeImmutable;
use DateTimeZone;
use Pekokis\Asistencia\Nucleo\Estado;
use Pekokis\Asistencia\Nucleo\PruebaPresencia;
use Pekokis\Asistencia\Nucleo\ResumenDia;
use Pekokis\Asistencia\WordPress\Ajustes;
use Pekokis\Asistencia\WordPress\Ausencias;
use Pekokis\Asistencia\WordPress\Calendario;
use Pekokis\Asistencia\WordPress\Capacidades;
use Pekokis\Asistencia\WordPress\Horarios;
use Pekokis\Asistencia\WordPress\Marcas;
use Pekokis\Asistencia\WordPress\Pantallas;
use Pekokis\Asistencia\WordPress\Presencia;
use Pekokis\Asistencia\WordPress\Revisiones;
use Pekokis\Asistencia\WordPress\Trabajadores;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Asistencia → Hoy: quién está, quién llegó tarde, quién falta y qué hay que revisar.
 */
final class PantallaHoy {
	private const SITUACIONES = array(
		// situación => [texto, tipo de .pk-chip].
		ResumenDia::AUSENTE    => array( 'Sin marcar', 'error' ),
		ResumenDia::TARDE      => array( 'Llegó tarde', 'aviso' ),
		ResumenDia::REFRIGERIO => array( 'En comida', 'info' ),
		ResumenDia::FUERA      => array( 'Fuera', 'info' ),
		ResumenDia::PRESENTE   => array( 'En el taller', 'ok' ),
		ResumenDia::JUSTIFICADO => array( 'Ausencia justificada', 'info' ),
		ResumenDia::POR_LLEGAR => array( 'Por llegar', 'gris' ),
		ResumenDia::SALIO      => array( 'Ya salió', 'gris' ),
		ResumenDia::LIBRE      => array( 'Día libre', 'gris' ),
	);

	public static function registrar(): void {
		add_action( 'admin_post_pka_revisar_marca', array( self::class, 'revisar' ) );
	}

	/** Trabajadores que este usuario puede ver: todos, o solo su equipo. */
	public static function alcance(): ?array {
		return \Pekokis\Asistencia\WordPress\Alcance::ids();
	}

	/** Texto y tipo de chip de una situación de ResumenDia. @return array{0: string, 1: string} */
	public static function situacion( string $clave ): array {
		return self::SITUACIONES[ $clave ] ?? array( $clave, 'gris' );
	}

	/**
	 * Situación de hoy de cada persona que este usuario puede ver, ordenada con
	 * lo que requiere atención primero. La usan esta pantalla y la de celular.
	 *
	 * @return array{ahora: DateTimeImmutable, dia: string, alcance: ?array, filas: array<int, array{t: array, r: ResumenDia, dia: string}>, cuentas: array<string, int>}
	 */
	public static function datos(): array {
		$ahora   = new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
		$zona    = Ajustes::zona();
		$dia     = Ajustes::diaLaboral()->de( $ahora );
		$alcance = self::alcance();
		$filas   = array();
		$cuentas = array_fill_keys( array_keys( self::SITUACIONES ), 0 );

		$ausencias = Ausencias::delRango( $alcance, $dia, $dia );
		$eventos   = \Pekokis\Asistencia\WordPress\Eventos::delRango( $alcance, $dia, $dia );

		foreach ( Trabajadores::listar() as $t ) {
			if ( is_array( $alcance ) && ! in_array( (int) $t['id'], $alcance, true ) ) {
				continue;
			}

			// Quien sigue en la jornada de ayer (pasó la medianoche) se muestra con esa jornada.
			$diaT    = \Pekokis\Asistencia\WordPress\Jornadas::diaActual( (int) $t['id'], $ahora );
			$enEvento = $diaT === $dia && isset( $eventos[ (int) $t['id'] ][ $dia ] );
			$resumen  = ResumenDia::calcular( $enEvento ? array() : Marcas::delDia( (int) $t['id'], $diaT ), Horarios::deTrabajador( $t, $diaT ), $diaT, $zona, $ahora, $diaT === $dia ? ( $ausencias[ (int) $t['id'] ][ $dia ] ?? ( isset( $eventos[ (int) $t['id'] ][ $dia ] ) ? 'Evento: ' . $eventos[ (int) $t['id'] ][ $dia ]['nombre'] : null ) ) : null );
			$cuentas[ $resumen->situacion ]++;
			$filas[] = array( 't' => $t, 'r' => $resumen, 'dia' => $diaT );
		}

		// Primero lo que requiere atención.
		$orden = array_flip( array_keys( self::SITUACIONES ) );
		usort( $filas, static fn( $a, $b ) => array( $orden[ $a['r']->situacion ], $a['t']['apellidos'] ) <=> array( $orden[ $b['r']->situacion ], $b['t']['apellidos'] ) );

		return array( 'ahora' => $ahora, 'dia' => $dia, 'alcance' => $alcance, 'filas' => $filas, 'cuentas' => $cuentas );
	}

	public static function pintar(): void {
		if ( ! current_user_can( Capacidades::VER_EQUIPO ) ) {
			wp_die( 'No tienes permiso para ver esta página.' );
		}

		if ( isset( $_GET['vista'] ) && 'dia' === $_GET['vista'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			PantallaDia::pintar();
			return;
		}

		[ 'ahora' => $ahora, 'dia' => $dia, 'alcance' => $alcance, 'filas' => $filas, 'cuentas' => $cuentas ] = self::datos();

		$filtros = Filtros::actuales();
		$conF    = Filtros::ids( $filtros );

		if ( null !== $conF ) {
			$filas   = array_values( array_filter( $filas, static fn( array $f ): bool => in_array( (int) $f['t']['id'], $conF, true ) ) );
			$cuentas = array_fill_keys( array_keys( $cuentas ), 0 );
			foreach ( $filas as $f ) {
				++$cuentas[ $f['r']->situacion ];
			}
		}

		$zona   = Ajustes::zona();
		$total  = count( $filas );
		$filtro = isset( $_GET['filtro'] ) ? sanitize_key( wp_unslash( $_GET['filtro'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filtro = isset( self::SITUACIONES[ $filtro ] ) ? $filtro : '';

		if ( '' !== $filtro ) {
			$filas = array_values( array_filter( $filas, static fn( array $f ): bool => $f['r']->situacion === $filtro ) );
		}

		$base = add_query_arg( array( 'page' => Menu::SLUG ), admin_url( 'admin.php' ) );
		$hora = static fn( ?DateTimeImmutable $m ): string => $m ? $m->setTimezone( $zona )->format( 'H:i' ) : '—';
		?>
		<div class="wrap">
			<meta http-equiv="refresh" content="60">
			<?php Avisos::mostrar(); ?>
			<h1>Hoy · <?php echo esc_html( wp_date( 'l j \d\e F', $ahora->getTimestamp(), $zona ) ); ?></h1>
			<p class="description">Se actualiza cada minuto. Hora del servidor: <?php echo esc_html( $hora( $ahora ) ); ?>.</p>
			<?php if ( '' !== Calendario::descripcion( $dia ) ) : ?>
				<div class="notice notice-info inline"><p><strong><?php echo esc_html( Calendario::descripcion( $dia ) ); ?>.</strong> Hoy no es laborable: no se cuentan ausencias ni tardanzas.</p></div>
			<?php endif; ?>

			<?php self::alertas(); ?>

			<?php Filtros::barra( $filtros, array( 'areas', 'cargo', 'horario', 'pago' ), array( 'page' => Menu::SLUG ) ); ?>
			<nav class="pk-pestanas pk-filtros" aria-label="Filtrar por situación">
				<a href="<?php echo esc_url( $base ); ?>" class="<?php echo '' === $filtro ? 'activa' : ''; ?>" <?php echo '' === $filtro ? 'aria-current="page"' : ''; ?>>Todos <span class="pk-cuenta"><?php echo (int) $total; ?></span></a>
				<?php foreach ( self::SITUACIONES as $clave => [ $etiqueta, $tipo ] ) : ?>
					<?php if ( $cuentas[ $clave ] ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'filtro', $clave, $base ) ); ?>" class="pk-filtro-<?php echo esc_attr( $tipo ); ?> <?php echo $clave === $filtro ? 'activa' : ''; ?>" <?php echo $clave === $filtro ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $etiqueta ); ?> <span class="pk-cuenta"><?php echo (int) $cuentas[ $clave ]; ?></span></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</nav>

			<?php $conteosT = \Pekokis\Asistencia\WordPress\Tardanzas::conteos( array_map( static fn( $x ) => $x['t'], $filas ) ); ?>
			<table class="widefat striped">
				<thead><tr><th>Trabajador</th><th>Situación</th><th>Llegó</th><th>Desde</th><th>Detalle</th></tr></thead>
				<tbody>
				<?php if ( ! $filas ) : ?>
					<tr><td colspan="5"><?php echo '' !== $filtro ? 'Nadie en esta situación ahora. <a href="' . esc_url( $base ) . '">Ver a todos</a>.' : ( is_array( $alcance ) ? 'No tienes trabajadores a tu cargo.' : 'No hay trabajadores activos.' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $filas as [ 't' => $t, 'r' => $r, 'dia' => $diaT ] ) : ?>
					<?php [ $etiqueta, $tipo ] = self::SITUACIONES[ $r->situacion ]; ?>
					<tr>
						<td><strong><a href="<?php echo esc_url( PantallaDia::url( (int) $t['id'], $diaT ) ); ?>"><?php echo esc_html( $t['apellidos'] . ', ' . $t['nombres'] ); ?></a></strong><br><?php echo FiltroArea::chips( (string) $t['area'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chips() escapa. ?></td>
						<td><span class="pk-chip <?php echo esc_attr( $tipo ); ?>"><?php echo esc_html( $etiqueta ); ?></span></td>
						<td><?php echo esc_html( $hora( $r->primeraEntrada ) ); ?><?php echo $r->minutosTardanza ? ' <span class="pk-txt-aviso">(+' . (int) $r->minutosTardanza . ' min)</span>' : ''; ?><?php echo ! empty( $conteosT[ (int) $t['id'] ] ) && $r->minutosTardanza ? '<br><a class="pk-chip ' . ( $conteosT[ (int) $t['id'] ] >= \Pekokis\Asistencia\WordPress\Tardanzas::CONVERSAR ? 'error' : 'aviso' ) . '" href="' . esc_url( PantallaFicha::url( (int) $t['id'], 'tardanzas' ) ) . '">' . esc_html( \Pekokis\Asistencia\WordPress\Tardanzas::ordinal( $conteosT[ (int) $t['id'] ] ) . ' tardanza' ) . '</a>' : ''; ?></td>
						<td><?php echo Estado::FUERA !== $r->estado || $r->desde ? esc_html( $hora( $r->desde ) ) : '—'; ?></td>
						<td>
							<?php
							if ( $diaT !== $dia ) {
								echo '<strong class="pk-txt-morado">Sigue en la jornada de ayer</strong> (pasó la medianoche). ';
							}

							if ( '' !== $r->detalle && in_array( $r->situacion, array( ResumenDia::JUSTIFICADO, ResumenDia::LIBRE ), true ) ) {
								echo esc_html( $r->detalle );
							} elseif ( ResumenDia::REFRIGERIO === $r->situacion ) {
								echo esc_html( 'Hace ' . $r->minutosEnEstado . ' min' );
								echo $r->excedeRefrigerio ? ' <strong class="pk-txt-error">pasó el tiempo de refrigerio</strong>' : '';
							} elseif ( ResumenDia::FUERA === $r->situacion ) {
								echo esc_html( ( $r->motivoActual ? $r->motivoActual->nombre : 'Salida' ) . ' · hace ' . $r->minutosEnEstado . ' min' );
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php $porDecidir = PantallaSolicitudes::pendientes(); ?>
			<?php if ( $porDecidir ) : ?>
				<div class="notice notice-warning inline"><p><strong><?php echo (int) $porDecidir; ?> <?php echo 1 === $porDecidir ? 'cosa espera' : 'cosas esperan'; ?> tu decisión</strong> (solicitudes "olvidé marcar" y marcas por revisar). <a href="<?php echo esc_url( PantallaSolicitudes::url() ); ?>">Ir a Solicitudes</a></p></div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function alertas(): void {
		$avisos = array();

		foreach ( Pantallas::sinConexion() as $p ) {
			$avisos[] = 'La pantalla <strong>' . esc_html( $p['nombre'] ) . '</strong> no se conecta hace más de 5 minutos (¿apagada o sin internet?).';
		}

		if ( current_user_can( Capacidades::AJUSTES ) && ! Presencia::filasRedes( true ) && ! Pantallas::activas() ) {
			$avisos[] = 'No hay redes del WiFi ni pantallas activas: nadie puede marcar. Configúralas en <strong>Asistencia → Ajustes</strong>.';
		}

		if ( current_user_can( Capacidades::AJUSTES ) ) {
			foreach ( Presencia::redesCandidatas() as $c ) {
				$avisos[] = '¿Cambió la IP del taller? Hoy llegaron <strong>' . (int) $c['marcas'] . ' marcas por QR</strong> de ' . (int) $c['trabajadores'] . ' personas desde <strong>' . esc_html( $c['red'] ) . '</strong>, que no está autorizada. '
					. 'Revísalo en <a href="' . esc_url( admin_url( 'admin.php?page=' . PantallaAjustes::SLUG ) ) . '">Asistencia → Ajustes</a>.';
			}
		}

		foreach ( $avisos as $aviso ) {
			echo '<div class="notice notice-warning inline"><p>' . wp_kses( $aviso, array( 'strong' => array(), 'a' => array( 'href' => array() ) ) ) . '</p></div>';
		}
	}

	public static function revisiones( ?array $alcance, DateTimeZone $zona ): void {
		if ( ! current_user_can( Capacidades::APROBAR ) ) {
			return;
		}

		$pendientes = Revisiones::pendientes( $alcance );
		?>
		<h2 class="pk-mt" id="revisar">Marcas por revisar (<?php echo count( $pendientes ); ?>)</h2>
		<p class="description">Emergencias marcadas fuera del taller y salidas que requieren aprobación.</p>
		<?php if ( ! $pendientes ) : ?>
			<p>No hay nada pendiente.</p>
			<?php
			return;
		endif;
		?>
		<table class="widefat striped">
			<thead><tr><th>Trabajador</th><th>Cuándo</th><th>Motivo</th><th>Nota</th><th>Prueba</th><th>Decisión</th></tr></thead>
			<tbody>
			<?php foreach ( $pendientes as $m ) : ?>
				<?php $motivo = \Pekokis\Asistencia\WordPress\Motivos::porClave( $m['motivo_clave'] ); ?>
				<tr>
					<td><?php echo esc_html( $m['apellidos'] . ', ' . $m['nombres'] ); ?></td>
					<td><?php echo esc_html( ( new DateTimeImmutable( $m['marcado_utc'], new DateTimeZone( 'UTC' ) ) )->setTimezone( $zona )->format( 'd/m H:i' ) ); ?></td>
					<td><?php echo esc_html( $motivo ? $motivo->nombre : (string) $m['motivo_clave'] ); ?></td>
					<td><?php echo esc_html( $m['nota'] ); ?></td>
					<td><?php echo esc_html( Marcas::etiquetaPrueba( PruebaPresencia::from( $m['prueba'] ) ) ); ?></td>
					<td>
						<?php if ( Trabajadores::esPropio( (int) $m['trabajador_id'] ) ) : ?>
							<span class="description">Es tuya: la revisa otra persona.</span>
						<?php else : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-fila junta">
							<input type="hidden" name="action" value="pka_revisar_marca">
							<input type="hidden" name="marca" value="<?php echo esc_attr( $m['id'] ); ?>">
							<?php wp_nonce_field( 'pka_revisar_marca' ); ?>
							<label class="screen-reader-text" for="pka-nota-<?php echo esc_attr( $m['id'] ); ?>">Nota</label>
							<input type="text" id="pka-nota-<?php echo esc_attr( $m['id'] ); ?>" name="nota" placeholder="Nota (obligatoria si rechazas)">
							<button class="button button-primary" name="decision" value="<?php echo esc_attr( Revisiones::APROBADA ); ?>">Aprobar</button>
							<button class="button" name="decision" value="<?php echo esc_attr( Revisiones::RECHAZADA ); ?>">Rechazar</button>
						</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	public static function revisar(): void {
		if ( ! current_user_can( Capacidades::APROBAR ) ) {
			wp_die( 'No tienes permiso para hacer esto.', 403 );
		}

		check_admin_referer( 'pka_revisar_marca' );

		$marca    = isset( $_POST['marca'] ) ? absint( $_POST['marca'] ) : 0;
		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		$nota     = isset( $_POST['nota'] ) ? sanitize_text_field( wp_unslash( $_POST['nota'] ) ) : '';
		$alcance  = self::alcance();

		// Un jefe solo revisa marcas de su equipo.
		$propia = array_values( array_filter( Revisiones::pendientes( $alcance ), static fn( array $m ): bool => (int) $m['id'] === $marca ) );

		if ( ! $propia ) {
			$result = new WP_Error( 'pka_alcance', 'Esa marca no está pendiente o no es de tu equipo.' );
		} elseif ( Trabajadores::esPropio( (int) $propia[0]['trabajador_id'] ) ) {
			$result = new WP_Error( 'pka_propia', 'No puedes revisar tus propias marcas: lo hace otra persona con permiso.' );
		} else {
			$result = Revisiones::resolver( $marca, $decision, $nota );
		}

		if ( $result instanceof WP_Error ) {
			Avisos::agregar( 'error', esc_html( $result->get_error_message() ) );
		} else {
			Avisos::agregar( 'success', Revisiones::APROBADA === $decision ? 'Marca aprobada.' : 'Marca rechazada.' );
		}

		Menu::volver( PantallaSolicitudes::SLUG );
	}
}
