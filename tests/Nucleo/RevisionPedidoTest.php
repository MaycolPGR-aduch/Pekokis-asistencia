<?php

namespace Pekokis\Asistencia\Pruebas\Nucleo;

use DateTimeZone;
use Pekokis\Asistencia\Nucleo\RevisionPedido;
use PHPUnit\Framework\TestCase;

/**
 * Casos reales de noviembre y diciembre de 2026: los pedidos de Marcos (27/11)
 * y de Reyna (02/12) que gerencia no pudo aprobar.
 */
final class RevisionPedidoTest extends TestCase {
	private static function zona(): DateTimeZone {
		return new DateTimeZone( 'America/Lima' );
	}

	/** El 27/11 de Marcos: volvió del refrigerio sin marcar y a las 22:20 marcó entrada y salida juntas. */
	private static function diaDeMarcos(): array {
		return array(
			Fabrica::entrada( '2026-11-27 11:51', 1 ),
			Fabrica::salida( '2026-11-27 14:03', 'refrigerio', 2 ),
			Fabrica::entrada( '2026-11-27 22:20', 3 ),
			Fabrica::salida( '2026-11-27 22:20', 'fin_jornada', 4 ),
		);
	}

	private static function diaDeReyna(): array {
		return array(
			Fabrica::entrada( '2026-12-02 09:00', 1 ),
			Fabrica::salida( '2026-12-02 14:16', 'refrigerio', 2 ),
			Fabrica::entrada( '2026-12-02 14:59', 3 ),
			Fabrica::salida( '2026-12-02 22:54', 'fin_jornada', 4 ),
		);
	}

	public function test_lo_que_cabe_se_puede_enviar(): void {
		$dia = array( Fabrica::entrada( '2026-12-03 09:02', 1 ), Fabrica::salida( '2026-12-03 13:45', 'refrigerio', 2 ), Fabrica::entrada( '2026-12-03 14:37', 3 ) );

		$this->assertNull( RevisionPedido::problema( $dia, array(), Fabrica::salida( '2026-12-03 20:00', 'fin_jornada' ), self::zona() ) );
		$this->assertNull( RevisionPedido::problema( array(), array(), Fabrica::entrada( '2026-12-03 09:00' ), self::zona() ) );
	}

	public function test_regreso_pedido_como_salida_sugiere_marcar_el_regreso(): void {
		$m = RevisionPedido::problema( self::diaDeMarcos(), array(), Fabrica::salida( '2026-11-27 15:00', 'refrigerio' ), self::zona() );

		$this->assertStringContainsString( 'A las 15:00 ya habías salido', (string) $m );
		$this->assertStringContainsString( '«Salida · Refrigerio» de las 14:03', (string) $m );
		$this->assertStringContainsString( '¿Querías marcar tu regreso?', (string) $m );
	}

	public function test_una_salida_que_ya_esta_un_poco_despues(): void {
		$m = RevisionPedido::problema( self::diaDeMarcos(), array(), Fabrica::salida( '2026-11-27 14:00', 'refrigerio' ), self::zona() );

		$this->assertStringContainsString( 'Después ya tienes tu «Salida · Refrigerio» de las 14:03', (string) $m );
		$this->assertStringContainsString( 'dos salidas seguidas', (string) $m );
	}

	public function test_el_regreso_choca_con_una_entrada_posterior(): void {
		$m = RevisionPedido::problema( self::diaDeMarcos(), array(), Fabrica::entrada( '2026-11-27 15:00' ), self::zona() );

		$this->assertStringContainsString( 'Después ya tienes tu «Entrada» de las 22:20', (string) $m );
		$this->assertStringContainsString( 'dos entradas seguidas', (string) $m );
	}

	public function test_entrada_cuando_ya_estaba_dentro(): void {
		$m = RevisionPedido::problema( array( Fabrica::entrada( '2026-12-03 09:02', 1 ) ), array(), Fabrica::entrada( '2026-12-03 10:00' ), self::zona() );

		$this->assertStringContainsString( 'A las 10:00 ya estabas dentro', (string) $m );
		$this->assertStringContainsString( '¿Querías marcar una salida?', (string) $m );
	}

	public function test_salida_sin_entrada_antes_pide_revisar_dia_y_hora(): void {
		$m = RevisionPedido::problema( self::diaDeReyna(), array(), Fabrica::salida( '2026-12-02 08:00', 'fin_jornada' ), self::zona() );

		$this->assertStringContainsString( 'no tienes una entrada antes de las 08:00', (string) $m );
		$this->assertStringContainsString( 'Revisa el día y la hora', (string) $m );
	}

	public function test_fin_de_jornada_antes_de_la_que_ya_esta(): void {
		$m = RevisionPedido::problema( self::diaDeReyna(), array(), Fabrica::salida( '2026-12-02 20:00', 'fin_jornada' ), self::zona() );

		$this->assertStringContainsString( 'Después ya tienes tu «Salida · Fin de jornada» de las 22:54', (string) $m );
	}

	public function test_la_misma_marca_ya_registrada_o_ya_pedida(): void {
		$dia = array( Fabrica::entrada( '2026-12-03 09:02', 1 ) );

		$this->assertStringContainsString( 'Esa marca ya está', (string) RevisionPedido::problema( $dia, array(), Fabrica::entrada( '2026-12-03 09:02' ), self::zona() ) );

		$pedida = array( Fabrica::salida( '2026-12-03 20:00', 'fin_jornada' ) );
		$this->assertStringContainsString( 'Ya pediste esa marca', (string) RevisionPedido::problema( $dia, $pedida, Fabrica::salida( '2026-12-03 20:00', 'fin_jornada' ), self::zona() ) );
	}

	public function test_cuenta_lo_que_ya_pidio_y_espera_respuesta(): void {
		$dia    = array( Fabrica::entrada( '2026-12-03 09:02', 1 ) );
		$pedida = array( Fabrica::salida( '2026-12-03 20:00', 'fin_jornada' ) );
		$m      = RevisionPedido::problema( $dia, $pedida, Fabrica::salida( '2026-12-03 21:00', 'fin_jornada' ), self::zona() );

		$this->assertStringContainsString( 'lo que ya pediste: «Salida · Fin de jornada» a las 20:00', (string) $m );
	}

	public function test_un_dia_que_ya_no_cuadraba_lo_dice(): void {
		$roto = array( Fabrica::entrada( '2026-12-03 09:00', 1 ), Fabrica::entrada( '2026-12-03 10:00', 2 ) );
		$m    = RevisionPedido::problema( $roto, array(), Fabrica::salida( '2026-12-03 18:00', 'fin_jornada' ), self::zona() );

		$this->assertStringContainsString( 'Tu día ya tiene marcas que no cuadran', (string) $m );
	}
}
