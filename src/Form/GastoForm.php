<?php

namespace App\Form;

use App\Entity\Gasto;
use App\Entity\Usuario;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class GastoForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $viaje = $options['viaje'] ?? null;
        $esEdicion = $options['es_edicion'] ?? false;
        
        $builder
            ->add('descripcion', TextType::class, [
                'label' => 'Descripción',
                'required' => true,
                'constraints' => [
                    new \Symfony\Component\Validator\Constraints\NotBlank([
                        'message' => 'La descripción es obligatoria.'
                    ]),
                    new \Symfony\Component\Validator\Constraints\Length([
                        'min' => 3,
                        'minMessage' => 'La descripción debe tener al menos {{ limit }} caracteres.'
                    ])
                ],
                'attr' => [
                    'placeholder' => 'Ej: Cena en restaurante, Transporte en taxi, etc.',
                    'class' => 'form-control'
                ]
            ])
            ->add('importe', MoneyType::class, [
                'label' => 'Importe (€)',
                'required' => true,
                'currency' => 'EUR',
                'constraints' => [
                    new \Symfony\Component\Validator\Constraints\NotBlank([
                        'message' => 'El importe es obligatorio.'
                    ]),
                    new \Symfony\Component\Validator\Constraints\GreaterThan([
                        'value' => 0,
                        'message' => 'El importe debe ser mayor que 0.'
                    ])
                ],
                'attr' => [
                    'placeholder' => '0.00',
                    'class' => 'form-control'
                ]
            ])
            ->add('categoria', ChoiceType::class, [
                'label' => 'Categoría',
                'required' => true,
                'constraints' => [
                    new \Symfony\Component\Validator\Constraints\NotBlank([
                        'message' => 'Debes seleccionar una categoría.'
                    ])
                ],
                'choices' => [
                    'Transporte' => 'transporte',
                    'Alojamiento' => 'alojamiento',
                    'Alimentación' => 'alimentacion',
                    'Actividades' => 'actividades',
                    'Compras' => 'compras',
                    'Emergencias' => 'emergencias',
                    'Otros' => 'otros'
                ],
                'attr' => ['class' => 'form-select']
            ])
            ->add('fecha', DateType::class, [
                'label' => 'Fecha del gasto',
                'required' => true,
                'constraints' => [
                    new \Symfony\Component\Validator\Constraints\NotBlank([
                        'message' => 'La fecha es obligatoria.'
                    ])
                ],
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('tipo_pago', ChoiceType::class, [
                'label' => false, 
                'required' => true,
                'mapped' => false, 
                'expanded' => true, 
                'multiple' => false,
                'choices' => [
                    'Gasto Personal' => 'personal',
                    'Gasto Compartido' => 'compartido', 
                    'Pagado con Bote Común' => 'bote'
                ],
                'choice_attr' => function($choice, $key, $value) {
                    return [
                        'class' => 'form-check-input me-2'
                    ];
                },
                'label_attr' => [
                    'class' => 'form-check-label d-block p-3 border rounded mb-2'
                ],
                'attr' => [
                    'class' => 'tipo-pago-group'
                ],
                'constraints' => [
                    new \Symfony\Component\Validator\Constraints\NotBlank([
                        'message' => 'Debe seleccionar un tipo de pago.'
                    ])
                ]
            ])
            ->add('pagador', EntityType::class, [
                'label' => 'Pagado por',
                'class' => Usuario::class,
                'required' => false, // Hacer opcional, validaremos manualmente
                'choice_label' => function(Usuario $usuario) {
                    return $usuario->getNombre() . ' (@' . $usuario->getUsername() . ')';
                },
                'placeholder' => 'Selecciona quien pagó...',
                'attr' => ['class' => 'form-select'],
                'query_builder' => function($repository) use ($viaje) {
                    if (!$viaje) {
                        // Si no hay viaje, devolver consulta vacía
                        return $repository->createQueryBuilder('u')
                            ->where('1 = 0');
                    }
                    
                    // Consulta para obtener solo usuarios participantes del viaje
                    $qb = $repository->createQueryBuilder('u')
                        ->join('u.participaciones', 'p')
                        ->where('p.viaje = :viaje')
                        ->andWhere('p.estado_participacion = :estado')
                        ->setParameter('viaje', $viaje)
                        ->setParameter('estado', 'aceptado')
                        ->orderBy('u.nombre', 'ASC');
                    
                    return $qb;
                },
                'constraints' => [
                    new \Symfony\Component\Validator\Constraints\Callback([
                        'callback' => function($value, $context) {
                            $form = $context->getRoot();
                            $tipoPago = $form->get('tipo_pago')->getData();
                            
                            // Si es pago personal, debe haber pagador
                            if ($tipoPago === 'personal' && !$value) {
                                $context->buildViolation('Debe seleccionar quién pagó el gasto.')->addViolation();
                            }
                            
                            // Si no es pago personal, no debe haber pagador
                            if ($tipoPago !== 'personal' && $value) {
                                $context->buildViolation('No se puede seleccionar pagador para gastos compartidos o de bote común.')->addViolation();
                            }
                        }
                    ])
                ]
            ])
            ->add('notas', TextareaType::class, [
                'label' => 'Notas adicionales',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Cualquier información adicional sobre el gasto...',
                    'rows' => 2,
                    'class' => 'form-control'
                ]
            ]);

            // Relación opcional: seleccionar directamente actividad o alojamiento
            // Preselección: si la entidad ya tiene tipo_relacion + relacion_id, usamos "tipo::id".
            $initialRelacion = null;
            $entityForInitial = $builder->getData();
            if ($entityForInitial && method_exists($entityForInitial, 'getTipoRelacion') && method_exists($entityForInitial, 'getRelacionId')) {
                $tipoInit = $entityForInitial->getTipoRelacion();
                $idInit = $entityForInitial->getRelacionId();
                if ($tipoInit && $idInit) {
                    $initialRelacion = $tipoInit . '::' . $idInit;
                }
            }

            $builder->add('relacion_id', ChoiceType::class, [
                'label' => 'Seleccionar relación (alojamiento o actividad)',
                'required' => false,
                'choices' => (function() use ($viaje) {
                    $choices = [];
                    if (!$viaje) return $choices;

                    // Agrupar por destino: mostrar alojamientos y actividades por destino
                    $destinos = $viaje->getDestinos()->toArray();

                    foreach ($destinos as $destino) {
                        $group = [];

                        // ALOJAMIENTOS del destino
                        foreach ($destino->getAlojamientos() as $al) {
                            $label = '[Alojamiento] ' . $al->getNombre();
                            $group[$label] = 'alojamiento::' . $al->getId();
                        }

                        // ACTIVIDADES del destino
                        foreach ($destino->getActividades() as $act) {
                            $label = '[Actividad] ' . $act->getTitulo();
                            $group[$label] = 'actividad::' . $act->getId();
                        }

                        if (!empty($group)) {
                            $choices[$destino->getNombre()] = $group;
                        }
                    }

                    // Además, incluir alojamientos/actividades sin destino bajo 'Varios'
                    $misc = [];
                    foreach ($viaje->getAlojamientos() as $al) {
                        if (!$al->getDestino()) {
                            $misc['[Alojamiento] ' . $al->getNombre()] = 'alojamiento::' . $al->getId();
                        }
                    }
                    foreach ($viaje->getActividades() as $act) {
                        if (!$act->getDestino()) {
                            $misc['[Actividad] ' . $act->getTitulo()] = 'actividad::' . $act->getId();
                        }
                    }
                    if (!empty($misc)) $choices['Varios'] = $misc;

                    return $choices;
                })(),
                'data' => $initialRelacion,
                'placeholder' => 'Sin relación',
                'attr' => ['class' => 'form-select'],
                'constraints' => [
                    new \Symfony\Component\Validator\Constraints\Callback([
                        'callback' => function($value, $context) use ($viaje) {
                            if (!$value) return;
                            // value format: type::id
                            if (!str_contains($value, '::')) {
                                $context->buildViolation('Selección inválida.')->addViolation();
                                return;
                            }
                            [$type, $id] = explode('::', $value, 2);
                            $exists = false;
                            if ($type === 'actividad') {
                                foreach ($viaje->getActividades() as $a) {
                                    if ($a->getId() === $id) { $exists = true; break; }
                                }
                            } elseif ($type === 'alojamiento') {
                                foreach ($viaje->getAlojamientos() as $al) {
                                    if ($al->getId() === $id) { $exists = true; break; }
                                }
                            }
                            if (!$exists) {
                                $context->buildViolation('La relación seleccionada no es válida para este viaje.')->addViolation();
                            }
                        }
                    ])
                ]
            ])
            // Campo oculto para aceptar tipo_relacion derivado del selector
            ->add('tipo_relacion', HiddenType::class, [
                'required' => false,
            ])
            ->add('guardar', SubmitType::class, [
                'label' => $esEdicion ? 'Actualizar gasto' : 'Registrar gasto',
                'attr' => ['class' => 'btn btn-primary']
            ]);

        // Después de que el formulario sea validado y mapeado, normalizar la relación
        // Convertimos el valor seleccionado (p.e. "alojamiento::uuid") en los dos campos
        // de la entidad: tipo_relacion (string) y relacion_id (uuid). Hacemos esto en
        // SUBMIT para no interferir con la validación del ChoiceType.
        $builder->addEventListener(\Symfony\Component\Form\FormEvents::SUBMIT, function(\Symfony\Component\Form\FormEvent $event) {
            $gasto = $event->getData();
            $form = $event->getForm();

            if (!$gasto) return;

            try {
                $val = $form->get('relacion_id')->getData();
            } catch (\Exception $e) {
                $val = null;
            }

            if ($val && is_string($val) && str_contains($val, '::')) {
                [$type, $id] = explode('::', $val, 2);
                if ($type === 'actividad' || $type === 'alojamiento') {
                    $gasto->setTipoRelacion($type);
                    $gasto->setRelacionId($id);
                }
            }

            $event->setData($gasto);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Gasto::class,
            'viaje' => null,
            'es_edicion' => false,
        ]);
    }
}