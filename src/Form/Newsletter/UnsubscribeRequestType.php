<?php

namespace App\Form\Newsletter;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Asks for the link to unsubscribe, for a person who has no email of the newsletter at hand.
 */
final class UnsubscribeRequestType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('email', EmailType::class, [
            'label' => 'newsletter.form.email',
            'attr' => ['autocomplete' => 'email'],
            'constraints' => [
                new Assert\NotBlank(message: 'newsletter.email.not_blank'),
                new Assert\Email(message: 'newsletter.email.invalid'),
            ],
        ]);
    }
}
