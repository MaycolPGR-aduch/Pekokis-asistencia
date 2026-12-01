<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use DateTimeImmutable;
use Pekokis\Asistencia\WordPress\Ajustes;
use Pekokis\Asistencia\WordPress\Capacidades;
use Pekokis\Asistencia\WordPress\Cumpleanos;

defined( 'ABSPATH' ) || exit;

/**
 * Cumpleaños (0.31.0): el calendario del mes en el panel. Gerencia ve también
 * a quienes ocultaron el suyo a sus compañeros (con una marca).
 */
final class PantallaCumpleanos {
	public const SLUG = 'pka-cumpleanos';

	public static function pintar(): void {
		if ( ! current_user_can( Capacidades::VER_EQUIPO ) ) {
			wp_die( 'No tienes permiso para ver esta página.' );
		}

		$hoy   = wp_date( 'Y-m-d', null, Ajustes::zona() );
		$pide  = isset( $_GET['mes'] ) ? sanitize_text_field( wp_unslash( $_GET['mes'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$mes   = preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $pide ) ? $pide : substr( $hoy, 0, 7 );
		$lista = Cumpleanos::delMes( $mes, false );
		$antes = ( new DateTimeImmutable( $mes . '-01' ) )->modify( '-1 month' )->format( 'Y-m' );
		$luego = ( new DateTimeImmutable( $mes . '-01' ) )->modify( '+1 month' )->format( 'Y-m' );
		$url   = static fn( string $m ): string => admin_url( 'admin.php?page=' . self::SLUG . '&mes=' . $m );
		?>
		<div class="wrap">
			<h1>Cumpleaños <span class="pk-h1-der"><?php echo esc_html( ucfirst( PantallaResumen::nombreMes( $mes ) ) ); ?></span></h1>
			<p class="pk-fila">
				<a class="button" href="<?php echo esc_url( $url( $antes ) ); ?>">‹ <?php echo esc_html( PantallaResumen::nombreMes( $antes ) ); ?></a>
				<a class="button" href="<?php echo esc_url( $url( substr( $hoy, 0, 7 ) ) ); ?>">Este mes</a>
				<a class="button" href="<?php echo esc_url( $url( $luego ) ); ?>"><?php echo esc_html( PantallaResumen::nombreMes( $luego ) ); ?> ›</a>
			</p>
			<p class="description">Todos lo ven en la app (Perfil → Cumpleaños). Quien ocultó el suyo solo aparece aquí, con la marca <em>oculto</em>. Gerencia recibe un aviso el día anterior si está encendido en Seguridad y reglas → Avisos.</p>
			<div class="pk-desplaza">
				<table class="widefat striped pk-max-s">
					<thead><tr><th>Día</th><th>Persona</th><th>Áreas</th></tr></thead>
					<tbody>
					<?php if ( ! $lista ) : ?>
						<tr><td colspan="3">Nadie cumple años este mes (o no tiene su cumpleaños registrado).</td></tr>
					<?php endif; ?>
					<?php foreach ( $lista as $p ) : ?>
						<?php $fecha = $mes . '-' . str_pad( (string) $p['dia'], 2, '0', STR_PAD_LEFT ); ?>
						<tr>
							<td><?php echo esc_html( Cumpleanos::fecha( $fecha ) ); ?><?php echo $fecha === $hoy ? ' <span class="pk-chip ok">Hoy</span>' : ''; ?></td>
							<td><strong><?php echo esc_html( $p['nombre'] ); ?></strong><?php echo $p['oculto'] ? ' <span class="pk-chip gris">oculto</span>' : ''; ?></td>
							<td><?php echo FiltroArea::chips( $p['area'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chips() escapa. ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/** Tarjeta del Dashboard: los próximos 7 días. */
	public static function tarjeta(): void {
		$proximos = Cumpleanos::proximos( wp_date( 'Y-m-d', null, Ajustes::zona() ), 7, false );
		?>
		<div class="pk-caja">
			<h2>Cumpleaños <span class="description">· próximos 7 días</span></h2>
			<?php if ( ! $proximos ) : ?>
				<p class="description">Nadie cumple años esta semana.</p>
			<?php else : ?>
				<ul class="pk-lista">
					<?php foreach ( $proximos as $d ) : ?>
						<li><strong><?php echo esc_html( Cumpleanos::fecha( $d['fecha'] ) ); ?>:</strong> <?php echo esc_html( implode( ', ', array_column( $d['personas'], 'nombre' ) ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p class="pk-mt-s"><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ); ?>">Ver el calendario</a></p>
		</div>
		<?php
	}
}
