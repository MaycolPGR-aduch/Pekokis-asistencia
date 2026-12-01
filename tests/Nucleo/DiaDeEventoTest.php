<?php

namespace Pekokis\Asistencia\Pruebas\Nucleo;

use DateTimeZone;
use Pekokis\Asistencia\Nucleo\CalculoJornada;
use Pekokis\Asistencia\Nucleo\DiaDeEvento;
use Pekokis\Asistencia\Nucleo\HorarioDelDia;
use Pekokis\Asistencia\Nucleo\ReglasPago;
use PHPUnit\Framework\TestCase;

/**
 * Día de evento: cuenta como trabajado según el horario, sin extra ni tardanza.
 */
final class DiaDeEventoTest extends TestCase {
	private const MIERCOLES = '2026-11-18';
	private const DOMINGO   = '2026-11-22';

	private function zona(): DateTimeZone {
		return new DateTimeZone( 'America/Lima' );
	}

	private function horario(): HorarioDelDia {
		return new HorarioDelDia( true, '09:00', '19:30', 5, 60 );
	}

	public function test_horas_del_horario(): void {
		$this->assertSame( array( '09:00', '19:30' ), DiaDeEvento::horas( $this->horario() ) );
		$this->assertNull( DiaDeEvento::horas( HorarioDelDia::libre( 'Domingo' ) ), 'En su día libre no hay horario que contar' );
		$this->assertCount( 2, DiaDeEvento::marcas( $this->horario(), self::MIERCOLES, $this->zona() ) );
		$this->assertSame( array(), DiaDeEvento::marcas( HorarioDelDia::libre(), self::DOMINGO, $this->zona() ) );
	}

	public function test_el_dia_cuenta_su_horario_sin_extra_ni_tardanza(): void {
		$h = $this->horario();
		$j = CalculoJornada::calcular( DiaDeEvento::marcas( $h, self::MIERCOLES, $this->zona() ), $h, self::MIERCOLES, $this->zona(), new ReglasPago(), array(), null, 0, 'Feria escolar' );

		$this->assertSame( CalculoJornada::COMPLETO, $j->estado );
		$this->assertSame( $j->minutosEsperados, $j->minutosTrabajados, 'Trabajó exactamente su jornada' );
		$this->assertSame( 0, $j->minutosExtra );
		$this->assertSame( 0, $j->minutosTardanza );
		$this->assertSame( 0, $j->minutosNoTrabajados );
		$this->assertSame( 'Feria escolar', $j->evento );
		$this->assertSame( 'Evento: Feria escolar', $j->detalle );
	}

	public function test_en_su_dia_libre_no_suma_horas(): void {
		$libre = HorarioDelDia::libre( 'Domingo' );
		$j     = CalculoJornada::calcular( DiaDeEvento::marcas( $libre, self::DOMINGO, $this->zona() ), $libre, self::DOMINGO, $this->zona(), new ReglasPago(), array(), null, 0, 'Feria' );

		$this->assertSame( 0, $j->minutosTrabajados );
		$this->assertSame( 0, $j->minutosDomingo );
		$this->assertSame( 'Evento: Feria', $j->detalle );
	}
}
