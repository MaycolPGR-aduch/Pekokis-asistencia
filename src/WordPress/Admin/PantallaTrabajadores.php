<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use Pekokis\Asistencia\WordPress\Activaciones;
use Pekokis\Asistencia\WordPress\Capacidades;
use Pekokis\Asistencia\WordPress\Sueldos;
use Pekokis\Asistencia\WordPress\Trabajadores;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Asistencia → Trabajadores: alta, edición, enlace de activación y cese.
 */
final class PantallaTrabajadores {
	public const SLUG = 'pka-trabajadores';

	private const CAMPOS = array(
		'dni'           => 'DNI',
		'nombres'       => 'Nombres',
		'apellidos'     => 'Apellidos',
		'cargo'         => 'Cargo',
		'area'          => 'Áreas',
		'telefono'      => 'Teléfono',
		'correo'        => 'Correo',
		'fecha_ingreso' => 'Fecha de ingreso',
	);

	public static function registrar(): void {
		add_action( 'admin_post_pka_guardar_trabajador', array( self::class, 'guardar' ) );
		add_action( 'admin_post_pka_enlace_activacion', array( self::class, 'enlace' ) );
		add_action( 'admin_post_pka_cesar_trabajador', array( self::class, 'cesar' ) );
		add_action( 'admin_post_pka_reincorporar_trabajador', array( self::class, 'reincorporar' ) );
		add_action( 'admin_post_pka_sueldo_agregar', array( self::class, 'agregarSueldo' ) );
		add_action( 'admin_post_pka_sueldo_anular', array( self::class, 'anularSueldo' ) );
	}

