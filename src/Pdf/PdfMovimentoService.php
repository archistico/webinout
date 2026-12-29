<?php

namespace App\Pdf;

use App\Entity\Movimento;
use App\Twig\AppExtension;
use NumberFormatter;

class PdfMovimentoService
{
    public function __construct(private readonly AppExtension $categoryIcons = new AppExtension())
    {
    }

    /**
     * @param Movimento[] $movimenti
     *
     * @return string the PDF file
     */
    public function creaPdf(array $movimenti, \DateTimeInterface $data): string
    {
        $printedAt = \DateTimeImmutable::createFromInterface($data)->setTimezone(new \DateTimeZone('Europe/Rome'));
        $formatter = new NumberFormatter('it_IT', NumberFormatter::CURRENCY);
        $totals = ['Entrata' => 0, 'Uscita' => 0];
        $dates = [];
        foreach ($movimenti as $movement) {
            $dates[] = $movement->getData()->format('Y-m-d');
            $type = $movement->getCategoria()->getPadre()->getPadre()->getNome();
            if (array_key_exists($type, $totals)) {
                $totals[$type] += (int) round(($movement->getImporto() ?? 0) * 100);
            }
        }
        sort($dates);
        $period = $dates
            ? 'Dal '.(new \DateTimeImmutable($dates[0]))->format('d/m/Y').' al '.(new \DateTimeImmutable($dates[count($dates) - 1]))->format('d/m/Y')
            : 'Nessun movimento registrato';

        $pdf = new PdfMovimentoTemplate();
        $pdf->setReportContext($printedAt, $period, count($movimenti));
        $pdf->setCreator('INOUT');
        $pdf->setAuthor('INOUT');
        $pdf->setTitle('Movimenti - '.$printedAt->format('d/m/Y'));
        $pdf->setSubject('Riepilogo e dettaglio dei movimenti');
        $pdf->addPage(['format' => 'A4', 'orientation' => 'P', 'margin' => ['PL' => 12, 'PR' => 12, 'PT' => 10, 'PB' => 12, 'CT' => 44, 'CB' => 19]]);
        $this->drawSummary($pdf, $formatter, $totals);
        $pdf->page->addContent($pdf->font->insert($pdf->pon, 'dejavusans', '', 9)['out']);
        $html = '<table width="100%" cellpadding="5" cellspacing="0" border="0">'
            .'<thead><tr style="background-color:#16283e;color:#ffffff;font-size:8pt;font-weight:bold;">'
            .'<th width="12%" align="center">DATA</th><th width="51%" align="left">CATEGORIA E NOTE</th><th width="20%" align="left">PAGAMENTO</th><th width="17%" align="right">IMPORTO</th>'
            .'</tr></thead><tbody>';
        foreach ($movimenti as $index => $movement) {
            $micro = $movement->getCategoria();
            $meso = $micro->getPadre();
            $type = $meso->getPadre()->getNome();
            $note = trim($movement->getNote() ?? '');
            $payment = $movement->getTipo()?->getDescrizione() ?? 'Non indicato';
            $amount = $movement->getImporto();
            $cents = (int) round(($amount ?? 0) * 100);
            $signedAmount = ($type === 'Uscita' ? -$cents : $cents) / 100;
            $formattedAmount = $amount === null ? 'Non indicato' : (($type === 'Entrata' && $signedAmount > 0 ? '+' : '').$formatter->formatCurrency($signedAmount, 'EUR'));
            $color = match ($type) { 'Entrata' => '#087f5b', 'Uscita' => '#b42335', default => '#16283e' };
            $icon = $this->categoryIcon($type, $meso->getNome(), $micro->getNome());
            $background = $index % 2 === 0 ? '#ffffff' : '#f5f8fb';
            // Ordinary rows stay together. Oversized notes can continue across pages.
            $keepTogether = mb_strlen($note) + 70 * substr_count($note, "\n") < 2000 ? ' nobr="true"' : '';
            $cellStyle = 'border-bottom:0.5px solid #dee5ed;';
            $html .= '<tr'.$keepTogether.' style="color:#16283e;background-color:'.$background.';">'
                .'<td width="12%" valign="top" align="center" style="'.$cellStyle.'font-size:8pt;">'.$movement->getData()->format('d/m/Y')
                .'<br /><img src="data:image/svg+xml;base64,'.base64_encode($icon).'" width="24" height="24" /></td>'
                .'<td width="51%" valign="top" style="'.$cellStyle.'">'
                .'<span style="font-size:7.5pt;color:#64748b;">'.self::escape($type.' / '.$meso->getNome()).'</span><br />'
                .'<b>'.self::escape($micro->getNome()).'</b>'
                .($note !== '' ? '<br /><span style="font-size:8pt;color:#475569;">'.nl2br(self::escape($note)).'</span>' : '')
                .'</td>'
                .'<td width="20%" valign="top" style="'.$cellStyle.'font-size:8pt;color:#475569;">'.self::escape($payment).'</td>'
                .'<td width="17%" valign="top" align="right" style="'.$cellStyle.'font-size:9pt;color:'.$color.';"><b>'.self::escape($formattedAmount).'</b></td>'
                .'</tr>';
        }
        if (!$movimenti) {
            $html .= '<tr><td colspan="4" align="center" style="color:#64748b;">Nessun movimento da esportare.</td></tr>';
        }
        $html .= '</tbody></table>';
        $pdf->addHTMLCell($html, PdfMovimentoTemplate::MARGINE, 76, PdfMovimentoTemplate::LARGHEZZA);
        $pdf->numeraPagine();

        return $pdf->getOutPDFString();
    }

