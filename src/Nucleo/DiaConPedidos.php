<?php

namespace Pekokis\Asistencia\Nucleo;

use DateTimeImmutable;

/**
 * El día "con lo pedido": las marcas que cuentan más lo que la persona pidió para
 * ese día por "¿Olvidaste marcar algo?" y aún espera a gerencia.
 *
 * Con esto se decide el botón grande y se acepta la marca de ahora. Si alguien
 * olvidó marcar su salida a comer y la pidió, al volver le toca "Volver de comer",
 * no otra vez "Salir a comer" (observación del 16-12-2026). Lo pedido solo se toma
 * en cuenta si todo junto cuadra; si no, el día sigue como está.
 */
final class DiaConPedidos {
	/**
	 * @param Marca[] $marcas  Marcas del día que cuentan.
	 * @param Marca[] $pedidas Lo pedido para ese día que espera la respuesta de gerencia.
	 * @return array{marcas: Marca[], pedidas: Marca[]} Las marcas para decidir (en orden) y lo pedido que se tomó en cuenta.
	 */
	public static function de( array $marcas, array $pedidas, DateTimeImmutable $ahora ): array {
		$sinPedidos = array( 'marcas' => MaquinaEstados::ordenar( $marcas ), 'pedidas' => array() );
		$pedidas    = array_values( array_filter( $pedidas, static fn( Marca $m ): bool => $m->marcadoUtc <= $ahora ) );

		if ( ! $pedidas ) {
			return $sinPedidos;
		}

		$juntas = array_merge( $marcas, $pedidas );

		if ( null !== MaquinaEstados::problemaEnSecuencia( $juntas ) ) {
			return $sinPedidos;
		}

		return array( 'marcas' => MaquinaEstados::ordenar( $juntas ), 'pedidas' => $pedidas );
	}

	/** ¿Esta marca es una de las pedidas? (Las pedidas no tienen id: se comparan por objeto.) */
	public static function esPedida( Marca $m, array $pedidas ): bool {
		return in_array( $m, $pedidas, true );
	}
}
