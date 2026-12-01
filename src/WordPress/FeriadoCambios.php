<?php

namespace Pekokis\Asistencia\WordPress;

use DateTimeImmutable;
use Pekokis\Asistencia\Nucleo\ValidacionTrabajador;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Cambio de feriado (0.30.0): la persona pide trabajar un feriado y descansar
 * otro día completo. Se pide antes del feriado, para cualquier feriado, sin
 * plazo para el otro día, y lo aprueba gerencia (en Solicitudes).
 *
 * Aprobado: el feriado es para esa persona un día normal de trabajo (sin
 * tarifa de feriado; si no viene, es falta) y el día elegido queda libre como
 * su feriado (Horarios::deTrabajador). Gerencia puede anularlo con motivo.
 */
final class FeriadoCambios {
	public const PENDIENTE = 'pendiente';
	public const APROBADO  = 'aprobado';
	public const RECHAZADO = 'rechazado';
	public const CANCELADO = 'cancelado';
	public const ANULADO   = 'anulado';

	public const ESTADOS = array(
		self::PENDIENTE => 'Por aprobar',
		self::APROBADO  => 'Aprobado',
		self::RECHAZADO => 'Rechazado',
		self::CANCELADO => 'Cancelado',
		self::ANULADO   => 'Anulado',
	);

	/** @var array<int, array<string, array{tipo: string, texto: string}>>|null Cambios aprobados por persona y día. */
	private static ?array $cache = null;

	/**
	 * Lo que pasa ese día por un cambio aprobado: "trabaja" (era su feriado) o "descansa" (es su feriado cambiado).
	 *
	 * @return array{tipo: string, texto: string}|null
	 */
	public static function delDia( int $trabajadorId, string $dia ): ?array {
		global $wpdb;

		if ( null === self::$cache ) {
			self::$cache = array();

			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT trabajador_id, feriado, dia FROM ' . Tablas::nombre( 'feriado_cambios' ) . ' WHERE estado = %s', self::APROBADO ), ARRAY_A ) as $f ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$tid                                       = (int) $f['trabajador_id'];
				self::$cache[ $tid ][ (string) $f['feriado'] ] = array( 'tipo' => 'trabaja', 'texto' => '' );
				self::$cache[ $tid ][ (string) $f['dia'] ]     = array( 'tipo' => 'descansa', 'texto' => 'Feriado cambiado (del ' . self::fecha( (string) $f['feriado'] ) . ( '' !== Calendario::descripcion( (string) $f['feriado'] ) ? ', ' . ( Calendario::delDia( (string) $f['feriado'] )['nombre'] ?? '' ) : '' ) . ')' );
			}
		}

