<?php

namespace App\Controller\Admin\Territory;

use App\Entity\Territory\AlgerianDaira;
use App\Service\Territory\TerritoryIdentifiers;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The daïras come from the import command: the back office corrects them.
 *
 * @extends AbstractCrudController<AlgerianDaira>
 */
final class AlgerianDairaCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly TerritoryIdentifiers $identifiers,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return AlgerianDaira::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.daira.singular')
            ->setEntityLabelInPlural('admin.daira.plural')
            ->setSearchFields(['code', 'slug', 'nameFr', 'nameEn', 'nameAr'])
            ->setDefaultSort(['code' => 'ASC'])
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

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof AlgerianDaira) {
            $this->identifiers->complete([$entityInstance]);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function configureFields(string $pageName): iterable
    {
        // The code is given when the daïra is created, and never changes: the API users keep it.
        yield TextField::new('code', 'admin.daira.code')->hideWhenCreating()->setFormTypeOption('disabled', true);
        // The code starts with the code of the wilaya: the wilaya cannot change after the creation.
        yield AssociationField::new('wilaya', 'admin.daira.wilaya')->setSortProperty('code')
            ->setFormTypeOption('disabled', Crud::PAGE_EDIT === $pageName);
        yield TextField::new('nameFr', 'admin.daira.name_fr');
        yield TextField::new('nameEn', 'admin.daira.name_en')->hideOnIndex();
        yield TextField::new('nameAr', 'admin.daira.name_ar');
        yield TextField::new('slug', 'admin.daira.slug')->hideWhenCreating()->hideOnIndex()->setHelp('admin.daira.slug_help');
        yield IntegerField::new('communeCount', 'admin.daira.commune_count')->hideOnForm();
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }
}
