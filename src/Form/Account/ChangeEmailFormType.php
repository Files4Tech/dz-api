<?php

namespace App\Form\Account;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class ChangeEmailFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('newEmail', EmailType::class, [
                'label' => 'account.email.new',
                'attr' => ['autocomplete' => 'email', 'maxlength' => 180],
                'constraints' => [new NotBlank(), new Email(), new Length(max: 180)],
            ])
            // Someone who uses a session left open cannot take the account.
            ->add('currentPassword', PasswordType::class, [
                'label' => 'account.email.password',
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [new UserPassword(message: 'account.email.wrong_password')],
            ])
        ;
    }
}
