<?php

namespace Pekokis\Asistencia\WordPress;

use Pekokis\Asistencia\Nucleo\ValidacionTrabajador;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Roles y permisos (Personas → Roles y permisos, 0.27.0).
 *
 * Un rol tiene un nombre, los módulos del panel que ve (cada módulo da sus
 * permisos y sus pantallas) y su alcance: todo el taller o solo ciertas áreas
 * (ver Alcance). Se asigna a usuarios del panel que no son administradores:
 * el administrador sigue viéndolo todo. Las reglas de siempre no cambian:
 * nadie aprueba sus propias marcas ni registra su propio honorario, y todo
 * queda en la auditoría.
 *
 * Se guarda en la opción pka_roles; el rol de cada usuario, en su meta pka_rol.
 * Al asignar o editar un rol se recalculan las capacidades del usuario.
 */
final class Roles {
	public const OPCION    = 'pka_roles';
	public const META      = 'pka_rol';
	public const TODO      = 'todo';
	public const POR_AREAS = 'areas';

	/**
	 * clave => [nombre, ayuda, niveles (nivel => capacidades), pantallas (slugs del menú), sensible].
	 * Los niveles son "si" (todo o nada) o "ver" / "cambiar".
	 */
	public const MODULOS = array(
		'dashboard' => array( 'Dashboard, resumen del mes y cumpleaños', 'Cifras del día y del mes, gráficos, "Requiere tu atención" y el calendario de cumpleaños.', array( 'si' => array( Capacidades::VER_EQUIPO ) ), array( 'pka-dashboard', 'pka-resumen', 'pka-cumpleanos' ), false ),
		'hoy'       => array( 'Asistencia de hoy', 'Quién llegó, quién falta y las alertas del día.', array( 'si' => array( Capacidades::VER_EQUIPO ) ), array( 'pka-asistencia' ), false ),
		'registros' => array( 'Registros, solicitudes e informe por persona', 'Las marcas día por día y las solicitudes "olvidé marcar". Con "Ver y corregir": aprobar, corregir y agregar marcas (nunca las suyas).', array( 'ver' => array( Capacidades::VER_EQUIPO ), 'cambiar' => array( Capacidades::VER_EQUIPO, Capacidades::APROBAR, Capacidades::MARCA_MANUAL ) ), array( 'pka-registros', 'pka-solicitudes', 'pka-informe' ), false ),
		'horarios'  => array( 'Horarios y feriados', 'Horarios base, cambios por un día o un periodo, y feriados.', array( 'si' => array( Capacidades::HORARIOS ) ), array( 'pka-horarios', 'pka-calendario' ), false ),
		'ausencias' => array( 'Ausencias, tardanzas y contabilidad de horas', 'Registrar ausencias, justificar faltas y tardanzas, y ajustar horas.', array( 'si' => array( Capacidades::JUSTIFICAR ) ), array( 'pka-ausencias', 'pka-horas' ), false ),
		'sueldos'   => array( 'Sueldos, calculadora y simulador', 'Honorarios, tarifas y montos a pagar.', array( 'si' => array( Capacidades::VER_SUELDOS ) ), array( 'pka-sueldos', 'pka-pagos', 'pka-simulador' ), true ),
		'recibos'   => array( 'Recibos y constancias', 'Revisar recibos por honorarios y constancias de retención, y ver sus PDF.', array( 'si' => array( Capacidades::RECIBOS ) ), array( 'pka-recibos' ), true ),
		'personas'  => array( 'Perfiles, áreas y celulares', 'Agregar, editar y cesar personas; áreas; aprobar celulares.', array( 'si' => array( Capacidades::GESTIONAR_PERSONAL ) ), array( 'pka-trabajadores', 'pka-areas', 'pka-celulares' ), false ),
		'informes'  => array( 'Informes y exportación', 'Descargar informes, el registro de asistencia y la planilla.', array( 'si' => array( Capacidades::EXPORTAR ) ), array( 'pka-exportar' ), false ),
		'auditoria' => array( 'Auditoría', 'Todo lo que se cambió, quién y cuándo.', array( 'si' => array( Capacidades::AUDITORIA ) ), array( 'pka-historial' ), false ),
		'ajustes'   => array( 'Seguridad y reglas', 'Presencia en el taller, reglas de horas y avisos.', array( 'si' => array( Capacidades::AJUSTES ) ), array( 'pka-ajustes' ), true ),
	);

