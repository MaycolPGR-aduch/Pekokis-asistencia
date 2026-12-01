<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use Pekokis\Asistencia\Nucleo\ValidacionTrabajador;
use Pekokis\Asistencia\WordPress\Ajustes;
use Pekokis\Asistencia\WordPress\Areas;
use Pekokis\Asistencia\WordPress\Sueldos;
use Pekokis\Asistencia\WordPress\Trabajadores;

defined( 'ABSPATH' ) || exit;

/**
 * Barra de filtros de las pantallas de información (0.28.0): áreas (varias),
 * persona, cargo, horario y forma de pago. Se aplica en Dashboard, Asistencia
 * de hoy, Registros, Resumen del mes, Informes, Calculadora, Contabilidad de
 * horas y Perfiles, y se recuerda al pasar de una pantalla a otra (meta del
 * usuario). Siempre dentro de lo que el usuario puede ver (Alcance).
 *
 * Parámetros: f=1 (se aplicó; f=0 limpia), f_areas[], f_persona, f_cargo,
 * f_horario y f_pago. ?area= (un área, enlaces de la versión anterior) también vale.
 */
final class Filtros {
	public const META = 'pka_filtros';

	public const PAGOS = array(
		'fijo'  => 'Sueldo fijo',
		'horas' => 'Por horas',
	);

	public const CAMPOS = array( 'areas', 'persona', 'cargo', 'horario', 'pago' );

	/** @return array{areas: string[], persona: int, cargo: string, horario: int, pago: string} */
	public static function vacios(): array {
		return array( 'areas' => array(), 'persona' => 0, 'cargo' => '', 'horario' => 0, 'pago' => '' );
	}

	/**
	 * Los filtros de esta pantalla: los aplicados ahora (y se guardan), los de un
	 * enlace ?area=, o los guardados de la última vez (sin la persona).
	 *
	 * @return array{areas: string[], persona: int, cargo: string, horario: int, pago: string}
	 */
	public static function actuales(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filtros de lectura.
		if ( isset( $_GET['f'] ) ) {
			$f = '0' === (string) $_GET['f'] ? self::vacios() : self::desde( $_GET );

			if ( get_current_user_id() ) {
				update_user_meta( get_current_user_id(), self::META, array( 'persona' => 0 ) + $f );
			}

			return $f;
		}

		if ( isset( $_GET['area'] ) && '' !== $_GET['area'] ) {
			$area = FiltroArea::actual();

			return array( 'areas' => '' !== $area ? array( $area ) : array() ) + self::vacios();
		}
		// phpcs:enable

		$guardados = get_current_user_id() ? get_user_meta( get_current_user_id(), self::META, true ) : array();

		return is_array( $guardados ) ? self::desde( self::aParametros( $guardados ) ) : self::vacios();
	}

	/**
	 * @param array<string, mixed> $entrada Parámetros f_* (de $_GET o de un enlace de descarga).
	 * @return array{areas: string[], persona: int, cargo: string, horario: int, pago: string}
	 */
	public static function desde( array $entrada ): array {
		$validas = array();

		foreach ( Areas::nombres( true ) as $a ) {
			$validas[ ValidacionTrabajador::claveArea( $a ) ] = $a;
		}

		$areas = array();

		foreach ( (array) wp_unslash( $entrada['f_areas'] ?? array() ) as $a ) {
			$clave = ValidacionTrabajador::claveArea( sanitize_text_field( (string) $a ) );

			if ( isset( $validas[ $clave ] ) ) {
				$areas[] = $validas[ $clave ];
			}
		}

		$pago = sanitize_key( (string) ( $entrada['f_pago'] ?? '' ) );

		return array(
			'areas'   => array_values( array_unique( $areas ) ),
			'persona' => absint( $entrada['f_persona'] ?? 0 ),
			'cargo'   => sanitize_text_field( wp_unslash( (string) ( $entrada['f_cargo'] ?? '' ) ) ),
			'horario' => absint( $entrada['f_horario'] ?? 0 ),
			'pago'    => isset( self::PAGOS[ $pago ] ) ? $pago : '',
		);
	}

	/** @return array<string, mixed> Los filtros como parámetros de una dirección (para descargas y enlaces). */
	public static function aParametros( array $f ): array {
		return array_filter(
			array(
				'f_areas'   => array_values( (array) ( $f['areas'] ?? array() ) ),
				'f_persona' => (int) ( $f['persona'] ?? 0 ),
				'f_cargo'   => (string) ( $f['cargo'] ?? '' ),
				'f_horario' => (int) ( $f['horario'] ?? 0 ),
				'f_pago'    => (string) ( $f['pago'] ?? '' ),
			)
		);
	}

