<?php

namespace App\Controller\Admin\Territory;

use App\Entity\Territory\AlgerianWilaya;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use SortDirection;

/**
 * The wilayas come from the import command: the back office completes them.
 *
 * @extends AbstractCrudController<AlgerianWilaya>
 */
final class AlgerianWilayaCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AlgerianWilaya::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.wilaya.singular')
            ->setEntityLabelInPlural('admin.wilaya.plural')
            ->setHelp(Crud::PAGE_EDIT, 'admin.wilaya.edit_help')
            ->setSearchFields(['code', 'nameFr', 'nameEn', 'nameAr'])
            ->setDefaultSort(['code' => 'ASC'])
            ->setPaginatorPageSize(60);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        // The first fields are in a card too, as the fields after the next fieldset.
        yield FormField::addFieldset();
        yield TextField::new('code', 'admin.wilaya.code')->setFormTypeOption('disabled', true);
        yield TextField::new('nameFr', 'admin.wilaya.name_fr');
        yield TextField::new('nameEn', 'admin.wilaya.name_en')->hideOnIndex();
        yield TextField::new('nameAr', 'admin.wilaya.name_ar');
        $wilaya = $this->getContext()?->getEntity()->getInstance();
        yield AssociationField::new('chefLieu', 'admin.wilaya.chef_lieu')
            // Only the communes of the wilaya can be its chef-lieu.
            ->setQueryBuilder(static function (QueryBuilder $queryBuilder) use ($wilaya): QueryBuilder {
                $alias = $queryBuilder->getRootAliases()[0];

                return $queryBuilder
                    ->andWhere(\sprintf('%s.wilaya = :wilaya', $alias))
                    ->setParameter('wilaya', $wilaya instanceof AlgerianWilaya ? $wilaya->getId() : 0)
                    ->orderBy(\sprintf('%s.nameFr', $alias), SortDirection::Ascending);
            });
        yield IntegerField::new('dairaCount', 'admin.wilaya.daira_count')->hideOnForm();
        yield IntegerField::new('communeCount', 'admin.wilaya.commune_count')->hideOnForm();
        yield FormField::addFieldset('admin.wilaya.statistics');
        yield NumberField::new('area', 'admin.wilaya.area')->setNumDecimals(2)->setHelp('admin.wilaya.area_help');
        yield IntegerField::new('population', 'admin.wilaya.population');
        yield IntegerField::new('populationYear', 'admin.wilaya.population_year')->setHelp('admin.wilaya.population_year_help');
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }
}
