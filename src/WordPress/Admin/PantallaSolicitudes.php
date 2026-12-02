<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use DateTimeZone;
use Pekokis\Asistencia\WordPress\Ajustes;
use Pekokis\Asistencia\WordPress\Capacidades;
use Pekokis\Asistencia\WordPress\Correcciones;
use Pekokis\Asistencia\WordPress\Revisiones;

defined( 'ABSPATH' ) || exit;

/**
 * Asistencia → Solicitudes (maquetas G6 y G4): la bandeja de lo que piden los
 * trabajadores ("olvidé marcar"), las marcas por revisar y los días que
 * quedaron incompletos. Antes estaba al final de "Asistencia de hoy".
 */
final class PantallaSolicitudes {
	public const SLUG = 'pka-solicitudes';

	public static function registrar(): void {
		add_action( 'admin_post_pka_feriado_cambio', array( self::class, 'decidirFeriado' ) );
	}

	/** Cuántas cosas esperan una decisión de quien mira (solicitudes + marcas por revisar). */
	public static function pendientes( array|null|false $alcance = false ): int {
		$alcance = false === $alcance ? PantallaHoy::alcance() : $alcance; // El Dashboard pasa el suyo (con los filtros).
		$n       = current_user_can( Capacidades::APROBAR ) ? count( Correcciones::pendientes( $alcance ) ) + count( Revisiones::pendientes( $alcance ) ) : 0;

		return $n + ( current_user_can( Capacidades::HORARIOS ) ? count( \Pekokis\Asistencia\WordPress\FeriadoCambios::pendientes( $alcance ) ) : 0 );
	}

	public static function titulo(): string {
		$n = self::pendientes();

		return 'Solicitudes' . ( $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '' );
	}

