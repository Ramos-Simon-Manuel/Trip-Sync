<?php

namespace App\Form;

use App\Entity\AportacionBote;
use App\Entity\Usuario;
use Symfony\Component\Form\AbstractType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AportacionesBote extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Campo de usuario: si se pasan participantes, usarlos como choices
        $usuarios = $options['usuarios_participantes'] ?? null;
        if ($usuarios && is_array($usuarios)) {
            $builder->add('usuario', EntityType::class, [
                'class' => Usuario::class,
                'choices' => $usuarios,
                'choice_label' => 'nombre',
                'placeholder' => 'Selecciona participante',
                'attr' => ['class' => 'form-select']
            ]);
        } else {
            // Fallback: mostrar campo usuario sin restricciones
            $builder->add('usuario', EntityType::class, [
                'class' => Usuario::class,
                'choice_label' => 'nombre',
                'attr' => ['class' => 'form-select']
            ]);
        }

        $builder
            ->add('importe', NumberType::class, [
                'scale' => 2,
                'html5' => true,
                'attr' => ['min' => '0.01', 'step' => '0.01', 'class' => 'form-control']
            ])
            ->add('descripcion', TextareaType::class, [
                'required' => false,
                'attr' => ['rows' => 3, 'class' => 'form-control']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AportacionBote::class,
            'usuarios_participantes' => null,
        ]);
    }
}
