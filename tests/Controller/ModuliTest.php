<?php

namespace App\Tests\Controller;

use App\Entity\Allegato;
use App\Entity\Movimento;
use App\Entity\MovimentoRicorrente;
use App\Entity\Progetto;
use App\Entity\ProgettoAzione;
use App\Entity\ProgettoTipologia;
use App\Entity\Scadenza;
use App\Tests\Support\DatabaseWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

class ModuliTest extends DatabaseWebTestCase
{
    private function invia(string $url, string $nome, array $valori, array $file = []): Crawler
    {
        $form = $this->browser->request('GET', $url)->filter("form[name=$nome]")->form();
        $dati = $form->getPhpValues();
        $dati[$nome] = array_merge($dati[$nome], $valori);

        return $this->browser->request('POST', $url, $dati, $file ? [$nome => $file] : []);
    }

    public function importi(): array
    {
        return [['1.234', 1234.0], ['1.234,56', 1234.56], ['1234,5', 1234.5], ['12.50', 12.5], ['12,50 €', 12.5], ['0', 0.0],
            ['', null], ['-5', null], ['abc', null], ['1,234', null], ['1.23.4', null]];
    }

    /** @dataProvider importi */
    public function testAmounts(string $testo, ?float $atteso): void
    {
        $this->movimento();
        $crawler = $this->invia('/admin/movimento/nuovo', 'movimento', ['Data' => '2026-02-03', 'Importo' => $testo]);
        self::assertSame($atteso === null ? 1 : 2, $this->conta(Movimento::class));
        if ($atteso === null) {
            self::assertSame('2026-02-03', $crawler->filter('#movimento_Data')->attr('value'), 'The typed date is kept');
            return;
        }
        $id = $this->em()->getRepository(Movimento::class)->findOneBy([], ['id' => 'DESC'])->getId();
        self::assertSame($atteso, $this->em()->find(Movimento::class, $id)->getImporto());
        // Saving again without changes must not alter the amount.
        $this->invia('/admin/movimento/modifica/'.$id, 'movimento', []);
        self::assertResponseRedirects();
        $this->em()->clear();
        self::assertSame($atteso, $this->em()->find(Movimento::class, $id)->getImporto());
    }

    public function testNewMovementProposesTodayInRomeAndRejectsAnEmptyDate(): void
    {
        $this->movimento();
        $crawler = $this->browser->request('GET', '/admin/movimento/nuovo');
        $oggi = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Rome')))->format('Y-m-d');
        self::assertSame($oggi, $crawler->filter('#movimento_Data')->attr('value'));
        $this->invia('/admin/movimento/nuovo', 'movimento', ['Data' => '', 'Importo' => '5']);
        self::assertLessThan(500, $this->browser->getResponse()->getStatusCode());
        self::assertSelectorExists('.alert-danger');
        self::assertSame(1, $this->conta(Movimento::class));
    }

    public function testBlankRequiredTextsAreFormErrors(): void
    {
        $this->movimento();
        foreach (['macro' => ['macro', 'Nome'], 'tipopagamento' => ['tipo_pagamento', 'Descrizione'], 'scadenza' => ['scadenza', 'Attivita']] as $url => [$form, $campo]) {
            $this->invia("/admin/$url/nuovo", $form, [$campo => '']);
            self::assertLessThan(500, $this->browser->getResponse()->getStatusCode(), $url);
            self::assertFalse($this->browser->getResponse()->isRedirect(), $url);
        }
    }

    public function testUnknownIdsAreNotFound(): void
    {
        foreach (['movimento/mostra', 'movimento/modifica', 'movimento/cancella/ok', 'ricorrenti/mostra', 'ricorrenti/modifica', 'ricorrenti/cancella/ok',
            'macro/modifica', 'meso/modifica', 'micro/modifica', 'tipopagamento/modifica', 'scadenza/mostra', 'scadenza/modifica', 'eseguito/mostra',
            'eseguito/modifica', 'eseguito/nuovo', 'progetto/modifica', 'progettoazione/modifica', 'progettotipologia/modifica'] as $url) {
            $this->browser->request('GET', "/admin/$url/9999");
            self::assertResponseStatusCodeSame(404, $url);
        }
        foreach (['nuovo', 'modifica/1'] as $url) {
            $this->browser->request('GET', '/admin/allegato/'.$url);
            self::assertResponseStatusCodeSame(404);
        }
    }

    private function pdf(): array
    {
        $file = tempnam(sys_get_temp_dir(), 'inout');
        file_put_contents($file, "%PDF-1.4\n%%EOF\n");

        return ['name' => 'ricevuta.pdf', 'type' => 'application/pdf', 'tmp_name' => $file, 'error' => UPLOAD_ERR_OK, 'size' => filesize($file)];
    }

