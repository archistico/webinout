<?php

namespace App\Support;

final class Calendario
{
    /** Adds months keeping the day, or the last day of a shorter month (31/01 + 1 = 28/02). */
    public static function aggiungiMesi(\DateTimeInterface $data, int $mesi): \DateTime
    {
        $risultato = \DateTime::createFromInterface($data);
        $giorno = (int) $risultato->format('j');
        $risultato->setDate((int) $risultato->format('Y'), (int) $risultato->format('n') + $mesi, 1);

        return $risultato->setDate(
            (int) $risultato->format('Y'),
            (int) $risultato->format('n'),
            min($giorno, (int) $risultato->format('t'))
        );
    }
}
