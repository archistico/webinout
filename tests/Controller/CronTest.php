<?php

namespace App\Tests\Controller;

use App\Entity\Movimento;
use App\Entity\MovimentoRicorrente;
use App\Tests\Support\DatabaseWebTestCase;

class CronTest extends DatabaseWebTestCase
{
    public function testUrlNeedsTheTokenAndCanBeCalledTwice(): void
    {
        [, , , $micro, $tipo] = $this->movimento();
        $oggi = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Rome')))->format('Y-m-d');
        $this->salva((new MovimentoRicorrente())->setDescrizione('Affitto')->setImporto(500)->setInizio(new \DateTime($oggi))->setFrequenza('Mensile')
            ->setAttivo(true)->setCategoria($this->em()->find($micro::class, $micro->getId()))->setTipo($this->em()->find($tipo::class, $tipo->getId())));
        $this->browser->getCookieJar()->clear();

        foreach (['/cron/ricorrenti/sbagliato', '/cron/ricorrenti/', '/fiebibqpbmeihkzykquxdbzw'] as $url) {
            $this->browser->request('GET', $url);
            self::assertResponseStatusCodeSame(404, $url);
        }
        self::assertSame(1, $this->conta(Movimento::class));

        foreach ([1, 0] as $creati) {
            $this->browser->request('GET', '/cron/ricorrenti/token-di-prova');
            self::assertResponseIsSuccessful();
            self::assertSame("OK: $creati movimenti creati\n", $this->browser->getResponse()->getContent());
            self::assertTrue($this->browser->getResponse()->headers->hasCacheControlDirective('no-store'));
        }
        self::assertSame(2, $this->conta(Movimento::class));
    }
}
