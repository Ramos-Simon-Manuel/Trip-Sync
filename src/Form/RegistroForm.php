<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Validator\Constraints\IsTrue;

class RegistroForm extends AbstractType {
	public function buildForm(FormBuilderInterface $builder, array $options) {
		// Definición del formulario de login/registro
		$builder
			->add('nombre', TextType::class, [
				'label' => 'Nombre de usuario',
				'attr' => ['placeholder' => 'Introduce tu nombre'],
				'constraints' => [new NotBlank()],
			])
			->add('correo',  EmailType::class, [
				'label' => 'Correo electrónico',
				'attr' => ['placeholder' => 'Introduce tu correo electrónico'],
				'constraints' => [new NotBlank(), new Email()],
			])
			->add('username', TextType::class, [
				'label' => 'Username',
				'attr' => ['placeholder' => 'Introduce tu username'],
				'constraints' => [new NotBlank()],
			])
			->add('password', PasswordType::class, [
				'label' => 'Contraseña',
				'attr' => ['placeholder' => 'Introduce tu contraseña'],
				'mapped' => false,
				'constraints' => [new NotBlank()],
			])
			->add('confirm_password', PasswordType::class, [
				'label' => 'Confirmar contraseña',
				'attr' => ['placeholder' => 'Confirma tu contraseña'],
				'mapped' => false,
				'constraints' => [new NotBlank()],
			])
			->add('accepted_terms', CheckboxType::class, [
				'label' => 'He leído y acepto los <a href="#" class="js-open-doc" data-doc="terminos-condiciones-trip_sync">Términos y Condiciones</a> y la <a href="#" class="js-open-doc" data-doc="politica-privacidad-trip_sync">Política de Privacidad</a>',
				'label_html' => true,
				'mapped' => false,
				'constraints' => [new IsTrue(['message' => 'Debes aceptar los términos y condiciones.'])],
			]);

	}

}
