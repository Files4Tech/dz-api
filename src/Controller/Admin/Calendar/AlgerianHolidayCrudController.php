<?php

namespace App\Controller\Admin\Calendar;

use App\Entity\Calendar\AlgerianHoliday;
use App\Enum\Calendar\HolidayType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * @extends AbstractCrudController<AlgerianHoliday>
 */
final class AlgerianHolidayCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AlgerianHoliday::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.holiday.singular')
            ->setEntityLabelInPlural('admin.holiday.plural')
            ->setHelp(Crud::PAGE_INDEX, 'admin.holiday.index_help')
            ->setHelp(Crud::PAGE_NEW, 'admin.holiday.new_help')
            ->setSearchFields(['code', 'nameFr', 'nameEn', 'nameAr'])
            ->setDefaultSort(['date' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('year')->add('type');
    }

    public function configureFields(string $pageName): iterable
    {
        // The ICU pattern gives the names of the days and months in the locale of the back office.
        yield DateField::new('date', 'admin.holiday.date')->setFormat('EEEE d MMMM yyyy');
        yield TextField::new('nameFr', 'admin.holiday.name_fr');
        yield TextField::new('nameEn', 'admin.holiday.name_en')->hideOnIndex();
        yield TextField::new('nameAr', 'admin.holiday.name_ar');
        yield ChoiceField::new('type', 'admin.holiday.type')
            ->setChoices([
                'admin.holiday.national' => HolidayType::National,
                'admin.holiday.religious' => HolidayType::Religious,
                'admin.holiday.exceptional' => HolidayType::Exceptional,
            ])
            ->renderAsBadges([HolidayType::National->value => 'success', HolidayType::Religious->value => 'info', HolidayType::Exceptional->value => 'warning']);
        yield IntegerField::new('dayNumber', 'admin.holiday.day_number')->setHelp('admin.holiday.day_number_help');
        yield FormField::addFieldset('admin.holiday.api_fieldset');
        yield TextField::new('code', 'admin.holiday.code')->setHelp('admin.holiday.code_help')->hideOnIndex();
        yield IntegerField::new('year', 'admin.holiday.year')->onlyOnDetail();
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }
}
