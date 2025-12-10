<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;

class LoginForm extends AbstractType {
	public function buildForm(FormBuilderInterface $builder, array $options) {
		// Definición del formulario de login/registro
		$builder
			->add('username_correo', TextType::class, [
				'label' => 'Username / Correo electrónico',
				'attr' => ['placeholder' => 'Introduce tu username o correo electrónico'],
			])
			->add('password', PasswordType::class, [
				'label' => 'Contraseña',
				'attr' => ['placeholder' => 'Introduce tu contraseña'],
			]);		
	}
}