	public static function pintar(): void {
		if ( ! current_user_can( Capacidades::VER_EQUIPO ) ) {
			wp_die( 'No tienes permiso para ver esta página.' );
		}

		$alcance = PantallaHoy::alcance();
		$hoy     = Ajustes::diaLaboral()->de( new \DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) );
		?>
		<div class="wrap">
			<?php Avisos::mostrar(); ?>
			<h1>Solicitudes y revisión</h1>
			<p class="description">Lo que piden los trabajadores y lo que necesita una decisión. Aprobar algo agrega o confirma la marca; todo queda en la auditoría con tu nombre. Para corregir un día a mano, ábrelo desde "Registros por persona".</p>
			<?php PantallaHoy::revisiones( $alcance, Ajustes::zona() ); ?>
			<?php PantallaDia::bandejas( $alcance, $hoy ); ?>
			<?php self::feriados( $alcance ); ?>
		</div>
		<?php
	}

	/** Cambios de feriado: por aprobar y aprobados que todavía no pasan (0.30.0). */
	private static function feriados( ?array $alcance ): void {
		if ( ! current_user_can( Capacidades::HORARIOS ) ) {
			return;
		}

		$FC         = \Pekokis\Asistencia\WordPress\FeriadoCambios::class;
		$pendientes = $FC::pendientes( $alcance );
		$aprobados  = $FC::aprobadosProximos( $alcance );
		$nombre     = static fn( array $c ): string => ( $t = \Pekokis\Asistencia\WordPress\Trabajadores::buscar( (int) $c['trabajador_id'] ) ) ? $t['apellidos'] . ', ' . $t['nombres'] : '#' . $c['trabajador_id'];
		$feriado    = static fn( array $c ): string => $FC::fecha( (string) $c['feriado'] ) . ' · ' . ( \Pekokis\Asistencia\WordPress\Calendario::delDia( (string) $c['feriado'] )['nombre'] ?? 'Feriado' );
		?>
		<h2 class="pk-mt">Cambios de feriado <?php echo $pendientes ? '<span class="pk-cuenta">' . count( $pendientes ) . '</span>' : ''; ?></h2>
		<p class="description">Una persona pide trabajar un feriado y descansar otro día completo. Aprobado: ese feriado trabaja normal (sin tarifa de feriado) y el día elegido queda libre como su feriado.</p>
		<?php if ( ! $pendientes && ! $aprobados ) : ?>
			<p class="description">No hay pedidos.</p>
			<?php return; ?>
		<?php endif; ?>
		<div class="pk-desplaza">
			<table class="widefat striped">
				<thead><tr><th>Persona</th><th>Trabaja el feriado</th><th>Descansa el</th><th>Nota</th><th>Decisión</th></tr></thead>
				<tbody>
				<?php foreach ( array_merge( $pendientes, $aprobados ) as $c ) : ?>
					<?php $propio = \Pekokis\Asistencia\WordPress\Trabajadores::esPropio( (int) $c['trabajador_id'] ); ?>
					<tr>
						<td><strong><?php echo esc_html( $nombre( $c ) ); ?></strong></td>
						<td><?php echo esc_html( $feriado( $c ) ); ?></td>
						<td><?php echo esc_html( $FC::fecha( (string) $c['dia'] ) ); ?></td>
						<td><?php echo esc_html( (string) $c['nota'] ); ?></td>
						<td>
							<?php if ( $propio ) : ?>
								<span class="description">Es tuyo: lo decide otra persona.</span>
							<?php elseif ( $FC::PENDIENTE === $c['estado'] ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-fila junta">
									<input type="hidden" name="action" value="pka_feriado_cambio">
									<input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
									<?php wp_nonce_field( 'pka_feriado_cambio' ); ?>
									<button class="button button-primary" name="decision" value="aprobar">Aprobar</button>
									<label class="screen-reader-text" for="pka-fc-<?php echo (int) $c['id']; ?>">Motivo</label>
									<input type="text" id="pka-fc-<?php echo (int) $c['id']; ?>" name="respuesta" placeholder="Motivo si rechazas">
									<button class="button" name="decision" value="rechazar">Rechazar</button>
								</form>
							<?php else : ?>
								<span class="pk-chip ok">Aprobado</span>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-fila junta pk-mt-xs">
									<input type="hidden" name="action" value="pka_feriado_cambio">
									<input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
									<?php wp_nonce_field( 'pka_feriado_cambio' ); ?>
									<label class="screen-reader-text" for="pka-fca-<?php echo (int) $c['id']; ?>">Motivo de la anulación</label>
									<input type="text" id="pka-fca-<?php echo (int) $c['id']; ?>" name="respuesta" placeholder="Motivo para anular">
									<button class="button" name="decision" value="anular">Anular</button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function decidirFeriado(): void {
		if ( ! current_user_can( Capacidades::HORARIOS ) ) {
			wp_die( 'No tienes permiso para hacer esto.', 403 );
		}

		check_admin_referer( 'pka_feriado_cambio' );

		$FC        = \Pekokis\Asistencia\WordPress\FeriadoCambios::class;
		$id        = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$decision  = isset( $_POST['decision'] ) ? sanitize_key( $_POST['decision'] ) : '';
		$respuesta = isset( $_POST['respuesta'] ) ? sanitize_text_field( wp_unslash( $_POST['respuesta'] ) ) : '';
		$r         = match ( $decision ) {
			'aprobar'  => $FC::aprobar( $id ),
			'rechazar' => $FC::rechazar( $id, $respuesta ),
			'anular'   => $FC::anular( $id, $respuesta ),
			default    => new \WP_Error( 'pka_feriado', 'Acción no válida.' ),
		};

		Avisos::agregar( is_wp_error( $r ) ? 'error' : 'success', esc_html( is_wp_error( $r ) ? $r->get_error_message() : 'Cambio de feriado ' . array( 'aprobar' => 'aprobado', 'rechazar' => 'rechazado', 'anular' => 'anulado' )[ $decision ] . '. Se le avisa a la persona.' ) );
		Menu::volverA( self::url() );
	}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}
}
