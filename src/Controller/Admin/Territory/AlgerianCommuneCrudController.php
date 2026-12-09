<?php

namespace App\Controller\Admin\Territory;

use App\Entity\Territory\AlgerianCommune;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * @extends AbstractCrudController<AlgerianCommune>
 */
final class AlgerianCommuneCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AlgerianCommune::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.commune.singular')
            ->setEntityLabelInPlural('admin.commune.plural')
            ->setSearchFields(['nameFr', 'nameEn', 'nameAr'])
            ->setDefaultSort(['nameFr' => 'ASC'])
            ->setPaginatorPageSize(50);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('wilaya');
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('wilaya', 'admin.commune.wilaya')->setSortProperty('code');
        yield TextField::new('nameFr', 'admin.commune.name_fr');
        yield TextField::new('nameEn', 'admin.commune.name_en')->hideOnIndex();
        yield TextField::new('nameAr', 'admin.commune.name_ar');
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }
}
