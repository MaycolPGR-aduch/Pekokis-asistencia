<?php

namespace Pekokis\Asistencia\Pruebas\Nucleo;

use DateTimeZone;
use Pekokis\Asistencia\Nucleo\DiaConPedidos;
use Pekokis\Asistencia\Nucleo\HorarioDelDia;
use Pekokis\Asistencia\Nucleo\MaquinaEstados;
use Pekokis\Asistencia\Nucleo\VistaDia;
use PHPUnit\Framework\TestCase;

/**
 * Lo pedido hoy por "olvidé marcar" cuenta para el botón grande (observación del 16-12-2026:
 * pidió su salida a comer y la app le seguía ofreciendo "Salir a comer").
 */
final class DiaConPedidosTest extends TestCase {
	private const DIA = '2026-12-16';

	private function h( string $hora ): string {
		return self::DIA . ' ' . $hora;
	}

	private function vista( array $con, string $ahora ): array {
		$zona = new DateTimeZone( 'America/Lima' );

		return VistaDia::de( $con['marcas'], new HorarioDelDia( true, '09:00', '19:30', 5, 60 ), self::DIA, $zona, Fabrica::lima( $this->h( $ahora ) ), $con['pedidas'] );
	}

	public function test_pidio_su_salida_a_comer_y_le_toca_volver(): void {
		$entrada = Fabrica::entrada( $this->h( '09:00' ), 1 );
		$pedida  = Fabrica::salida( $this->h( '13:00' ), 'refrigerio' );
		$con     = DiaConPedidos::de( array( $entrada ), array( $pedida ), Fabrica::lima( $this->h( '14:55' ) ) );
		$v       = $this->vista( $con, '14:55' );

		$this->assertSame( array( $pedida ), $con['pedidas'] );
		$this->assertSame( 'refrigerio', MaquinaEstados::estadoActual( $con['marcas'] )->value );
		$this->assertSame( 'Volver de comer', $v['siguiente']['etiqueta'] );
		$this->assertSame( array( 'entrada' => false, 'inicio_comida' => true, 'fin_comida' => false, 'salida' => false ), array_column( $v['pasos'], 'pedida', 'clave' ) );
		$this->assertSame( '13:00', $v['pasos'][1]['hora'] );
	}

	public function test_sin_pedidos_todo_sigue_igual(): void {
		$entrada = Fabrica::entrada( $this->h( '09:00' ), 1 );
		$con     = DiaConPedidos::de( array( $entrada ), array(), Fabrica::lima( $this->h( '14:55' ) ) );

		$this->assertSame( array( $entrada ), $con['marcas'] );
		$this->assertSame( array(), $con['pedidas'] );
		$this->assertSame( 'Salir a comer', $this->vista( $con, '14:55' )['siguiente']['etiqueta'] );
	}

	public function test_olvido_la_entrada_y_ya_no_le_ofrece_marcarla_otra_vez(): void {
		$pedida = Fabrica::entrada( $this->h( '09:00' ) );
		$con    = DiaConPedidos::de( array(), array( $pedida ), Fabrica::lima( $this->h( '09:40' ) ) );

		$this->assertSame( 'Salir a comer', $this->vista( $con, '09:40' )['siguiente']['etiqueta'] );
	}

	public function test_despues_de_volver_el_dia_cuadra_con_lo_pedido(): void {
		// Ya marcó su regreso en el taller: sin lo pedido habría dos entradas seguidas.
		$marcas = array( Fabrica::entrada( $this->h( '09:00' ), 1 ), Fabrica::entrada( $this->h( '14:55' ), 2 ) );
		$con    = DiaConPedidos::de( $marcas, array( Fabrica::salida( $this->h( '13:00' ), 'refrigerio' ) ), Fabrica::lima( $this->h( '16:00' ) ) );
		$v      = $this->vista( $con, '16:00' );

		$this->assertCount( 3, $con['marcas'] );
		$this->assertSame( 'Marcar salida', $v['siguiente']['etiqueta'] );
		$this->assertSame( '14:55', $v['pasos'][2]['hora'] );
	}

	public function test_si_lo_pedido_no_cuadra_no_se_usa(): void {
		// "Enviar igual": pidió una salida a comer cuando ya había salido.
		$marcas = array( Fabrica::entrada( $this->h( '09:00' ), 1 ), Fabrica::salida( $this->h( '13:00' ), 'refrigerio', 2 ) );
		$con    = DiaConPedidos::de( $marcas, array( Fabrica::salida( $this->h( '13:30' ), 'refrigerio' ) ), Fabrica::lima( $this->h( '14:00' ) ) );

		$this->assertSame( array(), $con['pedidas'] );
		$this->assertCount( 2, $con['marcas'] );
		$this->assertSame( 'Volver de comer', $this->vista( $con, '14:00' )['siguiente']['etiqueta'] );
	}

	public function test_lo_pedido_para_mas_tarde_no_cuenta_todavia(): void {
		$con = DiaConPedidos::de( array( Fabrica::entrada( $this->h( '09:00' ), 1 ) ), array( Fabrica::salida( $this->h( '18:00' ), 'fin_jornada' ) ), Fabrica::lima( $this->h( '12:00' ) ) );

		$this->assertSame( array(), $con['pedidas'] );
	}
}
