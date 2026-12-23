<?php

namespace App\Controller\Admin\Finance;

use App\Entity\Finance\AlgerianExchangeRate;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The official rates of the Bank of Algeria. app:finance:fetch-exchange-rates saves them: the
 * back office shows them, without changing them.
 *
 * @extends AbstractCrudController<AlgerianExchangeRate>
 */
final class AlgerianExchangeRateCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AlgerianExchangeRate::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.exchange_rate.singular')
            ->setEntityLabelInPlural('admin.exchange_rate.plural')
            ->setHelp(Crud::PAGE_INDEX, 'admin.exchange_rate.index_help')
            ->setSearchFields(['currency'])
            ->setDefaultSort(['date' => 'DESC', 'id' => 'ASC'])
            ->setPaginatorPageSize(50);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('date')->add('currency');
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateField::new('date', 'admin.exchange_rate.date');
        yield TextField::new('currency', 'admin.exchange_rate.currency');
        yield IntegerField::new('unit', 'admin.exchange_rate.unit');
        yield NumberField::new('rate', 'admin.exchange_rate.rate')->setNumDecimals(4);
    }
}
