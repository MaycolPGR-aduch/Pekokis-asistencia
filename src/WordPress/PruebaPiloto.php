<?php

namespace Pekokis\Asistencia\WordPress;

use Pekokis\Asistencia\Nucleo\ValidacionPiloto;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Prueba piloto. Mientras dura, el administrador puede borrar lo registrado
 * para empezar de cero. Al terminarla, la herramienta deja de estar
 * disponible: desde entonces nada se borra (el registro de asistencia se
 * conserva 5 años).
 *
 * La actividad se borra completa: las marcas van encadenadas por hash, y
 * borrar solo una parte rompería la cadena. Se conservan las personas (con
 * su celular ya activado), horarios, feriados, redes, pantallas, ajustes y
 * honorarios. La auditoría no se borra: registra qué se borró y quién.
 *
 * El día desde el que cuenta el registro (inicio()) acota Jornadas::periodoDe
 * y Seguimiento: antes de ese día no hay jornadas ni faltas.
 */
final class PruebaPiloto {
	public const OPCION = 'pka_piloto';

	/** Actividad que siempre se borra. */
	public const ASISTENCIA = array( 'marcas', 'revisiones', 'correcciones', 'tardanzas', 'horas_ajustes', 'sobretiempo', 'avisos', 'solicitudes_celular' );

	/** Se borran si se marca "Pagos marcados y descuentos". */
	public const PAGOS = array( 'pagos', 'descuentos' );

	/** Se borran (con sus PDF) si se marca "Recibos y constancias". */
	public const DOCUMENTOS = array( 'recibos', 'constancias' );

	/** Lo que se borra de cada persona que se quita (además de su actividad). */
	private const DE_LA_PERSONA = array( 'credenciales', 'dispositivos', 'activaciones', 'sueldos', 'reingresos', 'horario_cambios', 'ausencias', 'pagos', 'descuentos' );

	/** Roles del panel que se pueden quitar como "usuarios de prueba". */
	private const ROLES = array( Capacidades::ROL_JEFE, Capacidades::ROL_RRHH, Capacidades::ROL_GERENCIA, Capacidades::ROL_DELEGADO );

	/** @return array{terminada: string, por: string, inicio: string, limpiezas: int, ultima: string} */
	public static function estado(): array {
		$guardado = get_option( self::OPCION, array() );

		return wp_parse_args( is_array( $guardado ) ? $guardado : array(), array( 'terminada' => '', 'por' => '', 'inicio' => '', 'limpiezas' => 0, 'ultima' => '' ) );
	}

	public static function activa(): bool {
		return '' === (string) self::estado()['terminada'];
	}

	/** Desde qué día cuenta el registro ('' = desde siempre). */
	public static function inicio(): string {
		return (string) self::estado()['inicio'];
	}