    private static function escape(?string $text): string
    {
        return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function categoryIcon(string $macro, string $meso, string $micro): string
    {
        $svg = str_replace('currentColor', '#64748b', $this->categoryIcons->icona($macro, $meso, $micro));
        $document = new \DOMDocument();
        $document->loadXML($svg, LIBXML_NONET);
        // The PDF engine needs explicit shape styles instead of inherited SVG root styles.
        foreach ($document->getElementsByTagName('*') as $element) {
            if (!in_array($element->localName, ['path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'], true)) {
                continue;
            }
            foreach (['fill' => 'none', 'stroke' => '#64748b', 'stroke-width' => '2', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round'] as $attribute => $value) {
                if (!$element->hasAttribute($attribute)) {
                    $element->setAttribute($attribute, $value);
                }
            }
        }

        return $document->saveXML($document->documentElement);
    }

    private function drawSummary(PdfMovimentoTemplate $pdf, NumberFormatter $formatter, array $totals): void
    {
        $cards = [
            ['ENTRATE', $totals['Entrata'], '#087f5b', '#eff9f5'],
            ['USCITE', -$totals['Uscita'], '#b42335', '#fdf3f4'],
            ['SALDO', $totals['Entrata'] - $totals['Uscita'], '#16283e', '#f0f5fa'],
        ];
        $content = '';
        foreach ($cards as $index => [$label, $cents, $color, $background]) {
            $x = 12 + $index * 63;
            $value = $formatter->formatCurrency($cents / 100, 'EUR');
            $size = $pdf->larghezzaTesto($value, 13, 'B') > 52 ? 9 : 13;
            $content .= $pdf->graph->getStartTransform()
                .$pdf->graph->getRoundedRect($x, 45, 60, 22, 2, 2, '1111', 'f', ['fillColor' => $background])
                .$pdf->graph->getStopTransform()
                .$pdf->testo($label, $x + 4, 48, 52, 4, 7.5, 'B', '#64748b')
                .$pdf->testo($value, $x + 4, 55, 52, 7, $size, 'B', $color);
        }
        $pdf->page->addContent($content.$pdf->testo('Saldo = entrate meno uscite dei movimenti elencati.', 12, 69, 186, 4, 7, '', '#64748b'));
    }
}
