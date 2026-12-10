<?php

namespace App\Controller\Admin\Api;

use App\Entity\Api\ApiToken;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * The members create their tokens in their account. An administrator revokes a
 * token: the member can then neither replace nor delete it.
 *
 * @extends AbstractCrudController<ApiToken>
 */
final class ApiTokenCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return ApiToken::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.api_token.singular')
            ->setEntityLabelInPlural('admin.api_token.plural')
            ->setSearchFields(['hint', 'user.email'])
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $revoke = Action::new('revoke', 'admin.api_token.revoke', 'fa fa-ban')
            ->linkToCrudAction('revoke')
            ->renderAsForm()
            ->displayIf(static fn (ApiToken $token): bool => !$token->isRevoked());
        $restore = Action::new('restore', 'admin.api_token.restore', 'fa fa-rotate-left')
            ->linkToCrudAction('restore')
            ->renderAsForm()
            ->displayIf(static fn (ApiToken $token): bool => $token->isRevoked());

        return $actions
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $revoke)
            ->add(Crud::PAGE_INDEX, $restore)
            ->add(Crud::PAGE_DETAIL, $revoke)
            ->add(Crud::PAGE_DETAIL, $restore);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('user')->add('service')->add('revokedAt')->add('suspendedAt')->add('lastUsedAt');
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('user', 'admin.api_token.user');
        yield AssociationField::new('service', 'admin.api_token.service');
        yield TextField::new('hint', 'admin.api_token.hint');
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short');
        yield DateTimeField::new('lastUsedAt', 'admin.api_token.last_used_at')->setFormat('short', 'short');
        yield DateTimeField::new('revokedAt', 'admin.api_token.revoked_at')->setFormat('short', 'short');
        // Set by the member in the account page: the administrator does not change it.
        yield DateTimeField::new('suspendedAt', 'admin.api_token.suspended_at')->setFormat('short', 'short');
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }

    #[AdminRoute('/{id}/revoke', name: 'revoke', options: ['methods' => ['POST']])]
    public function revoke(#[MapEntity] ApiToken $token): RedirectResponse
    {
        $token->revoke($this->clock->now());
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_api_token_index');
    }

    #[AdminRoute('/{id}/restore', name: 'restore', options: ['methods' => ['POST']])]
    public function restore(#[MapEntity] ApiToken $token): RedirectResponse
    {
        $token->restore();
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_api_token_index');
    }
}
