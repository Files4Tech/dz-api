<?php

namespace App\Form\Account;

use App\Entity\Account\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotCompromisedPassword;
use Symfony\Component\Validator\Constraints\PasswordStrength;

/**
 * @extends AbstractType<User>
 */
class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'registration.form.first_name',
                'attr' => ['autocomplete' => 'given-name', 'maxlength' => 100],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'registration.form.last_name',
                'attr' => ['autocomplete' => 'family-name', 'maxlength' => 100],
            ])
            ->add('email', EmailType::class, [
                'label' => 'registration.form.email',
                'attr' => ['autocomplete' => 'email', 'maxlength' => 180],
            ])
            // The same rules as App\Form\Account\ChangePasswordFormType.
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'options' => ['attr' => ['autocomplete' => 'new-password']],
                'first_options' => [
                    'label' => 'registration.form.password',
                    'help' => 'reset_password.reset.help',
                    'constraints' => [
                        new NotBlank(message: 'reset_password.password.not_blank'),
                        new Length(min: 12, max: 4096, minMessage: 'reset_password.password.too_short'),
                        new PasswordStrength(),
                        new NotCompromisedPassword(),
                    ],
                ],
                'second_options' => ['label' => 'registration.form.password_repeat'],
                'invalid_message' => 'reset_password.password.mismatch',
            ])
            ->add('agreePrivacy', CheckboxType::class, [
                'mapped' => false,
                'label' => 'registration.form.agree_privacy',
                'constraints' => [new IsTrue(message: 'registration.form.agree_privacy_required')],
            ])
            // Hidden from the visitors by CSS: only a bot fills it.
            ->add('website', TextType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'contact.form.website',
                'attr' => ['autocomplete' => 'off', 'tabindex' => '-1'],
                'row_attr' => ['class' => 'field-trap', 'aria-hidden' => 'true'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
