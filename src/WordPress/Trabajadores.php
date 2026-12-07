<?php

namespace Pekokis\Asistencia\WordPress;

use Pekokis\Asistencia\Nucleo\ValidacionIdentidad;
use Pekokis\Asistencia\Nucleo\ValidacionTrabajador;
use Pekokis\Asistencia\Nucleo\Vinculo;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Perfiles de los trabajadores. Cada alta, cambio y cese queda en la auditoría.
 */
final class Trabajadores {
	public const ACTIVO    = 'activo';
	public const CESADO    = 'cesado';
	// Registro propio desde el taller, esperando a gerencia; o rechazado.
	public const PENDIENTE = 'pendiente';
	public const RECHAZADO = 'rechazado';

	/** @return array<string, mixed>|null */
	public static function buscar( int $id ): ?array {
		global $wpdb;

		$tabla = Tablas::nombre( 'trabajadores' );
		$fila  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tabla} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return $fila ? $fila : null;
	}

	/** @return string[] Las áreas de las personas activas, sin repetir y en orden alfabético. */
	public static function areasEnUso(): array {
		global $wpdb;

		$tabla = Tablas::nombre( 'trabajadores' );
		$areas = array();

		foreach ( (array) $wpdb->get_col( "SELECT area FROM {$tabla} WHERE estado = 'activo' AND area <> ''" ) as $texto ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( \Pekokis\Asistencia\Nucleo\ValidacionTrabajador::areas( (string) $texto ) as $a ) {
				$areas[ \Pekokis\Asistencia\Nucleo\ValidacionTrabajador::claveArea( $a ) ] ??= $a;
			}
		}

		natcasesort( $areas );

		return array_values( $areas );
	}

	/** @return array<int, array<string, mixed>> Con la columna extra "celulares" (passkeys activas). */
	public static function listar( string $estado = self::ACTIVO, string $busqueda = '' ): array {
		global $wpdb;

		$t     = Tablas::nombre( 'trabajadores' );
		$c     = Tablas::nombre( 'credenciales' );
		$where = $wpdb->prepare( 't.estado = %s', $estado );

		if ( '' !== $busqueda ) {
			$like   = '%' . $wpdb->esc_like( $busqueda ) . '%';
			$where .= $wpdb->prepare( ' AND ( t.nombres LIKE %s OR t.apellidos LIKE %s OR t.dni LIKE %s OR t.area LIKE %s )', $like, $like, $like, $like );
		}

		// Con un rol por áreas, solo las personas de esas áreas (en todas las pantallas e informes).
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return Alcance::filtrar(
			(array) $wpdb->get_results(
				"SELECT t.*, ( SELECT COUNT(*) FROM {$c} c WHERE c.trabajador_id = t.id AND c.revocada_en IS NULL ) AS celulares
				FROM {$t} t WHERE {$where} ORDER BY t.apellidos, t.nombres",
				ARRAY_A
			)
		);
	}

	/**
	 * Crea o actualiza un perfil.
	 *
	 * @param array<string, mixed> $entrada
	 * @return int|WP_Error Id del trabajador, o error con los mensajes por campo en data['errores'].
	 */
	public static function guardar( array $entrada, ?int $id = null, string $motivo = '' ): int|WP_Error {
		global $wpdb;

		$datos   = ValidacionTrabajador::normalizar( $entrada + array( 'areas_conocidas' => Areas::nombres( true ) ) );
		$errores = ValidacionTrabajador::errores( $datos );
		$tabla   = Tablas::nombre( 'trabajadores' );

		// El enlace con su cuenta del panel es lo que impide que alguien apruebe sus propias marcas:
		// solo lo cambia el administrador, y un formulario sin ese campo no lo borra.
		if ( ! array_key_exists( 'user_id', $entrada ) || ! current_user_can( 'manage_options' ) ) {
			$datos['user_id'] = null !== $id ? (int) ( self::buscar( $id )['user_id'] ?? 0 ) : 0;
		}

		// Con un rol por áreas: solo personas de sus áreas, y deben seguir en alguna de ellas.
		if ( ( null !== $id && Alcance::fuera( $id ) ) || ( Alcance::limitado() && ! array_intersect( array_map( array( ValidacionTrabajador::class, 'claveArea' ), Alcance::areas() ), array_map( array( ValidacionTrabajador::class, 'claveArea' ), ValidacionTrabajador::areas( (string) $datos['area'] ) ) ) ) ) {
			return new WP_Error( 'pka_alcance', 'Solo puedes registrar o editar personas de tus áreas: ' . implode( ', ', Alcance::areas() ) . '.' );
		}

		if ( ! isset( $errores['horario_id'] ) && ! self::existeHorario( $datos['horario_id'] ) ) {
			$errores['horario_id'] = 'Ese horario no existe.';
		}

		$otro = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tabla} WHERE dni = %s AND id <> %d", $datos['dni'], (int) $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $otro ) {
			$errores['dni'] = 'Ya hay otro trabajador con ese DNI.';
		}

		if ( $datos['user_id'] > 0 && $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tabla} WHERE user_id = %d AND id <> %d", $datos['user_id'], (int) $id ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$errores['user_id'] = 'Ese usuario ya está enlazado con otro trabajador.';
		}

		// Nadie es su propio jefe. El formulario ya no muestra ese campo (lo aprueba gerencia),
		// así que un jefe guardado de antes se quita en lugar de impedir el enlace.
		if ( $datos['user_id'] > 0 && $datos['user_id'] === $datos['jefe_user_id'] ) {
			$datos['jefe_user_id'] = 0;
		}

		// Cumpleaños (día y mes): opcional; si se elige, tiene que existir.
		$cumpleDia = (string) ( $entrada['cumple_dia'] ?? '' );
		$cumpleMes = (string) ( $entrada['cumple_mes'] ?? '' );
		$cumple    = ValidacionIdentidad::cumpleanos( $cumpleDia, $cumpleMes );

		if ( '' === $cumple && ( '' !== $cumpleDia || '' !== $cumpleMes ) ) {
			$errores['cumpleanos'] = 'Elige un día y un mes que existan.';
		}

		if ( $errores ) {
			return new WP_Error( 'pka_datos_invalidos', 'Revisa los datos del trabajador.', array( 'errores' => $errores ) );
		}

		$fila = array(
			'dni'            => $datos['dni'],
			'nombres'        => $datos['nombres'],
			'apellidos'      => $datos['apellidos'],
			'telefono'       => $datos['telefono'],
			'correo'         => $datos['correo'],
			'cargo'          => $datos['cargo'],
			'area'           => $datos['area'],
			'jefe_user_id'   => $datos['jefe_user_id'] > 0 ? $datos['jefe_user_id'] : null,
			'user_id'        => $datos['user_id'] > 0 ? $datos['user_id'] : null,
			'horario_id'     => $datos['horario_id'],
			'fecha_ingreso'  => '' !== $datos['fecha_ingreso'] ? $datos['fecha_ingreso'] : null,
			'actualizado_en' => Peticion::ahoraUtc(),
		);

		// Un formulario sin los campos de cumpleaños (versiones anteriores, pruebas) no lo borra.
		if ( array_key_exists( 'cumple_dia', $entrada ) || array_key_exists( 'cumple_mes', $entrada ) ) {
			$fila['cumpleanos'] = $cumple;
		}

		if ( null === $id ) {
			$fila['estado']    = self::ACTIVO;
			$fila['creado_en'] = $fila['actualizado_en'];

			if ( false === $wpdb->insert( $tabla, $fila ) ) {
				return new WP_Error( 'pka_bd', 'No se pudo guardar el trabajador.' );
			}

			$id = (int) $wpdb->insert_id;
			Auditoria::registrar( 'trabajador.crear', 'trabajador', $id, null, self::paraAuditoria( $fila ), $motivo );
			Areas::asegurar( ValidacionTrabajador::areas( (string) $datos['area'] ) );

			return $id;
		}

		$antes = self::buscar( $id );

		if ( null === $antes ) {
			return new WP_Error( 'pka_no_existe', 'Ese trabajador no existe.' );
		}

		if ( false === $wpdb->update( $tabla, $fila, array( 'id' => $id ) ) ) {
			return new WP_Error( 'pka_bd', 'No se pudo guardar el trabajador.' );
		}

		[ $a, $d ] = Auditoria::diferencias( $antes, self::paraAuditoria( $fila ) );

		if ( $d ) {
			Auditoria::registrar( 'trabajador.editar', 'trabajador', $id, $a, $d, $motivo );
		}

		Areas::asegurar( ValidacionTrabajador::areas( (string) $datos['area'] ) );

		return $id;
	}

	/** Cese: el trabajador ya no puede marcar y se revocan sus celulares y passkeys. */
	public static function cesar( int $id, string $fecha, string $motivo ): true|WP_Error {
		global $wpdb;

		$antes = self::buscar( $id );

		if ( null === $antes || self::ACTIVO !== $antes['estado'] ) {
			return new WP_Error( 'pka_no_existe', 'Ese trabajador no existe o ya está cesado.' );
		}

		if ( Alcance::fuera( $id ) ) {
			return Alcance::error();
		}

		if ( ! ValidacionTrabajador::esFecha( $fecha ) ) {
			return new WP_Error( 'pka_fecha', 'La fecha de cese no es válida.' );
		}

		if ( '' === trim( $motivo ) ) {
			return new WP_Error( 'pka_motivo', 'Escribe el motivo del cese.' );
		}

		$vueltas = self::reingresos( $id );
		$vuelta  = $vueltas ? (string) $vueltas[ array_key_last( $vueltas ) ]['reingreso'] : '';

		if ( '' !== $vuelta && $fecha < $vuelta ) {
			return new WP_Error( 'pka_fecha', 'La fecha de cese no puede ser antes de su vuelta (el ' . self::fechaCorta( $vuelta ) . ').' );
		}

		$wpdb->update(
			Tablas::nombre( 'trabajadores' ),
			array( 'estado' => self::CESADO, 'fecha_cese' => $fecha, 'actualizado_en' => Peticion::ahoraUtc() ),
			array( 'id' => $id )
		);

		Dispositivos::revocarTodo( $id );

		Auditoria::registrar(
			'trabajador.cesar',
			'trabajador',
			$id,
			array( 'estado' => $antes['estado'] ),
			array( 'estado' => self::CESADO, 'fecha_cese' => $fecha ),
			$motivo
		);

		return true;
	}

	/**
	 * Reincorporación de alguien cesado: vuelve a estar activo desde ese día. Los
	 * días entre el cese y la vuelta no cuentan (no son faltas ni se pagan). Si el
	 * cese fue un error, la vuelta es el día siguiente al cese y no queda ningún
	 * día fuera. Su celular y su llave siguen desactivados: necesita un enlace de
	 * activación nuevo.
	 */
	public static function reincorporar( int $id, string $fecha, string $motivo ): true|WP_Error {
		global $wpdb;

		$antes = self::buscar( $id );

		if ( null === $antes || self::CESADO !== $antes['estado'] ) {
			return new WP_Error( 'pka_no_existe', 'Ese trabajador no existe o no está cesado.' );
		}

		if ( Alcance::fuera( $id ) ) {
			return Alcance::error();
		}

		if ( ! ValidacionTrabajador::esFecha( $fecha ) ) {
			return new WP_Error( 'pka_fecha', 'La fecha en que vuelve no es válida.' );
		}

		$cese          = (string) $antes['fecha_cese'];
		[ $min, $max ] = self::rangoVuelta( $antes );

		if ( $fecha < $min ) {
			return new WP_Error( 'pka_fecha', 'Debe ser después del cese (el ' . self::fechaCorta( $cese ) . ').' );
		}

		if ( $fecha > $max ) {
			return new WP_Error( 'pka_fecha', 'No puede ser un día futuro: reincorpórelo el día en que vuelve.' );
		}

		if ( '' === trim( $motivo ) ) {
			return new WP_Error( 'pka_motivo', 'Escribe el motivo de la reincorporación.' );
		}

		$fila = array(
			'trabajador_id' => $id,
			'cese'          => $cese,
			'reingreso'     => $fecha,
			'motivo'        => $motivo,
			'creado_por'    => get_current_user_id(),
			'creado_en'     => Peticion::ahoraUtc(),
		);

		if ( '' !== $cese && false === $wpdb->insert( Tablas::nombre( 'reingresos' ), $fila ) ) {
			return new WP_Error( 'pka_bd', 'No se pudo guardar la reincorporación.' );
		}

		$wpdb->update(
			Tablas::nombre( 'trabajadores' ),
			array( 'estado' => self::ACTIVO, 'fecha_cese' => null, 'actualizado_en' => Peticion::ahoraUtc() ),
			array( 'id' => $id )
		);

		Auditoria::registrar(
			'trabajador.reincorporar',
			'trabajador',
			$id,
			array( 'estado' => self::CESADO, 'fecha_cese' => $cese ),
			array( 'estado' => self::ACTIVO, 'reingreso' => $fecha ),
			$motivo
		);

		return true;
	}

	/**
	 * Días que se pueden poner como vuelta: desde el siguiente al cese hasta hoy
	 * (o hasta el siguiente al cese, si el cese es de hoy o futuro).
	 *
	 * @param array<string, mixed> $t
	 * @return array{0: string, 1: string}
	 */
	public static function rangoVuelta( array $t ): array {
		$hoy = wp_date( 'Y-m-d', null, Ajustes::zona() );
		$min = '' !== (string) $t['fecha_cese'] ? Vinculo::siguiente( (string) $t['fecha_cese'] ) : $hoy;

		return array( $min, max( $hoy, $min ) );
	}

	/**
	 * Veces que cesó y volvió, de la más antigua a la más reciente.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function reingresos( int $id ): array {
		global $wpdb;

		$tabla = Tablas::nombre( 'reingresos' );

		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$tabla} WHERE trabajador_id = %d ORDER BY cese, id", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Los días en que cada persona trabajó aquí: ingreso, cese y reincorporaciones.
	 *
	 * @param array<int, array<string, mixed>> $trabajadores
	 * @return array<int, Vinculo> id => vínculo
	 */
	public static function vinculos( array $trabajadores ): array {
		global $wpdb;

		$ids    = array_map( static fn( array $t ): int => (int) $t['id'], $trabajadores );
		$pausas = array();

		if ( $ids ) {
			$tabla = Tablas::nombre( 'reingresos' );
			$filas = $wpdb->get_results( "SELECT trabajador_id, cese, reingreso FROM {$tabla} WHERE trabajador_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ') ORDER BY cese', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

			foreach ( (array) $filas as $f ) {
				$pausas[ (int) $f['trabajador_id'] ][] = array( (string) $f['cese'], (string) $f['reingreso'] );
			}
		}

		$vinculos = array();

		foreach ( $trabajadores as $t ) {
			$vinculos[ (int) $t['id'] ] = new Vinculo(
				empty( $t['fecha_ingreso'] ) ? null : (string) $t['fecha_ingreso'],
				empty( $t['fecha_cese'] ) ? null : (string) $t['fecha_cese'],
				$pausas[ (int) $t['id'] ] ?? array()
			);
		}

		return $vinculos;
	}

	/** 2026-11-05 → "05/11/2026". */
	public static function fechaCorta( string $dia ): string {
		return '' !== $dia ? wp_date( 'd/m/Y', strtotime( $dia . ' 12:00:00' ) ) : '';
	}

	/**
	 * ¿Es el perfil de trabajador de quien está usando el panel? Un jefe o RR.HH.
	 * que también marca no puede aprobar ni corregir sus propias marcas.
	 */
	public static function esPropio( int $trabajadorId ): bool {
		$t = self::buscar( $trabajadorId );

		return null !== $t && (int) $t['user_id'] > 0 && (int) $t['user_id'] === get_current_user_id();
	}

	/** @param array<string, mixed> $trabajador */
	public static function nombreCompleto( array $trabajador ): string {
		return trim( $trabajador['nombres'] . ' ' . $trabajador['apellidos'] );
	}

	/** @return array<int, string> id => nombre de los horarios activos. */
	public static function horarios(): array {
		global $wpdb;

		$tabla = Tablas::nombre( 'horarios' );
		$filas = $wpdb->get_results( "SELECT id, nombre FROM {$tabla} WHERE activo = 1 ORDER BY id", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return wp_list_pluck( $filas, 'nombre', 'id' );
	}

	private static function existeHorario( int $id ): bool {
		return isset( self::horarios()[ $id ] );
	}

	/**
	 * @param array<string, mixed> $fila
	 * @return array<string, mixed>
	 */
	private static function paraAuditoria( array $fila ): array {
		unset( $fila['creado_en'], $fila['actualizado_en'] );

		return $fila;
	}
}
