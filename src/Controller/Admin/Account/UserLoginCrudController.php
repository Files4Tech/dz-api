<?php

namespace App\Controller\Admin\Account;

use App\Entity\Account\UserLogin;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CountryField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The logins are read-only: App\EventListener\LoginListener records them.
 *
 * @extends AbstractCrudController<UserLogin>
 */
final class UserLoginCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return UserLogin::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.user_login.singular')
            ->setEntityLabelInPlural('admin.user_login.plural')
            ->setSearchFields(['identifier', 'ipAddress', 'city', 'fai'])
            ->setDefaultSort(['loggedInAt' => 'DESC'])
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
            ->add('loggedInAt')
            ->add('successful')
            ->add('user')
            ->add('identifier')
            ->add('country')
            ->add('ipAddress');
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('loggedInAt', 'admin.user_login.logged_in_at')->setFormat('short', 'medium');
        yield BooleanField::new('successful', 'admin.user_login.successful')->renderAsSwitch(false);
        yield TextField::new('identifier', 'admin.user_login.identifier');
        yield AssociationField::new('user', 'admin.user_login.user');
        yield CountryField::new('country', 'admin.user_login.country');
        yield TextField::new('city', 'admin.user_login.city')->hideOnIndex();
        yield TextField::new('fai', 'admin.user_login.fai')->hideOnIndex();
        yield TextField::new('ipAddress', 'admin.user_login.ip_address');
        yield TextareaField::new('userAgent', 'admin.user_login.user_agent')->onlyOnDetail();
    }
}
