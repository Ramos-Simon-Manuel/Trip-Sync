<?php

namespace App\Form;

use App\Entity\Invitacion;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class InvitacionForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('emailInvitado', EmailType::class, [
                'label' => 'Email del invitado',
                'attr' => [
                    'placeholder' => 'correo@ejemplo.com',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Por favor ingresa un email'
                    ]),
                    new Assert\Email([
                        'message' => 'Por favor ingresa un email válido'
                    ])
                ]
            ])
            ->add('mensaje', TextareaType::class, [
                'label' => 'Mensaje personal (opcional)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Escribe un mensaje personal para acompañar la invitación...',
                    'class' => 'form-control',
                    'rows' => 3
                ]
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Enviar Invitación',
                'attr' => ['class' => 'btn btn-primary']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Invitacion::class,
        ]);
    }
}