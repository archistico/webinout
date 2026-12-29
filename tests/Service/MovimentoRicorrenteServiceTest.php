<?php

namespace App\Tests\Service;

use App\Entity\Movimento;
use App\Entity\MovimentoRicorrente;
use App\Service\MovimentoRicorrenteService;
use App\Tests\Support\DatabaseWebTestCase;

class MovimentoRicorrenteServiceTest extends DatabaseWebTestCase
{
    private function crea(string $inizio, ?string $ultima, string $frequenza = 'Mensile', bool $attivo = true): MovimentoRicorrente
    {
        [$movimento, , , $micro, $tipo] = $this->movimento();
        $em = $this->em();
        $em->remove($em->find(Movimento::class, $movimento->getId()));
        $r = (new MovimentoRicorrente())->setDescrizione('Affitto')->setImporto(500)->setInizio(new \DateTime($inizio))->setFrequenza($frequenza)
            ->setAttivo($attivo)->setCategoria($em->find($micro::class, $micro->getId()))->setTipo($em->find($tipo::class, $tipo->getId()))
            ->setUltimaElaborazione($ultima ? new \DateTime($ultima) : null);
        $this->salva($r);

        return $r;
    }

    private function processa(string $adesso): int
    {
        $creati = self::getContainer()->get(MovimentoRicorrenteService::class)->processaMovimentoRicorrente(new \DateTimeImmutable($adesso));
        $this->em()->clear();

        return $creati;
    }

    private function date(): array
    {
        return array_map(fn (Movimento $m) => $m->getData()->format('Y-m-d'), $this->em()->getRepository(Movimento::class)->findBy([], ['Data' => 'ASC']));
    }

    public function testMonthEndDoesNotDrift(): void
    {
        $r = (new MovimentoRicorrente())->setInizio(new \DateTime('2026-01-31'))->setFine(new \DateTime('2026-05-31'))->setFrequenza('Mensile');
        $lista = self::getContainer()->get(MovimentoRicorrenteService::class)->listaPagamenti($r);
        self::assertSame(['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30', '2026-05-31'], array_map(fn ($d) => $d->format('Y-m-d'), $lista));
    }

    public function testMissedDaysAreRecoveredOnceOnly(): void
    {
        $this->crea('2026-01-31', '2026-02-20');
        self::assertSame(2, $this->processa('2026-04-02 12:00 UTC'));
        self::assertSame(0, $this->processa('2026-04-02 18:00 UTC'));
        self::assertSame(['2026-02-28', '2026-03-31'], $this->date());
    }

    public function testTodayIsTheRomanDay(): void
    {
        $this->crea('2026-07-10', '2026-07-09', 'Settimanale');
        self::assertSame(1, $this->processa('2026-07-09 22:30 UTC'));
        self::assertSame(['2026-07-10'], $this->date());
    }

    public function testExistingRecordsDoNotDuplicateTodayOrGenerateHistory(): void
    {
        $r = $this->crea('2026-01-10', null);
        self::assertSame(1, $this->processa('2026-06-10 12:00 UTC'));
        $this->em()->find(MovimentoRicorrente::class, $r->getId())->setUltimaElaborazione(null);
        $this->em()->flush();
        self::assertSame(0, $this->processa('2026-06-10 13:00 UTC'));
        self::assertSame(['2026-06-10'], $this->date());
    }

    public function testSuspendedPeriodIsNotRecovered(): void
    {
        $r = $this->crea('2026-01-10', '2026-01-10', 'Mensile', false);
        self::assertSame(0, $this->processa('2026-06-10 12:00 UTC'));
        $this->em()->find(MovimentoRicorrente::class, $r->getId())->setAttivo(true);
        $this->em()->flush();
        $this->em()->clear();
        $ieri = (new \DateTimeImmutable('yesterday', new \DateTimeZone('Europe/Rome')))->format('Y-m-d');
        self::assertSame($ieri, $this->em()->find(MovimentoRicorrente::class, $r->getId())->getUltimaElaborazione()->format('Y-m-d'));
    }
}
