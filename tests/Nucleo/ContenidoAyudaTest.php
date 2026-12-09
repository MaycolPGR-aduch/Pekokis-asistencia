<?php

namespace Pekokis\Asistencia\Pruebas\Nucleo;

use Pekokis\Asistencia\Nucleo\ContenidoAyuda;
use PHPUnit\Framework\TestCase;

/**
 * La ayuda (/ayuda/ y el manual en Word) sale de contenido/ayuda.json: que esté
 * completo, sin ids repetidos ni negritas abiertas, y que se dibuje seguro.
 */
final class ContenidoAyudaTest extends TestCase {
	/** @return array<string, mixed> */
	private static function real(): array {
		$datos = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/contenido/ayuda.json' ), true );
		self::assertIsArray( $datos, 'contenido/ayuda.json no es un JSON válido' );

		return $datos;
	}

	/** @return array<string, mixed> */
	private static function minimo(): array {
		return array(
			'titulo'    => 'Ayuda',
			'intro'     => 'Hola',
			'partes'    => array(
				array(
					'id'        => 'trabajador',
					'titulo'    => 'Para trabajadores',
					'resumen'   => 'La app',
					'secciones' => array(
						array( 'id' => 'marcar', 'titulo' => 'Marcar', 'bloques' => array( array( 'tipo' => 'p', 'texto' => 'Toca **Marcar entrada**.' ) ) ),
					),
				),
			),
			'preguntas' => array(
				array( 'id' => 'p-marcar', 'titulo' => 'Marcar', 'items' => array( array( 'p' => '¿Desde mi casa?', 'r' => 'No.' ) ) ),
			),
		);
	}

	public function test_el_contenido_real_esta_completo(): void {
		$c = self::real();

		$this->assertSame( array(), ContenidoAyuda::problemas( $c ) );
		$this->assertSame( array( 'basico', 'trabajador', 'gerencia' ), array_column( $c['partes'], 'id' ) );
		$this->assertGreaterThanOrEqual( 20, count( array_merge( ...array_column( $c['preguntas'], 'items' ) ) ), 'Al menos 20 preguntas frecuentes' );
	}

	public function test_el_contenido_real_no_trae_cosas_tecnicas(): void {
		$texto = strtolower( (string) json_encode( self::real(), JSON_UNESCAPED_UNICODE ) );

		foreach ( array( 'webhook', 'smtp', 'cron', 'passkey', 'wordpress', 'json', 'hmac', 'make' ) as $palabra ) {
			$this->assertDoesNotMatchRegularExpression( '/\b' . $palabra . '\b/', $texto, "La ayuda no debe hablar de «{$palabra}»" );
		}
	}

	public function test_detecta_lo_que_esta_mal(): void {
		$this->assertSame( array(), ContenidoAyuda::problemas( self::minimo() ) );

		$c = self::minimo();
		$c['preguntas'][0]['id'] = 'marcar';
		$this->assertStringContainsString( 'se repite', implode( ' ', ContenidoAyuda::problemas( $c ) ) );

		$c = self::minimo();
		$c['partes'][0]['secciones'][0]['bloques'][0]['texto'] = 'Toca **Marcar entrada.';
		$this->assertStringContainsString( 'negrita sin cerrar', implode( ' ', ContenidoAyuda::problemas( $c ) ) );

		$c = self::minimo();
		$c['partes'][0]['secciones'][0]['bloques'][0]['texto'] = 'Toca <b>Marcar</b>';
		$this->assertStringContainsString( 'tiene HTML', implode( ' ', ContenidoAyuda::problemas( $c ) ) );

		$c = self::minimo();
		$c['partes'][0]['secciones'][0]['bloques'][] = array( 'tipo' => 'video' );
		$this->assertStringContainsString( 'desconocido', implode( ' ', ContenidoAyuda::problemas( $c ) ) );

		$c = self::minimo();
		$c['partes'][0]['secciones'][0]['bloques'][] = array( 'tipo' => 'tabla', 'columnas' => array( 'A', 'B' ), 'filas' => array( array( 'solo una' ) ) );
		$this->assertStringContainsString( 'no tiene 2 celdas', implode( ' ', ContenidoAyuda::problemas( $c ) ) );

		$c = self::minimo();
		$c['partes'][0]['secciones'][0]['bloques'][] = array( 'tipo' => 'pasos', 'items' => array() );
		$this->assertStringContainsString( 'vacía', implode( ' ', ContenidoAyuda::problemas( $c ) ) );

		$c = self::minimo();
		$c['partes'][0]['id'] = 'Para Todos';
		$this->assertStringContainsString( 'no es válido', implode( ' ', ContenidoAyuda::problemas( $c ) ) );
	}

	public function test_negritas_y_escape(): void {
		$this->assertSame( 'Toca <strong>Marcar entrada</strong>.', ContenidoAyuda::html( 'Toca **Marcar entrada**.' ) );
		$this->assertSame( '&lt;script&gt; y <strong>a &amp; b</strong>', ContenidoAyuda::html( '<script> y **a & b**' ) );
		$this->assertSame( 'Toca Marcar entrada.', ContenidoAyuda::plano( 'Toca **Marcar entrada**.' ) );
	}

	public function test_el_texto_para_buscar_incluye_listas_y_tablas(): void {
		$texto = ContenidoAyuda::textoDeBloques(
			array(
				array( 'tipo' => 'lista', 'items' => array( 'Usa **Chrome**' ) ),
				array( 'tipo' => 'tabla', 'columnas' => array( 'Motivo', 'Cuenta' ), 'filas' => array( array( 'Lactancia', 'Sí' ) ) ),
			)
		);

		$this->assertStringContainsString( 'Usa Chrome', $texto );
		$this->assertStringContainsString( 'Lactancia Sí', $texto );
		$this->assertStringNotContainsString( '**', $texto );
	}
}
