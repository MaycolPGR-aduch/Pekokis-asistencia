<?php

namespace Pekokis\Asistencia\WordPress;

use Pekokis\Asistencia\WordPress\Admin\Avisos;
use Pekokis\Asistencia\WordPress\Admin\PantallaDashboard;
use Pekokis\Asistencia\WordPress\Admin\PantallaRoles;
use Pekokis\Asistencia\WordPress\Admin\Tema;
use WP_Error;
use WP_Session_Tokens;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * "Ver como" (0.33.0): el administrador mira el panel como lo ve otra persona,
 * sin su contraseña y sin poder cambiar nada.
 *
 * - La vista se guarda en la sesión de ese navegador (no en el usuario), dura
 *   MINUTOS y se acaba al salir o al cerrar la sesión.
 * - Solo al abrir (GET) una pantalla de Asistencia o /gerencia/, la petición
 *   corre con el usuario de esa persona: menú, permisos, áreas y "lo suyo"
 *   salen iguales, porque es el mismo código.
 * - Todo lo demás de wp-admin se detiene mientras dura la vista: guardar,
 *   aprobar, descargar, su perfil y las pantallas de WordPress.
 * - Nada queda a nombre de la persona: la auditoría y los avisos usan actor()
 *   y sus preferencias (filtros) no se tocan.
 */
final class VerComo {
	public const ACCION  = 'pka_ver_como';
	public const MINUTOS = 30;

	private const CLAVE = 'pka_ver_como';

	/** Administrador que está mirando (0 si la petición no es una vista). */
	private static int $real = 0;

	/** Nonce del administrador para salir; se crea antes de cambiar de usuario. */
	private static string $nonce = '';

	public static function registrar(): void {
		add_action( 'init', array( self::class, 'aplicar' ), -1000 );
		add_action( 'admin_post_' . self::ACCION, array( self::class, 'accion' ) );
		add_action( 'in_admin_header', array( self::class, 'franja' ), 5 );
	}

	/** ¿Esta petición se está mostrando como otra persona? */
	public static function activo(): bool {
		return self::$real > 0;
	}

	/** Quien usa el panel de verdad: en una vista, el administrador; si no, el usuario actual. */
	public static function actor(): int {
		return self::$real ? self::$real : get_current_user_id();
	}

	/** Se puede ver como alguien que entra al panel y no es administrador. */
	public static function sePuede( ?WP_User $usuario ): bool {
		return $usuario && $usuario->exists() && ! user_can( $usuario, 'manage_options' ) && ( Roles::delUsuario( $usuario->ID ) || Tema::soloAsistencia( $usuario ) );
	}

	/** Empieza la vista en la sesión de este navegador. */
	public static function iniciar( int $userId ): true|WP_Error {
		$usuario = get_userdata( $userId );
		$token   = wp_get_session_token();

		if ( self::activo() || ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'pka_ver_como', 'Solo el administrador puede ver el panel como otra persona.' );
		}

		if ( ! $usuario || ! self::sePuede( $usuario ) ) {
			return new WP_Error( 'pka_ver_como', 'Esa persona no entra al panel, o es administrador y ve lo mismo que tú.' );
		}

		$sesiones = WP_Session_Tokens::get_instance( get_current_user_id() );
		$sesion   = '' !== $token ? $sesiones->get( $token ) : null;

		if ( ! $sesion ) {
			return new WP_Error( 'pka_ver_como', 'Vuelve a iniciar sesión para usar "Ver como".' );
		}

		$sesion[ self::CLAVE ] = array( 'usuario' => $userId, 'hasta' => time() + self::MINUTOS * MINUTE_IN_SECONDS );
		$sesiones->update( $token, $sesion );

		$trabajador = Roles::trabajadorDe( $userId );
		Auditoria::registrar( 'rol.ver_como', $trabajador ? 'trabajador' : 'usuario', $trabajador ? $trabajador : $userId, null, array( 'usuario' => $usuario->display_name ) );

