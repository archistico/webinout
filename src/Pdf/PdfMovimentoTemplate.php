<?php

namespace App\Pdf;

use Com\Tecnick\Pdf\Tcpdf;

/** A4 document with the header and footer of the movements report. Measures are in millimetres. */
class PdfMovimentoTemplate extends Tcpdf
{
    public const MARGINE = 12.0;
    public const LARGHEZZA = 186.0;
    private const GRIGIO = '#64748b';
    private const SCURO = '#16283e';

    private \DateTimeImmutable $printedAt;
    private string $period = '';
    private int $movementCount = 0;

    public function __construct()
    {
        // Fonts are versioned with the project: nothing to generate on the server.
        \defined('K_PATH_FONTS') || \define('K_PATH_FONTS', \dirname(__DIR__, 2).'/resources/fonts');
        parent::__construct(unit: 'mm', isunicode: true, subsetfont: true);
        $this->enableDefaultPageContent();
    }

    public function setReportContext(\DateTimeInterface $printedAt, string $period, int $count): void
    {
        $this->printedAt = \DateTimeImmutable::createFromInterface($printedAt)->setTimezone(new \DateTimeZone('Europe/Rome'));
        $this->period = $period;
        $this->movementCount = $count;
    }

    /** Writes one line of text and returns the page operators. */
    public function testo(string $testo, float $x, float $y, float $larghezza, float $altezza, float $corpo, string $stile = '', string $colore = self::SCURO, string $allinea = 'L'): string
    {
        $font = $this->font->insert($this->pon, 'dejavusans', $stile, $corpo);

        return $this->graph->getStartTransform().$font['out'].$this->color->getPdfColor($colore)
            .$this->getTextCell(txt: $testo, posx: $x, posy: $y, width: $larghezza, height: $altezza, valign: 'C', halign: $allinea, drawcell: false)
            .$this->graph->getStopTransform();
    }

    public function larghezzaTesto(string $testo, float $corpo, string $stile = ''): float
    {
        $this->font->insert($this->pon, 'dejavusans', $stile, $corpo);

        return $this->toUnit($this->font->getOrdArrWidth($this->uniconv->strToOrdArr($testo)));
    }

    /** Called by the library for every new page, automatic breaks included. */
    public function defaultPageContent(int $pid = -1): string
    {
        $count = $this->movementCount.' '.($this->movementCount === 1 ? 'movimento' : 'movimenti');

        return $this->testo('INOUT', 12, 10, 50, 6, 11, 'B')
            .$this->testo('Esportato il '.$this->printedAt->format('d/m/Y').' alle '.$this->printedAt->format('H:i'), 62, 10, 136, 6, 8, '', self::GRIGIO, 'R')
            .$this->testo('Movimenti', 12, 18, 186, 11, 22, 'B')
            .$this->testo($this->period.'   |   '.$count, 12, 30, 186, 5, 8, '', self::GRIGIO)
            .$this->linea(38, 0.6, '#1d978e')
            .$this->linea(282, 0.2, '#dee5ed')
            .$this->testo('INOUT  /  Report movimenti', 12, 285, 110, 5, 7.5, '', self::GRIGIO);
    }

    /** The total is known only at the end, so page numbers are written last. */
    public function numeraPagine(): void
    {
        $pagine = $this->page->getPages();
        foreach (array_keys($pagine) as $indice => $pid) {
            $this->page->addContent(
                $this->testo('Pagina '.($indice + 1).' di '.\count($pagine), 122, 285, 76, 5, 7.5, '', self::GRIGIO, 'R'),
                $pid
            );
        }
    }

    private function linea(float $y, float $spessore, string $colore): string
    {
        return $this->graph->getStartTransform()
            .$this->graph->getLine(self::MARGINE, $y, self::MARGINE + self::LARGHEZZA, $y, ['lineWidth' => $spessore, 'lineCap' => 'butt', 'lineJoin' => 'miter', 'dashArray' => [], 'dashPhase' => 0, 'lineColor' => $colore])
            .$this->graph->getStopTransform();
    }
}
