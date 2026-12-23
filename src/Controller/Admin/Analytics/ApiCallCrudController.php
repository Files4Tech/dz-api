<?php

namespace App\Controller\Admin\Analytics;

use App\Entity\Analytics\ApiCall;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CountryField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The API calls are read-only: App\EventListener\ApiCallListener records them.
 *
 * @extends AbstractCrudController<ApiCall>
 */
final class ApiCallCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ApiCall::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.api_call.singular')
            ->setEntityLabelInPlural('admin.api_call.plural')
            ->setSearchFields(['path', 'ipAddress', 'city', 'fai', 'member.email'])
            ->setDefaultSort(['calledAt' => 'DESC'])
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
            ->add('calledAt')
            ->add('service')
            ->add('statusCode')
            ->add('member')
            ->add('token')
            ->add('country')
            ->add('ipAddress');
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('calledAt', 'admin.api_call.called_at')->setFormat('short', 'medium');
        yield TextField::new('method', 'admin.api_call.method')->onlyOnDetail();
        yield TextField::new('path', 'admin.api_call.path');
        yield IntegerField::new('statusCode', 'admin.api_call.status_code');
        yield TextField::new('service', 'admin.api_call.service');
        yield AssociationField::new('member', 'admin.api_call.member');
        yield AssociationField::new('token', 'admin.api_call.token')->onlyOnDetail();
        yield IntegerField::new('duration', 'admin.api_call.duration');
        yield CountryField::new('country', 'admin.api_call.country');
        yield TextField::new('city', 'admin.api_call.city')->onlyOnDetail();
        yield TextField::new('fai', 'admin.api_call.fai')->onlyOnDetail();
        yield TextField::new('ipAddress', 'admin.api_call.ip_address')->onlyOnDetail();
        yield TextareaField::new('userAgent', 'admin.api_call.user_agent')->onlyOnDetail();
    }
}
