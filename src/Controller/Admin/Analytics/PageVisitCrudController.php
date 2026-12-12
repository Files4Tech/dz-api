<?php

namespace App\Controller\Admin\Analytics;

use App\Entity\Analytics\PageVisit;
use App\Enum\Analytics\DeviceType;
use App\Enum\Analytics\VisitorType;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CountryField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

/**
 * The visits are read-only: App\EventListener\PageVisitListener records them.
 * This list has the visits of the pages. DownloadCrudController lists the downloads of files.
 *
 * @extends AbstractCrudController<PageVisit>
 */
final class PageVisitCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PageVisit::class;
    }

    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);

        return $queryBuilder->andWhere($queryBuilder->getRootAliases()[0].'.download = false');
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.page_visit.singular')
            ->setEntityLabelInPlural('admin.page_visit.plural')
            ->setSearchFields(['page', 'globalPage', 'ipAddress', 'referrer', 'city', 'fai', 'member.email'])
            ->setDefaultSort(['visitedAt' => 'DESC'])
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
            ->add('visitedAt')
            ->add(ChoiceFilter::new('visitorType', 'admin.page_visit.visitor_type')->setChoices(VisitorType::cases()))
            ->add('botName')
            ->add(ChoiceFilter::new('device', 'admin.page_visit.device')->setChoices(DeviceType::cases()))
            ->add(TextFilter::new('globalPage', 'admin.page_visit.global_page'))
            ->add(TextFilter::new('page', 'admin.page_visit.page'))
            ->add('admin')
            ->add('member')
            ->add('locale')
            ->add('country')
            ->add('city')
            ->add('fai')
            ->add('browser')
            ->add('operatingSystem')
            ->add('referrer');
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('visitedAt', 'admin.page_visit.visited_at')->setFormat('short', 'medium');
        yield TextField::new('globalPage', 'admin.page_visit.global_page');
        yield TextField::new('page', 'admin.page_visit.page');
        yield BooleanField::new('admin', 'admin.page_visit.admin')->renderAsSwitch(false)->setHelp('admin.page_visit.admin_help')->hideOnIndex();
        yield ChoiceField::new('visitorType', 'admin.page_visit.visitor_type')
            ->renderAsBadges(['Human' => 'success', 'SearchEngine' => 'info', 'AiBot' => 'warning', 'Bot' => 'secondary'])
            ->setHelp('admin.page_visit.visitor_type_help');
        yield TextField::new('botName', 'admin.page_visit.bot_name');
        yield TextField::new('locale', 'admin.page_visit.locale');
        yield CountryField::new('country', 'admin.page_visit.country');
        yield TextField::new('city', 'admin.page_visit.city')->hideOnIndex();
        yield TextField::new('fai', 'admin.page_visit.fai')->hideOnIndex();
        yield ChoiceField::new('device', 'admin.page_visit.device');
        yield TextField::new('browser', 'admin.page_visit.browser');
        yield TextField::new('operatingSystem', 'admin.page_visit.operating_system');
        yield AssociationField::new('member', 'admin.page_visit.member');
        yield TextField::new('referrer', 'admin.page_visit.referrer')->hideOnIndex();
        yield TextField::new('ipAddress', 'admin.page_visit.ip_address')->onlyOnDetail();
        yield TextField::new('route', 'admin.page_visit.route')->onlyOnDetail();
        yield TextareaField::new('userAgent', 'admin.page_visit.user_agent')->onlyOnDetail();
    }
}
