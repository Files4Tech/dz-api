<?php

namespace App\Controller\Admin\Account;

use App\Entity\Account\User;
use App\Enum\Account\Gender;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * @extends AbstractCrudController<User>
 */
final class UserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.user.singular')
            ->setEntityLabelInPlural('admin.user.plural')
            ->setSearchFields(['email', 'firstName', 'lastName'])
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        // A new account needs a hashed password: this form does not handle it yet.
        return $actions
            ->disable(Action::NEW)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('firstName', 'admin.user.first_name');
        yield TextField::new('lastName', 'admin.user.last_name');
        yield EmailField::new('email', 'admin.user.email');
        // The member changes the address from the account page, with a confirmation link.
        yield EmailField::new('pendingEmail', 'admin.user.pending_email')->onlyOnDetail();
        yield ChoiceField::new('roles', 'admin.user.roles')
            ->setChoices(['admin.user.role_user' => 'ROLE_USER', 'admin.user.role_admin' => 'ROLE_ADMIN'])
            ->allowMultipleChoices()
            ->renderAsBadges(['ROLE_ADMIN' => 'success', 'ROLE_USER' => 'secondary']);
        yield ChoiceField::new('gender', 'admin.user.gender')
            ->setChoices(['admin.user.male' => Gender::Male, 'admin.user.female' => Gender::Female])
            ->hideOnIndex();
        yield DateTimeField::new('createdAt', 'admin.user.created_at')
            ->setFormat('short', 'short')
            ->hideOnForm();
        // Empty while the member has not clicked the link of the confirmation email.
        yield DateTimeField::new('verifiedAt', 'admin.user.verified_at')
            ->setFormat('short', 'short')
            ->hideOnForm();
        // Read-only: the member turns it on in the account page. To turn it off for a member
        // who lost the phone: bin/console app:account:disable-two-factor <email>.
        yield BooleanField::new('totpAuthenticationEnabled', 'admin.user.two_factor')
            ->renderAsSwitch(false)
            ->hideOnForm();
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }
}
