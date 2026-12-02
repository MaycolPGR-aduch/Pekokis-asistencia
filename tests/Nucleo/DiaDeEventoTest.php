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

	public function test_en_su_dia_libre_cuenta_el_horario_del_evento_menos_la_comida(): void {
		$libre  = HorarioDelDia::libre( 'Domingo' );
		$marcas = DiaDeEvento::marcas( $libre, self::DOMINGO, $this->zona(), '10:00', '18:00', 60 );
		$j      = CalculoJornada::calcular( $marcas, $libre, self::DOMINGO, $this->zona(), new ReglasPago(), array(), null, 0, 'Feria' );

		$this->assertCount( 4, $marcas, 'Entrada, comida (salida y regreso) y fin' );
		$this->assertSame( 420, $j->minutosTrabajados, '8 h del evento menos 1 h de comida' );
		$this->assertSame( 420, $j->minutosDomingo, 'Se pagan como horas de domingo' );
		$this->assertSame( 'Evento: Feria', $j->detalle );

		$sinComida = CalculoJornada::calcular( DiaDeEvento::marcas( $libre, self::DOMINGO, $this->zona(), '10:00', '13:00', 0 ), $libre, self::DOMINGO, $this->zona(), new ReglasPago(), array(), null, 0, 'Feria' );
		$this->assertSame( 180, $sinComida->minutosTrabajados );

		$sinHorario = CalculoJornada::calcular( DiaDeEvento::marcas( $libre, self::DOMINGO, $this->zona() ), $libre, self::DOMINGO, $this->zona(), new ReglasPago(), array(), null, 0, 'Feria' );
		$this->assertSame( 0, $sinHorario->minutosTrabajados, 'Sin horario del evento no hay qué contar' );
	}

	public function test_en_un_dia_laborable_manda_su_horario_y_no_el_del_evento(): void {
		$h = $this->horario();
		$j = CalculoJornada::calcular( DiaDeEvento::marcas( $h, self::MIERCOLES, $this->zona(), '08:00', '22:00', 0 ), $h, self::MIERCOLES, $this->zona(), new ReglasPago(), array(), null, 0, 'Feria' );

		$this->assertSame( $j->minutosEsperados, $j->minutosTrabajados );
		$this->assertSame( 0, $j->minutosExtra, 'Un evento más largo no paga extra' );
	}

	public function test_horario_del_evento_valido(): void {
		$this->assertSame( array( '10:00', '18:00' ), DiaDeEvento::horasEvento( '10:00:00', '18:00' ) );
		$this->assertNull( DiaDeEvento::horasEvento( '18:00', '10:00' ) );
		$this->assertNull( DiaDeEvento::horasEvento( '', '18:00' ) );
		$this->assertNull( DiaDeEvento::horasEvento( '25:00', '26:00' ) );
	}
}