	public static function cuantos( array $f ): int {
		return count( array_filter( array( $f['areas'], $f['persona'], $f['cargo'], $f['horario'], $f['pago'] ) ) );
	}

	/**
	 * Ids de las personas que cumplen los filtros (de cualquier estado), o null si no hay filtros.
	 *
	 * @param string $dia Día con el que se mira la forma de pago (por defecto, hoy).
	 * @return int[]|null
	 */
	public static function ids( array $f, string $dia = '' ): ?array {
		if ( ! self::cuantos( $f ) ) {
			return null;
		}

		$dia    = '' !== $dia ? $dia : wp_date( 'Y-m-d', null, Ajustes::zona() );
		$claves = array_map( array( ValidacionTrabajador::class, 'claveArea' ), $f['areas'] );
		$ids    = array();

		foreach ( array_merge( Trabajadores::listar(), Trabajadores::listar( Trabajadores::CESADO ) ) as $t ) {
			$id = (int) $t['id'];

			if ( $claves && ! array_intersect( $claves, array_map( array( ValidacionTrabajador::class, 'claveArea' ), ValidacionTrabajador::areas( (string) $t['area'] ) ) ) ) {
				continue;
			}

			if ( ( $f['persona'] && $f['persona'] !== $id ) || ( '' !== $f['cargo'] && ValidacionTrabajador::claveArea( (string) $t['cargo'] ) !== ValidacionTrabajador::claveArea( $f['cargo'] ) ) || ( $f['horario'] && (int) $t['horario_id'] !== $f['horario'] ) ) {
				continue;
			}

			if ( '' !== $f['pago'] ) {
				$s = Sueldos::vigente( $id, $dia );

				if ( ! $s || ( 'horas' === $f['pago'] ) !== $s->porHoras() ) {
					continue;
				}
			}

			$ids[] = $id;
		}

		return $ids;
	}

	/**
	 * Junta el alcance de permisos (null = todos) con los filtros.
	 *
	 * @param int[]|null $alcance
	 * @return int[]|null
	 */
	public static function alcance( ?array $alcance, array $f, string $dia = '' ): ?array {
		$ids = self::ids( $f, $dia );

		if ( null === $ids ) {
			return $alcance;
		}

		return null === $alcance ? $ids : array_values( array_intersect( $alcance, $ids ) );
	}

	/**
	 * @param array<int, array<string, mixed>> $personas
	 * @return array<int, array<string, mixed>>
	 */
	public static function aplicar( array $personas, array $f, string $dia = '' ): array {
		$ids = self::ids( $f, $dia );

		return null === $ids ? $personas : array_values( array_filter( $personas, static fn( array $t ): bool => in_array( (int) $t['id'], $ids, true ) ) );
	}

	/** Los filtros en palabras: "Solo el área Producción · Forma de pago: por horas". */
	public static function resumen( array $f ): string {
		$partes = array();

		if ( 1 === count( $f['areas'] ) ) {
			$partes[] = 'Solo el área ' . $f['areas'][0];
		} elseif ( $f['areas'] ) {
			$partes[] = 'Áreas: ' . implode( ', ', $f['areas'] );
		}

		if ( $f['persona'] ) {
			$t        = Trabajadores::buscar( $f['persona'] );
			$partes[] = 'Persona: ' . ( $t ? Trabajadores::nombreCompleto( $t ) : '#' . $f['persona'] );
		}

		if ( '' !== $f['cargo'] ) {
			$partes[] = 'Cargo: ' . $f['cargo'];
		}

		if ( $f['horario'] ) {
			$partes[] = 'Horario: ' . ( Trabajadores::horarios()[ $f['horario'] ] ?? '#' . $f['horario'] );
		}

		if ( '' !== $f['pago'] ) {
			$partes[] = 'Forma de pago: ' . mb_strtolower( self::PAGOS[ $f['pago'] ] );
		}

		return implode( ' · ', $partes );
	}

	/** @return string[] Cargos que tienen las personas. */
	public static function cargos(): array {
		$cargos = array();

		foreach ( array_merge( Trabajadores::listar(), Trabajadores::listar( Trabajadores::CESADO ) ) as $t ) {
			$c = trim( (string) $t['cargo'] );

			if ( '' !== $c ) {
				$cargos[ ValidacionTrabajador::claveArea( $c ) ] ??= $c;
			}
		}

		natcasesort( $cargos );

		return array_values( $cargos );
	}