		return true;
	}

	public static function terminar(): void {
		$token    = wp_get_session_token();
		$sesiones = WP_Session_Tokens::get_instance( self::actor() );
		$sesion   = '' !== $token ? $sesiones->get( $token ) : null;

		if ( $sesion && isset( $sesion[ self::CLAVE ] ) ) {
			unset( $sesion[ self::CLAVE ] );
			$sesiones->update( $token, $sesion );
		}
	}

	/** Persona que se está viendo en la sesión de este navegador, o null. */
	public static function vigente(): ?WP_User {
		$token = wp_get_session_token();

		if ( '' === $token || ! current_user_can( 'manage_options' ) ) {
			return null;
		}

		$vista = WP_Session_Tokens::get_instance( get_current_user_id() )->get( $token )[ self::CLAVE ] ?? null;

		if ( ! is_array( $vista ) ) {
			return null;
		}

		$usuario = get_userdata( (int) $vista['usuario'] );

		// Venció, le quitaron el acceso o ahora es administrador.
		if ( (int) $vista['hasta'] < time() || ! $usuario || ! self::sePuede( $usuario ) ) {
			self::terminar();

			return null;
		}

		return $usuario;
	}

	/**
	 * Qué hacer con una petición mientras dura la vista:
	 * "mostrar" (como la persona), "inicio" (a su primera pantalla),
	 * "detener" (no se puede en la vista) o "nada" (sigue como siempre).
	 */
	public static function decidir( string $metodo, bool $enAdmin, string $archivo, string $pagina, string $accion, bool $gerencia ): string {
		$mirar = in_array( $metodo, array( 'GET', 'HEAD' ), true );

		if ( $gerencia ) {
			return $mirar ? 'mostrar' : 'detener';
		}

		if ( ! $enAdmin || 'admin-ajax.php' === $archivo || ( 'admin-post.php' === $archivo && self::ACCION === $accion ) ) {
			return 'nada';
		}

		if ( $mirar && 'admin.php' === $archivo && str_starts_with( $pagina, 'pka-' ) ) {
			return 'mostrar';
		}

		return $mirar && 'index.php' === $archivo ? 'inicio' : 'detener';
	}

	public static function aplicar(): void {
		global $pagenow;

		if ( ! is_user_logged_in() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		$usuario = self::vigente();

		if ( ! $usuario ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification -- solo decide si la petición pasa; cada acción revisa su nonce.
		$que = self::decidir(
			strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ),
			is_admin(),
			(string) $pagenow,
			isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '',
			isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '',
			GerenciaMovil::RUTA === GerenciaMovil::rutaActual()
		);
		// phpcs:enable

		if ( 'mostrar' === $que ) {
			self::mostrarComo( $usuario );
		} elseif ( 'inicio' === $que ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . PantallaDashboard::SLUG ) );
			exit;
		} elseif ( 'detener' === $que ) {
			self::detener( $usuario );
		}
	}

	/** La petición sigue con el usuario de la persona. Solo para mostrar una pantalla. */
	public static function mostrarComo( WP_User $usuario ): void {
		self::$nonce = wp_create_nonce( self::ACCION );
		self::$real  = get_current_user_id();

		wp_set_current_user( $usuario->ID );

		// Mirar no cambia las preferencias de la persona (filtros, columnas, ajustes de WordPress).
		foreach ( array( 'add', 'update', 'delete' ) as $cambio ) {
			add_filter( $cambio . '_user_metadata', '__return_false', PHP_INT_MAX );
		}
	}

	/** Vuelve al administrador dentro de la misma petición (para las pruebas). */
	public static function restaurar(): void {
		foreach ( array( 'add', 'update', 'delete' ) as $cambio ) {
			remove_filter( $cambio . '_user_metadata', '__return_false', PHP_INT_MAX );
		}

		if ( self::$real ) {
			$real        = self::$real;
			self::$real  = 0;
			self::$nonce = '';
			wp_set_current_user( $real );
		}
	}

	private static function detener( WP_User $usuario ): never {
		nocache_headers();
		wp_die(
			'<h1>En esta vista solo puedes mirar</h1>'
			. '<p>Estás viendo el panel como <strong>' . esc_html( $usuario->display_name ) . '</strong>. No se guardó ni se descargó nada. Para hacer cambios o abrir otras páginas de WordPress, sal de la vista.</p>'
			. self::formularioSalir( wp_create_nonce( self::ACCION ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapa lo suyo.
			. '<p><a href="' . esc_url( admin_url( 'admin.php?page=' . PantallaDashboard::SLUG ) ) . '">Seguir mirando</a></p>',
			'En esta vista solo puedes mirar',
			array( 'response' => 403 )
		);
	}

	/** Entrar a la vista y salir de ella (admin-post). */
	public static function accion(): void {
		check_admin_referer( self::ACCION );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Solo el administrador puede hacer esto.', 403 );
		}

		if ( isset( $_POST['que'] ) && 'salir' === $_POST['que'] ) {
			self::terminar();
			wp_safe_redirect( PantallaRoles::url() );
			exit;
		}

		$r = self::iniciar( isset( $_POST['usuario'] ) ? absint( $_POST['usuario'] ) : 0 );

		if ( $r instanceof WP_Error ) {
			Avisos::agregar( 'error', esc_html( $r->get_error_message() ) );
			wp_safe_redirect( PantallaRoles::url() );
			exit;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . PantallaDashboard::SLUG ) );
		exit;
	}

	/** Botón "Ver como" de una persona, en Roles y permisos. */
	public static function boton( WP_User $usuario ): void {
		if ( ! self::sePuede( $usuario ) ) {
			return;
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-mt-xs">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACCION ); ?>">
			<input type="hidden" name="usuario" value="<?php echo (int) $usuario->ID; ?>">
			<?php wp_nonce_field( self::ACCION ); ?>
			<button class="button" aria-label="<?php echo esc_attr( 'Ver el panel como ' . $usuario->display_name ); ?>">Ver como</button>
		</form>
		<?php
	}

	/** Franja fija de la vista, arriba de cada pantalla. */
	public static function franja(): void {
		if ( ! self::activo() ) {
			return;
		}

		$usuario = wp_get_current_user();
		$rol     = Roles::delUsuario( $usuario->ID );
		?>
		<div class="pk-vercomo" id="pk-vercomo" role="region" aria-label="Vista de otra persona">
			<p>
				Estás viendo el panel como <strong><?php echo esc_html( $usuario->display_name ); ?></strong><?php echo $rol ? esc_html( ' (' . $rol['nombre'] . ')' ) : ''; ?>.
				<span id="pk-vercomo-nota" role="status">Solo puedes mirar.</span>
			</p>
			<?php echo self::formularioSalir( self::$nonce ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapa lo suyo. ?>
		</div>
		<?php
	}

	private static function formularioSalir( string $nonce ): string {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="pk-vercomo-salir">'
			. '<input type="hidden" name="action" value="' . esc_attr( self::ACCION ) . '">'
			. '<input type="hidden" name="que" value="salir">'
			. '<input type="hidden" name="_wpnonce" value="' . esc_attr( $nonce ) . '">'
			. '<button class="button button-primary">Salir de la vista</button>'
			. '</form>';
	}
}
