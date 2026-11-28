<?php

namespace Pekokis\Asistencia\Pruebas\Nucleo;

use Pekokis\Asistencia\Nucleo\ValidacionPiloto;
use PHPUnit\Framework\TestCase;

/**
 * Fin de la prueba piloto: confirmación y día desde el que cuenta el registro.
 */
final class ValidacionPilotoTest extends TestCase {
	private const HOY = '2026-11-28';

	public function test_pide_escribir_borrar(): void {
		$this->assertSame( array(), ValidacionPiloto::errores( array( 'palabra' => 'BORRAR', 'inicio' => self::HOY ), self::HOY ) );
		$this->assertSame( array(), ValidacionPiloto::errores( array( 'palabra' => ' borrar ', 'inicio' => self::HOY ), self::HOY ), 'Sin importar mayúsculas ni espacios' );
		$this->assertArrayHasKey( 'palabra', ValidacionPiloto::errores( array( 'palabra' => 'si', 'inicio' => self::HOY ), self::HOY ) );
		$this->assertArrayHasKey( 'palabra', ValidacionPiloto::errores( array( 'inicio' => self::HOY ), self::HOY ) );
	}

	public function test_el_registro_empieza_hoy_o_en_los_proximos_31_dias(): void {
		$this->assertSame( array(), ValidacionPiloto::errores( array( 'palabra' => 'BORRAR', 'inicio' => '2026-12-01' ), self::HOY ), 'El día 1 del mes siguiente' );
		$this->assertSame( '2026-12-29', ValidacionPiloto::maximo( self::HOY ) );
		$this->assertArrayNotHasKey( 'inicio', ValidacionPiloto::errores( array( 'inicio' => '2026-12-29' ), self::HOY ) );

		$this->assertStringContainsString( 'pasado', ValidacionPiloto::errores( array( 'palabra' => 'BORRAR', 'inicio' => '2026-11-27' ), self::HOY )['inicio'] );
		$this->assertArrayHasKey( 'inicio', ValidacionPiloto::errores( array( 'palabra' => 'BORRAR', 'inicio' => '2026-12-30' ), self::HOY ) );
		$this->assertArrayHasKey( 'inicio', ValidacionPiloto::errores( array( 'palabra' => 'BORRAR', 'inicio' => '' ), self::HOY ) );
	}
}
