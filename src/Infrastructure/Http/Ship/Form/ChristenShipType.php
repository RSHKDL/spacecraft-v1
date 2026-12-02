<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Ship\Form;

use App\Infrastructure\Http\Ship\Dto\ChristenShip as ChristenShipDto;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ChristenShipDto>
 */
final class ChristenShipType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ChristenShipDto::class]);
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'label' => 'ship.christen.label_name',
            'help' => 'ship.christen.info',
        ]);
    }
}
