<?php

namespace Pekokis\Asistencia\WordPress;

use Pekokis\Asistencia\Nucleo\ValidacionTrabajador;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Catálogo de áreas (Personas → Áreas, 0.26.0). Cada persona guarda sus
 * áreas como texto separado por comas (trabajadores.area); este catálogo es
 * la lista de áreas de la empresa: se crean, renombran, unen y archivan aquí,
 * y los cambios se aplican a todos los perfiles. Dos nombres que solo cambian
 * en mayúsculas o tildes son la misma área (ValidacionTrabajador::claveArea).
 */
final class Areas {
	public const MAX_NOMBRE = 60;

	/**
	 * @return array<int, array{id: int, nombre: string, archivada: bool, personas: int}> Ordenadas por nombre.
	 */
	public static function todas(): array {
		global $wpdb;

		$tabla = Tablas::nombre( 'areas' );
		$filas = (array) $wpdb->get_results( "SELECT id, nombre, archivada FROM {$tabla}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! $filas && Trabajadores::areasEnUso() ) {
			self::sincronizar();
			$filas = (array) $wpdb->get_results( "SELECT id, nombre, archivada FROM {$tabla}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		$conteo = self::personasPorArea();
		$areas  = array_map(
			static fn( array $f ): array => array(
				'id'        => (int) $f['id'],
				'nombre'    => (string) $f['nombre'],
				'archivada' => (bool) (int) $f['archivada'],
				'personas'  => $conteo[ ValidacionTrabajador::claveArea( (string) $f['nombre'] ) ] ?? 0,
			),
			$filas
		);

		usort( $areas, static fn( array $a, array $b ): int => strnatcasecmp( ValidacionTrabajador::claveArea( $a['nombre'] ), ValidacionTrabajador::claveArea( $b['nombre'] ) ) );

		return $areas;
	}

	/** @return string[] Nombres de las áreas (sin las archivadas, salvo que se pidan). */
	public static function nombres( bool $conArchivadas = false ): array {
		return array_values( array_map( static fn( array $a ): string => $a['nombre'], array_filter( self::todas(), static fn( array $a ): bool => $conArchivadas || ! $a['archivada'] ) ) );
	}

	/** @return array<string, mixed>|null */
	public static function buscar( int $id ): ?array {
		foreach ( self::todas() as $a ) {
			if ( $a['id'] === $id ) {
				return $a;
			}
		}

		return null;
	}

	/** Agrega al catálogo las áreas que todavía no están (por ejemplo, las escritas en "Otra área"). */
	public static function asegurar( array $nombres ): void {
		global $wpdb;

		$tabla = Tablas::nombre( 'areas' );

		foreach ( $nombres as $nombre ) {
			$nombre = self::limpiar( (string) $nombre );
			$clave  = ValidacionTrabajador::claveArea( $nombre );

			if ( '' === $nombre || $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tabla} WHERE clave = %s", $clave ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				continue;
			}

			$wpdb->insert( $tabla, array( 'nombre' => $nombre, 'clave' => $clave, 'archivada' => 0, 'creado_por' => get_current_user_id(), 'creado_en' => Peticion::ahoraUtc() ) );
		}
	}

	/** Llena el catálogo con las áreas que ya tienen las personas (al actualizar a la versión 16). */
	public static function sincronizar(): void {
		global $wpdb;

		$tabla  = Tablas::nombre( 'trabajadores' );
		$nombres = array();

		foreach ( (array) $wpdb->get_col( "SELECT area FROM {$tabla} WHERE area <> '' ORDER BY estado = 'activo' DESC, id" ) as $texto ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			array_push( $nombres, ...ValidacionTrabajador::areas( (string) $texto ) );
		}

		self::asegurar( $nombres );
	}

	public static function crear( string $nombre ): int|WP_Error {
		global $wpdb;

		$nombre = self::limpiar( $nombre );
		$error  = self::errorNombre( $nombre );

		if ( $error ) {
			return $error;
		}

		$existe = self::porClave( $nombre );

		if ( $existe ) {
			return new WP_Error( 'pka_area_existe', $existe['archivada'] ? 'Esa área ya existe y está archivada: reactívala.' : 'Esa área ya existe (' . $existe['nombre'] . ').' );
		}

		$wpdb->insert( Tablas::nombre( 'areas' ), array( 'nombre' => $nombre, 'clave' => ValidacionTrabajador::claveArea( $nombre ), 'archivada' => 0, 'creado_por' => get_current_user_id(), 'creado_en' => Peticion::ahoraUtc() ) );
		$id = (int) $wpdb->insert_id;

		Auditoria::registrar( 'area.crear', 'area', $id, null, array( 'nombre' => $nombre ) );

		return $id;
	}

	/** Cambia el nombre en el catálogo y en todos los perfiles que la tienen. */
	public static function renombrar( int $id, string $nuevo ): int|WP_Error {
		global $wpdb;

		$area  = self::buscar( $id );
		$nuevo = self::limpiar( $nuevo );

		if ( ! $area ) {
			return new WP_Error( 'pka_area_no_existe', 'Esa área no existe.' );
		}

		$error = self::errorNombre( $nuevo );

		if ( $error ) {
			return $error;
		}

		$otra = self::porClave( $nuevo );

		if ( $otra && $otra['id'] !== $id ) {
			return new WP_Error( 'pka_area_existe', 'Ya hay un área "' . $otra['nombre'] . '": para juntarlas, usa Unir.' );
		}

		$cambios = self::reemplazarEnPerfiles( $area['nombre'], $nuevo );

		if ( $cambios instanceof WP_Error ) {
			return $cambios;
		}

		$wpdb->update( Tablas::nombre( 'areas' ), array( 'nombre' => $nuevo, 'clave' => ValidacionTrabajador::claveArea( $nuevo ) ), array( 'id' => $id ) );
		Auditoria::registrar( 'area.renombrar', 'area', $id, array( 'nombre' => $area['nombre'] ), array( 'nombre' => $nuevo, 'personas' => $cambios ) );

		return $cambios;
	}

	/** Junta un área con otra: quienes estaban en la primera pasan a la segunda, y la primera desaparece. */
	public static function unir( int $id, int $destinoId ): int|WP_Error {
		global $wpdb;

		$area    = self::buscar( $id );
		$destino = self::buscar( $destinoId );

		if ( ! $area || ! $destino || $id === $destinoId ) {
			return new WP_Error( 'pka_area_no_existe', 'Elige dos áreas distintas.' );
		}

		$cambios = self::reemplazarEnPerfiles( $area['nombre'], $destino['nombre'] );

		if ( $cambios instanceof WP_Error ) {
			return $cambios;
		}

		$wpdb->delete( Tablas::nombre( 'areas' ), array( 'id' => $id ) );
		Auditoria::registrar( 'area.unir', 'area', $destinoId, array( 'nombre' => $area['nombre'] ), array( 'nombre' => $destino['nombre'], 'personas' => $cambios ) );

		return $cambios;
	}

	/** Archivar: deja de ofrecerse en los perfiles y filtros. Solo si nadie activo la tiene. */
	public static function archivar( int $id, bool $archivar = true ): true|WP_Error {
		global $wpdb;

		$area = self::buscar( $id );

		if ( ! $area ) {
			return new WP_Error( 'pka_area_no_existe', 'Esa área no existe.' );
		}

		if ( $archivar && $area['personas'] > 0 ) {
			return new WP_Error( 'pka_area_en_uso', 'No se puede archivar: ' . $area['personas'] . ( 1 === $area['personas'] ? ' persona activa la tiene' : ' personas activas la tienen' ) . '. Quítala de sus perfiles o únela con otra área.' );
		}

		$wpdb->update( Tablas::nombre( 'areas' ), array( 'archivada' => $archivar ? 1 : 0 ), array( 'id' => $id ) );
		Auditoria::registrar( $archivar ? 'area.archivar' : 'area.reactivar', 'area', $id, null, array( 'nombre' => $area['nombre'] ) );

		return true;
	}

	/** @return array<string, int> clave del área => personas activas que la tienen. */
	private static function personasPorArea(): array {
		global $wpdb;

		$tabla  = Tablas::nombre( 'trabajadores' );
		$conteo = array();

		foreach ( (array) $wpdb->get_col( "SELECT area FROM {$tabla} WHERE estado = 'activo' AND area <> ''" ) as $texto ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( array_unique( array_map( array( ValidacionTrabajador::class, 'claveArea' ), ValidacionTrabajador::areas( (string) $texto ) ) ) as $clave ) {
				$conteo[ $clave ] = ( $conteo[ $clave ] ?? 0 ) + 1;
			}
		}

		return $conteo;
	}

	/**
	 * Cambia un área por otra en todos los perfiles (de cualquier estado), sin repetir.
	 *
	 * @return int|WP_Error Perfiles cambiados.
	 */
	private static function reemplazarEnPerfiles( string $de, string $a ): int|WP_Error {
		global $wpdb;

		$tabla   = Tablas::nombre( 'trabajadores' );
		$clave   = ValidacionTrabajador::claveArea( $de );
		$nuevos  = array();

		foreach ( (array) $wpdb->get_results( "SELECT id, area FROM {$tabla} WHERE area <> ''", ARRAY_A ) as $f ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$lista = ValidacionTrabajador::areas( (string) $f['area'] );

			if ( ! in_array( $clave, array_map( array( ValidacionTrabajador::class, 'claveArea' ), $lista ), true ) ) {
				continue;
			}

			$lista = array_map( static fn( string $x ): string => ValidacionTrabajador::claveArea( $x ) === $clave ? $a : $x, $lista );
			$texto = ValidacionTrabajador::unirAreas( array( 'areas' => $lista ) );

			if ( mb_strlen( $texto ) > 255 ) {
				return new WP_Error( 'pka_area_larga', 'Con ese nombre, las áreas de una persona pasan de 255 letras. Usa un nombre más corto.' );
			}

			$nuevos[ (int) $f['id'] ] = $texto;
		}

		foreach ( $nuevos as $tid => $texto ) {
			$wpdb->update( $tabla, array( 'area' => $texto ), array( 'id' => $tid ) );
		}

		return count( $nuevos );
	}

	/** @return array<string, mixed>|null El área con ese nombre (sin mirar mayúsculas ni tildes). */
	private static function porClave( string $nombre ): ?array {
		$clave = ValidacionTrabajador::claveArea( $nombre );

		foreach ( self::todas() as $a ) {
			if ( ValidacionTrabajador::claveArea( $a['nombre'] ) === $clave ) {
				return $a;
			}
		}

		return null;
	}

	private static function limpiar( string $nombre ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', $nombre ) );
	}

	private static function errorNombre( string $nombre ): ?WP_Error {
		if ( '' === $nombre ) {
			return new WP_Error( 'pka_area_nombre', 'Escribe el nombre del área.' );
		}

		if ( str_contains( $nombre, ',' ) ) {
			return new WP_Error( 'pka_area_nombre', 'El nombre no puede llevar comas.' );
		}

		if ( mb_strlen( $nombre ) > self::MAX_NOMBRE ) {
			return new WP_Error( 'pka_area_nombre', 'Como máximo ' . self::MAX_NOMBRE . ' letras.' );
		}

		return null;
	}
}
