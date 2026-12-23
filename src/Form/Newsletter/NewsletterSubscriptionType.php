<?php

namespace App\Form\Newsletter;

use App\Entity\Newsletter\NewsletterSubscriber;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class NewsletterSubscriptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'newsletter.form.email',
                'attr' => ['autocomplete' => 'email', 'placeholder' => 'newsletter.form.placeholder'],
            ])
            // Honeypot: the field is hidden with CSS. People leave it empty, spam bots fill it.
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
            'data_class' => NewsletterSubscriber::class,
        ]);
    }
}
