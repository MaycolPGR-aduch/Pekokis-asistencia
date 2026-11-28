<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use Pekokis\Asistencia\Nucleo\ValidacionPiloto;
use Pekokis\Asistencia\WordPress\Ajustes;
use Pekokis\Asistencia\WordPress\Capacidades;
use Pekokis\Asistencia\WordPress\PruebaPiloto;
use Pekokis\Asistencia\WordPress\Reportes;
use Pekokis\Asistencia\WordPress\Trabajadores;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Seguridad y reglas → pestaña "Prueba piloto" (solo el administrador):
 * borrar lo registrado en la prueba y empezar de cero. Ver PruebaPiloto.
 */
final class PantallaPiloto {
	/** Qué se cuenta en "Lo que hay ahora": clave de PruebaPiloto::conteos() => nombre. */
	private const FILAS = array(
		'marcas'              => 'Marcas',
		'correcciones'        => 'Correcciones ("olvidé marcar" y otras)',
		'revisiones'          => 'Revisiones de salidas',
		'tardanzas'           => 'Tardanzas',
		'horas_ajustes'       => 'Ajustes de horas',
		'ausencias'           => 'Ausencias ya terminadas',
		'avisos'              => 'Avisos enviados o en cola',
		'solicitudes_celular' => 'Solicitudes de celular',
		'pagos'               => 'Meses marcados como pagados',
		'descuentos'          => 'Descuentos',
		'recibos'             => 'Recibos por honorarios',
		'constancias'         => 'Constancias de retención',
	);

	public static function pintar(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			echo '<p>Solo el administrador puede ver esta pestaña.</p>';
			return;
		}

		$e   = PruebaPiloto::estado();
		$hoy = wp_date( 'Y-m-d', null, Ajustes::zona() );

		if ( ! PruebaPiloto::activa() ) {
			?>
			<div class="pk-caja pk-mt-s">
				<h2>La prueba piloto terminó <span class="pk-chip ok">Uso real</span></h2>
				<p>Terminó el <?php echo esc_html( Trabajadores::fechaCorta( (string) $e['terminada'] ) ); ?><?php echo '' !== (string) $e['por'] ? ' (' . esc_html( (string) $e['por'] ) . ')' : ''; ?>. El registro cuenta desde el <?php echo esc_html( Trabajadores::fechaCorta( (string) $e['inicio'] ) ); ?>.</p>
				<p class="description">Desde entonces no se puede borrar nada: la norma pide conservar el registro de asistencia 5 años. Lo que se borró quedó anotado en la Auditoría.</p>
			</div>
			<?php
			return;
		}

		$c     = PruebaPiloto::conteos();
		$meses = PruebaPiloto::mesesConMarcas();
		?>
		<div class="pk-caja pk-mt-s">
			<h2>Prueba piloto <span class="pk-chip aviso">En curso</span></h2>
			<p>Mientras dure la prueba, puedes borrar lo registrado para empezar de cero. Se conservan las personas (con su celular ya activado), los horarios, los feriados, las redes del taller, la pantalla del QR, los ajustes y los honorarios. La auditoría no se borra: queda anotado qué se borró y quién lo hizo.</p>
			<div class="pk-aviso espera">La norma pide conservar el registro de asistencia 5 años. Borra solo si durante la prueba la asistencia oficial se llevó de otra forma (cuaderno u otro sistema). Si no, descarga antes el registro de cada mes y guárdalo.</div>
			<?php if ( (int) $e['limpiezas'] ) : ?>
				<p class="description">Ya se borró <?php echo (int) $e['limpiezas']; ?> <?php echo 1 === (int) $e['limpiezas'] ? 'vez' : 'veces'; ?>; la última, el <?php echo esc_html( Ajustes::local( (string) $e['ultima'], 'd/m/Y H:i' ) ); ?>. El registro cuenta desde el <?php echo esc_html( Trabajadores::fechaCorta( (string) $e['inicio'] ) ); ?>.</p>
			<?php endif; ?>
		</div>

