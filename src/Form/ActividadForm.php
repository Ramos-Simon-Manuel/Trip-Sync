<?php

namespace App\Form;

use App\Entity\Actividad;
use App\Entity\Destino;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ActividadForm extends AbstractType {
    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $viaje = $options['viaje'] ?? null;

        $builder
            ->add('titulo', TextType::class, [
                'label' => 'Título de la actividad',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Ej: Visita al Museo del Prado, Cena en restaurante...'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'El título es obligatorio']),
                    new Assert\Length([
                        'max' => 250,
                        'maxMessage' => 'El título no puede tener más de {{ limit }} caracteres'
                    ])
                ]
            ])
            ->add('descripcion', TextareaType::class, [
                'label' => 'Descripción',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 4,
                    'placeholder' => 'Detalles de la actividad, horarios, requisitos...'
                ],
                'help' => 'Información adicional sobre la actividad'
            ])
            ->add('tipo', ChoiceType::class, [
                'label' => 'Tipo de actividad',
                'required' => false,
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Selecciona un tipo',
                'choices' => [
                    // Actividades culturales y educativas
                    'Historia'        => 'historia',
                    'Arte'            => 'arte',
                    'Museos'          => 'museos',
                    'Arquitectura'    => 'arquitectura',
                    
                    // Actividades de naturaleza y aventura
                    'Naturaleza'      => 'naturaleza',
                    'Ecoturismo'      => 'ecoturismo',
                    'Senderismo'      => 'senderismo',
                    'Deportes'        => 'deportes',
                    'Aventura'        => 'aventura',
                    
                    // Actividades de relax y bienestar
                    'Relax'           => 'relax',
                    'Bienestar'       => 'bienestar',
                    'Spa'             => 'spa',
                    'Yoga'            => 'yoga',
                    
                    // Actividades sociales y entretenimiento
                    'Vida nocturna'   => 'vida_nocturna',
                    'Eventos'         => 'eventos',
                    'Conciertos'      => 'conciertos',
                    'Festivales'      => 'festivales',
                    
                    // Actividades prácticas
                    'Compras'         => 'compras',
                    'Gastronomía'     => 'gastronomia',
                    'Fotografía'      => 'fotografia',
                    'Tecnología'      => 'tecnologia',
                    
                    // Actividades familiares
                    'Familia'         => 'familia',
                    'Niños'           => 'ninos',
                    
                    // Otros
                    'Transporte'      => 'transporte',
                    'Visitas guiadas' => 'visitas_guiadas',
                    'Talleres'        => 'talleres',
                    'Otros'           => 'otros'
                ]
            ])
            ->add('inicio_en', DateTimeType::class, [
                'label' => 'Fecha y hora de inicio',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
                'help' => 'Cuándo comienza la actividad'
            ])
            ->add('fin_en', DateTimeType::class, [
                'label' => 'Fecha y hora de fin',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
                'help' => 'Cuándo termina la actividad'
            ])
            ->add('precio_estimado', MoneyType::class, [
                'label' => 'Precio estimado por persona',
                'required' => false,
                'currency' => 'EUR',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => '0.00'
                ],
                'help' => 'Coste aproximado por participante'
            ])
            ->add('coste_real', MoneyType::class, [
                'label' => 'Coste real por persona',
                'required' => false,
                'currency' => 'EUR',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => '0.00'
                ],
                'help' => 'Coste real final por participante (una vez realizada)'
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
                'help' => 'Valoración de la actividad'
            ])
            ->add('estado', ChoiceType::class, [
                'label' => 'Estado',
                'attr' => ['class' => 'form-select'],
                'choices' => [
                    'Pendiente' => 'pendiente',
                    'Ejecución' => 'ejecucion',
                    'Cancelado' => 'cancelado',
                    'Completado' => 'completado'
                ]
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
                'help' => 'Asocia la actividad a un destino del viaje'
            ]);
        }

        $builder->add('guardar', SubmitType::class, [
            'label' => 'Guardar actividad',
            'attr' => ['class' => 'btn btn-primary']
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults([
            'data_class' => Actividad::class,
            'viaje' => null,
        ]);
    }
}
