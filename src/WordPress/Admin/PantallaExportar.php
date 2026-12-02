<?php

namespace Pekokis\Asistencia\WordPress\Admin;

use Pekokis\Asistencia\WordPress\Ajustes;
use Pekokis\Asistencia\WordPress\Auditoria;
use Pekokis\Asistencia\WordPress\Capacidades;
use Pekokis\Asistencia\WordPress\Exportes;
use Pekokis\Asistencia\WordPress\InsercionEncadenada;
use Pekokis\Asistencia\WordPress\PrePlanillas;
use Pekokis\Asistencia\WordPress\Reportes;
use Pekokis\Asistencia\WordPress\Respaldo;

defined( 'ABSPATH' ) || exit;

/**
 * Asistencia → Informes y exportación (maqueta G16): cada informe del mes en
 * Excel o PDF, las descargas recientes, el registro oficial y el respaldo.
 */
final class PantallaExportar {
	public const SLUG = 'pka-exportar';

	public static function registrar(): void {
		add_action( 'admin_post_pka_descargar_registro', array( self::class, 'descargar' ) );
		add_action( 'admin_post_pka_reporte_excel', array( self::class, 'reporteExcel' ) );
		add_action( 'admin_post_pka_reporte_pdf', array( self::class, 'reportePdf' ) );
		add_action( 'admin_post_pka_descargar_preplanilla', array( self::class, 'descargarPrePlanilla' ) );
		add_action( 'admin_post_pka_enviar_respaldo', array( self::class, 'enviar' ) );
		add_action( 'admin_post_pka_correo_respaldo', array( self::class, 'guardarCorreo' ) );
		add_action( 'admin_post_pka_webhook_respaldo', array( self::class, 'guardarWebhook' ) );
	}

