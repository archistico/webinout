<?php

namespace App\Tests\Pdf;

use App\Entity\{Macro, Meso, Micro, Movimento, TipoPagamento};
use App\Pdf\PdfMovimentoService;
use PHPUnit\Framework\TestCase;

class PdfMovimentoServiceTest extends TestCase
{
    private function movement(?string $note): Movimento
    {
        $macro = (new Macro())->setNome('Uscita');
        $meso = (new Meso())->setNome('Casa')->setPadre($macro);
        $micro = (new Micro())->setNome('Utenze')->setPadre($meso);
        return (new Movimento())
            ->setData(new \DateTimeImmutable('2026-11-09'))
            ->setCategoria($micro)
            ->setTipo((new TipoPagamento())->setDescrizione('Carta di credito'))
            ->setImporto(12.34)
            ->setNote($note);
    }

    private function pages(string $pdf): int
    {
        return preg_match_all('~/Type /Page\b(?!s)~', $pdf);
    }

    public function testEmptyReportProducesOneValidA4Page(): void
    {
        $date = new \DateTimeImmutable('2026-11-09 23:30:00 UTC');
        $pdf = (new PdfMovimentoService())->creaPdf([], $date);
        self::assertSame(1, $this->pages($pdf));
        self::assertMatchesRegularExpression('~/MediaBox \[0\.0+ 0\.0+ 595\.27\d* 841\.8[89]\d*\]~', $pdf);
        self::assertStringStartsWith('%PDF-', $pdf);
        self::assertStringContainsString('%%EOF', $pdf);
        self::assertSame('2026-11-09 23:30:00 +00:00', $date->format('Y-m-d H:i:s P'));
    }

    public function testOrdinaryRowRemainsOnOnePageWithNullValues(): void
    {
        $movement = $this->movement(null)->setTipo(null)->setImporto(null);
        $pdf = (new PdfMovimentoService())->creaPdf([$movement], new \DateTimeImmutable('2026-11-09'));
        self::assertSame(1, $this->pages($pdf));
        self::assertStringStartsWith('%PDF-', $pdf);
    }

    public function testOversizedNoteContinuesWithoutPaginationLoop(): void
    {
        $pdf = (new PdfMovimentoService())->creaPdf([
            $this->movement(str_repeat('Nota completa: città, caffè e più informazioni. ', 500)),
            $this->movement('Movimento successivo alla nota lunga.'),
        ], new \DateTimeImmutable('2026-11-09'));
        self::assertGreaterThan(1, $this->pages($pdf));
        self::assertLessThan(20, $this->pages($pdf));
        self::assertStringStartsWith('%PDF-', $pdf);
    }
}