	/**
	 * La barra (formulario GET plegable) y, si hay filtros, un chip con ellos y "Quitar filtros".
	 *
	 * @param string[]             $campos  Cuáles mostrar (de CAMPOS).
	 * @param array<string, mixed> $ocultos Otros parámetros de la pantalla (page, mes…).
	 */
	public static function barra( array $f, array $campos, array $ocultos ): void {
		$n      = self::cuantos( $f );
		$limpia = add_query_arg( array( 'f' => '0' ) + $ocultos, admin_url( 'admin.php' ) );
		?>
		<details class="pk-barra-filtros pk-mt-s">
			<summary><span class="dashicons dashicons-filter" aria-hidden="true"></span> Filtros<?php echo $n ? ' <span class="pk-cuenta">' . (int) $n . '</span>' : ''; ?></summary>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="pk-barra-filtros-form">
				<?php foreach ( $ocultos as $k => $v ) : ?>
					<input type="hidden" name="<?php echo esc_attr( (string) $k ); ?>" value="<?php echo esc_attr( (string) $v ); ?>">
				<?php endforeach; ?>
				<input type="hidden" name="f" value="1">

				<?php if ( in_array( 'areas', $campos, true ) ) : ?>
					<fieldset>
						<legend>Áreas <span class="description">(sin marcar: Todas las áreas)</span></legend>
						<?php foreach ( Areas::nombres() as $a ) : ?>
							<label class="pk-casilla-area"><input type="checkbox" name="f_areas[]" value="<?php echo esc_attr( $a ); ?>" <?php checked( in_array( $a, $f['areas'], true ) ); ?>> <?php echo esc_html( $a ); ?></label>
						<?php endforeach; ?>
					</fieldset>
				<?php endif; ?>

				<div class="pk-barra-filtros-campos">
					<?php if ( in_array( 'persona', $campos, true ) ) : ?>
						<p><label for="pk-f-persona">Persona</label><br>
							<select id="pk-f-persona" name="f_persona">
								<option value="">Todas</option>
								<?php foreach ( array_merge( Trabajadores::listar(), Trabajadores::listar( Trabajadores::CESADO ) ) as $t ) : ?>
									<option value="<?php echo (int) $t['id']; ?>" <?php selected( $f['persona'], (int) $t['id'] ); ?>><?php echo esc_html( $t['apellidos'] . ', ' . $t['nombres'] . ( Trabajadores::ACTIVO !== $t['estado'] ? ' (cesó)' : '' ) ); ?></option>
								<?php endforeach; ?>
							</select></p>
					<?php endif; ?>
					<?php if ( in_array( 'cargo', $campos, true ) && self::cargos() ) : ?>
						<p><label for="pk-f-cargo">Cargo</label><br>
							<select id="pk-f-cargo" name="f_cargo">
								<option value="">Todos</option>
								<?php foreach ( self::cargos() as $c ) : ?>
									<option value="<?php echo esc_attr( $c ); ?>" <?php selected( ValidacionTrabajador::claveArea( $f['cargo'] ), ValidacionTrabajador::claveArea( $c ) ); ?>><?php echo esc_html( $c ); ?></option>
								<?php endforeach; ?>
							</select></p>
					<?php endif; ?>
					<?php if ( in_array( 'horario', $campos, true ) ) : ?>
						<p><label for="pk-f-horario">Horario</label><br>
							<select id="pk-f-horario" name="f_horario">
								<option value="">Todos</option>
								<?php foreach ( Trabajadores::horarios() as $hid => $nombre ) : ?>
									<option value="<?php echo (int) $hid; ?>" <?php selected( $f['horario'], (int) $hid ); ?>><?php echo esc_html( $nombre ); ?></option>
								<?php endforeach; ?>
							</select></p>
					<?php endif; ?>
					<?php if ( in_array( 'pago', $campos, true ) && current_user_can( \Pekokis\Asistencia\WordPress\Capacidades::VER_SUELDOS ) ) : ?>
						<p><label for="pk-f-pago">Forma de pago</label><br>
							<select id="pk-f-pago" name="f_pago">
								<option value="">Todas</option>
								<?php foreach ( self::PAGOS as $k => $texto ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['pago'], $k ); ?>><?php echo esc_html( $texto ); ?></option>
								<?php endforeach; ?>
							</select></p>
					<?php endif; ?>
				</div>
				<p class="pk-fila">
					<button class="button button-primary">Aplicar filtros</button>
					<?php if ( $n ) : ?>
						<a class="button" href="<?php echo esc_url( $limpia ); ?>">Quitar filtros</a>
					<?php endif; ?>
				</p>
			</form>
		</details>
		<?php if ( $n ) : ?>
			<p class="pk-barra-filtros-activos"><span class="pk-chip info"><?php echo esc_html( self::resumen( $f ) ); ?></span> <a href="<?php echo esc_url( $limpia ); ?>">Quitar filtros</a></p>
		<?php endif; ?>
		<?php
	}
}