	public static function pintar(): void {
		if ( ! current_user_can( Capacidades::EXPORTAR ) ) {
			wp_die( 'No tienes permiso para ver esta página.' );
		}

		$meses   = Exportes::meses();
		$rota    = InsercionEncadenada::verificar( 'marcas' );
		$pedido  = isset( $_GET['mes'] ) ? sanitize_text_field( wp_unslash( $_GET['mes'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$mesSel  = in_array( $pedido, $meses, true ) ? $pedido : ( $meses[0] ?? wp_date( 'Y-m' ) );
		$recient = Reportes::recientes();
		$filtros = Filtros::actuales();
		$rango   = self::rangoPedido();
		$porFech = isset( $_GET['periodo'] ) && 'fechas' === $_GET['periodo']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$hoyL    = wp_date( 'Y-m-d', null, Ajustes::zona() );
		$param   = array( 'mes' => $mesSel ) + ( $porFech && ! $rango instanceof \WP_Error && $rango ? array( 'periodo' => 'fechas', 'desde' => $rango[0], 'hasta' => $rango[1] ) : array() ) + Filtros::aParametros( $filtros );
		?>
		<div class="wrap">
			<?php Avisos::mostrar(); ?>
			<h1>Informes y exportación <span class="pk-h1-der"><?php echo esc_html( isset( $param['periodo'] ) ? ucfirst( Reportes::periodoTexto( $param['desde'], $param['hasta'] ) ) : ucfirst( Reportes::mesLargo( $mesSel ) ) ); ?></span></h1>

			<?php if ( null !== $rota ) : ?>
				<div class="notice notice-error inline"><p><strong>La cadena de marcas está rota desde la marca <?php echo (int) $rota; ?>.</strong> Alguien editó o borró marcas directamente en la base de datos. Avisa al administrador.</p></div>
			<?php endif; ?>

			<form method="get" class="pk-fila espacio pk-mt-s">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
				<label><input type="radio" name="periodo" value="mes" <?php checked( ! $porFech ); ?>> Mes</label>
				<label class="screen-reader-text" for="pka-inf-mes">Mes</label>
				<select id="pka-inf-mes" name="mes">
					<?php foreach ( $meses as $mes ) : ?>
						<option value="<?php echo esc_attr( $mes ); ?>" <?php selected( $mesSel, $mes ); ?>><?php echo esc_html( ucfirst( Reportes::mesLargo( $mes ) ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<label><input type="radio" name="periodo" value="fechas" <?php checked( $porFech ); ?>> Por fechas:</label>
				<label for="pka-inf-desde">del</label>
				<input type="date" id="pka-inf-desde" name="desde" max="<?php echo esc_attr( $hoyL ); ?>" value="<?php echo esc_attr( isset( $param['desde'] ) ? $param['desde'] : '' ); ?>">
				<label for="pka-inf-hasta">al</label>
				<input type="date" id="pka-inf-hasta" name="hasta" max="<?php echo esc_attr( $hoyL ); ?>" value="<?php echo esc_attr( isset( $param['hasta'] ) ? $param['hasta'] : '' ); ?>">
				<button class="button">Ver</button>
			</form>
			<?php if ( $porFech && $rango instanceof \WP_Error ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $rango->get_error_message() ); ?></p></div>
			<?php endif; ?>
			<?php Filtros::barra( $filtros, array( 'areas', 'persona', 'cargo', 'horario', 'pago' ), array_diff_key( $param, Filtros::aParametros( $filtros ) ) + array( 'page' => self::SLUG ) ); ?>

			<div class="pk-dos">
				<div class="pk-caja">
					<h2>Descargar un informe</h2>
					<ul class="pk-informes">
						<?php foreach ( Reportes::permitidos() as $tipo ) : ?>
							<li>
								<div><strong><?php echo esc_html( Reportes::TIPOS[ $tipo ][0] ); ?></strong><span><?php echo esc_html( Reportes::TIPOS[ $tipo ][1] ); ?></span></div>
								<a class="button" href="<?php echo esc_url( Menu::urlAccion( 'pka_reporte_excel', array( 'tipo' => $tipo ) + $param ) ); ?>">Excel</a>
								<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( Menu::urlAccion( 'pka_reporte_pdf', array( 'tipo' => $tipo ) + $param ) ); ?>">PDF</a>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="description">Salen con el periodo y los filtros elegidos arriba (los recibos, siempre por mes). Cada uno baja solo a las personas que puede ver. El PDF se abre listo para imprimir o guardar como PDF.</p>
				</div>
				<div class="pk-caja">
					<h2>Descargas recientes</h2>
					<?php if ( ! $recient ) : ?>
						<p class="description">Todavía no se ha descargado ningún informe.</p>
					<?php else : ?>
						<ul class="pk-recientes">
							<?php foreach ( $recient as $r ) : ?>
								<li><span class="dashicons dashicons-media-spreadsheet" aria-hidden="true"></span><div><strong><?php echo esc_html( $r['titulo'] ); ?></strong><span><?php echo esc_html( $r['detalle'] ); ?></span></div></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<p class="description"><?php echo null === $rota ? '✔ La cadena de marcas está íntegra: nadie las alteró fuera del sistema.' : ''; ?></p>
				</div>
			</div>

			<h2 class="pk-mt">Registro oficial de asistencia</h2>
			<p>El Excel trae el registro diario (ingreso y salida por trabajador), todas las marcas (incluidas las anuladas) y una hoja de integridad. Es el que se guarda 5 años.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pka_descargar_registro">
				<?php wp_nonce_field( 'pka_descargar_registro' ); ?>
				<label for="pka-mes">Mes</label>
				<select id="pka-mes" name="mes">
					<?php foreach ( $meses as $mes ) : ?>
						<option value="<?php echo esc_attr( $mes ); ?>"><?php echo esc_html( $mes ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button button-primary">Descargar Excel</button>
			</form>

			<?php if ( current_user_can( Capacidades::VER_SUELDOS ) ) : ?>
				<h2 class="pk-mt">Planilla de pagos</h2>
				<p>El pago de cada persona por recibos por honorarios: honorario, horas extra, de sábado, de domingo y de feriado con su tarifa, total y si ya se puede pagar ("Resolver incidencia" si tiene días incompletos o marcas por revisar). Trae el detalle por día y las <a href="<?php echo esc_url( PantallaAjustes::url( 'reglas' ) ); ?>">reglas</a>. Solo cuenta los días ya terminados. Tiene montos: no la compartas fuera de gerencia.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="pka_descargar_preplanilla">
					<?php wp_nonce_field( 'pka_descargar_preplanilla' ); ?>
					<label for="pka-mes-pp">Mes</label>
					<select id="pka-mes-pp" name="mes">
						<?php foreach ( $meses as $mes ) : ?>
							<option value="<?php echo esc_attr( $mes ); ?>"><?php echo esc_html( $mes ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="button">Descargar planilla de pagos</button>
				</form>
			<?php endif; ?>

			<h2 class="pk-mt">Respaldo por correo</h2>
			<p>Cada mes, el día 1 a las 06:00, se envía el registro del mes anterior a <strong><?php echo esc_html( Respaldo::destinatario() ); ?></strong>. La norma pide guardarlo 5 años: archívalo fuera del hosting.</p>

			<?php if ( current_user_can( Capacidades::AJUSTES ) ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-mb">
					<input type="hidden" name="action" value="pka_correo_respaldo">
					<?php wp_nonce_field( 'pka_correo_respaldo' ); ?>
					<label for="pka-correo">Enviar a</label>
					<input type="email" id="pka-correo" name="correo" class="regular-text" value="<?php echo esc_attr( (string) Ajustes::todos()['correo_rrhh'] ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>">
					<button class="button">Guardar</button>
					<span class="description">Es el mismo correo de gerencia que reciben los avisos.</span>
				</form>
			<?php endif; ?>

			<?php if ( current_user_can( Capacidades::AJUSTES ) ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pk-mb">
					<input type="hidden" name="action" value="pka_webhook_respaldo">
					<?php wp_nonce_field( 'pka_webhook_respaldo' ); ?>
					<label for="pka-webhook">Copia en la nube (webhook de Make o n8n)</label><br>
					<input type="url" id="pka-webhook" name="webhook" class="large-text code" placeholder="https://hook.us1.make.com/…" value="<?php echo esc_attr( (string) \Pekokis\Asistencia\WordPress\Ajustes::todos()['webhook_respaldo'] ); ?>">
					<p class="description">Opcional. Además del correo, el Excel se envía a esta dirección (campo <code>archivo</code>, más <code>mes</code> y <code>hash</code>). En Make: un escenario con "Webhooks → Custom webhook" y "Google Drive → Upload a file". Déjalo vacío para no usarlo.</p>
					<button class="button">Guardar webhook</button>
				</form>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pka_enviar_respaldo">
				<?php wp_nonce_field( 'pka_enviar_respaldo' ); ?>
				<label for="pka-mes-envio">Enviar ahora el mes</label>
				<select id="pka-mes-envio" name="mes">
					<?php foreach ( $meses as $mes ) : ?>
						<option value="<?php echo esc_attr( $mes ); ?>"><?php echo esc_html( $mes ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button">Enviar respaldo</button>
			</form>
		</div>
		<?php
	}

	public static function descargar(): void {
		self::exigir( 'pka_descargar_registro' );

		$mes = self::mes();
		$xls = Exportes::registroMensual( $mes, wp_get_current_user()->display_name );

		Auditoria::registrar( 'registro.descargar', 'registro', null, null, array( 'mes' => $mes, 'hash' => $xls['hash'] ) );

		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="' . $xls['nombre'] . '"' );
		header( 'Content-Length: ' . strlen( $xls['contenido'] ) );
		header( 'X-Content-SHA256: ' . $xls['hash'] );
		echo $xls['contenido']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- archivo binario.
		exit;
	}

	/** Un informe de la maqueta G16 en Excel. */
	public static function reporteExcel(): void {
		[ $tipo, $mes, $rango, $f ] = self::reportePedido( 'pka_reporte_excel' );
		$xls                        = Reportes::excel( $tipo, $mes, Filtros::alcance( PantallaHoy::alcance(), $f, $rango ? $rango[1] : '' ), wp_get_current_user()->display_name, $rango, Filtros::resumen( $f ) );

		Auditoria::registrar( 'reporte.descargar', 'registro', null, null, array_filter( array( 'reporte' => Reportes::TIPOS[ $tipo ][0], 'mes' => $mes, 'periodo' => $rango ? Reportes::periodoTexto( $rango[0], $rango[1] ) : '', 'formato' => 'Excel', 'filtros' => Filtros::resumen( $f ), 'hash' => $xls['hash'] ) ) );

		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="' . $xls['nombre'] . '"' );
		header( 'Content-Length: ' . strlen( $xls['contenido'] ) );
		echo $xls['contenido']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- archivo binario.
		exit;
	}

	/** Un informe de la maqueta G16 en una página lista para imprimir o guardar como PDF. */
	public static function reportePdf(): void {
		[ $tipo, $mes, $rango, $f ] = self::reportePedido( 'pka_reporte_pdf' );
		$d                          = Reportes::datos( $tipo, $mes, Filtros::alcance( PantallaHoy::alcance(), $f, $rango ? $rango[1] : '' ), $rango, Filtros::resumen( $f ) );
		$aj             = Ajustes::todos();
		$numero         = static fn( mixed $v ): string => is_float( $v ) ? number_format_i18n( $v, 2 ) : (string) $v;

		Auditoria::registrar( 'reporte.descargar', 'registro', null, null, array( 'reporte' => Reportes::TIPOS[ $tipo ][0], 'mes' => $mes, 'formato' => 'PDF' ) );

		nocache_headers();
		?>
		<!doctype html>
		<html lang="es">
		<head>
			<meta charset="utf-8">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php echo esc_html( $d['titulo'] ); ?></title>
			<link rel="stylesheet" href="<?php echo esc_url( \Pekokis\Asistencia\WordPress\Rutas::asset( 'tokens.css' ) ); ?>">
			<link rel="stylesheet" href="<?php echo esc_url( \Pekokis\Asistencia\WordPress\Rutas::asset( 'componentes.css' ) ); ?>">
			<link rel="stylesheet" href="<?php echo esc_url( \Pekokis\Asistencia\WordPress\Rutas::asset( 'imprimir.css' ) ); ?>">
		</head>
		<body>
			<div class="pk-barra-imprimir"><button type="button" id="pk-imprimir">Imprimir o guardar como PDF</button></div>
			<script src="<?php echo esc_url( \Pekokis\Asistencia\WordPress\Rutas::asset( 'admin.js' ) ); ?>"></script>
			<h1><?php echo esc_html( (string) $aj['razon_social'] ); ?> · RUC <?php echo esc_html( (string) $aj['ruc'] ); ?></h1>
			<h2><?php echo esc_html( ucfirst( $d['titulo'] ) ); ?></h2>
			<?php if ( '' !== $d['filtros'] ) : ?>
				<p><strong>Filtros:</strong> <?php echo esc_html( $d['filtros'] ); ?></p>
			<?php endif; ?>
			<p class="description">Generado el <?php echo esc_html( wp_date( 'Y-m-d H:i', null, Ajustes::zona() ) ); ?> por <?php echo esc_html( wp_get_current_user()->display_name ); ?>.</p>
			<table class="widefat">
				<thead><tr><?php foreach ( $d['columnas'] as $c ) : ?><th><?php echo esc_html( $c ); ?></th><?php endforeach; ?></tr></thead>
				<tbody>
				<?php if ( ! $d['filas'] ) : ?>
					<tr><td colspan="<?php echo count( $d['columnas'] ); ?>">No hay nada que mostrar en este periodo.</td></tr>
				<?php endif; ?>
				<?php foreach ( $d['filas'] as $f ) : ?>
					<tr><?php foreach ( $f as $v ) : ?><td><?php echo esc_html( $numero( $v ) ); ?></td><?php endforeach; ?></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</body>
		</html>
		<?php
		exit;
	}

	/** @return array{0: string, 1: string} Tipo y mes, verificados. */
	private static function reportePedido( string $accion ): array {
		if ( ! current_user_can( Capacidades::EXPORTAR ) ) {
			wp_die( 'No tienes permiso para hacer esto.', 403 );
		}

		check_admin_referer( $accion );

		$tipo = isset( $_GET['tipo'] ) ? sanitize_key( wp_unslash( $_GET['tipo'] ) ) : '';
		$mes  = isset( $_GET['mes'] ) ? sanitize_text_field( wp_unslash( $_GET['mes'] ) ) : '';

		if ( ! in_array( $tipo, Reportes::permitidos(), true ) || ! in_array( $mes, Exportes::meses(), true ) ) {
			wp_die( 'Informe o mes no válido.', 400 );
		}

		$rango = isset( $_GET['periodo'] ) && 'fechas' === $_GET['periodo'] ? self::rangoPedido() : null;

		if ( $rango instanceof \WP_Error ) {
			wp_die( esc_html( $rango->get_error_message() ), 400 );
		}

		return array( $tipo, $mes, $rango, Filtros::desde( $_GET ) );
	}

	/**
	 * El periodo por fechas pedido (?desde=&hasta=): hasta hoy y de un año como máximo.
	 *
	 * @return array{0: string, 1: string}|null|\WP_Error
	 */
	public static function rangoPedido(): array|null|\WP_Error {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$desde = isset( $_GET['desde'] ) ? sanitize_text_field( wp_unslash( $_GET['desde'] ) ) : '';
		$hasta = isset( $_GET['hasta'] ) ? sanitize_text_field( wp_unslash( $_GET['hasta'] ) ) : '';
		// phpcs:enable

		if ( '' === $desde && '' === $hasta ) {
			return null;
		}

		$hoy = wp_date( 'Y-m-d', null, Ajustes::zona() );

		if ( ! \Pekokis\Asistencia\Nucleo\ValidacionTrabajador::esFecha( $desde ) || ! \Pekokis\Asistencia\Nucleo\ValidacionTrabajador::esFecha( $hasta ) || $desde > $hasta ) {
			return new \WP_Error( 'pka_periodo', 'Elige las dos fechas del periodo, la primera antes que la segunda.' );
		}

		if ( $hasta > $hoy || ( new \DateTimeImmutable( $desde ) )->diff( new \DateTimeImmutable( $hasta ) )->days > 366 ) {
			return new \WP_Error( 'pka_periodo', 'El periodo llega hasta hoy y dura como máximo un año.' );
		}

		return array( $desde, $hasta );
	}

	public static function descargarPrePlanilla(): void {
		self::exigir( 'pka_descargar_preplanilla' );

		if ( ! current_user_can( Capacidades::VER_SUELDOS ) ) {
			wp_die( 'No tienes permiso para ver sueldos.', 403 );
		}

		$mes = self::mes();
		$xls = PrePlanillas::excel( $mes, wp_get_current_user()->display_name );

		Auditoria::registrar( 'preplanilla.descargar', 'registro', null, null, array( 'mes' => $mes, 'trabajadores' => $xls['trabajadores'], 'hash' => $xls['hash'] ) );

		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="' . $xls['nombre'] . '"' );
		header( 'Content-Length: ' . strlen( $xls['contenido'] ) );
		echo $xls['contenido']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- archivo binario.
		exit;
	}

	public static function enviar(): void {
		self::exigir( 'pka_enviar_respaldo' );

		$resultado = Respaldo::enviar( self::mes(), wp_get_current_user()->display_name );
		$todoBien  = $resultado['correo'] && false !== $resultado['nube'];

		Avisos::agregar( $todoBien ? 'success' : 'error', esc_html( $resultado['mensaje'] ) );

		Menu::volver( self::SLUG );
	}

	public static function guardarCorreo(): void {
		if ( ! current_user_can( Capacidades::AJUSTES ) ) {
			wp_die( 'No tienes permiso para hacer esto.', 403 );
		}

		check_admin_referer( 'pka_correo_respaldo' );

		$correo = isset( $_POST['correo'] ) ? sanitize_email( wp_unslash( $_POST['correo'] ) ) : '';

		if ( '' !== $correo && ! is_email( $correo ) ) {
			Avisos::agregar( 'error', 'Ese correo no es válido.' );
			Menu::volver( self::SLUG );
		}

		$ajustes                = Ajustes::todos();
		$antes                  = $ajustes['correo_rrhh'];
		$ajustes['correo_rrhh'] = $correo;
		update_option( Ajustes::OPCION, $ajustes );

		Auditoria::registrar( 'ajustes.correo_rrhh', 'ajustes', null, array( 'correo_rrhh' => $antes ), array( 'correo_rrhh' => $correo ) );
		Avisos::agregar( 'success', 'Correo guardado.' );
		Menu::volver( self::SLUG );
	}

	public static function guardarWebhook(): void {
		if ( ! current_user_can( Capacidades::AJUSTES ) ) {
			wp_die( 'No tienes permiso para hacer esto.', 403 );
		}

		check_admin_referer( 'pka_webhook_respaldo' );

		$url = isset( $_POST['webhook'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['webhook'] ) ), array( 'https' ) ) : '';

		if ( '' !== $url && ! wp_http_validate_url( $url ) ) {
			Avisos::agregar( 'error', 'La dirección del webhook no es válida (debe empezar con https://).' );
			Menu::volver( self::SLUG );
		}

		$ajustes                     = Ajustes::todos();
		$antes                       = (string) $ajustes['webhook_respaldo'];
		$ajustes['webhook_respaldo'] = $url;
		update_option( Ajustes::OPCION, $ajustes );

		// La URL de un webhook es un secreto: en el historial solo queda el dominio.
		$host = static fn( string $u ): string => '' === $u ? '—' : (string) wp_parse_url( $u, PHP_URL_HOST );
		Auditoria::registrar( 'ajustes.webhook', 'ajustes', null, array( 'webhook' => $host( $antes ) ), array( 'webhook' => $host( $url ) ) );

		Avisos::agregar( 'success', '' === $url ? 'Copia a la nube desactivada.' : 'Webhook guardado. Pruébalo con "Enviar respaldo".' );
		Menu::volver( self::SLUG );
	}

	private static function mes(): string {
		$mes = isset( $_POST['mes'] ) ? sanitize_text_field( wp_unslash( $_POST['mes'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificado en exigir().

		if ( ! in_array( $mes, Exportes::meses(), true ) ) {
			wp_die( 'Mes no válido.', 400 );
		}

		return $mes;
	}

	private static function exigir( string $accion ): void {
		if ( ! current_user_can( Capacidades::EXPORTAR ) ) {
			wp_die( 'No tienes permiso para hacer esto.', 403 );
		}

		check_admin_referer( $accion );
	}
}
