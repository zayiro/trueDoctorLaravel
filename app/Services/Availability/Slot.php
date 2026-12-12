<?php

declare(strict_types=1);

namespace App\Services\Availability;

use DateTimeImmutable;

/**
 * Un turno concreto de un doctor en una sede, con su estado.
 */
final class Slot
{
    public function __construct(
        public readonly DateTimeImmutable $start,
        public readonly DateTimeImmutable $end,
        public readonly int $doctorId,
        public readonly int $addressId,
        public readonly SlotState $state,
        public readonly ?string $reason = null,
        /** Datos extra del turno. En un turno «sin cupo» o «sobrecupo»: ['cap' => tope del día, 'booked' => citas que ya tenía]. */
        public readonly ?array $meta = null,
    ) {
    }

    public function isOverbook(): bool
    {
        return $this->state === SlotState::Overbook;
    }

    public function isAvailable(): bool
    {
        return $this->state->isBookable();
    }
}