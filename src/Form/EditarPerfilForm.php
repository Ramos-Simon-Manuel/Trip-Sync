<?php

namespace App\Form;

use App\Entity\Usuario;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class EditarPerfilForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Nombre completo',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Tu nombre completo'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'El nombre es obligatorio']),
                    new Assert\Length([
                        'max' => 200,
                        'maxMessage' => 'El nombre no puede tener más de {{ limit }} caracteres'
                    ])
                ]
            ])
            ->add('username', TextType::class, [
                'label' => 'Nombre de usuario',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Tu nombre de usuario'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'El nombre de usuario es obligatorio']),
                    new Assert\Length([
                        'max' => 150,
                        'maxMessage' => 'El nombre de usuario no puede tener más de {{ limit }} caracteres'
                    ]),
                    new Assert\Regex([
                        'pattern' => '/^[a-zA-Z0-9_.-]+$/',
                        'message' => 'Solo se permiten letras, números, puntos, guiones y guiones bajos'
                    ])
                ]
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'Biografía',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 4,
                    'placeholder' => 'Cuéntanos algo sobre ti...'
                ],
                'constraints' => [
                    new Assert\Length([
                        'max' => 500,
                        'maxMessage' => 'La biografía no puede tener más de {{ limit }} caracteres'
                    ])
                ]
            ])
            ->add('avatar_file', FileType::class, [
                'label' => 'Imagen de Avatar',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'accept' => 'image/*'
                ],
                'help' => 'Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 5MB',
                'constraints' => [
                    new Assert\Image([
                        'maxSize' => '5M',
                        'maxSizeMessage' => 'El archivo es demasiado grande ({{ size }} {{ suffix }}). El tamaño máximo permitido es {{ limit }} {{ suffix }}.',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png', 
                            'image/gif',
                            'image/webp'
                        ],
                        'mimeTypesMessage' => 'Por favor sube una imagen válida (JPG, PNG, GIF, WebP).'
                    ])
                ]
            ])
            ->add('guardar', SubmitType::class, [
                'label' => 'Guardar cambios',
                'attr' => ['class' => 'btn btn-primary']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Usuario::class,
        ]);
    }
}