		<h2 class="pk-mt-s">1. Lo que hay ahora</h2>
		<div class="pk-desplaza">
			<table class="widefat striped pk-max-s">
				<tbody>
				<?php foreach ( self::FILAS as $clave => $nombre ) : ?>
					<tr><td><?php echo esc_html( $nombre ); ?></td><td><strong><?php echo (int) ( $c[ $clave ] ?? 0 ); ?></strong></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<h2 class="pk-mt-s">2. Respaldo</h2>
		<?php if ( ! $meses ) : ?>
			<p class="description">No hay marcas: no hace falta respaldo.</p>
		<?php else : ?>
			<p>Descarga el registro de cada mes de la prueba (Excel con todas las marcas) y guárdalo fuera del sistema. Al borrar, si en Exportar está configurada la copia a la nube, también se envía una copia de cada mes.</p>
			<div class="pk-fila">
				<?php foreach ( $meses as $mes ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="pka_descargar_registro">
						<input type="hidden" name="mes" value="<?php echo esc_attr( $mes ); ?>">
						<?php wp_nonce_field( 'pka_descargar_registro' ); ?>
						<button class="button"><?php echo esc_html( 'Descargar ' . Reportes::mesLargo( $mes ) ); ?></button>
					</form>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<h2 class="pk-mt-s">3. Qué borrar</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-caja">
			<input type="hidden" name="action" value="pka_piloto_borrar">
			<?php wp_nonce_field( 'pka_piloto_borrar' ); ?>

			<p><label><input type="checkbox" checked disabled> <strong>Asistencia</strong> (siempre): marcas, correcciones y revisiones, tardanzas, ajustes de horas, ausencias ya terminadas, avisos y solicitudes de celular. Las ausencias de hoy en adelante (vacaciones planeadas) se quedan.</label></p>
			<p><label><input type="checkbox" name="pagos" value="1" checked> <strong>Pagos marcados y descuentos.</strong></label></p>
			<p><label><input type="checkbox" name="documentos" value="1"> <strong>Recibos por honorarios y constancias de retención</strong>, con sus PDF.</label><br><span class="description">Son documentos reales de SUNAT: márcalo solo si los de la prueba no sirven.</span></p>

			<?php self::casillas( 'trabajadores', 'Personas de prueba', 'Se quitan del todo: su perfil, su celular, su honorario y su historial.', array_map( static fn( array $t ): array => array( (int) $t['id'], $t['apellidos'] . ', ' . $t['nombres'] . ' · DNI ' . PantallaCelulares::dniOculto( (string) $t['dni'] ) . ( Trabajadores::ACTIVO !== $t['estado'] ? ' · ' . $t['estado'] : '' ) ), PruebaPiloto::personas() ) ); ?>
			<?php self::casillas( 'usuarios', 'Usuarios del panel de prueba', 'Se borra su acceso al panel. Nunca aparece un administrador ni tu propio usuario.', array_map( static fn( \WP_User $u ): array => array( (int) $u->ID, $u->display_name . ' · ' . $u->user_login ), array_values( PruebaPiloto::usuariosDePrueba() ) ) ); ?>
			<?php self::casillas( 'redes', 'Redes de prueba', 'Redes del WiFi que no son del taller (por ejemplo, la de una casa).', array_map( static fn( array $r ): array => array( (int) $r['id'], ( '' !== (string) $r['nombre'] ? $r['nombre'] . ' · ' : '' ) . $r['red'] . ( (int) $r['activa'] ? '' : ' · desactivada' ) ), PruebaPiloto::redes() ) ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pka-piloto-inicio">El registro cuenta desde el</label></th>
					<td>
						<input type="date" id="pka-piloto-inicio" name="inicio" required min="<?php echo esc_attr( $hoy ); ?>" max="<?php echo esc_attr( ValidacionPiloto::maximo( $hoy ) ); ?>" value="<?php echo esc_attr( $hoy ); ?>">
						<p class="description">Antes de ese día no hay jornadas, faltas ni horas. Lo ideal es el día 1 de un mes: las horas de la prueba de ese mes no se cuentan (el honorario del mes sí, completo).</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Uso real</th>
					<td><label><input type="checkbox" name="terminar" value="1" checked> Terminar la prueba piloto: desde ahora es el uso real y esta herramienta deja de estar disponible.</label></td>
				</tr>
				<tr>
					<th scope="row"><label for="pka-piloto-palabra">Para confirmar, escribe <?php echo esc_html( ValidacionPiloto::PALABRA ); ?></label></th>
					<td><input type="text" id="pka-piloto-palabra" name="palabra" required autocomplete="off" class="regular-text"></td>
				</tr>
			</table>
			<?php submit_button( 'Borrar los datos de la prueba', 'delete' ); ?>
		</form>
		<?php
	}

	/**
	 * Lista de casillas (ninguna marcada).
	 *
	 * @param array<int, array{0: int, 1: string}> $opciones id => texto.
	 */
	private static function casillas( string $nombre, string $titulo, string $ayuda, array $opciones ): void {
		?>
		<fieldset class="pk-mt-s">
			<legend><strong><?php echo esc_html( $titulo ); ?></strong> <span class="description">(opcional) <?php echo esc_html( $ayuda ); ?></span></legend>
			<?php if ( ! $opciones ) : ?>
				<p class="description">No hay.</p>
			<?php endif; ?>
			<?php foreach ( $opciones as [ $id, $texto ] ) : ?>
				<label class="pk-casilla-area"><input type="checkbox" name="<?php echo esc_attr( $nombre ); ?>[]" value="<?php echo (int) $id; ?>"> <?php echo esc_html( $texto ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<?php
	}

	public static function borrar(): void {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( Capacidades::AJUSTES ) ) {
			wp_die( 'Solo el administrador puede hacer esto.', 403 );
		}

		check_admin_referer( 'pka_piloto_borrar' );

		$ids = static fn( string $k ): array => isset( $_POST[ $k ] ) ? array_map( 'absint', (array) wp_unslash( $_POST[ $k ] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- absint.
		$txt = static fn( string $k ): string => isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
		$r   = PruebaPiloto::borrar(
			array(
				'pagos'        => ! empty( $_POST['pagos'] ),
				'documentos'   => ! empty( $_POST['documentos'] ),
				'trabajadores' => $ids( 'trabajadores' ),
				'usuarios'     => $ids( 'usuarios' ),
				'redes'        => $ids( 'redes' ),
				'inicio'       => $txt( 'inicio' ),
				'terminar'     => ! empty( $_POST['terminar'] ),
				'palabra'      => $txt( 'palabra' ),
			)
		);

		if ( $r instanceof WP_Error ) {
			Avisos::agregar( 'error', esc_html( $r->get_error_message() ) );
		} else {
			Avisos::agregar( 'success', esc_html( self::resumen( $r ) ) );
		}

		Menu::volverA( PantallaAjustes::url( 'piloto' ) );
	}

	/** @param array{borrado: array<string, int>, nube: array<string, bool|null>, personas: string[]} $r */
	public static function resumen( array $r ): string {
		$b      = $r['borrado'];
		$partes = array( 'Listo: se borraron ' . (int) ( $b['marcas'] ?? 0 ) . ' marcas y el resto de la actividad de la prueba.' );

		if ( $r['personas'] ) {
			$partes[] = 'Personas quitadas: ' . implode( ', ', $r['personas'] ) . '.';
		}

		if ( ! empty( $b['usuarios'] ) ) {
			$partes[] = 'Usuarios quitados: ' . (int) $b['usuarios'] . '.';
		}

		if ( ! empty( $b['redes'] ) ) {
			$partes[] = 'Redes quitadas: ' . (int) $b['redes'] . '.';
		}

		$nube = array_filter( $r['nube'], static fn( $v ): bool => null !== $v );

		if ( $nube ) {
			$fallos   = array_keys( array_filter( $nube, static fn( $v ): bool => false === $v ) );
			$partes[] = $fallos ? 'La copia a la nube falló para ' . implode( ', ', $fallos ) . '.' : 'Copia en la nube de ' . count( $nube ) . ( 1 === count( $nube ) ? ' mes.' : ' meses.' );
		}

		$e        = PruebaPiloto::estado();
		$partes[] = 'El registro cuenta desde el ' . Trabajadores::fechaCorta( (string) $e['inicio'] ) . '.';
		$partes[] = PruebaPiloto::activa() ? 'La prueba piloto sigue: puedes volver a borrar.' : 'La prueba piloto terminó: desde ahora es el uso real.';

		return implode( ' ', $partes );
	}
}
