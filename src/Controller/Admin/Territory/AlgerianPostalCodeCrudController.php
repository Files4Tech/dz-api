<?php

namespace App\Controller\Admin\Territory;

use App\Entity\Territory\AlgerianPostalCode;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The postal codes come from the import command: the back office corrects them.
 *
 * @extends AbstractCrudController<AlgerianPostalCode>
 */
final class AlgerianPostalCodeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AlgerianPostalCode::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.postal_code.singular')
            ->setEntityLabelInPlural('admin.postal_code.plural')
            ->setSearchFields(['code', 'places', 'communes.nameFr', 'communes.nameAr'])
            ->setDefaultSort(['code' => 'ASC'])
            ->setPaginatorPageSize(50);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('communes');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code', 'admin.postal_code.code');
        yield AssociationField::new('communes', 'admin.postal_code.communes')
            ->autocomplete()
            ->setFormTypeOption('by_reference', false)
            ->setHelp('admin.postal_code.communes_help');
        yield ArrayField::new('places', 'admin.postal_code.places');
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }
}
