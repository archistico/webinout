<?php

namespace App\Service;

use App\Entity\Movimento;
use App\Entity\MovimentoRicorrente;
use App\Repository\MovimentoRicorrenteRepository;
use App\Support\Calendario;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;

class MovimentoRicorrenteService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MovimentoRicorrenteRepository $repo
    ) {}

    /**
     * Creates the movements due since the last run, today included.
     * Safe to run more than once a day; missed days are recovered.
     */
    public function processaMovimentoRicorrente(?\DateTimeImmutable $adesso = null): int
    {
        $oggi = $this->oggi($adesso);
        $ieri = $oggi->modify('-1 day')->format('Y-m-d');

        return $this->entityManager->wrapInTransaction(function () use ($oggi, $ieri): int {
            $creati = 0;
            foreach ($this->repo->findBy(['Attivo' => true]) as $ricorrente) {
                $ultima = $ricorrente->getUltimaElaborazione();
                $dopo = $ultima?->format('Y-m-d') ?? $ieri;
                if ($dopo >= $oggi->format('Y-m-d') || !$this->prenota($ricorrente, $oggi)) {
                    continue;
                }
                foreach ($this->listaPagamenti($ricorrente, $oggi) as $data) {
                    $giorno = $data->format('Y-m-d');
                    if ($giorno <= $dopo || $giorno > $oggi->format('Y-m-d')) {
                        continue;
                    }
                    $movimento = $this->creaMovimento($ricorrente, $data);
                    // Records older than this tracking may already have been processed today.
                    if ($ultima === null && $this->esiste($movimento)) {
                        continue;
                    }
                    $this->entityManager->persist($movimento);
                    ++$creati;
                }
            }

            return $creati;
        });
    }

    /** Conditional update: of two simultaneous runs only one gets the day. */
    private function prenota(MovimentoRicorrente $ricorrente, \DateTimeImmutable $oggi): bool
    {
        $giorno = new \DateTime($oggi->format('Y-m-d'));
        $righe = $this->entityManager->createQuery(
            'UPDATE '.MovimentoRicorrente::class.' r SET r.UltimaElaborazione = :oggi
             WHERE r.id = :id AND (r.UltimaElaborazione IS NULL OR r.UltimaElaborazione < :oggi)'
        )->setParameter('oggi', $giorno, Types::DATE_MUTABLE)->setParameter('id', $ricorrente->getId())->execute();
        if ($righe === 1) {
            $ricorrente->setUltimaElaborazione($giorno);
        }

        return $righe === 1;
    }

    private function creaMovimento(MovimentoRicorrente $ricorrente, \DateTime $data): Movimento
    {
        return (new Movimento())
            ->setData($data)
            ->setCategoria($ricorrente->getCategoria())
            ->setImporto($ricorrente->getImporto())
            ->setTipo($ricorrente->getTipo())
            ->setNote('Ricorrente: '.$ricorrente->getDescrizione());
    }

    private function esiste(Movimento $movimento): bool
    {
        return $this->entityManager->getRepository(Movimento::class)->count([
            'Data' => $movimento->getData(),
            'Categoria' => $movimento->getCategoria(),
            'Note' => $movimento->getNote(),
        ]) > 0;
    }

    /** @return \DateTime[] payment days up to the end date, or up to the next one if there is no end */
    public function listaPagamenti(MovimentoRicorrente $movimento, ?\DateTimeImmutable $adesso = null): array
    {
        $mesi = match ($movimento->getFrequenza()) {
            'Settimanale' => 0,
            'Mensile' => 1,
            'Trimestrale' => 3,
            'Quadrimestrale' => 4,
            'Semestrale' => 6,
            'Annuale' => 12,
            default => throw new \LogicException(sprintf('Frequenza non gestita: "%s".', $movimento->getFrequenza())),
        };
        $inizio = new \DateTime($movimento->getInizio()->format('Y-m-d'));
        $fine = $movimento->getFine();
        if ($fine === null) {
            $oggi = $this->oggi($adesso);
            $fine = $mesi > 0 ? Calendario::aggiungiMesi($oggi, $mesi) : $oggi->modify('+7 days');
        }

        $pagamenti = [];
        // Always count from the start date, so that a 31st does not drift to the 28th.
        for ($n = 0; ; ++$n) {
            $data = $mesi > 0 ? Calendario::aggiungiMesi($inizio, $n * $mesi) : (clone $inizio)->modify('+'.($n * 7).' days');
            if ($data->format('Y-m-d') > $fine->format('Y-m-d')) {
                return $pagamenti;
            }
            $pagamenti[] = $data;
        }
    }

    private function oggi(?\DateTimeImmutable $adesso): \DateTimeImmutable
    {
        return ($adesso ?? new \DateTimeImmutable())->setTimezone(new \DateTimeZone('Europe/Rome'))->setTime(0, 0);
    }
}
