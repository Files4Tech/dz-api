<?php

namespace App\Controller\Admin\Contact;

use App\Entity\Contact\ContactMessage;
use App\Enum\Contact\ContactSubject;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The messages of the contact form. They are read-only: the team answers by email.
 *
 * @extends AbstractCrudController<ContactMessage>
 */
final class ContactMessageCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return ContactMessage::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.contact.singular')
            ->setEntityLabelInPlural('admin.contact.plural')
            ->setSearchFields(['name', 'email', 'message'])
            ->setDefaultSort(['isRead' => 'ASC', 'createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $markAsRead = Action::new('markAsRead', 'admin.contact.mark_as_read', 'fa fa-envelope-open')
            ->linkToCrudAction('markAsRead')
            ->renderAsForm()
            ->displayIf(static fn (ContactMessage $message): bool => !$message->isRead());
        $markAsUnread = Action::new('markAsUnread', 'admin.contact.mark_as_unread', 'fa fa-envelope')
            ->linkToCrudAction('markAsUnread')
            ->renderAsForm()
            ->displayIf(static fn (ContactMessage $message): bool => $message->isRead());
        $reply = Action::new('reply', 'admin.contact.reply', 'fa fa-reply')
            ->linkToUrl(static fn (ContactMessage $message): string => 'mailto:'.$message->getEmail())
            ->addCssClass('btn btn-primary');

        return $actions
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $markAsRead)
            ->add(Crud::PAGE_INDEX, $markAsUnread)
            ->add(Crud::PAGE_DETAIL, $reply)
            ->add(Crud::PAGE_DETAIL, $markAsUnread);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('isRead')->add('subject')->add('createdAt');
    }

    public function configureFields(string $pageName): iterable
    {
        yield BooleanField::new('isRead', 'admin.contact.is_read')->renderAsSwitch(false);
        yield DateTimeField::new('createdAt', 'admin.contact.created_at')->setFormat('short', 'short');
        yield TextField::new('name', 'admin.contact.name');
        yield EmailField::new('email', 'admin.contact.email');
        yield ChoiceField::new('subject', 'admin.contact.subject')
            ->setChoices(array_combine(
                array_map(static fn (ContactSubject $subject): string => 'contact.subjects.'.$subject->value, ContactSubject::cases()),
                ContactSubject::cases(),
            ));
        yield TextareaField::new('message', 'admin.contact.message')->onlyOnDetail();
        yield TextField::new('locale', 'admin.contact.locale')->onlyOnDetail();
        yield AssociationField::new('member', 'admin.contact.member')->onlyOnDetail();
        yield DateTimeField::new('readAt', 'admin.contact.read_at')->setFormat('short', 'short');
        yield DateTimeField::new('updatedAt', 'admin.common.updated_at')->setFormat('short', 'short')->onlyOnDetail();
    }

    /**
     * Opening a message marks it as read.
     */
    public function detail(AdminContext $context): KeyValueStore|Response
    {
        $message = $context->getEntity()->getInstance();
        if ($message instanceof ContactMessage && !$message->isRead()) {
            $message->markAsRead($this->clock->now());
            $this->entityManager->flush();
        }

        return parent::detail($context);
    }

    #[AdminRoute('/{id}/mark-as-read', name: 'mark_as_read', options: ['methods' => ['POST']])]
    public function markAsRead(#[MapEntity] ContactMessage $message): RedirectResponse
    {
        $message->markAsRead($this->clock->now());
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_contact_message_index');
    }

    #[AdminRoute('/{id}/mark-as-unread', name: 'mark_as_unread', options: ['methods' => ['POST']])]
    public function markAsUnread(#[MapEntity] ContactMessage $message): RedirectResponse
    {
        $message->markAsUnread();
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_contact_message_index');
    }
}