	/** Nombre de cada nivel. */
	public const NIVELES = array(
		'si'      => 'Sí',
		'ver'     => 'Solo ver',
		'cambiar' => 'Ver y corregir',
	);

	/** @return array<string, array{nombre: string, modulos: array<string, string>, alcance: string, areas: string[]}> */
	public static function todos(): array {
		$roles = get_option( self::OPCION, array() );

		return is_array( $roles ) ? $roles : array();
	}

	/** @return array{nombre: string, modulos: array<string, string>, alcance: string, areas: string[]}|null */
	public static function buscar( string $clave ): ?array {
		return self::todos()[ $clave ] ?? null;
	}

	/** Rol del usuario, si tiene uno (los administradores no tienen: ven todo). */
	public static function delUsuario( int $userId ): ?array {
		if ( ! $userId ) {
			return null;
		}

		$clave = (string) get_user_meta( $userId, self::META, true );

		return '' !== $clave ? self::buscar( $clave ) : null;
	}

	/** @return string[] Capacidades que da un rol. */
	public static function capacidades( array $rol ): array {
		$caps = array();

		foreach ( (array) $rol['modulos'] as $modulo => $nivel ) {
			$caps = array_merge( $caps, self::MODULOS[ $modulo ][2][ $nivel ] ?? array() );
		}

		if ( self::TODO === $rol['alcance'] ) {
			$caps[] = Capacidades::VER_TODO;
		}

		return array_values( array_unique( $caps ) );
	}

	/** @return string[] Pantallas (slugs del menú) que ve un rol. */
	public static function pantallas( array $rol ): array {
		$slugs = array();

		foreach ( array_keys( (array) $rol['modulos'] ) as $modulo ) {
			$slugs = array_merge( $slugs, self::MODULOS[ $modulo ][3] ?? array() );
		}

		return array_values( array_unique( $slugs ) );
	}

	/** ¿El usuario actual puede abrir esa pantalla? Sin rol (administrador u otros), sí. */
	public static function pantallaPermitida( string $slug ): bool {
		$rol = self::delUsuario( get_current_user_id() );

		// La ayuda la ve cualquiera que entre al panel, tenga el rol que tenga.
		return null === $rol || Ayuda::PANTALLA === $slug || in_array( $slug, self::pantallas( $rol ), true );
	}

	/** Dirección de la primera pantalla que puede ver el usuario actual. */
	public static function primeraPantalla(): string {
		$rol = self::delUsuario( get_current_user_id() );

		foreach ( self::MODULOS as $clave => $m ) {
			if ( $rol && isset( $rol['modulos'][ $clave ] ) ) {
				return admin_url( 'admin.php?page=' . $m[3][0] );
			}
		}

		return admin_url( 'profile.php' );
	}

	/**
	 * Al abrir una pantalla del panel que el rol no incluye: el Dashboard lleva
	 * a la primera permitida; las demás se niegan.
	 */
	public static function protegerPantalla(): void {
		$pagina = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! str_starts_with( $pagina, 'pka-' ) || str_starts_with( $pagina, 'pka-g-' ) || self::pantallaPermitida( $pagina ) ) {
			return;
		}

		if ( 'pka-dashboard' === $pagina ) {
			wp_safe_redirect( self::primeraPantalla() );
			exit;
		}

