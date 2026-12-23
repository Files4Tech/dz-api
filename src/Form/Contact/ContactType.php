<?php

namespace App\Form\Contact;

use App\Entity\Contact\ContactMessage;
use App\Enum\Contact\ContactSubject;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'contact.form.name',
                'attr' => ['autocomplete' => 'name'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'contact.form.email',
                'attr' => ['autocomplete' => 'email'],
            ])
            ->add('subject', EnumType::class, [
                'class' => ContactSubject::class,
                'label' => 'contact.form.subject',
                'placeholder' => 'contact.form.subject_placeholder',
                'choice_label' => static fn (ContactSubject $subject): string => 'contact.subjects.'.$subject->value,
            ])
            ->add('message', TextareaType::class, [
                'label' => 'contact.form.message',
                'attr' => ['rows' => 7],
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
            'data_class' => ContactMessage::class,
        ]);
    }
}
