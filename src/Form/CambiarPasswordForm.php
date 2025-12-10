<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class CambiarPasswordForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Modo desarrollo: desactivar validaciones estrictas
        $isDev = $_ENV['APP_ENV'] === 'dev' && ($_ENV['DEV_VALIDACION_PASSWORD'] ?? false);
        
        $builder
            ->add('password_actual', PasswordType::class, [
                'label' => 'Contraseña actual',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => $isDev ? 'Cualquier contraseña (modo dev)' : 'Tu contraseña actual'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'La contraseña actual es obligatoria'])
                ]
            ])
            ->add('password_nueva', RepeatedType::class, [
                'type' => PasswordType::class,
                'first_options' => [
                    'label' => 'Nueva contraseña',
                    'attr' => [
                        'class' => 'form-control',
                        'placeholder' => $isDev ? 'Cualquier contraseña (modo dev)' : 'Mínimo 8 caracteres'
                    ]
                ],
                'second_options' => [
                    'label' => 'Confirmar nueva contraseña',
                    'attr' => [
                        'class' => 'form-control',
                        'placeholder' => $isDev ? 'Repite la contraseña (modo dev)' : 'Repite la nueva contraseña'
                    ]
                ],
                'invalid_message' => 'Las contraseñas deben coincidir',
                'constraints' => $isDev ? [
                    new Assert\NotBlank(['message' => 'La nueva contraseña es obligatoria'])
                ] : [
                    new Assert\NotBlank(['message' => 'La nueva contraseña es obligatoria']),
                    new Assert\Length([
                        'min' => 8,
                        'minMessage' => 'La contraseña debe tener al menos {{ limit }} caracteres',
                        'max' => 128,
                        'maxMessage' => 'La contraseña no puede tener más de {{ limit }} caracteres'
                    ]),
                    new Assert\Regex([
                        'pattern' => '/^(?=.*[A-Za-z])(?=.*\d).+$/',
                        'message' => 'La contraseña debe contener al menos una letra y un número'
                    ])
                ]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}