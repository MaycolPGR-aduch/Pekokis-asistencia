<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use Pekokis\Asistencia\WordPress\Ajustes;
use Pekokis\Asistencia\WordPress\Areas;
use Pekokis\Asistencia\WordPress\Eventos;
use Pekokis\Asistencia\WordPress\Trabajadores;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Control → Eventos (0.29.0), solo gerencia: los días de evento de Pekokis,
 * en los que no se puede marcar bien. Ver Eventos y Nucleo\DiaDeEvento.
 */
final class PantallaEventos {
	public const SLUG = 'pka-eventos';

	public static function registrar(): void {
		add_action( 'admin_post_pka_evento', array( self::class, 'guardar' ) );
	}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public static function pintar(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Solo gerencia puede ver esta página.' );
		}

		$hoy     = wp_date( 'Y-m-d', null, Ajustes::zona() );
		$eventos = Eventos::listar();
		?>
		<div class="wrap">
			<?php Avisos::mostrar(); ?>
			<h1>Eventos</h1>
			<p class="description">Para los eventos de Pekokis en los que no se puede marcar la entrada o la comida a la hora. Se registran <strong>antes</strong> del evento. Ese día, para quienes van, cuenta como trabajado según su horario: sin tardanza, sin descuento de comida y sin horas extra. Si el evento cae en su día libre (sábado, domingo o feriado), cuentan las horas del evento menos la comida, pagadas como las de ese día. Las marcas que sí hagan se guardan igual en el registro.</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-caja pk-mt-s">
				<input type="hidden" name="action" value="pka_evento">
				<input type="hidden" name="operacion" value="crear">
				<?php wp_nonce_field( 'pka_evento' ); ?>
				<h2>+ Nuevo evento</h2>
				<p class="pk-fila">
					<label for="pka-ev-nombre"><strong>Nombre</strong></label>
					<input type="text" id="pka-ev-nombre" name="nombre" required maxlength="120" class="regular-text" placeholder="Por ejemplo: Feria escolar en Jockey Plaza">
					<label for="pka-ev-fecha"><strong>Fecha</strong></label>
					<input type="date" id="pka-ev-fecha" name="fecha" required min="<?php echo esc_attr( $hoy ); ?>" value="<?php echo esc_attr( $hoy ); ?>">
				</p>
				<p class="pk-fila">
					<strong>Horario del evento</strong>
					<label for="pka-ev-entrada">de</label>
					<input type="time" id="pka-ev-entrada" name="entrada" required value="09:00">
					<label for="pka-ev-salida">a</label>
					<input type="time" id="pka-ev-salida" name="salida" required value="19:30">
					<label for="pka-ev-comida">comida (min)</label>
					<input type="number" id="pka-ev-comida" name="comida" min="0" max="180" step="5" value="60" class="small-text">
				</p>
				<fieldset class="pk-mt-s">
					<legend><strong>Quiénes van</strong> <span class="description">(un área entera o personas sueltas)</span></legend>
					<p class="pk-fila">
						<?php foreach ( Areas::nombres() as $a ) : ?>
							<label class="pk-casilla-area"><input type="checkbox" name="areas[]" value="<?php echo esc_attr( $a ); ?>"> Toda el área <?php echo esc_html( $a ); ?></label>
						<?php endforeach; ?>
					</p>
					<p class="pk-fila">
						<?php foreach ( Trabajadores::listar() as $t ) : ?>
							<label class="pk-casilla-area"><input type="checkbox" name="personas[]" value="<?php echo (int) $t['id']; ?>"> <?php echo esc_html( $t['apellidos'] . ', ' . $t['nombres'] ); ?></label>
						<?php endforeach; ?>
					</p>
				</fieldset>
				<p>
					<label for="pka-ev-nota">Nota <span class="description">(opcional)</span></label><br>
					<input type="text" id="pka-ev-nota" name="nota" maxlength="255" class="large-text">
				</p>
				<p class="description">El horario del evento solo cuenta para quien lo tenga en su día libre: a los demás se les cuenta su propio horario.</p>
				<p><button class="button button-primary">Registrar evento</button></p>
			</form>

