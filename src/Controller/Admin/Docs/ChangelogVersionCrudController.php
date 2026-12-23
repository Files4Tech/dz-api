<?php

namespace App\Controller\Admin\Docs;

use App\Entity\Docs\ChangelogVersion;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The versions of the changelog page (/docs/changelog).
 *
 * @extends AbstractCrudController<ChangelogVersion>
 */
final class ChangelogVersionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ChangelogVersion::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.changelog.singular')
            ->setEntityLabelInPlural('admin.changelog.plural')
            ->setHelp(Crud::PAGE_INDEX, 'admin.changelog.index_help')
            ->setHelp(Crud::PAGE_NEW, 'admin.changelog.new_help')
            ->setSearchFields(['version', 'changesFr', 'changesEn', 'changesAr'])
            // The page of the site sorts by version number: see ChangelogVersionRepository::findNewestFirst().
            ->setDefaultSort(['releasedAt' => 'DESC', 'id' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, Action::new('view_page', 'admin.changelog.view_page', 'fa fa-eye')
                ->linkToRoute('app_docs_changelog')
                ->createAsGlobalAction());
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('version', 'admin.changelog.version')->setHelp('admin.changelog.version_help');
        yield DateField::new('releasedAt', 'admin.changelog.released_at')->setFormat('d MMMM yyyy');
        yield TextareaField::new('changesFr', 'admin.changelog.changes_fr')
            ->setHelp('admin.changelog.changes_help')
            ->setNumOfRows(6)
            ->setMaxLength(120);
        yield TextareaField::new('changesEn', 'admin.changelog.changes_en')->setRequired(false)->setNumOfRows(6)->hideOnIndex();
        yield TextareaField::new('changesAr', 'admin.changelog.changes_ar')
            ->setRequired(false)
            ->setNumOfRows(6)
            ->setHtmlAttribute('dir', 'rtl')
            ->hideOnIndex();
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }
}
