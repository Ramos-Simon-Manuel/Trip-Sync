<?php

namespace App\Form;

use App\Entity\Viaje;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class PresupuestoForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('presupuesto_total', NumberType::class, [
                'label' => 'Presupuesto total del viaje',
                'required' => false,
                'scale' => 2,
                'attr' => [
                    'placeholder' => 'Ej: 1500.00',
                    'class' => 'form-control',
                    'step' => '0.01',
                    'min' => '0'
                ],
                'help' => 'Presupuesto estimado total del viaje (en euros). Puede ser ajustado en cualquier momento.'
            ])
            ->add('guardar', SubmitType::class, [
                'label' => 'Guardar presupuesto',
                'attr' => ['class' => 'btn btn-primary']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Viaje::class,
        ]);
    }
}
