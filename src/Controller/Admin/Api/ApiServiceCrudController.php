<?php

namespace App\Controller\Admin\Api;

use App\Entity\Api\ApiService;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The services come from app:api:sync-services: a new service also needs code
 * (an API resource, a documentation page), so it cannot be created here.
 *
 * @extends AbstractCrudController<ApiService>
 */
final class ApiServiceCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ApiService::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.api_service.singular')
            ->setEntityLabelInPlural('admin.api_service.plural')
            ->setDefaultSort(['position' => 'ASC'])
            ->setHelp(Crud::PAGE_EDIT, 'admin.api_service.edit_help');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('slug', 'admin.api_service.slug')->setDisabled();
        yield TextField::new('icon', 'admin.api_service.icon');
        yield BooleanField::new('active', 'admin.api_service.active')->renderAsSwitch(false);
        yield IntegerField::new('position', 'admin.api_service.position');
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }
}
