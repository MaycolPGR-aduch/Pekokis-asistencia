<?php

namespace Pekokis\Asistencia\WordPress;

use Pekokis\Asistencia\Nucleo\ValidacionTrabajador;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Días de evento (Control → Eventos, 0.29.0), solo gerencia. Se registran
 * antes del evento con las personas que van y el horario del evento. Ese día
 * cuenta como trabajado según el horario de cada una, sin tardanza, sin
 * descuento de comida y sin horas extra; si cae en su día libre, con el
 * horario del evento menos la comida (0.32.0; ver Nucleo\DiaDeEvento). Las
 * marcas que sí hagan se conservan.
 */
final class Eventos {
	public const VIGENTE = 'vigente';
	public const ANULADO = 'anulado';

	/**
	 * @param array<string, mixed> $entrada nombre, fecha, entrada y salida (HH:MM), comida (minutos), personas (ids),
	 *                                    areas (nombres: todas sus personas activas), nota.
	 */
	public static function crear( array $entrada ): int|WP_Error {
		global $wpdb;

		$nombre = trim( (string) preg_replace( '/\s+/u', ' ', (string) ( $entrada['nombre'] ?? '' ) ) );
		$fecha  = (string) ( $entrada['fecha'] ?? '' );
		$nota   = trim( (string) ( $entrada['nota'] ?? '' ) );
		$hoy    = wp_date( 'Y-m-d', null, Ajustes::zona() );

		if ( '' === $nombre || mb_strlen( $nombre ) > 120 ) {
			return new WP_Error( 'pka_evento_nombre', 'Escribe el nombre del evento (hasta 120 letras).' );
		}

		if ( ! ValidacionTrabajador::esFecha( $fecha ) ) {
			return new WP_Error( 'pka_evento_fecha', 'Elige la fecha del evento.' );
		}

		if ( $fecha < $hoy ) {
			return new WP_Error( 'pka_evento_fecha', 'El evento se registra antes: la fecha no puede haber pasado.' );
		}

		$horas  = \Pekokis\Asistencia\Nucleo\DiaDeEvento::horasEvento( (string) ( $entrada['entrada'] ?? '' ), (string) ( $entrada['salida'] ?? '' ) );
		$comida = (int) ( $entrada['comida'] ?? 60 );

		if ( null === $horas ) {
			return new WP_Error( 'pka_evento_horario', 'Pon el horario del evento (la hora de inicio antes que la de fin): cuenta para quien lo tenga en su día libre.' );
		}

		if ( $comida < 0 || $comida > 180 ) {
			return new WP_Error( 'pka_evento_comida', 'La comida va de 0 a 180 minutos.' );
		}

		$ids = self::personasElegidas( $entrada );

		if ( ! $ids ) {
			return new WP_Error( 'pka_evento_personas', 'Elige quiénes van al evento (personas o áreas).' );
		}

		$wpdb->insert(
			Tablas::nombre( 'eventos' ),
			array(
				'nombre'     => $nombre,
				'fecha'      => $fecha,
				'entrada'    => $horas[0],
				'salida'     => $horas[1],
				'comida_min' => $comida,
				'nota'       => mb_substr( $nota, 0, 255 ),
				'estado'     => self::VIGENTE,
				'creado_por' => get_current_user_id(),
				'creado_en'  => Peticion::ahoraUtc(),
			)
		);
		$id = (int) $wpdb->insert_id;

		foreach ( $ids as $tid ) {
			$wpdb->insert( Tablas::nombre( 'evento_personas' ), array( 'evento_id' => $id, 'trabajador_id' => $tid ) );
		}

		Tardanzas::resincronizar( $ids, $fecha, $fecha );
		Auditoria::registrar( 'evento.crear', 'evento', $id, null, array( 'nombre' => $nombre, 'fecha' => $fecha, 'horario' => $horas[0] . ' a ' . $horas[1], 'personas' => count( $ids ) ) );

		return $id;
	}