		return self::$cache[ $trabajadorId ][ $dia ] ?? null;
	}

	public static function limpiarCache(): void {
		self::$cache = null;
	}

	/**
	 * Feriados próximos (de mañana a un año) y si la persona puede pedir cambiarlos.
	 *
	 * @return array<int, array{fecha: string, nombre: string, puede: bool, motivo: string}>
	 */
	public static function proximos( array $t ): array {
		$hoy    = self::hoy();
		$limite = ( new DateTimeImmutable( $hoy ) )->modify( '+1 year' )->format( 'Y-m-d' );
		$anio   = (int) substr( $hoy, 0, 4 );
		$activos = self::activosDe( (int) $t['id'] );
		$lista  = array();

		foreach ( Calendario::delAnio( $anio ) + Calendario::delAnio( $anio + 1 ) as $fecha => $fila ) {
			if ( $fecha <= $hoy || $fecha > $limite ) {
				continue;
			}

			$motivo = isset( $activos[ $fecha ] ) ? 'Ya lo pediste.' : ( ! Horarios::delDiaBase( (int) $t['horario_id'], $fecha )->laborable ? 'Ese día no te toca trabajar.' : '' );
			$lista[] = array( 'fecha' => $fecha, 'nombre' => (string) $fila['nombre'], 'puede' => '' === $motivo, 'motivo' => $motivo );
		}

		usort( $lista, static fn( array $a, array $b ): int => strcmp( $a['fecha'], $b['fecha'] ) );

		return $lista;
	}

	/** La persona pide trabajar el feriado y descansar otro día. */
	public static function pedir( array $t, string $feriado, string $dia, string $nota = '' ): int|WP_Error {
		global $wpdb;

		$hoy     = self::hoy();
		$errores = array();
		$activos = self::activosDe( (int) $t['id'] );
		$usados  = array_column( $activos, 'dia' );

		if ( ! ValidacionTrabajador::esFecha( $feriado ) || '' === Calendario::descripcion( $feriado ) ) {
			$errores['feriado'] = 'Elige un feriado.';
		} elseif ( $feriado <= $hoy ) {
			$errores['feriado'] = 'Se pide antes del feriado.';
		} elseif ( ! Horarios::delDiaBase( (int) $t['horario_id'], $feriado )->laborable ) {
			$errores['feriado'] = 'Ese feriado no te toca trabajar según tu horario.';
		} elseif ( isset( $activos[ $feriado ] ) ) {
			$errores['feriado'] = 'Ya pediste cambiar ese feriado.';
		}

		if ( ! ValidacionTrabajador::esFecha( $dia ) ) {
			$errores['dia'] = 'Elige el día que quieres descansar.';
		} elseif ( $dia < $hoy ) {
			$errores['dia'] = 'Ese día ya pasó.';
		} elseif ( $dia === $feriado || '' !== Calendario::descripcion( $dia ) ) {
			$errores['dia'] = 'Ese día ya es feriado: elige otro.';
		} elseif ( ! Horarios::delDiaBase( (int) $t['horario_id'], $dia )->laborable ) {
			$errores['dia'] = 'Ese día no trabajas: elige un día laborable.';
		} elseif ( in_array( $dia, $usados, true ) ) {
			$errores['dia'] = 'Ese día ya lo pediste por otro feriado.';
		}

		if ( $errores ) {
			return new WP_Error( 'pka_feriado', 'Revisa el pedido.', array( 'status' => 400, 'errores' => $errores ) );
		}

		$wpdb->insert(
			Tablas::nombre( 'feriado_cambios' ),
			array(
				'trabajador_id' => (int) $t['id'],
				'feriado'       => $feriado,
				'dia'           => $dia,
				'nota'          => mb_substr( trim( $nota ), 0, 255 ),
				'estado'        => self::PENDIENTE,
				'pedido_en'     => Peticion::ahoraUtc(),
			)
		);
		$id = (int) $wpdb->insert_id;

		Auditoria::registrar( 'feriado.pedir', 'trabajador', (int) $t['id'], null, array( 'feriado' => $feriado, 'dia' => $dia ), trim( $nota ), (int) $t['id'] );
		Notificaciones::feriadoPedido( $id );

		return $id;
	}

	/** La persona cancela su pedido mientras no se revise. */
	public static function cancelar( int $id, int $trabajadorId ): true|WP_Error {
		global $wpdb;

		$c = self::buscar( $id );

		if ( ! $c || (int) $c['trabajador_id'] !== $trabajadorId || self::PENDIENTE !== $c['estado'] ) {
			return new WP_Error( 'pka_feriado', 'Ese pedido ya no se puede cancelar.', array( 'status' => 400 ) );
		}

		$wpdb->update( Tablas::nombre( 'feriado_cambios' ), array( 'estado' => self::CANCELADO ), array( 'id' => $id ) );
		Auditoria::registrar( 'feriado.cancelar', 'trabajador', $trabajadorId, null, array( 'feriado' => $c['feriado'], 'dia' => $c['dia'] ), '', $trabajadorId );

		return true;
	}

	public static function aprobar( int $id ): true|WP_Error {
		return self::decidir( $id, self::APROBADO, '' );
	}

	public static function rechazar( int $id, string $respuesta ): true|WP_Error {
		if ( '' === trim( $respuesta ) ) {
			return new WP_Error( 'pka_respuesta', 'Para rechazar, escribe el motivo: la persona lo verá.' );
		}

		return self::decidir( $id, self::RECHAZADO, trim( $respuesta ) );
	}

	/** Gerencia deshace un cambio aprobado. */
	public static function anular( int $id, string $motivo ): true|WP_Error {
		global $wpdb;

		$c = self::buscar( $id );

		if ( ! $c || self::APROBADO !== $c['estado'] ) {
			return new WP_Error( 'pka_no_existe', 'Ese cambio no existe o no está aprobado.' );
		}

		if ( '' === trim( $motivo ) ) {
			return new WP_Error( 'pka_motivo', 'Escribe por qué se anula.' );
		}

		$guarda = self::guarda( (int) $c['trabajador_id'] );

		if ( $guarda ) {
			return $guarda;
		}

		$wpdb->update( Tablas::nombre( 'feriado_cambios' ), array( 'estado' => self::ANULADO, 'respuesta' => mb_substr( trim( $motivo ), 0, 255 ), 'revisado_por' => get_current_user_id(), 'revisado_en' => Peticion::ahoraUtc() ), array( 'id' => $id ) );
		self::despues( $c );
		Auditoria::registrar( 'feriado.anular', 'trabajador', (int) $c['trabajador_id'], array( 'feriado' => $c['feriado'], 'dia' => $c['dia'] ), null, $motivo );
		Notificaciones::feriadoResuelto( $id );

		return true;
	}

	/** @return array<string, mixed>|null */
	public static function buscar( int $id ): ?array {
		global $wpdb;

		$fila = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Tablas::nombre( 'feriado_cambios' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return $fila ? $fila : null;
	}

	/**
	 * @param int[]|null $alcance
	 * @return array<int, array<string, mixed>>
	 */
	public static function pendientes( ?array $alcance ): array {
		return self::conEstado( self::PENDIENTE, $alcance );
	}

	/**
	 * Aprobados que todavía no terminaron (el feriado o el día de descanso es de hoy en adelante).
	 *
	 * @param int[]|null $alcance
	 * @return array<int, array<string, mixed>>
	 */
	public static function aprobadosProximos( ?array $alcance ): array {
		$hoy = self::hoy();

		return array_values( array_filter( self::conEstado( self::APROBADO, $alcance ), static fn( array $c ): bool => max( (string) $c['feriado'], (string) $c['dia'] ) >= $hoy ) );
	}

	/** @return array{feriados: array, cambios: array} Lo que ve la app. */
	public static function paraApp( array $t ): array {
		global $wpdb;

		$filas = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Tablas::nombre( 'feriado_cambios' ) . ' WHERE trabajador_id = %d ORDER BY id DESC LIMIT 20', (int) $t['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return array(
			'feriados' => array_map( static fn( array $f ): array => $f + array( 'texto' => self::fecha( $f['fecha'] ) . ' · ' . $f['nombre'] ), self::proximos( $t ) ),
			'cambios'  => array_map(
				static fn( array $c ): array => array(
					'id'             => (int) $c['id'],
					'feriado_texto'  => self::fecha( (string) $c['feriado'] ) . ' · ' . ( Calendario::delDia( (string) $c['feriado'] )['nombre'] ?? 'Feriado' ),
					'dia_texto'      => self::fecha( (string) $c['dia'] ),
					'estado'         => (string) $c['estado'],
					'estado_texto'   => self::ESTADOS[ $c['estado'] ] ?? (string) $c['estado'],
					'respuesta'      => (string) $c['respuesta'],
					'puede_cancelar' => self::PENDIENTE === $c['estado'],
				),
				$filas
			),
		);
	}

	public static function fecha( string $dia ): string {
		return wp_date( 'D j/m/Y', strtotime( $dia . ' 12:00:00' ) );
	}

	private static function decidir( int $id, string $estado, string $respuesta ): true|WP_Error {
		global $wpdb;

		$c = self::buscar( $id );

		if ( ! $c || self::PENDIENTE !== $c['estado'] ) {
			return new WP_Error( 'pka_no_existe', 'Ese pedido ya no está por aprobar.' );
		}

		$guarda = self::guarda( (int) $c['trabajador_id'] );

		if ( $guarda ) {
			return $guarda;
		}

		if ( self::APROBADO === $estado && (string) $c['feriado'] <= self::hoy() ) {
			return new WP_Error( 'pka_feriado', 'El feriado ya llegó: el cambio se aprueba antes.' );
		}

		$wpdb->update( Tablas::nombre( 'feriado_cambios' ), array( 'estado' => $estado, 'respuesta' => mb_substr( $respuesta, 0, 255 ), 'revisado_por' => get_current_user_id(), 'revisado_en' => Peticion::ahoraUtc() ), array( 'id' => $id ) );
		self::despues( $c );
		Auditoria::registrar( self::APROBADO === $estado ? 'feriado.aprobar' : 'feriado.rechazar', 'trabajador', (int) $c['trabajador_id'], null, array( 'feriado' => $c['feriado'], 'dia' => $c['dia'] ), $respuesta );
		Notificaciones::feriadoResuelto( $id );

		return true;
	}

	/** Nadie decide sobre su propio pedido, ni sobre personas de otras áreas. */
	private static function guarda( int $trabajadorId ): ?WP_Error {
		if ( Alcance::fuera( $trabajadorId ) ) {
			return Alcance::error();
		}

		if ( Trabajadores::esPropio( $trabajadorId ) ) {
			return new WP_Error( 'pka_propio', 'No puedes decidir sobre tu propio cambio de feriado: que lo haga otra persona de gerencia.' );
		}

		return null;
	}

	/** Tras aprobar o anular: el horario de esos dos días cambia. */
	private static function despues( array $c ): void {
		self::limpiarCache();
		Tardanzas::resincronizar( array( (int) $c['trabajador_id'] ), min( (string) $c['feriado'], (string) $c['dia'] ), max( (string) $c['feriado'], (string) $c['dia'] ) );
	}

	/** @return array<string, array<string, mixed>> feriado => pedido pendiente o aprobado. */
	private static function activosDe( int $trabajadorId ): array {
		global $wpdb;

		$out = array();

		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Tablas::nombre( 'feriado_cambios' ) . ' WHERE trabajador_id = %d AND estado IN (%s, %s)', $trabajadorId, self::PENDIENTE, self::APROBADO ), ARRAY_A ) as $c ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$out[ (string) $c['feriado'] ] = $c;
		}

		return $out;
	}

	/**
	 * @param int[]|null $alcance
	 * @return array<int, array<string, mixed>>
	 */
	private static function conEstado( string $estado, ?array $alcance ): array {
		global $wpdb;

		if ( is_array( $alcance ) && ! $alcance ) {
			return array();
		}

		$donde = is_array( $alcance ) ? ' AND trabajador_id IN (' . implode( ',', array_map( 'intval', $alcance ) ) . ')' : '';

		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Tablas::nombre( 'feriado_cambios' ) . " WHERE estado = %s{$donde} ORDER BY feriado, id", $estado ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	private static function hoy(): string {
		return wp_date( 'Y-m-d', null, Ajustes::zona() );
	}
}
