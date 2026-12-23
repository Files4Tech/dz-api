<?php

namespace App\Controller\Admin\Calendar;

use App\Entity\Calendar\AlgerianSchoolHoliday;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * @extends AbstractCrudController<AlgerianSchoolHoliday>
 */
final class AlgerianSchoolHolidayCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AlgerianSchoolHoliday::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.school_holiday.singular')
            ->setEntityLabelInPlural('admin.school_holiday.plural')
            ->setHelp(Crud::PAGE_INDEX, 'admin.school_holiday.index_help')
            ->setSearchFields(['schoolYear'])
            ->setDefaultSort(['lastSchoolDay' => 'DESC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('schoolYear');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('schoolYear', 'admin.school_holiday.school_year')->setHelp('admin.school_holiday.school_year_help');
        yield ChoiceField::new('type', 'admin.school_holiday.type');
        yield DateField::new('lastSchoolDay', 'admin.school_holiday.last_school_day')->setFormat('EEEE d MMMM yyyy')->setHelp('admin.school_holiday.last_school_day_help');
        yield DateField::new('backToSchoolDay', 'admin.school_holiday.back_to_school_day')->setFormat('EEEE d MMMM yyyy')->setHelp('admin.school_holiday.back_to_school_day_help');
    }
}
