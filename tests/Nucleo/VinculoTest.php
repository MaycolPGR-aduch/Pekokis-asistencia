<?php

namespace Pekokis\Asistencia\Pruebas\Nucleo;

use Pekokis\Asistencia\Nucleo\Vinculo;
use PHPUnit\Framework\TestCase;

/**
 * Días en que la persona trabajó aquí: ingreso, cese y reincorporaciones.
 */
final class VinculoTest extends TestCase {
	public function test_ingreso_y_cese(): void {
		$v = new Vinculo( '2026-11-10', '2026-11-20' );

		$this->assertFalse( $v->activo( '2026-11-09' ) );
		$this->assertTrue( $v->activo( '2026-11-10' ), 'El día de ingreso cuenta' );
		$this->assertTrue( $v->activo( '2026-11-20' ), 'El día del cese también' );
		$this->assertFalse( $v->activo( '2026-11-21' ) );
		$this->assertTrue( ( new Vinculo() )->activo( '2001-01-01' ), 'Sin fechas, cuenta siempre' );
	}

	public function test_reincorporacion(): void {
		$v = new Vinculo( '2025-01-06', null, array( array( '2026-03-05', '2026-06-10' ) ) );

		$this->assertTrue( $v->activo( '2026-03-05' ), 'Trabajó el día de su cese' );
		$this->assertFalse( $v->activo( '2026-03-06' ) );
		$this->assertFalse( $v->activo( '2026-06-09' ) );
		$this->assertTrue( $v->activo( '2026-06-10' ), 'Y el día en que volvió' );
		$this->assertFalse( $v->algunDia( '2026-04-01', '2026-05-31' ), 'Abril y mayo, cesado' );
		$this->assertTrue( $v->algunDia( '2026-06-01', '2026-06-30' ) );

		$error = new Vinculo( null, null, array( array( '2026-11-10', '2026-11-11' ) ) );
		$this->assertSame( array( 30, 30 ), $error->diasDelMes( '2026-11' ), 'Cese por error: vuelve al día siguiente y no queda ningún día fuera' );
		$this->assertSame( array(), $error->motivos( '2026-11' ) );
	}

	public function test_dias_del_mes_y_motivos(): void {
		$this->assertSame( array( 21, 30 ), ( new Vinculo( '2026-11-10' ) )->diasDelMes( '2026-11' ) );
		$this->assertSame( array( 'ingresó el 10/11/2026' ), ( new Vinculo( '2026-11-10' ) )->motivos( '2026-11' ) );
		$this->assertSame( array( 10, 30 ), ( new Vinculo( null, '2026-11-10' ) )->diasDelMes( '2026-11' ) );
		$this->assertSame( array( 'cesó el 10/11/2026' ), ( new Vinculo( null, '2026-11-10' ) )->motivos( '2026-11' ) );
		$this->assertSame( array( 30, 30 ), ( new Vinculo( '2026-11-01', '2026-11-30' ) )->diasDelMes( '2026-11' ), 'Del 1 al último día: el mes completo' );
		$this->assertSame( array(), ( new Vinculo( '2026-11-01', '2026-11-30' ) )->motivos( '2026-11' ) );

		$pausa = new Vinculo( null, null, array( array( '2026-11-03', '2026-11-17' ) ) );
		$this->assertSame( array( 17, 30 ), $pausa->diasDelMes( '2026-11' ), 'Del 1 al 3 y del 17 al 30' );
		$this->assertSame( array( 'cesó el 03/11/2026 y volvió el 17/11/2026' ), $pausa->motivos( '2026-11' ) );

		$entreMeses = new Vinculo( null, null, array( array( '2026-10-20', '2026-11-05' ) ) );
		$this->assertSame( array( 26, 30 ), $entreMeses->diasDelMes( '2026-11' ) );
		$this->assertSame( array( 'cesó el 20/10/2026 y volvió el 05/11/2026' ), $entreMeses->motivos( '2026-11' ) );
		$this->assertSame( array(), $entreMeses->motivos( '2026-12' ) );

		$this->assertSame( '2027-01-01', Vinculo::siguiente( '2026-12-31' ) );
	}
}
