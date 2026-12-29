<?php

namespace App\Tests\Controller;

use App\Entity\Allegato;
use App\Entity\Macro;
use App\Entity\Movimento;
use App\Entity\MovimentoRicorrente;
use App\Entity\Progetto;
use App\Entity\ProgettoAzione;
use App\Entity\ProgettoTipologia;
use App\Entity\Scadenza;
use App\Entity\TipoPagamento;
use App\Tests\Support\DatabaseWebTestCase;

class CancellazioneTest extends DatabaseWebTestCase
{
    private function cancella(string $lista): void
    {
        $crawler = $this->browser->request('GET', $lista);
        self::assertResponseIsSuccessful();
        $this->browser->submit($crawler->filter('form[action*="/cancella/"]')->first()->form());
    }

    public function testCategoriesAndPaymentTypesInUseAreKeptWithAMessage(): void
    {
        $this->movimento();
        foreach (['macro', 'meso', 'micro', 'tipopagamento'] as $sezione) {
            $this->cancella('/admin/'.$sezione);
            self::assertResponseRedirects('/admin/'.$sezione);
            $this->browser->followRedirect();
            self::assertSelectorExists('.alert-danger');
        }
        self::assertSame(1, $this->conta(Movimento::class));
        self::assertSame(1, $this->conta(Macro::class));
        $this->browser->request('GET', '/admin');
        self::assertResponseIsSuccessful();
    }

    public function testRecurringMovementsAlsoProtectCategoryAndPaymentType(): void
    {
        [$movimento, , , $micro, $tipo] = $this->movimento();
        $em = $this->em();
        $em->remove($em->find(Movimento::class, $movimento->getId()));
        $this->salva((new MovimentoRicorrente())->setDescrizione('Affitto')->setImporto(5)->setInizio(new \DateTime('2026-01-01'))
            ->setFrequenza('Mensile')->setAttivo(true)
            ->setCategoria($em->find($micro::class, $micro->getId()))->setTipo($em->find($tipo::class, $tipo->getId())));
        foreach (['micro', 'tipopagamento'] as $sezione) {
            $this->cancella('/admin/'.$sezione);
            $this->browser->followRedirect();
            self::assertSelectorExists('.alert-danger');
        }
        self::assertSame(1, $this->conta(TipoPagamento::class));
    }

    public function testProjectsWithChildrenAreKept(): void
    {
        $tipologia = (new ProgettoTipologia())->setDescrizione('T');
        $progetto = (new Progetto())->setDescrizione('P')->setFkProgettoTipologia($tipologia);
        $this->salva($tipologia, $progetto, (new ProgettoAzione())->setDescrizione('A')->setFkProgetto($progetto)
            ->setInizio(new \DateTimeImmutable('2026-01-01 10:00'))->setFine(new \DateTimeImmutable('2026-01-01 11:00')));
        $this->cancella('/admin/progetto');
        $this->cancella('/admin/progettotipologia');
        self::assertSame(1, $this->conta(Progetto::class));
        self::assertSame(1, $this->conta(ProgettoTipologia::class));
        foreach (['progettoazione', 'progetto', 'progettotipologia'] as $sezione) {
            $this->cancella('/admin/'.$sezione);
        }
        self::assertSame(0, $this->conta(ProgettoTipologia::class));
    }

    public function testDeletionNeedsPostAndToken(): void
    {
        $this->salva((new Scadenza())->setAttivita('Bollo')->setDataScadenza(new \DateTime('2027-01-31')));
        $this->browser->request('GET', '/admin/scadenza/cancella/1/ok');
        self::assertResponseStatusCodeSame(405);
        $this->browser->request('POST', '/admin/scadenza/cancella/1/ok', ['_token' => 'falso']);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(1, $this->conta(Scadenza::class));
        $this->cancella('/admin/scadenza');
        self::assertSame(0, $this->conta(Scadenza::class));
    }

    public function testEveryDeletionRouteIsPostOnly(): void
    {
        $verificate = 0;
        foreach (self::getContainer()->get('router')->getRouteCollection() as $route) {
            if (str_ends_with((string) $route->getDefault('_controller'), '::Cancella')) {
                self::assertSame(['POST'], $route->getMethods(), $route->getPath());
                ++$verificate;
            }
        }
        self::assertSame(12, $verificate);
    }

    public function testDeletingAMovementRemovesItsFiles(): void
    {
        [$movimento] = $this->movimento();
        $nome = '2026/test-'.bin2hex(random_bytes(6)).'.pdf';
        $file = self::getContainer()->getParameter('allegati_directory').'/'.$nome;
        self::assertStringContainsString('test-uploads', $file);
        @mkdir(dirname($file), 0777, true);
        file_put_contents($file, 'x');
        $this->salva((new Allegato())->setMovimento($this->em()->find(Movimento::class, $movimento->getId()))->setNomefile($nome));
        $this->cancella('/admin/movimento/cancella/ok/'.$movimento->getId());
        self::assertResponseRedirects('/admin/movimento');
        self::assertSame(0, $this->conta(Movimento::class));
        self::assertSame(0, $this->conta(Allegato::class));
        self::assertFileDoesNotExist($file);
    }
}