	/**
	 * Cuántas filas hay de cada cosa que se puede borrar.
	 *
	 * @return array<string, int>
	 */
	public static function conteos(): array {
		global $wpdb;

		$conteos = array();

		foreach ( array_merge( self::ASISTENCIA, self::PAGOS, self::DOCUMENTOS ) as $tabla ) {
			$conteos[ $tabla ] = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Tablas::nombre( $tabla ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		$conteos['ausencias'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Tablas::nombre( 'ausencias' ) . ' WHERE hasta < %s', self::hoy() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return $conteos;
	}

	/** @return string[] Meses (Y-m) con marcas, del más antiguo al más reciente. */
	public static function mesesConMarcas(): array {
		global $wpdb;

		return array_map( 'strval', (array) $wpdb->get_col( "SELECT DISTINCT DATE_FORMAT( dia_laboral, '%Y-%m' ) AS mes FROM " . Tablas::nombre( 'marcas' ) . ' ORDER BY mes' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/** @return array<int, array<string, mixed>> Todas las personas, en cualquier estado. */
	public static function personas(): array {
		global $wpdb;

		return (array) $wpdb->get_results( 'SELECT id, dni, nombres, apellidos, estado FROM ' . Tablas::nombre( 'trabajadores' ) . ' ORDER BY apellidos, nombres', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/** @return array<int, \WP_User> id => usuario. Usuarios del panel que se pueden quitar (nunca un administrador ni uno mismo). */
	public static function usuariosDePrueba(): array {
		$usuarios = array();

		foreach ( get_users( array( 'role__in' => self::ROLES ) ) as $u ) {
			if ( (int) $u->ID !== get_current_user_id() && ! user_can( $u, 'manage_options' ) ) {
				$usuarios[ (int) $u->ID ] = $u;
			}
		}

		return $usuarios;
	}

	/** @return array<int, array<string, mixed>> */
	public static function redes(): array {
		global $wpdb;

		return (array) $wpdb->get_results( 'SELECT id, red, nombre, activa FROM ' . Tablas::nombre( 'redes' ) . ' ORDER BY id', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Borra lo registrado en la prueba.
	 *
	 * @param array<string, mixed> $o pagos, documentos (bool); trabajadores, usuarios, redes (ids);
	 *                                inicio (Y-m-d); terminar (bool); palabra.
	 * @return array{borrado: array<string, int>, nube: array<string, bool|null>, personas: string[]}|WP_Error
	 */
	public static function borrar( array $o ): array|WP_Error {
		global $wpdb;

		if ( ! self::activa() ) {
			return new WP_Error( 'pka_piloto_terminada', 'La prueba piloto ya terminó: no se puede borrar nada.' );
		}

		$hoy     = self::hoy();
		$errores = ValidacionPiloto::errores( $o, $hoy );

		if ( $errores ) {
			return new WP_Error( 'pka_piloto_datos', implode( ' ', $errores ) );
		}

		$quien = wp_get_current_user()->display_name;

		// Antes de borrar, una copia de cada mes a la nube (si está configurada en Exportar).
		$nube = array();
		foreach ( self::mesesConMarcas() as $mes ) {
			$nube[ $mes ] = Respaldo::aLaNube( $mes, $quien . ' (antes de borrar la prueba piloto)' );
		}

		$ids      = static fn( string $k ): array => array_values( array_filter( array_map( 'intval', (array) ( $o[ $k ] ?? array() ) ) ) );
		$quitar   = array_values( array_intersect( $ids( 'trabajadores' ), array_map( static fn( array $t ): int => (int) $t['id'], self::personas() ) ) );
		$borrado  = array();
		$personas = array();

		// PDF de recibos y constancias: todos, o solo los de las personas que se quitan.
		foreach ( array( 'recibos' => Recibos::class, 'constancias' => Constancias::class ) as $tabla => $clase ) {
			$t     = Tablas::nombre( $tabla );
			$donde = ! empty( $o['documentos'] ) ? '1=1' : ( $quitar ? 'trabajador_id IN (' . implode( ',', $quitar ) . ')' : '1=0' );

			foreach ( (array) $wpdb->get_results( "SELECT * FROM {$t} WHERE {$donde}", ARRAY_A ) as $f ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( '' !== (string) $f['archivo'] ) {
					wp_delete_file( $clase::ruta( $f ) );
				}
			}

			$borrado[ $tabla ] = (int) $wpdb->query( "DELETE FROM {$t} WHERE {$donde}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		// DELETE y no TRUNCATE: los ids no se reutilizan (la auditoría los nombra).
		foreach ( array_merge( self::ASISTENCIA, empty( $o['pagos'] ) ? array() : self::PAGOS ) as $tabla ) {
			$borrado[ $tabla ] = (int) $wpdb->query( 'DELETE FROM ' . Tablas::nombre( $tabla ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		// Ausencias ya terminadas; las de hoy en adelante (vacaciones planeadas) se quedan.
		$borrado['ausencias'] = (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Tablas::nombre( 'ausencias' ) . ' WHERE hasta < %s', $hoy ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		foreach ( $quitar as $id ) {
			$t = Trabajadores::buscar( $id );

			foreach ( self::DE_LA_PERSONA as $tabla ) {
				$wpdb->delete( Tablas::nombre( $tabla ), array( 'trabajador_id' => $id ) );
			}

			$wpdb->delete( Tablas::nombre( 'trabajadores' ), array( 'id' => $id ) );
			$personas[] = $t ? Trabajadores::nombreCompleto( $t ) : '#' . $id;
		}

		$borrado['personas'] = count( $quitar );
		$usuarios            = array_values( array_intersect( $ids( 'usuarios' ), array_keys( self::usuariosDePrueba() ) ) );

		if ( $usuarios ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';

			foreach ( $usuarios as $uid ) {
				$wpdb->delete( Tablas::nombre( 'llaves_gerencia' ), array( 'user_id' => $uid ) );
				$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'user_id' => null ), array( 'user_id' => $uid ) );
				$wpdb->update( Tablas::nombre( 'trabajadores' ), array( 'jefe_user_id' => null ), array( 'jefe_user_id' => $uid ) );
				wp_delete_user( $uid, get_current_user_id() );
			}
		}

		$borrado['usuarios'] = count( $usuarios );
		$borrado['redes']    = 0;

		foreach ( $ids( 'redes' ) as $rid ) {
			$borrado['redes'] += (int) $wpdb->delete( Tablas::nombre( 'redes' ), array( 'id' => $rid ) );
		}

		Horarios::limpiarCache();

		$e              = self::estado();
		$e['limpiezas'] = (int) $e['limpiezas'] + 1;
		$e['ultima']    = Peticion::ahoraUtc();
		$e['inicio']    = (string) $o['inicio'];

		if ( ! empty( $o['terminar'] ) ) {
			$e['terminada'] = $hoy;
			$e['por']       = $quien;
		}

		update_option( self::OPCION, $e, false );

		Auditoria::registrar(
			'piloto.borrar',
			'sistema',
			null,
			null,
			array_filter( $borrado ) + array(
				'registro_desde' => (string) $o['inicio'],
				'prueba'         => ! empty( $o['terminar'] ) ? 'terminada' : 'sigue',
			) + ( $personas ? array( 'personas_quitadas' => implode( ', ', $personas ) ) : array() ),
			'Datos de la prueba piloto'
		);

		return array( 'borrado' => $borrado, 'nube' => $nube, 'personas' => $personas );
	}

	private static function hoy(): string {
		return wp_date( 'Y-m-d', null, Ajustes::zona() );
	}
}
