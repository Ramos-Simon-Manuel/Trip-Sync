<?php

namespace App\Form;

use App\Entity\Alojamiento;
use App\Entity\Destino;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class AlojamientoForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $viaje = $options['viaje'] ?? null;
        
        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Nombre del alojamiento',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Ej: Hotel Barcelona Center, Apartamento Madrid...'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'El nombre es obligatorio']),
                    new Assert\Length([
                        'max' => 200,
                        'maxMessage' => 'El nombre no puede tener más de {{ limit }} caracteres'
                    ])
                ]
            ])
            ->add('tipo', ChoiceType::class, [
                'label' => 'Tipo de alojamiento',
                'required' => false,
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Selecciona un tipo',
                'choices' => [
                    'Hotel' => 'hotel',
                    'Hostal' => 'hostal',
                    'Apartamento' => 'apartamento',
                    'Casa Rural' => 'casa_rural',
                    'Camping' => 'camping',
                    'Airbnb' => 'airbnb',
                    'Pensión' => 'pension',
                    'Resort' => 'resort',
                    'Albergue' => 'albergue',
                    'Otros' => 'otros'
                ]
            ])
            ->add('direccion', TextareaType::class, [
                'label' => 'Dirección',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 3,
                    'placeholder' => 'Dirección completa del alojamiento...'
                ],
                'help' => 'Dirección completa del alojamiento'
            ])
            ->add('fecha_checkin', DateType::class, [
                'label' => 'Fecha de check-in',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
                'help' => 'Fecha de entrada al alojamiento'
            ])
            ->add('fecha_checkout', DateType::class, [
                'label' => 'Fecha de check-out',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
                'help' => 'Fecha de salida del alojamiento'
            ])
            ->add('precio_estimado', MoneyType::class, [
                'label' => 'Precio estimado por persona',
                'required' => false,
                'currency' => 'EUR',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => '0.00'
                ],
                'help' => 'Coste estimado por participante'
            ])
            ->add('coste_real', MoneyType::class, [
                'label' => 'Coste real por persona',
                'required' => false,
                'currency' => 'EUR',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => '0.00'
                ],
                'help' => 'Coste real final por participante'
            ])
            ->add('valoracion_promedio', ChoiceType::class, [
                'label' => 'Valoración',
                'required' => false,
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Sin valoración',
                'choices' => [
                    '★★★★★ Excelente (5)' => '5',
                    '★★★★☆ Muy bueno (4)' => '4',
                    '★★★☆☆ Bueno (3)' => '3',
                    '★★☆☆☆ Regular (2)' => '2',
                    '★☆☆☆☆ Malo (1)' => '1',
                    '☆☆☆☆☆ Sin valorar (0)' => '0'
                ],
                'help' => 'Valoración del alojamiento'
            ]);

        // Añadir campo de destino solo si hay destinos en el viaje
        if ($viaje && $viaje->getDestinos()->count() > 0) {
            $builder->add('destino', EntityType::class, [
                'label' => 'Destino asociado',
                'class' => Destino::class,
                'choice_label' => 'nombre',
                'required' => false,
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Sin destino específico',
                'choices' => $viaje->getDestinos(),
                'help' => 'Asocia el alojamiento a un destino del viaje'
            ]);
        }

        $builder->add('guardar', SubmitType::class, [
            'label' => 'Guardar alojamiento',
            'attr' => ['class' => 'btn btn-primary']
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Alojamiento::class,
            'viaje' => null,
        ]);
    }
}