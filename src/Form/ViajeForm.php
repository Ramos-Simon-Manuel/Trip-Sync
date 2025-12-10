<?php

namespace App\Form;

use App\Entity\Viaje;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class ViajeForm extends AbstractType {
    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $builder
            ->add('titulo', TextType::class, [
                'label' => 'Título del viaje',
                'attr' => [
                    'placeholder' => 'Ej: Viaje a Barcelona 2025',
                    'class' => 'form-control'
                ]
            ])
            ->add('descripcion', TextareaType::class, [
                'label' => 'Descripción',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Describe brevemente el viaje, destinos principales, etc.',
                    'rows' => 4,
                    'class' => 'form-control'
                ]
            ])
            ->add('fecha_inicio', DateType::class, [
                'label' => 'Fecha de inicio',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control']
            ])
            ->add('fecha_fin', DateType::class, [
                'label' => 'Fecha de finalización',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control']
            ])
            ->add('guardar', SubmitType::class, [
                'label' => 'Guardar',
                'attr' => ['class' => 'btn btn-primary']
            ]);
    }
}
