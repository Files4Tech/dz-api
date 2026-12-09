<?php

namespace App\Controller\Admin\Newsletter;

use App\Entity\Newsletter\NewsletterSubscriber;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The subscribers register with the form of the home page: the back office reads
 * and deletes them. A deleted address can subscribe again.
 *
 * @extends AbstractCrudController<NewsletterSubscriber>
 */
final class NewsletterSubscriberCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return NewsletterSubscriber::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.newsletter_subscriber.singular')
            ->setEntityLabelInPlural('admin.newsletter_subscriber.plural')
            ->setSearchFields(['email'])
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(50);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('locale')
            ->add('confirmedAt')
            ->add('unsubscribedAt')
            ->add('createdAt');
    }

    public function configureFields(string $pageName): iterable
    {
        yield EmailField::new('email', 'admin.newsletter_subscriber.email');
        yield TextField::new('locale', 'admin.newsletter_subscriber.locale');
        yield DateTimeField::new('createdAt', 'admin.newsletter_subscriber.subscribed_at')->setFormat('short', 'short');
        yield DateTimeField::new('confirmedAt', 'admin.newsletter_subscriber.confirmed_at')->setFormat('short', 'short');
        yield DateTimeField::new('unsubscribedAt', 'admin.newsletter_subscriber.unsubscribed_at')->setFormat('short', 'short');
        yield TextField::new('ipAddress', 'admin.newsletter_subscriber.ip_address')->onlyOnDetail();
    }
}
