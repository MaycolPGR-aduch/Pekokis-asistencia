<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use Pekokis\Asistencia\WordPress\Areas;
use Pekokis\Asistencia\WordPress\Roles;
use Pekokis\Asistencia\WordPress\Tablas;
use Pekokis\Asistencia\WordPress\Trabajadores;
use Pekokis\Asistencia\WordPress\VerComo;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Personas → Roles y permisos (0.27.0), solo el administrador. Reemplaza a
 * "Delegar permisos": se crean roles con los módulos que ven y su alcance
 * (todo el taller o ciertas áreas), y se asignan a personas. Ver Roles.
 */
final class PantallaRoles {
	public const SLUG = 'pka-roles';

	public static function registrar(): void {
		add_action( 'admin_post_pka_rol', array( self::class, 'guardar' ) );
	}

	public static function url( array $args = array() ): string {
		return add_query_arg( array( 'page' => self::SLUG ) + $args, admin_url( 'admin.php' ) );
	}

	public static function pintar(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Solo el administrador puede ver esta página.' );
		}

		$roles  = Roles::todos();
		$editar = isset( $_GET['rol'] ) ? sanitize_key( wp_unslash( $_GET['rol'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap">
			<?php Avisos::mostrar(); ?>
			<h1>Roles y permisos</h1>
			<p class="description">Un rol dice qué partes del panel ve una persona y de qué áreas. El administrador lo ve todo. Nadie aprueba sus propias marcas ni registra su propio honorario, y todo lo que haga cada uno queda en la Auditoría con su nombre.</p>

			<?php if ( '' !== $editar ) : ?>
				<?php self::formularioRol( 'nuevo' === $editar ? '' : $editar, 'nuevo' === $editar ? null : ( $roles[ $editar ] ?? null ) ); ?>
			<?php endif; ?>

			<div class="pk-dos pk-mt-s">
				<div class="pk-caja">
					<h2>Roles</h2>
					<?php if ( ! $roles ) : ?>
						<p class="description">Todavía no hay roles. Crea el primero: por ejemplo "Supervisor de producción" o "Contabilidad".</p>
					<?php endif; ?>
					<ul class="pk-lista">
						<?php foreach ( $roles as $clave => $rol ) : ?>
							<?php $n = count( Roles::usuariosCon( $clave ) ); ?>
							<li class="pk-mt-s">
								<strong><?php echo esc_html( $rol['nombre'] ); ?></strong> <span class="pk-chip gris"><?php echo (int) $n; ?> <?php echo 1 === $n ? 'persona' : 'personas'; ?></span><br>
								<span class="description"><?php echo esc_html( Roles::resumen( $rol ) ); ?></span><br>
								<span class="pk-fila junta pk-mt-xs">
									<a class="button" href="<?php echo esc_url( self::url( array( 'rol' => $clave ) ) ); ?>">Editar</a>
									<?php if ( ! $n ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('¿Borrar el rol <?php echo esc_js( $rol['nombre'] ); ?>?')">
											<?php self::campos( 'borrar' ); ?>
											<input type="hidden" name="rol" value="<?php echo esc_attr( $clave ); ?>">
											<button class="button">Borrar</button>
										</form>
									<?php endif; ?>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="pk-mt-s"><a class="button button-primary" href="<?php echo esc_url( self::url( array( 'rol' => 'nuevo' ) ) ); ?>">+ Nuevo rol</a></p>
				</div>

				<div class="pk-caja">
					<h2>Personas con acceso</h2>
					<?php if ( Roles::usuarios() ) : ?>
						<p class="description">Con "Ver como" miras el panel tal como lo ve esa persona, sin cambiar nada. Dura hasta <?php echo (int) VerComo::MINUTOS; ?> minutos y queda en la Auditoría.</p>
					<?php endif; ?>
					<?php self::personasConAcceso( $roles ); ?>
					<?php if ( $roles ) : ?>
						<?php self::darAcceso( $roles ); ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	private static function formularioRol( string $clave, ?array $rol ): void {
		$modulos = (array) ( $rol['modulos'] ?? array() );
		$areas   = Areas::nombres();
		$porArea = Roles::POR_AREAS === ( $rol['alcance'] ?? '' );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-caja pk-mt-s">
			<?php self::campos( 'guardar' ); ?>
			<input type="hidden" name="rol" value="<?php echo esc_attr( $clave ); ?>">
			<h2><?php echo $rol ? esc_html( 'Editar el rol ' . $rol['nombre'] ) : 'Nuevo rol'; ?></h2>
			<p>
				<label for="pka-rol-nombre"><strong>Nombre del rol</strong></label><br>
				<input type="text" id="pka-rol-nombre" name="nombre" class="regular-text" maxlength="60" required value="<?php echo esc_attr( (string) ( $rol['nombre'] ?? '' ) ); ?>" placeholder="Por ejemplo: Supervisor de producción">
			</p>

			<h3>Qué partes del panel ve</h3>
			<div class="pk-desplaza">
				<table class="widefat striped">
					<tbody>
					<?php foreach ( Roles::MODULOS as $m => [ $texto, $ayuda, $niveles, , $sensible ] ) : ?>
						<tr>
							<td>
								<label for="pka-rol-<?php echo esc_attr( $m ); ?>"><strong><?php echo esc_html( $texto ); ?></strong></label>
								<?php echo $sensible ? ' <span class="pk-chip solo">Solo a propósito</span>' : ''; ?>
								<br><span class="description"><?php echo esc_html( $ayuda ); ?></span>
							</td>
							<td>
								<?php if ( isset( $niveles['si'] ) ) : ?>
									<input type="checkbox" id="pka-rol-<?php echo esc_attr( $m ); ?>" name="modulos[<?php echo esc_attr( $m ); ?>]" value="si" <?php checked( isset( $modulos[ $m ] ) ); ?>>
								<?php else : ?>
									<select id="pka-rol-<?php echo esc_attr( $m ); ?>" name="modulos[<?php echo esc_attr( $m ); ?>]">
										<option value="">No</option>
										<?php foreach ( array_keys( $niveles ) as $nivel ) : ?>
											<option value="<?php echo esc_attr( $nivel ); ?>" <?php selected( $modulos[ $m ] ?? '', $nivel ); ?>><?php echo esc_html( Roles::NIVELES[ $nivel ] ); ?></option>
										<?php endforeach; ?>
									</select>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<h3>De quiénes</h3>
			<p><label><input type="radio" name="alcance" value="<?php echo esc_attr( Roles::TODO ); ?>" <?php checked( ! $porArea ); ?>> Todo el taller</label></p>
			<p><label><input type="radio" name="alcance" value="<?php echo esc_attr( Roles::POR_AREAS ); ?>" <?php checked( $porArea ); ?>> Solo las personas de estas áreas:</label></p>
			<p class="pk-fila">
				<?php if ( ! $areas ) : ?>
					<span class="description">No hay áreas: créalas en Personas → Áreas.</span>
				<?php endif; ?>
				<?php foreach ( $areas as $a ) : ?>
					<label class="pk-casilla-area"><input type="checkbox" name="areas[]" value="<?php echo esc_attr( $a ); ?>" <?php checked( in_array( $a, (array) ( $rol['areas'] ?? array() ), true ) ); ?>> <?php echo esc_html( $a ); ?></label>
				<?php endforeach; ?>
			</p>
			<p class="description">Con áreas, solo ve y cambia a las personas de esas áreas: en las listas, los informes, los Excel y los pagos.</p>
			<p class="pk-fila">
				<button class="button button-primary">Guardar rol</button>
				<a class="button" href="<?php echo esc_url( self::url() ); ?>">Cancelar</a>
			</p>
		</form>
		<?php
	}

	/** @param array<string, array> $roles */
	private static function personasConAcceso( array $roles ): void {
		$conRol   = Roles::usuarios();
		$antiguos = array_filter( get_users( array( 'meta_key' => PantallaDelegar::META, 'meta_compare' => 'EXISTS' ) ), static fn( \WP_User $u ): bool => '' === (string) get_user_meta( $u->ID, Roles::META, true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery

		if ( ! $conRol && ! $antiguos ) {
			echo '<p class="description">Nadie tiene un rol. Solo el administrador entra al panel.</p>';
		}

		foreach ( array_merge( $conRol, array_values( $antiguos ) ) as $u ) {
			$clave = (string) get_user_meta( $u->ID, Roles::META, true );
			?>
			<div class="pk-mt-s">
				<strong><?php echo esc_html( $u->display_name ); ?></strong> <span class="description">· <?php echo esc_html( $u->user_login ); ?></span><br>
				<?php if ( '' === $clave ) : ?>
					<span class="pk-chip aviso">Permisos sueltos (versión anterior)</span>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-fila junta pk-mt-xs">
					<?php self::campos( 'cambiar' ); ?>
					<input type="hidden" name="usuario" value="<?php echo (int) $u->ID; ?>">
					<label class="screen-reader-text" for="pka-rol-u-<?php echo (int) $u->ID; ?>">Rol de <?php echo esc_html( $u->display_name ); ?></label>
					<select id="pka-rol-u-<?php echo (int) $u->ID; ?>" name="rol">
						<?php if ( '' === $clave ) : ?>
							<option value="">Elegir un rol…</option>
						<?php endif; ?>
						<?php foreach ( $roles as $c => $r ) : ?>
							<option value="<?php echo esc_attr( $c ); ?>" <?php selected( $clave, $c ); ?>><?php echo esc_html( $r['nombre'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="button" name="que" value="cambiar">Cambiar</button>
					<button class="button" name="que" value="quitar" onclick="return confirm('¿Quitarle el acceso al panel?')">Quitar acceso</button>
				</form>
				<?php VerComo::boton( $u ); ?>
			</div>
			<?php
		}
	}

	/** @param array<string, array> $roles */
	private static function darAcceso( array $roles ): void {
		$conAcceso = array_map( static fn( \WP_User $u ): int => (int) $u->ID, Roles::usuarios() );
		$enlazados = array();
		?>
		<h3 class="pk-mt-s">Dar acceso</h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php self::campos( 'asignar' ); ?>
			<p>
				<label for="pka-rol-persona"><strong>Persona</strong></label><br>
				<select id="pka-rol-persona" name="persona" required class="pk-crece">
					<option value="">Elegir…</option>
					<optgroup label="Trabajadores">
						<?php foreach ( Trabajadores::listar() as $t ) : ?>
							<?php
							$uid = (int) $t['user_id'];
							if ( $uid ) {
								$enlazados[] = $uid;
							}
							if ( ( $uid && ( in_array( $uid, $conAcceso, true ) || user_can( $uid, 'manage_options' ) ) ) || $uid === get_current_user_id() ) {
								continue;
							}
							?>
							<option value="t:<?php echo (int) $t['id']; ?>"><?php echo esc_html( $t['apellidos'] . ', ' . $t['nombres'] . ( $uid ? '' : ' (sin acceso al panel)' ) ); ?></option>
						<?php endforeach; ?>
					</optgroup>
					<optgroup label="Otros usuarios del panel">
						<?php foreach ( get_users( array( 'role__not_in' => array( 'administrator' ) ) ) as $u ) : ?>
							<?php
							if ( in_array( (int) $u->ID, $conAcceso, true ) || in_array( (int) $u->ID, $enlazados, true ) || (int) $u->ID === get_current_user_id() || user_can( $u, 'manage_options' ) ) {
								continue;
							}
							?>
							<option value="u:<?php echo (int) $u->ID; ?>"><?php echo esc_html( $u->display_name . ' · ' . $u->user_login ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				</select>
			</p>
			<p>
				<label for="pka-rol-elegido"><strong>Rol</strong></label><br>
				<select id="pka-rol-elegido" name="rol" required>
					<?php foreach ( $roles as $c => $r ) : ?>
						<option value="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $r['nombre'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="pka-rol-correo"><strong>Correo</strong> <span class="description">(solo si todavía no entra al panel)</span></label><br>
				<input type="email" id="pka-rol-correo" name="correo" class="regular-text">
				<br><span class="description">Se le crea su acceso y le llega un correo para elegir su contraseña.</span>
			</p>
			<p><button class="button button-primary">Dar acceso</button></p>
		</form>
		<?php
	}

	private static function campos( string $operacion ): void {
		?>
		<input type="hidden" name="action" value="pka_rol">
		<input type="hidden" name="operacion" value="<?php echo esc_attr( $operacion ); ?>">
		<?php
		wp_nonce_field( 'pka_rol' );
	}

	public static function guardar(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Solo el administrador puede hacer esto.', 403 );
		}

		check_admin_referer( 'pka_rol' );

		$op    = isset( $_POST['operacion'] ) ? sanitize_key( $_POST['operacion'] ) : '';
		$clave = isset( $_POST['rol'] ) ? sanitize_key( wp_unslash( $_POST['rol'] ) ) : '';
		$volver = self::url();

		if ( 'guardar' === $op ) {
			$r = Roles::guardar(
				array(
					'nombre'  => isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '',
					'modulos' => array_map( 'sanitize_key', (array) wp_unslash( $_POST['modulos'] ?? array() ) ),
					'alcance' => isset( $_POST['alcance'] ) ? sanitize_key( $_POST['alcance'] ) : '',
					'areas'   => array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['areas'] ?? array() ) ),
				),
				$clave
			);
			$ok = 'Rol guardado.';

			if ( $r instanceof WP_Error ) {
				$volver = self::url( array( 'rol' => '' !== $clave ? $clave : 'nuevo' ) );
			}
		} elseif ( 'borrar' === $op ) {
			$r  = Roles::borrar( $clave );
			$ok = 'Rol borrado.';
		} elseif ( 'cambiar' === $op ) {
			$uid = isset( $_POST['usuario'] ) ? absint( $_POST['usuario'] ) : 0;
			$r   = isset( $_POST['que'] ) && 'quitar' === $_POST['que'] ? Roles::quitar( $uid ) : Roles::asignar( $uid, $clave );
			$ok  = isset( $_POST['que'] ) && 'quitar' === $_POST['que'] ? 'Acceso quitado.' : 'Rol cambiado.';
		} elseif ( 'asignar' === $op ) {
			$r  = self::asignarPersona( isset( $_POST['persona'] ) ? sanitize_text_field( wp_unslash( $_POST['persona'] ) ) : '', $clave, isset( $_POST['correo'] ) ? sanitize_email( wp_unslash( $_POST['correo'] ) ) : '' );
			$ok = 'Acceso dado. Si se le creó un usuario, le llegó un correo para elegir su contraseña.';
		} else {
			$r = new WP_Error( 'pka_rol', 'Acción no válida.' );
		}

		Avisos::agregar( $r instanceof WP_Error ? 'error' : 'success', esc_html( $r instanceof WP_Error ? $r->get_error_message() : $ok ) );
		Menu::volverA( $volver );
	}

	/**
	 * "t:ID" (trabajador: se usa su usuario o se le crea uno) o "u:ID" (usuario del panel).
	 */
	public static function asignarPersona( string $persona, string $clave, string $correo = '' ): true|WP_Error {
		global $wpdb;

		[ $tipo, $id ] = array_pad( explode( ':', $persona, 2 ), 2, '0' );
		$id            = (int) $id;

		if ( 'u' === $tipo ) {
			return Roles::asignar( $id, $clave );
		}

		$t = 't' === $tipo ? Trabajadores::buscar( $id ) : null;

		if ( ! $t || Trabajadores::ACTIVO !== $t['estado'] ) {
			return new WP_Error( 'pka_no_existe', 'Elige a una persona.' );
		}

		if ( ! Roles::buscar( $clave ) ) {
			return new WP_Error( 'pka_rol_no_existe', 'Elige un rol.' );
		}

		$uid = (int) $t['user_id'];

		if ( ! $uid ) {
			$usuario = PantallaDelegar::crearAcceso( $t, '' !== $correo ? $correo : (string) $t['correo'] );

			if ( $usuario instanceof WP_Error ) {
				return $usuario;
			}

			$uid = (int) $usuario->ID;
			$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'user_id' => $uid ), array( 'id' => (int) $t['id'] ) );
		}

		return Roles::asignar( $uid, $clave );
	}
}
