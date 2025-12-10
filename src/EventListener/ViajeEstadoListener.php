<?php

namespace App\EventListener;

use App\Entity\Viaje;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;



/**
 * Listener para actualizar el estado del viaje según las fechas actuales.
 */

class ViajeEstadoListener {


	/**
	 * Metodo que se ejecuta después de cargar una entidad Viaje.
	 * Para actualizar el estado del viaje según las fechas actuales.
	 * @param \Doctrine\Persistence\Event\LifecycleEventArgs $event
	 * @return void
	 */
	public function postLoad(LifecycleEventArgs $event): void {
		$viaje = $event->getObject();
		if (!$viaje instanceof Viaje) {
			return;
		}
		$this->actualizarEstado($viaje);
	}


	/**
	 * Metodo que se ejecuta antes de actualizar una entidad Viaje.
	 * Para actualizar el estado del viaje según las fechas actuales.
	 * @param \Doctrine\ORM\Event\PreUpdateEventArgs $event
	 * @return void
	 */
	public function preUpdate(PreUpdateEventArgs $event): void {
		$viaje = $event->getObject();
		if (!$viaje instanceof Viaje) {
			return;
		}
		$this->actualizarEstado($viaje);
	}

	/**
	 * Actualiza el estado del viaje según las fechas actuales.
	 * @param \App\Entity\Viaje $viaje
	 * @return void
	 */
	private function actualizarEstado(Viaje $viaje): void {
		$ahora = new \DateTimeImmutable();
		$fechaInicio = $viaje->getFechaInicio();
		$fechaFin = $viaje->getFechaFin();

		if (!$fechaInicio || !$fechaFin) {
			// Si no hay fechas, mantener estado actual
			return;
		}

		if ($ahora < $fechaInicio) {
			$nuevoEstado = 'planificando';
		} elseif ($ahora >= $fechaInicio && $ahora <= $fechaFin) {
			$nuevoEstado = 'en_curso';
		} else {
			$nuevoEstado = 'finalizado';
		}

		if ($viaje->getEstado() !== $nuevoEstado) {
			$viaje->setEstado($nuevoEstado);
		}
	}
}
