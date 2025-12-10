<?php

namespace App\Form;

use App\Entity\Propuesta;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class PropuestaForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titulo', TextType::class, [
                'label' => 'Título de la propuesta',
                'property_path' => 'datos[titulo]',
                'attr' => [
                    'placeholder' => 'Ej: Cambiar fecha del viaje a Barcelona',
                    'class' => 'form-control'
                ]
            ])
            ->add('descripcion', TextareaType::class, [
                'label' => 'Descripción detallada',
                'property_path' => 'datos[descripcion]',
                'attr' => [
                    'placeholder' => 'Explica tu propuesta y las razones...',
                    'rows' => 5,
                    'class' => 'form-control'
                ]
            ])
            ->add('tipo', ChoiceType::class, [
                'label' => 'Tipo de propuesta',
                'choices' => [
                    'Modificar viaje (fechas, título, etc.)' => 'modificar_viaje',
                    'Añadir destino' => 'anadir_destino',
                    'Modificar destino' => 'modificar_destino',
                    'Eliminar destino' => 'eliminar_destino',
                    'Añadir actividad' => 'anadir_actividad',
                    'Modificar actividad' => 'modificar_actividad',
                    'Eliminar actividad' => 'eliminar_actividad',
                    'Añadir alojamiento' => 'anadir_alojamiento',
                    'Modificar alojamiento' => 'modificar_alojamiento',
                    'Eliminar alojamiento' => 'eliminar_alojamiento',
                    'Cambio de presupuesto' => 'cambio_presupuesto',
                    'Cambio de estado del viaje' => 'cambio_estado',
                    'Gestión de participantes' => 'gestion_participantes',
                    'Configuración del álbum' => 'config_album',
                    'Eliminar viaje' => 'eliminar_viaje',
                    'Otro' => 'otro'
                ],
                'attr' => ['class' => 'form-select']
            ])
            ->add('datos_json', TextareaType::class, [
                'label' => 'Datos específicos (JSON)',
                'required' => false,
                'mapped' => false,
                'attr' => [
                    'placeholder' => '{"campo": "valor", "nuevo_estado": "finalizado"}',
                    'rows' => 3,
                    'class' => 'form-control font-monospace'
                ],
                'help' => 'Datos técnicos de la propuesta en formato JSON (opcional)'
            ])
            ->add('permite_voto_acompanantes', CheckboxType::class, [
                'label' => 'Permitir que los acompañantes voten',
                'required' => false,
                'attr' => ['class' => 'form-check-input'],
                'help' => 'Si está marcado, los participantes no-admin (acompañantes) podrán emitir su voto en esta propuesta. El voto es consultivo y la decisión final es del administrador.'
            ])
            ->add('enviar', SubmitType::class, [
                'label' => 'Enviar propuesta',
                'attr' => ['class' => 'btn btn-primary']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Propuesta::class,
        ]);
    }
}