			<h2 class="pk-mt-s">Eventos registrados</h2>
			<div class="pk-desplaza">
				<table class="widefat striped">
					<thead><tr><th>Fecha</th><th>Evento</th><th>Horario</th><th>Personas</th><th>Estado</th><th>Anular</th></tr></thead>
					<tbody>
					<?php if ( ! $eventos ) : ?>
						<tr><td colspan="6">Todavía no hay eventos.</td></tr>
					<?php endif; ?>
					<?php foreach ( $eventos as $e ) : ?>
						<?php $nombres = array_map( static fn( int $id ): string => ( $t = Trabajadores::buscar( $id ) ) ? Trabajadores::nombreCompleto( $t ) : '#' . $id, Eventos::personas( (int) $e['id'] ) ); ?>
						<tr>
							<td><?php echo esc_html( Trabajadores::fechaCorta( (string) $e['fecha'] ) ); ?><?php echo (string) $e['fecha'] >= $hoy ? ' <span class="pk-chip info">Próximo</span>' : ''; ?></td>
							<td><strong><?php echo esc_html( (string) $e['nombre'] ); ?></strong><?php echo '' !== (string) $e['nota'] ? '<br><span class="description">' . esc_html( (string) $e['nota'] ) . '</span>' : ''; ?></td>
							<td><?php echo $e['entrada'] ? esc_html( substr( (string) $e['entrada'], 0, 5 ) . ' a ' . substr( (string) $e['salida'], 0, 5 ) ) . '<br><span class="description">' . esc_html( (int) $e['comida_min'] . ' min de comida' ) . '</span>' : '—'; ?></td>
							<td><?php echo (int) $e['personas']; ?><br><span class="description"><?php echo esc_html( implode( ', ', $nombres ) ); ?></span></td>
							<td><?php echo Eventos::VIGENTE === $e['estado'] ? '<span class="pk-chip ok">Vigente</span>' : '<span class="pk-chip gris">Anulado</span><br><span class="description">' . esc_html( (string) $e['motivo_anulacion'] ) . '</span>'; ?></td>
							<td>
								<?php if ( Eventos::VIGENTE === $e['estado'] ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-fila junta">
										<input type="hidden" name="action" value="pka_evento">
										<input type="hidden" name="operacion" value="anular">
										<input type="hidden" name="id" value="<?php echo (int) $e['id']; ?>">
										<?php wp_nonce_field( 'pka_evento' ); ?>
										<label class="screen-reader-text" for="pka-ev-mot-<?php echo (int) $e['id']; ?>">Motivo</label>
										<input type="text" id="pka-ev-mot-<?php echo (int) $e['id']; ?>" name="motivo" required placeholder="Por qué se anula">
										<button class="button">Anular</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	public static function guardar(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Solo gerencia puede hacer esto.', 403 );
		}

		check_admin_referer( 'pka_evento' );

		$op = isset( $_POST['operacion'] ) ? sanitize_key( $_POST['operacion'] ) : '';
		$r  = match ( $op ) {
			'crear'  => Eventos::crear(
				array(
					'nombre'   => isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '',
					'fecha'    => isset( $_POST['fecha'] ) ? sanitize_text_field( wp_unslash( $_POST['fecha'] ) ) : '',
					'entrada'  => isset( $_POST['entrada'] ) ? sanitize_text_field( wp_unslash( $_POST['entrada'] ) ) : '',
					'salida'   => isset( $_POST['salida'] ) ? sanitize_text_field( wp_unslash( $_POST['salida'] ) ) : '',
					'comida'   => isset( $_POST['comida'] ) ? (int) $_POST['comida'] : 60,
					'nota'     => isset( $_POST['nota'] ) ? sanitize_text_field( wp_unslash( $_POST['nota'] ) ) : '',
					'personas' => array_map( 'absint', (array) wp_unslash( $_POST['personas'] ?? array() ) ),
					'areas'    => array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['areas'] ?? array() ) ),
				)
			),
			'anular' => Eventos::anular( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0, isset( $_POST['motivo'] ) ? sanitize_text_field( wp_unslash( $_POST['motivo'] ) ) : '' ),
			default  => new WP_Error( 'pka_evento', 'Acción no válida.' ),
		};

		Avisos::agregar( $r instanceof WP_Error ? 'error' : 'success', esc_html( $r instanceof WP_Error ? $r->get_error_message() : ( 'crear' === $op ? 'Evento registrado.' : 'Evento anulado.' ) ) );
		Menu::volverA( self::url() );
	}
}