	public static function anular( int $id, string $motivo ): true|WP_Error {
		global $wpdb;

		$e = self::buscar( $id );

		if ( ! $e || self::VIGENTE !== $e['estado'] ) {
			return new WP_Error( 'pka_no_existe', 'Ese evento no existe o ya está anulado.' );
		}

		if ( '' === trim( $motivo ) ) {
			return new WP_Error( 'pka_motivo', 'Escribe por qué se anula.' );
		}

		$wpdb->update( Tablas::nombre( 'eventos' ), array( 'estado' => self::ANULADO, 'anulado_por' => get_current_user_id(), 'anulado_en' => Peticion::ahoraUtc(), 'motivo_anulacion' => mb_substr( trim( $motivo ), 0, 255 ) ), array( 'id' => $id ) );
		Tardanzas::resincronizar( self::personas( $id ), (string) $e['fecha'], (string) $e['fecha'] );
		Auditoria::registrar( 'evento.anular', 'evento', $id, array( 'nombre' => $e['nombre'], 'fecha' => $e['fecha'] ), null, $motivo );

		return true;
	}

	/** @return array<string, mixed>|null */
	public static function buscar( int $id ): ?array {
		global $wpdb;

		$fila = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Tablas::nombre( 'eventos' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return $fila ? $fila : null;
	}

	/** @return int[] */
	public static function personas( int $id ): array {
		global $wpdb;

		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT trabajador_id FROM ' . Tablas::nombre( 'evento_personas' ) . ' WHERE evento_id = %d', $id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/** @return array<int, array<string, mixed>> Los próximos primero, luego los pasados. */
	public static function listar( int $cuantos = 60 ): array {
		global $wpdb;

		$e = Tablas::nombre( 'eventos' );
		$p = Tablas::nombre( 'evento_personas' );

		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT e.*, ( SELECT COUNT(*) FROM {$p} p WHERE p.evento_id = e.id ) AS personas FROM {$e} e ORDER BY e.fecha DESC, e.id DESC LIMIT %d", $cuantos ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Eventos vigentes del periodo por persona y día.
	 *
	 * @param int[]|null $ids null = todos.
	 * @return array<int, array<string, array{id: int, nombre: string, entrada: ?string, salida: ?string, comida: int}>> trabajador => día => evento
	 */
	public static function delRango( ?array $ids, string $desde, string $hasta ): array {
		global $wpdb;

		if ( is_array( $ids ) && ! $ids ) {
			return array();
		}

		$e     = Tablas::nombre( 'eventos' );
		$p     = Tablas::nombre( 'evento_personas' );
		$donde = is_array( $ids ) ? ' AND p.trabajador_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')' : '';
		$out   = array();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT e.id, e.nombre, e.fecha, e.entrada, e.salida, e.comida_min, p.trabajador_id FROM {$e} e JOIN {$p} p ON p.evento_id = e.id WHERE e.estado = %s AND e.fecha BETWEEN %s AND %s{$donde}", self::VIGENTE, $desde, $hasta ), ARRAY_A ) as $f ) {
			$out[ (int) $f['trabajador_id'] ][ (string) $f['fecha'] ] ??= array(
				'id'      => (int) $f['id'],
				'nombre'  => (string) $f['nombre'],
				'entrada' => null !== $f['entrada'] ? (string) $f['entrada'] : null,
				'salida'  => null !== $f['salida'] ? (string) $f['salida'] : null,
				'comida'  => (int) $f['comida_min'],
			);
		}

		return $out;
	}

	/** @return array{id: int, nombre: string, entrada: ?string, salida: ?string, comida: int}|null El evento de la persona ese día. */
	public static function de( int $trabajadorId, string $dia ): ?array {
		return self::delRango( array( $trabajadorId ), $dia, $dia )[ $trabajadorId ][ $dia ] ?? null;
	}

	/** @return int[] Personas activas elegidas, directamente o por área. */
	private static function personasElegidas( array $entrada ): array {
		$activas = Trabajadores::listar();
		$ids     = array_map( 'intval', (array) ( $entrada['personas'] ?? array() ) );
		$areas   = array_map( array( ValidacionTrabajador::class, 'claveArea' ), array_map( 'strval', (array) ( $entrada['areas'] ?? array() ) ) );
		$validas = array();

		foreach ( $activas as $t ) {
			$suyas = array_map( array( ValidacionTrabajador::class, 'claveArea' ), ValidacionTrabajador::areas( (string) $t['area'] ) );

			if ( in_array( (int) $t['id'], $ids, true ) || array_intersect( $areas, $suyas ) ) {
				$validas[] = (int) $t['id'];
			}
		}

		return $validas;
	}
}