	public static function pintar(): void {
		if ( ! current_user_can( Capacidades::GESTIONAR_PERSONAL ) ) {
			wp_die( 'No tienes permiso para ver esta página.' );
		}

		$vista = isset( $_GET['vista'] ) ? sanitize_key( $_GET['vista'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id    = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap">';
		Avisos::mostrar();

		if ( $id && \Pekokis\Asistencia\WordPress\Alcance::fuera( $id ) ) {
			echo '<p>' . esc_html( \Pekokis\Asistencia\WordPress\Alcance::MENSAJE ) . '</p></div>';
			return;
		}

		if ( 'ficha' === $vista && $id && Trabajadores::buscar( $id ) ) {
			PantallaFicha::pintar( Trabajadores::buscar( $id ) );
		} elseif ( 'editar' === $vista ) {
			self::formulario( $id ? Trabajadores::buscar( $id ) : null );
		} elseif ( 'cesar' === $vista && $id ) {
			self::formularioCese( Trabajadores::buscar( $id ) );
		} elseif ( 'reincorporar' === $vista && $id ) {
			self::formularioReincorporar( Trabajadores::buscar( $id ) );
		} else {
			self::lista();
		}

		echo '</div>';
	}

	private static function lista(): void {
		$estado   = isset( $_GET['estado'] ) && Trabajadores::CESADO === $_GET['estado'] ? Trabajadores::CESADO : Trabajadores::ACTIVO; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$busqueda = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filtros  = Filtros::actuales();
		$filas    = Filtros::aplicar( Trabajadores::listar( $estado, $busqueda ), $filtros );
		$base     = admin_url( 'admin.php?page=' . self::SLUG );
		?>
		<h1>Perfiles de trabajadores <a href="<?php echo esc_url( add_query_arg( 'vista', 'editar', $base ) ); ?>" class="page-title-action">+ Nuevo trabajador</a></h1>
		<hr class="wp-header-end">

		<ul class="subsubsub">
			<li><a href="<?php echo esc_url( $base ); ?>" <?php echo Trabajadores::ACTIVO === $estado ? 'class="current"' : ''; ?>>Activos</a> |</li>
			<li><a href="<?php echo esc_url( add_query_arg( 'estado', Trabajadores::CESADO, $base ) ); ?>" <?php echo Trabajadores::CESADO === $estado ? 'class="current"' : ''; ?>>Cesados</a></li>
		</ul>

		<form method="get" class="search-form pk-derecha">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
			<input type="hidden" name="estado" value="<?php echo esc_attr( $estado ); ?>">
			<label class="screen-reader-text" for="pka-buscar">Buscar trabajador</label>
			<input type="search" id="pka-buscar" name="s" value="<?php echo esc_attr( $busqueda ); ?>" placeholder="Nombre, DNI o área">
			<button class="button">Buscar</button>
		</form>
		<br class="clear">
		<?php Filtros::barra( $filtros, array( 'areas', 'cargo', 'horario', 'pago' ), array_filter( array( 'page' => self::SLUG, 'estado' => Trabajadores::CESADO === $estado ? $estado : '' ) ) ); ?>

		<table class="widefat striped pk-limpia">
			<thead>
				<tr><th>Nombre</th><th>Celular o WhatsApp</th><th>DNI</th><th>Cumpleaños</th><th>Celular para marcar</th><th>Acciones</th></tr>
			</thead>
			<tbody>
			<?php if ( ! $filas ) : ?>
				<tr><td colspan="6">No hay trabajadores <?php echo Trabajadores::ACTIVO === $estado ? 'activos' : 'cesados'; ?>.</td></tr>
			<?php endif; ?>
			<?php foreach ( $filas as $t ) : ?>
				<tr>
					<td><span class="pk-av"><?php echo esc_html( mb_strtoupper( mb_substr( (string) $t['nombres'], 0, 1 ) . mb_substr( (string) $t['apellidos'], 0, 1 ) ) ); ?></span><a href="<?php echo esc_url( PantallaFicha::url( (int) $t['id'] ) ); ?>"><strong><?php echo esc_html( $t['apellidos'] . ', ' . $t['nombres'] ); ?></strong></a><?php echo '' !== trim( (string) $t['cargo'] ) ? '<br><span class="description">' . esc_html( (string) $t['cargo'] ) . '</span>' : ''; ?><?php echo '' !== trim( (string) $t['area'] ) ? '<br>' . FiltroArea::chips( (string) $t['area'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chips() escapa. ?></td>
					<td><?php echo esc_html( '' !== (string) $t['telefono'] ? (string) $t['telefono'] : '—' ); ?></td>
					<td><?php echo esc_html( PantallaCelulares::dniOculto( (string) $t['dni'] ) ); ?></td>
					<td><?php echo '' !== (string) $t['cumpleanos'] ? esc_html( wp_date( 'j M', strtotime( '2024-' . $t['cumpleanos'] . ' 12:00:00' ) ) ) : '<span class="description">—</span>'; ?></td>
					<td><?php echo (int) $t['celulares'] > 0 ? '<span class="pk-chip ok">Registrado</span>' : '<span class="pk-chip aviso">Sin celular</span>'; ?></td>
					<td>
						<a href="<?php echo esc_url( PantallaFicha::url( (int) $t['id'] ) ); ?>">Ver ficha</a> |
						<?php if ( Trabajadores::ACTIVO === $t['estado'] ) : ?>
							<a href="<?php echo esc_url( add_query_arg( array( 'vista' => 'editar', 'id' => $t['id'] ), $base ) ); ?>">Editar</a> |
							<a href="<?php echo esc_url( Menu::urlAccion( 'pka_enlace_activacion', array( 'id' => $t['id'] ) ) ); ?>"
								<?php echo (int) $t['celulares'] > 0 ? 'onclick="return confirm(\'Ya tiene un celular activado. Un enlace nuevo sirve para cambiar de celular: el anterior dejará de funcionar cuando active el nuevo. ¿Continuar?\')"' : ''; ?>>
								Enlace de activación</a> |
							<a href="<?php echo esc_url( add_query_arg( array( 'vista' => 'cesar', 'id' => $t['id'] ), $base ) ); ?>" class="pk-txt-error">Cesar</a>
						<?php else : ?>
							Cesado el <?php echo esc_html( Trabajadores::fechaCorta( (string) $t['fecha_cese'] ) ); ?> |
							<a href="<?php echo esc_url( self::urlReincorporar( (int) $t['id'] ) ); ?>">Reincorporar</a>
						<?php endif; ?>
						| <a href="<?php echo esc_url( PantallaAusencias::url( array( 'trabajador' => $t['id'] ) ) ); ?>">Ausencias</a>
						<?php if ( current_user_can( Capacidades::AUDITORIA ) ) : ?>
							| <a href="<?php echo esc_url( PantallaHistorial::url( array( 'trabajador' => $t['id'] ) ) ); ?>">Historial</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/** @param array<string, mixed>|null $t */
	private static function formulario( ?array $t ): void {
		$previo   = get_transient( 'pka_form_' . \Pekokis\Asistencia\WordPress\VerComo::actor() );
		$errores  = is_array( $previo ) ? $previo['errores'] : array();
		$valores  = is_array( $previo ) ? $previo['valores'] : ( $t ?? array() );
		$horarios = Trabajadores::horarios();
		$usuarios = self::usuariosDelPanel( (int) ( $t['user_id'] ?? 0 ) );

		delete_transient( 'pka_form_' . \Pekokis\Asistencia\WordPress\VerComo::actor() );
		?>
		<h1><?php echo $t ? 'Editar trabajador' : 'Agregar trabajador'; ?></h1>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="pka_guardar_trabajador">
			<input type="hidden" name="id" value="<?php echo esc_attr( $t ? $t['id'] : '' ); ?>">
			<?php wp_nonce_field( 'pka_guardar_trabajador' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( self::CAMPOS as $campo => $etiqueta ) : ?>
					<?php if ( 'area' === $campo ) : ?>
						<?php
						$mias  = \Pekokis\Asistencia\Nucleo\ValidacionTrabajador::areas( \Pekokis\Asistencia\Nucleo\ValidacionTrabajador::unirAreas( $valores ) );
						$todas = array_values( array_unique( array_merge( \Pekokis\Asistencia\WordPress\Areas::nombres(), $mias ) ) );
						?>
						<tr>
							<th scope="row">Áreas</th>
							<td>
								<fieldset>
									<legend class="screen-reader-text">Áreas</legend>
									<?php foreach ( $todas as $i => $a ) : ?>
										<label class="pk-casilla-area"><input type="checkbox" name="areas[]" value="<?php echo esc_attr( $a ); ?>" <?php checked( in_array( $a, $mias, true ) ); ?>> <?php echo esc_html( $a ); ?></label>
									<?php endforeach; ?>
								</fieldset>
								<label class="screen-reader-text" for="pka-area-otra">Otra área</label>
								<input type="text" id="pka-area-otra" name="area_otra" class="regular-text pk-mt-xs" placeholder="<?php echo $todas ? 'Otra área (por ejemplo: Corte)' : 'Áreas separadas por coma (por ejemplo: Costura, Estampado)'; ?>">
								<p class="description">Puede estar en varias. Ninguna área tiene jefe: todo lo aprueba gerencia.</p>
								<?php self::error( $errores, 'area' ); ?>
							</td>
						</tr>
						<?php continue; ?>
					<?php endif; ?>
					<tr>
						<th scope="row"><label for="pka-<?php echo esc_attr( $campo ); ?>"><?php echo esc_html( $etiqueta ); ?></label></th>
						<td>
							<input type="<?php echo 'fecha_ingreso' === $campo ? 'date' : ( 'correo' === $campo ? 'email' : 'text' ); ?>"
								id="pka-<?php echo esc_attr( $campo ); ?>" name="<?php echo esc_attr( $campo ); ?>" class="regular-text"
								value="<?php echo esc_attr( (string) ( $valores[ $campo ] ?? '' ) ); ?>"
								<?php echo in_array( $campo, array( 'dni', 'nombres', 'apellidos' ), true ) ? 'required' : ''; ?>>
							<?php self::error( $errores, $campo ); ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<?php $cumple = (string) ( $valores['cumpleanos'] ?? '' ); ?>
					<th scope="row"><label for="pka-cumple-dia">Cumpleaños</label></th>
					<td>
						<select id="pka-cumple-dia" name="cumple_dia" aria-label="Día">
							<option value="">Día</option>
							<?php for ( $dd = 1; $dd <= 31; $dd++ ) : ?>
								<option value="<?php echo (int) $dd; ?>" <?php selected( (int) ( $valores['cumple_dia'] ?? ( '' !== $cumple ? substr( $cumple, 3, 2 ) : 0 ) ), $dd ); ?>><?php echo (int) $dd; ?></option>
							<?php endfor; ?>
						</select>
						<select name="cumple_mes" aria-label="Mes">
							<option value="">Mes</option>
							<?php for ( $mm = 1; $mm <= 12; $mm++ ) : ?>
								<option value="<?php echo (int) $mm; ?>" <?php selected( (int) ( $valores['cumple_mes'] ?? ( '' !== $cumple ? substr( $cumple, 0, 2 ) : 0 ) ), $mm ); ?>><?php echo esc_html( wp_date( 'F', mktime( 12, 0, 0, $mm, 1, 2024 ) ) ); ?></option>
							<?php endfor; ?>
						</select>
						<?php self::error( $errores, 'cumpleanos' ); ?>
						<p class="description">Sin el año. Con el DNI sirve para que la persona confirme que es ella si cambia de celular desde el taller.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pka-horario">Horario</label></th>
					<td>
						<select id="pka-horario" name="horario_id">
							<?php foreach ( $horarios as $hid => $nombre ) : ?>
								<option value="<?php echo esc_attr( (string) $hid ); ?>" <?php selected( (int) ( $valores['horario_id'] ?? 0 ), (int) $hid ); ?>><?php echo esc_html( $nombre ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php self::error( $errores, 'horario_id' ); ?>
					</td>
				</tr>
				<?php /* Sin "jefe que aprueba": en Pekokis todo lo aprueba gerencia. Se conserva el valor guardado. */ ?>
				<input type="hidden" name="jefe_user_id" value="<?php echo (int) ( $valores['jefe_user_id'] ?? 0 ); ?>">
				<tr>
					<th scope="row"><?php echo current_user_can( 'manage_options' ) ? '<label for="pka-usuario">Usuario de wp-admin</label>' : 'Usuario de wp-admin'; ?></th>
					<td>
						<?php if ( current_user_can( 'manage_options' ) ) : ?>
							<select id="pka-usuario" name="user_id">
								<option value="0">— No entra al panel —</option>
								<?php foreach ( $usuarios as $u ) : ?>
									<option value="<?php echo esc_attr( (string) $u->ID ); ?>" <?php selected( (int) ( $valores['user_id'] ?? 0 ), $u->ID ); ?>><?php echo esc_html( $u->display_name . ' · ' . $u->user_email ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description">Solo si este trabajador también entra al panel. Así no puede aprobar ni corregir sus propias marcas.</p>
							<?php self::error( $errores, 'user_id' ); ?>
						<?php else : ?>
							<?php $enlazado = $t && (int) $t['user_id'] ? get_userdata( (int) $t['user_id'] ) : null; ?>
							<?php echo esc_html( $enlazado ? $enlazado->display_name : 'No entra al panel' ); ?>
							<p class="description">Solo lo cambia el administrador.</p>
						<?php endif; ?>
					</td>
				</tr>
				<?php if ( $t ) : ?>
					<tr>
						<th scope="row"><label for="pka-motivo">Motivo del cambio</label></th>
						<td><input type="text" id="pka-motivo" name="motivo" class="regular-text"><p class="description">Queda en el historial de cambios.</p></td>
					</tr>
				<?php endif; ?>
			</table>
			<?php submit_button( $t ? 'Guardar cambios' : 'Agregar trabajador' ); ?>
		</form>
		<?php
		if ( $t && current_user_can( Capacidades::VER_SUELDOS ) ) {
			self::remuneracion( $t );
		}
	}

	/** Honorario y tarifas por hora, con su historial. Solo para quien tiene pka_ver_sueldos. */
	private static function remuneracion( array $t ): void {
		$historial = Sueldos::historial( (int) $t['id'] );
		$previo    = get_transient( 'pka_form_sueldo_' . \Pekokis\Asistencia\WordPress\VerComo::actor() );
		$errores   = is_array( $previo ) ? $previo['errores'] : array();
		$actual    = Sueldos::vigente( (int) $t['id'] );
		$propio    = Trabajadores::esPropio( (int) $t['id'] );
		$monto     = static fn( int $c ): string => number_format( $c / 100, 2, '.', '' );
		$valores   = is_array( $previo ) ? $previo['valores'] : (
			$actual
				? array(
					'honorario'      => $monto( $actual->honorarioCentimos ),
					'tarifa_extra'   => $monto( $actual->tarifaExtra ),
					'tarifa_domingo' => $monto( $actual->tarifaDomingo ),
					'tarifa_feriado' => $monto( $actual->tarifaFeriado ),
					'modo'           => $actual->modo,
					'aparte'         => $actual->aparte,
				)
				: array()
		);

		delete_transient( 'pka_form_sueldo_' . \Pekokis\Asistencia\WordPress\VerComo::actor() );
		?>
		<h2 class="pk-mt" id="remuneracion">Honorario y tarifas</h2>
		<p class="description">Se paga por recibos por honorarios: el honorario mensual incluye las horas normales y cada hora adicional va con su tarifa. El valor hora es el honorario ÷ <?php echo (int) \Pekokis\Asistencia\Nucleo\Sueldo::HORAS_MES; ?>. Solo lo ve gerencia; el trabajador nunca ve estos montos.</p>
		<div class="pk-desplaza">
		<table class="widefat striped pk-max">
			<thead><tr><th>Honorario y tarifas por hora</th><th>Desde</th><th>Hasta</th><th>Nota</th><th>Registró</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $historial ) : ?>
				<tr><td colspan="6">Todavía no tiene honorario registrado: en la calculadora de pagos saldrá como "Falta su honorario".</td></tr>
			<?php endif; ?>
			<?php foreach ( $historial as $s ) : ?>
				<?php $quien = get_userdata( (int) $s['creado_por'] ); ?>
				<tr<?php echo 'anulado' === $s['estado'] ? ' class="pk-atenuado"' : ''; ?>>
					<td><strong><?php echo esc_html( Sueldos::etiqueta( $s ) ); ?></strong></td>
					<td><?php echo esc_html( $s['vigente_desde'] ); ?></td>
					<td><?php echo esc_html( $s['vigente_hasta'] ? $s['vigente_hasta'] : ( 'anulado' === $s['estado'] ? '—' : 'Vigente' ) ); ?></td>
					<td><?php echo esc_html( $s['nota'] ); ?><?php echo 'anulado' === $s['estado'] ? '<br><em>Anulado: ' . esc_html( $s['motivo_anulacion'] ) . '</em>' : ''; ?></td>
					<td><?php echo esc_html( $quien ? $quien->display_name : '—' ); ?></td>
					<td>
						<?php if ( 'vigente' === $s['estado'] && null === $s['vigente_hasta'] && ! $propio ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-fila junta">
								<input type="hidden" name="action" value="pka_sueldo_anular">
								<input type="hidden" name="id" value="<?php echo esc_attr( $s['id'] ); ?>">
								<input type="hidden" name="trabajador_id" value="<?php echo esc_attr( $t['id'] ); ?>">
								<?php wp_nonce_field( 'pka_sueldo_anular' ); ?>
								<label class="screen-reader-text" for="pka-sueldo-anular-<?php echo esc_attr( $s['id'] ); ?>">Motivo de la anulación</label>
								<input type="text" id="pka-sueldo-anular-<?php echo esc_attr( $s['id'] ); ?>" name="motivo" placeholder="Por qué se anula (error de tipeo…)" required>
								<button class="button">Anular</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>

		<?php if ( $propio ) : ?>
			<p><em>Es tu propio perfil: otra persona de gerencia o un administrador tiene que registrar tu honorario.</em></p>
			<?php
			return;
		endif;
		?>
		<h3><?php echo $historial ? 'Registrar un cambio de honorario o tarifas' : 'Registrar el honorario y las tarifas'; ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="pka_sueldo_agregar">
			<input type="hidden" name="trabajador_id" value="<?php echo esc_attr( $t['id'] ); ?>">
			<?php wp_nonce_field( 'pka_sueldo_agregar' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pka-sueldo-honorario">Honorario mensual (S/)</label></th>
					<td>
						<input type="text" inputmode="decimal" id="pka-sueldo-honorario" name="honorario" required value="<?php echo esc_attr( (string) ( $valores['honorario'] ?? '' ) ); ?>" placeholder="1800.00">
						<p class="description">Incluye las horas normales de su horario. Valor hora: honorario ÷ <?php echo (int) \Pekokis\Asistencia\Nucleo\Sueldo::HORAS_MES; ?><?php echo $actual ? ' = ' . esc_html( \Pekokis\Asistencia\Nucleo\Sueldo::soles( $actual->valorHora() ) ) : ''; ?>.</p>
						<?php self::error( $errores, 'honorario' ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row">Cómo se le paga</th>
					<td>
						<?php $modo = (string) ( $valores['modo'] ?? \Pekokis\Asistencia\Nucleo\Sueldo::FIJO ); ?>
						<?php $aparte = (array) ( $valores['aparte'] ?? array() ); ?>
						<label><input type="radio" name="modo" value="<?php echo esc_attr( \Pekokis\Asistencia\Nucleo\Sueldo::FIJO ); ?>" <?php checked( \Pekokis\Asistencia\Nucleo\Sueldo::HORAS !== $modo ); ?>> Sueldo fijo: el honorario del mes, más las horas adicionales</label><br>
						<label><input type="radio" name="modo" value="<?php echo esc_attr( \Pekokis\Asistencia\Nucleo\Sueldo::HORAS ); ?>" <?php checked( \Pekokis\Asistencia\Nucleo\Sueldo::HORAS, $modo ); ?>> Por horas: las horas trabajadas × valor hora</label>
						<fieldset class="pk-sub pk-mt-s">
							<legend class="description">Por horas: ¿qué se paga con su propia tarifa? (si no se marca, va a valor hora)</legend>
							<?php foreach ( \Pekokis\Asistencia\Nucleo\Sueldo::APARTE as $clave => $texto ) : ?>
								<label><input type="checkbox" name="aparte[]" value="<?php echo esc_attr( $clave ); ?>" <?php checked( in_array( $clave, $aparte, true ) ); ?>> <?php echo esc_html( $texto ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<?php foreach ( \Pekokis\Asistencia\Nucleo\Sueldo::TARIFAS as $tipo => $nombre ) : ?>
					<tr>
						<th scope="row"><label for="pka-sueldo-<?php echo esc_attr( $tipo ); ?>"><?php echo esc_html( $nombre ); ?> (S/)</label></th>
						<td>
							<input type="text" inputmode="decimal" id="pka-sueldo-<?php echo esc_attr( $tipo ); ?>" name="tarifa_<?php echo esc_attr( $tipo ); ?>" required value="<?php echo esc_attr( (string) ( $valores[ 'tarifa_' . $tipo ] ?? '' ) ); ?>" placeholder="0.00">
							<?php self::error( $errores, 'tarifa_' . $tipo ); ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><label for="pka-sueldo-desde">Rige desde</label></th>
					<td><input type="date" id="pka-sueldo-desde" name="vigente_desde" required value="<?php echo esc_attr( (string) ( $valores['vigente_desde'] ?? ( $historial ? '' : ( $t['fecha_ingreso'] ?? '' ) ) ) ); ?>"><?php self::error( $errores, 'vigente_desde' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="pka-sueldo-nota">Nota</label></th>
					<td><input type="text" id="pka-sueldo-nota" name="nota" class="regular-text" maxlength="255" value="<?php echo esc_attr( (string) ( $valores['nota'] ?? '' ) ); ?>" placeholder="Aumento, campaña escolar…"></td>
				</tr>
			</table>
			<?php submit_button( 'Guardar honorario y tarifas', 'secondary' ); ?>
		</form>
		<?php
	}

	public static function agregarSueldo(): void {
		self::exigirSueldos( 'pka_sueldo_agregar' );

		$id      = isset( $_POST['trabajador_id'] ) ? absint( $_POST['trabajador_id'] ) : 0;
		$entrada = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		$result  = Sueldos::agregar( $id, $entrada );

		if ( $result instanceof WP_Error ) {
			set_transient( 'pka_form_sueldo_' . \Pekokis\Asistencia\WordPress\VerComo::actor(), array( 'errores' => $result->get_error_data()['errores'] ?? array(), 'valores' => $entrada ), 5 * MINUTE_IN_SECONDS );
			Avisos::agregar( 'error', esc_html( $result->get_error_message() ) );
		} else {
			Avisos::agregar( 'success', 'Honorario y tarifas guardados.' );
		}

		Menu::volverA( add_query_arg( array( 'page' => self::SLUG, 'vista' => 'editar', 'id' => $id ), admin_url( 'admin.php' ) ) . '#remuneracion' );
	}

	public static function anularSueldo(): void {
		self::exigirSueldos( 'pka_sueldo_anular' );

		$id     = isset( $_POST['trabajador_id'] ) ? absint( $_POST['trabajador_id'] ) : 0;
		$motivo = isset( $_POST['motivo'] ) ? sanitize_text_field( wp_unslash( $_POST['motivo'] ) ) : '';
		$result = Sueldos::anular( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0, $motivo );

		Avisos::agregar( $result instanceof WP_Error ? 'error' : 'success', esc_html( $result instanceof WP_Error ? $result->get_error_message() : 'Registro anulado. Rige otra vez el anterior, si lo había.' ) );
		Menu::volverA( add_query_arg( array( 'page' => self::SLUG, 'vista' => 'editar', 'id' => $id ), admin_url( 'admin.php' ) ) . '#remuneracion' );
	}

	private static function exigirSueldos( string $accion ): void {
		if ( ! current_user_can( Capacidades::GESTIONAR_PERSONAL ) || ! current_user_can( Capacidades::VER_SUELDOS ) ) {
			wp_die( 'No tienes permiso para hacer esto.', 403 );
		}

		check_admin_referer( $accion );
	}

	/** @param array<string, mixed>|null $t */
	private static function formularioCese( ?array $t ): void {
		if ( ! $t || Trabajadores::ACTIVO !== $t['estado'] ) {
			echo '<p>Ese trabajador no existe o ya está cesado.</p>';
			return;
		}
		?>
		<h1>Cesar a <?php echo esc_html( Trabajadores::nombreCompleto( $t ) ); ?></h1>
		<p>Ya no podrá marcar, y se desactivan su celular y su llave. Sus marcas se conservan.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="pka_cesar_trabajador">
			<input type="hidden" name="id" value="<?php echo esc_attr( $t['id'] ); ?>">
			<?php wp_nonce_field( 'pka_cesar_trabajador' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="pka-fecha">Fecha de cese</label></th><td><input type="date" id="pka-fecha" name="fecha" required value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></td></tr>
				<tr><th scope="row"><label for="pka-motivo">Motivo</label></th><td><input type="text" id="pka-motivo" name="motivo" class="regular-text" required></td></tr>
			</table>
			<?php submit_button( 'Cesar', 'delete' ); ?>
		</form>
		<?php
	}

	public static function urlReincorporar( int $id ): string {
		return add_query_arg( array( 'page' => self::SLUG, 'vista' => 'reincorporar', 'id' => $id ), admin_url( 'admin.php' ) );
	}

	/** @param array<string, mixed>|null $t */
	private static function formularioReincorporar( ?array $t ): void {
		if ( ! $t || Trabajadores::CESADO !== $t['estado'] ) {
			echo '<p>Ese trabajador no existe o no está cesado.</p>';
			return;
		}

		[ $min, $max ] = Trabajadores::rangoVuelta( $t );
		?>
		<h1>Reincorporar a <?php echo esc_html( Trabajadores::nombreCompleto( $t ) ); ?></h1>
		<p>Vuelve a estar activo desde el día que indique. Los días entre su cese (el <?php echo esc_html( Trabajadores::fechaCorta( (string) $t['fecha_cese'] ) ); ?>) y su vuelta no cuentan: no son faltas y no se pagan. Su historial anterior se conserva.</p>
		<p class="description">Si el cese fue un error, ponga el día siguiente al cese: así no queda ningún día fuera. Su celular y su llave siguen desactivados: después de reincorporarlo, envíele un enlace de activación. Si su honorario cambió, regístrelo en "Cómo se le paga".</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="pka_reincorporar_trabajador">
			<input type="hidden" name="id" value="<?php echo esc_attr( $t['id'] ); ?>">
			<?php wp_nonce_field( 'pka_reincorporar_trabajador' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="pka-fecha">Vuelve a trabajar el</label></th><td><input type="date" id="pka-fecha" name="fecha" required min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" value="<?php echo esc_attr( $max ); ?>"></td></tr>
				<tr><th scope="row"><label for="pka-motivo">Motivo</label></th><td><input type="text" id="pka-motivo" name="motivo" class="regular-text" required placeholder="Por ejemplo: vuelve para la campaña"></td></tr>
			</table>
			<?php submit_button( 'Reincorporar' ); ?>
		</form>
		<?php
	}

	public static function reincorporar(): void {
		self::exigir( 'pka_reincorporar_trabajador' );

		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$fecha  = isset( $_POST['fecha'] ) ? sanitize_text_field( wp_unslash( $_POST['fecha'] ) ) : '';
		$motivo = isset( $_POST['motivo'] ) ? sanitize_text_field( wp_unslash( $_POST['motivo'] ) ) : '';
		$result = Trabajadores::reincorporar( $id, $fecha, $motivo );

		if ( $result instanceof WP_Error ) {
			Avisos::agregar( 'error', esc_html( $result->get_error_message() ) );
			Menu::volver( self::SLUG, array( 'vista' => 'reincorporar', 'id' => $id ) );
		}

		Avisos::agregar( 'success', 'Reincorporado desde el ' . esc_html( Trabajadores::fechaCorta( $fecha ) ) . '. Para que vuelva a marcar, envíele un enlace de activación (abajo, en "Acceso").' );
		Menu::volverA( PantallaFicha::url( $id, 'celular' ) );
	}

	public static function guardar(): void {
		self::exigir( 'pka_guardar_trabajador' );

		$id      = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$entrada = wp_unslash( $_POST ); // Se normaliza y valida en Trabajadores::guardar().
		$motivo  = isset( $_POST['motivo'] ) ? sanitize_text_field( wp_unslash( $_POST['motivo'] ) ) : '';
		$result  = Trabajadores::guardar( $entrada, $id ? $id : null, $motivo );

		if ( $result instanceof WP_Error ) {
			set_transient(
				'pka_form_' . \Pekokis\Asistencia\WordPress\VerComo::actor(),
				array( 'errores' => $result->get_error_data()['errores'] ?? array(), 'valores' => map_deep( $entrada, 'sanitize_text_field' ) ),
				5 * MINUTE_IN_SECONDS
			);
			Avisos::agregar( 'error', esc_html( $result->get_error_message() ) );
			Menu::volver( self::SLUG, array( 'vista' => 'editar' ) + ( $id ? array( 'id' => $id ) : array() ) );
		}

		Avisos::agregar( 'success', $id ? 'Cambios guardados.' : 'Trabajador agregado. Ahora genera su <strong>enlace de activación</strong> (pestaña Celular), o que se registre en el taller con "Cambié de celular" si tiene su cumpleaños.' );
		Menu::volverA( PantallaFicha::url( (int) $result, $id ? '' : 'celular' ) );
	}

	public static function enlace(): void {
		self::exigir( 'pka_enlace_activacion' );

		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$t  = Trabajadores::buscar( $id );

		if ( ! $t || Trabajadores::ACTIVO !== $t['estado'] ) {
			Avisos::agregar( 'error', 'Ese trabajador no existe o está cesado.' );
			Menu::volver( self::SLUG );
		}

		$url = Activaciones::generar( $id );

		Avisos::agregar(
			'success',
			'Enlace de activación de <strong>' . esc_html( Trabajadores::nombreCompleto( $t ) ) . '</strong> (vence en ' . Activaciones::HORAS_VIGENCIA . ' h y sirve una sola vez):<br>'
			. '<input type="text" readonly class="large-text code" value="' . esc_attr( $url ) . '"><br>'
			. 'Entrégaselo en persona o por WhatsApp; debe abrirlo en su propio celular. Este enlace no se vuelve a mostrar.'
		);

		// Desde la ficha, vuelve a la ficha (pestaña Celular), donde se pidió.
		if ( isset( $_GET['volver'] ) && 'ficha' === $_GET['volver'] ) {
			Menu::volverA( PantallaFicha::url( $id, 'celular' ) );
		}

		Menu::volver( self::SLUG );
	}

	public static function cesar(): void {
		self::exigir( 'pka_cesar_trabajador' );

		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$fecha  = isset( $_POST['fecha'] ) ? sanitize_text_field( wp_unslash( $_POST['fecha'] ) ) : '';
		$motivo = isset( $_POST['motivo'] ) ? sanitize_text_field( wp_unslash( $_POST['motivo'] ) ) : '';
		$result = Trabajadores::cesar( $id, $fecha, $motivo );

		if ( $result instanceof WP_Error ) {
			Avisos::agregar( 'error', esc_html( $result->get_error_message() ) );
			Menu::volver( self::SLUG, array( 'vista' => 'cesar', 'id' => $id ) );
		}

		Avisos::agregar( 'success', 'Trabajador cesado. Su celular y su llave quedaron desactivados.' );
		Menu::volver( self::SLUG );
	}

	/**
	 * Cuentas que se pueden enlazar con un perfil: todas las que entran al panel,
	 * también las que tienen un rol, y siempre la que ya está enlazada.
	 *
	 * @return \WP_User[]
	 */
	private static function usuariosDelPanel( int $enlazado ): array {
		$usuarios = get_users( array( 'role__in' => array( Capacidades::ROL_JEFE, Capacidades::ROL_RRHH, Capacidades::ROL_GERENCIA, Capacidades::ROL_DELEGADO, 'administrator' ), 'orderby' => 'display_name' ) );
		$suyo     = $enlazado ? get_userdata( $enlazado ) : false;

		if ( $suyo && ! in_array( $suyo->ID, array_map( static fn( \WP_User $u ): int => (int) $u->ID, $usuarios ), true ) ) {
			$usuarios[] = $suyo;
		}

		return $usuarios;
	}

	/** @param array<string, string> $errores */
	private static function error( array $errores, string $campo ): void {
		if ( isset( $errores[ $campo ] ) ) {
			echo '<p class="description pk-txt-error">' . esc_html( $errores[ $campo ] ) . '</p>';
		}
	}

	private static function exigir( string $accion ): void {
		if ( ! current_user_can( Capacidades::GESTIONAR_PERSONAL ) ) {
			wp_die( 'No tienes permiso para hacer esto.', 403 );
		}

		check_admin_referer( $accion );
	}
}
