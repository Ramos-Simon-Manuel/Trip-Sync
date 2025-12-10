<?php

namespace App\Form;

use App\Entity\Destino;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class DestinoForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Nombre del destino',
                'attr' => [
                    'placeholder' => 'Ej: Barcelona Centro',
                    'class' => 'form-control'
                ]
            ])
            ->add('descripcion', TextareaType::class, [
                'label' => 'Descripción',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Describe el destino y las actividades previstas',
                    'rows' => 3,
                    'class' => 'form-control'
                ]
            ])
            ->add('fecha_llegada', DateType::class, [
                'label' => 'Fecha de llegada',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
                'attr' => ['class' => 'form-control']
            ])
            ->add('fecha_salida', DateType::class, [
                'label' => 'Fecha de salida',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
                'attr' => ['class' => 'form-control']
            ])
            ->add('orden', IntegerType::class, [
                'label' => 'Orden en el itinerario',
                'required' => false,
                'attr' => [
                    'min' => 1,
                    'class' => 'form-control'
                ],
                'help' => 'Número que define la secuencia del destino en el viaje'
            ])
            ->add('guardar', SubmitType::class, [
                'label' => 'Guardar destino',
                'attr' => ['class' => 'btn btn-primary']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Destino::class,
        ]);
    }
}