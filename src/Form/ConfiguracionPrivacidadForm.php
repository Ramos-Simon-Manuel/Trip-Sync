<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ConfiguracionPrivacidadForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $opciones = [
            'Pública' => 'publica',
            'Privada' => 'privada'
        ];

        $builder
            ->add('perfil', ChoiceType::class, [
                'label' => 'Perfil (nombre, avatar, biografía)',
                'choices' => $opciones,
                'attr' => ['class' => 'form-select'],
                'help' => 'Controla si tu información personal se muestra en viajes públicos'
            ])
            //Campos deshabilitados temporalmente falta implementar la funcionalidades
            // ->add('imagenes', ChoiceType::class, [
            //     'label' => 'Imágenes (fotos del álbum)',
            //     'choices' => $opciones,
            //     'attr' => ['class' => 'form-select'],
            //     'help' => 'Controla si las fotos que subas aparecen en viajes públicos'
            // ])
            // ->add('comentarios', ChoiceType::class, [
            //     'label' => 'Comentarios',
            //     'choices' => $opciones,
            //     'attr' => ['class' => 'form-select'],
            //     'help' => 'Controla si tus comentarios se muestran en viajes públicos'
            // ])
            // ->add('gastos', ChoiceType::class, [
            //     'label' => 'Gastos',
            //     'choices' => $opciones,
            //     'attr' => ['class' => 'form-select'],
            //     'help' => 'Controla si los gastos que pagues aparecen con tu nombre en viajes públicos'
            // ])
            ->add('guardar', SubmitType::class, [
                'label' => 'Guardar configuración',
                'attr' => ['class' => 'btn btn-primary']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}