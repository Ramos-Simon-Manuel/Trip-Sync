<?php

namespace App\Form;

use App\Entity\Viaje;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class EditarViajeForm extends AbstractType {
    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $viaje = $options['viaje'];
        $puedePublicar = $options['puede_publicar'];
        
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
            ]);

        // Solo agregar el campo de visibilidad si el viaje puede ser publicado
        if ($puedePublicar) {
            $builder->add('visibilidad', ChoiceType::class, [
                'label' => 'Publicación del viaje',
                'choices' => [
                    'Mantener privado' => 'privado',
                    'Publicar viaje (visible para todos)' => 'publico',
                ],
                'expanded' => true,
                'multiple' => false,
                'data' => $viaje ? $viaje->getVisibilidad() : 'privado',
                'attr' => ['class' => 'form-check-input'],
                'help' => 'Solo puedes publicar viajes que ya han terminado'
            ]);
        }

        $builder->add('guardar', SubmitType::class, [
            'label' => 'Guardar cambios',
            'attr' => ['class' => 'btn btn-primary']
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void {
        $resolver->setDefaults([
            'data_class' => Viaje::class,
            'viaje' => null,
            'puede_publicar' => false,
        ]);

        $resolver->setAllowedTypes('viaje', ['null', Viaje::class]);
        $resolver->setAllowedTypes('puede_publicar', 'bool');
    }
}