<?php

namespace App\Controller\Admin\Territory;

use App\Entity\Territory\AlgerianCommune;
use App\Service\Territory\TerritoryIdentifiers;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use SortDirection;

/**
 * @extends AbstractCrudController<AlgerianCommune>
 */
final class AlgerianCommuneCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly TerritoryIdentifiers $identifiers,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return AlgerianCommune::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.commune.singular')
            ->setEntityLabelInPlural('admin.commune.plural')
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
        return $filters->add('wilaya')->add('daira');
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof AlgerianCommune) {
            $this->identifiers->complete([$entityInstance]);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function configureFields(string $pageName): iterable
    {
        $commune = $this->getContext()?->getEntity()->getInstance();
        // The code starts with the code of the wilaya: an existing commune can only move to
        // another daïra of its wilaya.
        $wilaya = Crud::PAGE_EDIT === $pageName && $commune instanceof AlgerianCommune ? $commune->getWilaya() : null;

        // The code is given when the commune is created, and never changes: the API users keep it.
        yield TextField::new('code', 'admin.commune.code')->hideWhenCreating()->setFormTypeOption('disabled', true);
        // The wilaya of a commune is the wilaya of its daïra: the form changes the daïra only.
        yield AssociationField::new('wilaya', 'admin.commune.wilaya')->setSortProperty('code')->hideOnForm();
        yield AssociationField::new('daira', 'admin.commune.daira')
            ->setSortProperty('nameFr')
            ->setQueryBuilder(static function (QueryBuilder $queryBuilder) use ($wilaya): QueryBuilder {
                $alias = $queryBuilder->getRootAliases()[0];
                $queryBuilder
                    ->join(\sprintf('%s.wilaya', $alias), 'w')
                    ->addSelect('w')
                    ->orderBy('w.code', SortDirection::Ascending)
                    ->addOrderBy(\sprintf('%s.nameFr', $alias), SortDirection::Ascending);
                if (null !== $wilaya) {
                    $queryBuilder->andWhere('w = :wilaya')->setParameter('wilaya', $wilaya->getId());
                }

                return $queryBuilder;
            });
        yield TextField::new('nameFr', 'admin.commune.name_fr');
        yield TextField::new('nameEn', 'admin.commune.name_en')->hideOnIndex();
        yield TextField::new('nameAr', 'admin.commune.name_ar');
        yield TextField::new('slug', 'admin.commune.slug')->hideWhenCreating()->hideOnIndex()->setHelp('admin.commune.slug_help');
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }
}
