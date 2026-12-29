<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Euro amount in Italian notation: 1.234,56 - 1234,56 - 12.50 (1.234 is one thousand). */
class ImportoType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addViewTransformer(new CallbackTransformer(
            static fn (?float $importo): string => $importo === null ? '' : number_format($importo, 2, ',', ''),
            self::leggi(...)
        ));
    }

    private static function leggi(?string $testo): ?float
    {
        $testo = preg_replace('/[\s\x{00A0}€]+/u', '', $testo ?? '');
        if ($testo === '') {
            return null;
        }
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $testo)) {
            $testo = str_replace('.', '', $testo);
        } elseif (!preg_match('/^-?\d+([.,]\d{1,2})?$/', $testo)) {
            throw new TransformationFailedException('Importo non riconosciuto.');
        }

        return (float) str_replace(',', '.', $testo);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['invalid_message' => 'Inserire un importo valido, per esempio 1.234,56.']);
    }

    public function getParent(): string
    {
        return TextType::class;
    }
}