		wp_die( 'Tu rol no incluye esta pantalla. Pídele acceso al administrador.', 403 );
	}

	/**
	 * Crea o edita un rol.
	 *
	 * @param array<string, mixed> $datos nombre, modulos (clave => nivel), alcance, areas.
	 * @return string|WP_Error Clave del rol.
	 */
	public static function guardar( array $datos, string $clave = '' ): string|WP_Error {
		$roles  = self::todos();
		$nombre = trim( (string) preg_replace( '/\s+/u', ' ', (string) ( $datos['nombre'] ?? '' ) ) );

		if ( '' === $nombre || mb_strlen( $nombre ) > 60 ) {
			return new WP_Error( 'pka_rol_nombre', 'Escribe el nombre del rol (hasta 60 letras).' );
		}

		foreach ( $roles as $c => $r ) {
			if ( $c !== $clave && ValidacionTrabajador::claveArea( $r['nombre'] ) === ValidacionTrabajador::claveArea( $nombre ) ) {
				return new WP_Error( 'pka_rol_nombre', 'Ya hay un rol con ese nombre.' );
			}
		}

		$modulos = array();

		foreach ( (array) ( $datos['modulos'] ?? array() ) as $modulo => $nivel ) {
			if ( isset( self::MODULOS[ $modulo ][2][ (string) $nivel ] ) ) {
				$modulos[ (string) $modulo ] = (string) $nivel;
			}
		}

		if ( ! $modulos ) {
			return new WP_Error( 'pka_rol_modulos', 'Marca al menos un módulo.' );
		}

		$alcance = self::POR_AREAS === ( $datos['alcance'] ?? '' ) ? self::POR_AREAS : self::TODO;
		$validas = Areas::nombres( true );
		$areas   = array_values( array_intersect( $validas, array_map( 'strval', (array) ( $datos['areas'] ?? array() ) ) ) );

		if ( self::POR_AREAS === $alcance && ! $areas ) {
			return new WP_Error( 'pka_rol_areas', 'Elige al menos un área, o "Todo el taller".' );
		}

		$antes = '' !== $clave ? ( $roles[ $clave ] ?? null ) : null;

		if ( '' !== $clave && ! $antes ) {
			return new WP_Error( 'pka_rol_no_existe', 'Ese rol no existe.' );
		}

		if ( '' === $clave ) {
			$base  = sanitize_title( $nombre );
			$clave = '' !== $base ? $base : 'rol';

			for ( $n = 2; isset( $roles[ $clave ] ); $n++ ) {
				$clave = $base . '-' . $n;
			}
		}

		$rol             = array( 'nombre' => $nombre, 'modulos' => $modulos, 'alcance' => $alcance, 'areas' => self::POR_AREAS === $alcance ? $areas : array() );
		$roles[ $clave ] = $rol;
		update_option( self::OPCION, $roles, false );

		foreach ( self::usuariosCon( $clave ) as $u ) {
			self::aplicar( $u, $rol );
		}

		Auditoria::registrar( $antes ? 'rol.editar' : 'rol.crear', 'rol', null, $antes ? self::paraAuditoria( $antes ) : null, self::paraAuditoria( $rol ) );

		return $clave;
	}

	/** Borra un rol que nadie tiene. */
	public static function borrar( string $clave ): true|WP_Error {
		$roles = self::todos();

		if ( ! isset( $roles[ $clave ] ) ) {
			return new WP_Error( 'pka_rol_no_existe', 'Ese rol no existe.' );
		}

		if ( self::usuariosCon( $clave ) ) {
			return new WP_Error( 'pka_rol_en_uso', 'Ese rol lo tiene alguien: cámbiale el rol o quítale el acceso antes de borrarlo.' );
		}

		$antes = $roles[ $clave ];
		unset( $roles[ $clave ] );
		update_option( self::OPCION, $roles, false );
		Auditoria::registrar( 'rol.borrar', 'rol', null, self::paraAuditoria( $antes ), null );

		return true;
	}

	/** Da un rol a un usuario del panel (nunca a un administrador ni a uno mismo). */
	public static function asignar( int $userId, string $clave ): true|WP_Error {
		$usuario = get_userdata( $userId );
		$rol     = self::buscar( $clave );

		if ( ! $usuario || ! $rol ) {
			return new WP_Error( 'pka_rol_no_existe', 'Ese usuario o ese rol no existen.' );
		}

		if ( user_can( $usuario, 'manage_options' ) || $userId === get_current_user_id() ) {
			return new WP_Error( 'pka_rol_propio', 'A un administrador, o a ti mismo, no se le asigna un rol: el administrador ya lo ve todo.' );
		}

		$antes = (string) get_user_meta( $userId, self::META, true );

		// El rol de WordPress queda sin permisos propios: todo sale del rol de asistencia.
		$usuario->set_role( Capacidades::ROL_DELEGADO );
		update_user_meta( $userId, self::META, $clave );
		delete_user_meta( $userId, Admin\PantallaDelegar::META ); // Los permisos sueltos de la versión anterior.
		self::aplicar( $usuario, $rol );

		Auditoria::registrar( 'rol.asignar', self::entidad( $userId ), self::entidadId( $userId ), '' !== $antes ? array( 'rol' => self::nombre( $antes ) ) : null, array( 'rol' => $rol['nombre'], 'usuario' => $usuario->display_name ) );

		return true;
	}

	/** Quita el acceso: el usuario queda sin permisos de asistencia. */
	public static function quitar( int $userId ): true|WP_Error {
		$usuario = get_userdata( $userId );

		if ( ! $usuario || user_can( $usuario, 'manage_options' ) || $userId === get_current_user_id() ) {
			return new WP_Error( 'pka_rol_propio', 'A ese usuario no se le puede quitar el acceso desde aquí.' );
		}

		$antes = (string) get_user_meta( $userId, self::META, true );

		delete_user_meta( $userId, self::META );
		delete_user_meta( $userId, Admin\PantallaDelegar::META );

		foreach ( self::todasLasCapacidades() as $cap ) {
			$usuario->remove_cap( $cap );
		}

		Auditoria::registrar( 'rol.quitar', self::entidad( $userId ), self::entidadId( $userId ), array( 'rol' => '' !== $antes ? self::nombre( $antes ) : 'permisos sueltos' ), array( 'usuario' => $usuario->display_name ) );

		return true;
	}

	/** @return WP_User[] Usuarios con ese rol. */
	public static function usuariosCon( string $clave ): array {
		return get_users( array( 'meta_key' => self::META, 'meta_value' => $clave ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/** @return WP_User[] Usuarios con algún rol de asistencia. */
	public static function usuarios(): array {
		return get_users( array( 'meta_key' => self::META, 'meta_compare' => 'EXISTS' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	public static function nombre( string $clave ): string {
		return (string) ( self::buscar( $clave )['nombre'] ?? $clave );
	}

	/** El rol en palabras: "Registros (ver y corregir), Horarios · solo Producción". */
	public static function resumen( array $rol ): string {
		$partes = array();

		foreach ( (array) $rol['modulos'] as $modulo => $nivel ) {
			$partes[] = self::MODULOS[ $modulo ][0] . ( 'si' !== $nivel ? ' (' . mb_strtolower( self::NIVELES[ $nivel ] ) . ')' : '' );
		}

		return implode( ', ', $partes ) . ' · ' . ( self::POR_AREAS === $rol['alcance'] ? 'solo ' . implode( ', ', (array) $rol['areas'] ) : 'todo el taller' );
	}

	/** @return string[] */
	public static function todasLasCapacidades(): array {
		return array( Capacidades::VER_EQUIPO, Capacidades::VER_TODO, Capacidades::APROBAR, Capacidades::MARCA_MANUAL, Capacidades::GESTIONAR_PERSONAL, Capacidades::VER_SUELDOS, Capacidades::AJUSTES, Capacidades::AUDITORIA, Capacidades::EXPORTAR, Capacidades::HORARIOS, Capacidades::RECIBOS, Capacidades::JUSTIFICAR );
	}

	private static function aplicar( WP_User $usuario, array $rol ): void {
		$caps = self::capacidades( $rol );

		foreach ( self::todasLasCapacidades() as $cap ) {
			if ( in_array( $cap, $caps, true ) ) {
				$usuario->add_cap( $cap );
			} else {
				$usuario->remove_cap( $cap );
			}
		}
	}

	/** @return array<string, string> */
	private static function paraAuditoria( array $rol ): array {
		return array( 'nombre' => $rol['nombre'], 'modulos' => self::resumen( $rol ) );
	}

	/** La auditoría lo cuelga del trabajador si el usuario es un trabajador. */
	private static function entidad( int $userId ): string {
		return self::trabajadorDe( $userId ) ? 'trabajador' : 'usuario';
	}

	private static function entidadId( int $userId ): int {
		$id = self::trabajadorDe( $userId );

		return $id ? $id : $userId;
	}

	/** Id del trabajador enlazado al usuario (0 si no hay). */
	public static function trabajadorDe( int $userId ): int {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Tablas::nombre( 'trabajadores' ) . ' WHERE user_id = %d', $userId ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
