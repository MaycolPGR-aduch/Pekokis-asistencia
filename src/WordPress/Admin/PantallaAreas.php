<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use Pekokis\Asistencia\WordPress\Areas;
use Pekokis\Asistencia\WordPress\Capacidades;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Personas → Áreas (0.26.0): crear, renombrar, unir y archivar las áreas de
 * la empresa. Los cambios se aplican a todos los perfiles. Ver Areas.
 */
final class PantallaAreas {
	public const SLUG = 'pka-areas';

	public static function registrar(): void {
		add_action( 'admin_post_pka_area', array( self::class, 'guardar' ) );
	}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public static function pintar(): void {
		if ( ! current_user_can( Capacidades::GESTIONAR_PERSONAL ) ) {
			wp_die( 'No tienes permiso para ver esta página.' );
		}

		$areas    = Areas::todas();
		$activas  = array_values( array_filter( $areas, static fn( array $a ): bool => ! $a['archivada'] ) );
		$archivas = array_values( array_filter( $areas, static fn( array $a ): bool => $a['archivada'] ) );
		?>
		<div class="wrap">
			<?php Avisos::mostrar(); ?>
			<h1>Áreas</h1>
			<p class="description">Las áreas de la empresa. Cada persona puede estar en varias, y se eligen en su perfil. Aquí se crean, se renombran, se unen y se archivan: los cambios se aplican a todos los perfiles. Ninguna área tiene jefe.</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-fila pk-mt-s">
				<?php self::campos( 'crear' ); ?>
				<label class="screen-reader-text" for="pka-area-nueva">Nombre de la nueva área</label>
				<input type="text" id="pka-area-nueva" name="nombre" required maxlength="<?php echo (int) Areas::MAX_NOMBRE; ?>" placeholder="Nueva área (por ejemplo: Corte)" class="regular-text">
				<button class="button button-primary">+ Crear área</button>
			</form>

			<div class="pk-desplaza pk-mt-s">
				<table class="widefat striped">
					<thead><tr><th>Área</th><th>Personas activas</th><th>Renombrar</th><th>Unir con otra</th><th>Archivar</th></tr></thead>
					<tbody>
					<?php if ( ! $activas ) : ?>
						<tr><td colspan="5">Todavía no hay áreas. Crea la primera arriba, o escríbela en "Otra área" en el perfil de una persona.</td></tr>
					<?php endif; ?>
					<?php foreach ( $activas as $a ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $a['nombre'] ); ?></strong></td>
							<td>
								<?php if ( $a['personas'] ) : ?>
									<a href="<?php echo esc_url( add_query_arg( array( 'page' => PantallaTrabajadores::SLUG, 'area' => $a['nombre'] ), admin_url( 'admin.php' ) ) ); ?>"><?php echo (int) $a['personas']; ?></a>
								<?php else : ?>
									<span class="description">0</span>
								<?php endif; ?>
							</td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-fila junta">
									<?php self::campos( 'renombrar', $a['id'] ); ?>
									<label class="screen-reader-text" for="pka-area-nom-<?php echo (int) $a['id']; ?>">Nuevo nombre de <?php echo esc_html( $a['nombre'] ); ?></label>
									<input type="text" id="pka-area-nom-<?php echo (int) $a['id']; ?>" name="nombre" required maxlength="<?php echo (int) Areas::MAX_NOMBRE; ?>" value="<?php echo esc_attr( $a['nombre'] ); ?>">
									<button class="button">Renombrar</button>
								</form>
							</td>
							<td>
								<?php if ( count( $activas ) > 1 ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-fila junta" onsubmit="return confirm('Quienes están en <?php echo esc_js( $a['nombre'] ); ?> pasan al área elegida, y <?php echo esc_js( $a['nombre'] ); ?> desaparece. ¿Continuar?')">
										<?php self::campos( 'unir', $a['id'] ); ?>
										<label class="screen-reader-text" for="pka-area-dest-<?php echo (int) $a['id']; ?>">Unir <?php echo esc_html( $a['nombre'] ); ?> con</label>
										<select id="pka-area-dest-<?php echo (int) $a['id']; ?>" name="destino" required>
											<option value="">Elegir área…</option>
											<?php foreach ( $activas as $b ) : ?>
												<?php if ( $b['id'] !== $a['id'] ) : ?>
													<option value="<?php echo (int) $b['id']; ?>"><?php echo esc_html( $b['nombre'] ); ?></option>
												<?php endif; ?>
											<?php endforeach; ?>
										</select>
										<button class="button">Unir</button>
									</form>
								<?php else : ?>
									<span class="description">—</span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $a['personas'] ) : ?>
									<span class="description">Tiene personas</span>
								<?php else : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<?php self::campos( 'archivar', $a['id'] ); ?>
										<button class="button">Archivar</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="description">Archivar quita el área de los perfiles y los filtros, pero el historial la conserva. Solo se puede archivar si ninguna persona activa la tiene.</p>

			<?php if ( $archivas ) : ?>
				<h2 class="pk-mt-s">Archivadas</h2>
				<div class="pk-desplaza">
					<table class="widefat striped pk-max-s">
						<tbody>
						<?php foreach ( $archivas as $a ) : ?>
							<tr>
								<td><?php echo esc_html( $a['nombre'] ); ?></td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<?php self::campos( 'reactivar', $a['id'] ); ?>
										<button class="button">Reactivar</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function campos( string $operacion, int $id = 0 ): void {
		?>
		<input type="hidden" name="action" value="pka_area">
		<input type="hidden" name="operacion" value="<?php echo esc_attr( $operacion ); ?>">
		<?php if ( $id ) : ?>
			<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
		<?php endif; ?>
		<?php
		wp_nonce_field( 'pka_area' );
	}

	public static function guardar(): void {
		if ( ! current_user_can( Capacidades::GESTIONAR_PERSONAL ) ) {
			wp_die( 'No tienes permiso para hacer esto.', 403 );
		}

		check_admin_referer( 'pka_area' );

		$op     = isset( $_POST['operacion'] ) ? sanitize_key( $_POST['operacion'] ) : '';
		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$nombre = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
		$antes  = $id ? Areas::buscar( $id ) : null;
		$r      = match ( $op ) {
			'crear'     => Areas::crear( $nombre ),
			'renombrar' => Areas::renombrar( $id, $nombre ),
			'unir'      => Areas::unir( $id, isset( $_POST['destino'] ) ? absint( $_POST['destino'] ) : 0 ),
			'archivar'  => Areas::archivar( $id ),
			'reactivar' => Areas::archivar( $id, false ),
			default     => new WP_Error( 'pka_area', 'Acción no válida.' ),
		};

		if ( $r instanceof WP_Error ) {
			Avisos::agregar( 'error', esc_html( $r->get_error_message() ) );
		} else {
			$personas = is_int( $r ) && 'crear' !== $op ? ' (' . $r . ( 1 === $r ? ' perfil cambiado' : ' perfiles cambiados' ) . ')' : '';
			Avisos::agregar(
				'success',
				esc_html(
					match ( $op ) {
						'crear'     => 'Área "' . $nombre . '" creada.',
						'renombrar' => 'Área renombrada a "' . $nombre . '"' . $personas . '.',
						'unir'      => 'Área "' . ( $antes['nombre'] ?? '' ) . '" unida' . $personas . '.',
						'archivar'  => 'Área archivada.',
						default     => 'Área reactivada.',
					}
				)
			);
		}

		Menu::volverA( self::url() );
	}
}