    public function testAttachmentIsStoredWithItsMovement(): void
    {
        $this->movimento();
        $this->invia('/admin/movimento/nuovo', 'movimento', ['Data' => '2026-02-03', 'Importo' => '5'], ['Allegati' => [$this->pdf()]]);
        self::assertResponseRedirects('/admin/movimento');
        $allegato = $this->em()->getRepository(Allegato::class)->findOneBy([]);
        self::assertNotNull($allegato);
        $file = self::getContainer()->getParameter('allegati_directory').'/'.$allegato->getNomefile();
        self::assertStringStartsWith('2026/', $allegato->getNomefile());
        self::assertFileExists($file);
        unlink($file);
    }

    public function testFailedUploadIsReportedAndNotRegistered(): void
    {
        $this->movimento();
        // A file where the year folder should be makes the move fail.
        $blocco = self::getContainer()->getParameter('allegati_directory').'/1987';
        @mkdir(dirname($blocco), 0777, true);
        file_put_contents($blocco, '');
        try {
            $this->invia('/admin/movimento/nuovo', 'movimento', ['Data' => '1987-02-03', 'Importo' => '5'], ['Allegati' => [$this->pdf()]]);
            self::assertResponseRedirects('/admin/movimento');
            $this->browser->followRedirect();
            self::assertSelectorTextContains('.alert-danger', 'ricevuta.pdf');
            self::assertSame(2, $this->conta(Movimento::class));
            self::assertSame(0, $this->conta(Allegato::class));
        } finally {
            unlink($blocco);
        }
    }

    public function testEndBeforeStartIsRejected(): void
    {
        $this->movimento();
        $dati = ['Descrizione' => 'Affitto', 'Importo' => '500', 'Inizio' => '2026-05-10', 'Frequenza' => 'Mensile'];
        $this->invia('/admin/ricorrenti/nuovo', 'movimento_ricorrente', $dati + ['Fine' => '2026-05-09']);
        self::assertSame(0, $this->conta(MovimentoRicorrente::class));
        $this->invia('/admin/ricorrenti/nuovo', 'movimento_ricorrente', $dati + ['Fine' => '']);
        self::assertSame(1, $this->conta(MovimentoRicorrente::class));

        $tipologia = (new ProgettoTipologia())->setDescrizione('T');
        $this->salva($tipologia, (new Progetto())->setDescrizione('P')->setFkProgettoTipologia($tipologia));
        $azione = ['Descrizione' => 'A', 'Inizio' => '2026-05-10T10:00'];
        $this->invia('/admin/progettoazione/nuovo', 'progetto_azione', $azione + ['Fine' => '2026-05-10T09:00']);
        self::assertSame(0, $this->conta(ProgettoAzione::class));
        $this->invia('/admin/progettoazione/nuovo', 'progetto_azione', $azione + ['Fine' => '2026-05-10T11:30']);
        self::assertSame(1, $this->conta(ProgettoAzione::class));
    }

    public function testPostponingTheThirtyFirstStaysInTheNextMonth(): void
    {
        $this->salva((new Scadenza())->setAttivita('Bollo')->setDataScadenza(new \DateTime('2027-01-31')));
        $this->invia('/admin/eseguito/nuovo/1', 'scadenza_eseguito', ['Differisci' => 'Mese', 'DataEseguito' => '2027-01-30']);
        self::assertResponseRedirects();
        $this->em()->clear();
        self::assertSame('2027-02-28', $this->em()->find(Scadenza::class, 1)->getDataScadenza()->format('Y-m-d'));
    }

    public function testMainPagesAndTotalsRender(): void
    {
        [$movimento, , , $micro, $tipo] = $this->movimento();
        $em = $this->em();
        foreach ([0.7, 0.1] as $importo) {
            $em->persist((new Movimento())->setData(new \DateTime('2025-01-01'))->setImporto($importo)
                ->setCategoria($em->find($micro::class, $micro->getId()))->setTipo($em->find($tipo::class, $tipo->getId())));
        }
        $em->flush();
        foreach (['', '/movimento', '/allegato', '/macro', '/meso', '/micro', '/tipopagamento', '/ricorrenti', '/ricorrenti/nuovo', '/previsioni', '/analisi',
            '/progressivo', '/scadenza', '/eseguito', '/eseguito/nuovo', '/progetto', '/progettoazione', '/progettotipologia', '/impostazioni',
            '/impostazioni/utenti', '/movimento/mostra/1', '/movimento/modifica/1', '/movimento/pdf', '/movimento/totali'] as $url) {
            $this->browser->request('GET', '/admin'.$url);
            self::assertResponseIsSuccessful($url);
        }
        self::assertSelectorTextContains('body', '0,80');
    }
}
