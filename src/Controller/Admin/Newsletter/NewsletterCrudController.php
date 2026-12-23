<?php

namespace App\Controller\Admin\Newsletter;

use App\Entity\Account\User;
use App\Entity\Newsletter\Newsletter;
use App\Service\Newsletter\NewsletterMailer;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * An administrator writes a newsletter, sends a test to the own address, then sends
 * it to the subscribers. A sent newsletter cannot be changed, deleted or sent again.
 *
 * @extends AbstractCrudController<Newsletter>
 */
final class NewsletterCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly NewsletterMailer $newsletterMailer,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Newsletter::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.newsletter.singular')
            ->setEntityLabelInPlural('admin.newsletter.plural')
            ->setSearchFields(['subject', 'content'])
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $notSent = static fn (Newsletter $newsletter): bool => !$newsletter->isSent();
        $sendTest = Action::new('sendTest', 'admin.newsletter.send_test', 'fa fa-flask')
            ->linkToCrudAction('sendTest')
            ->renderAsForm()
            ->displayIf($notSent);
        $send = Action::new('send', 'admin.newsletter.send', 'fa fa-paper-plane')
            ->linkToCrudAction('send')
            ->renderAsForm()
            ->askConfirmation(new TranslatableMessage('admin.newsletter.send_confirmation'))
            ->displayIf($notSent);

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $sendTest)
            ->add(Crud::PAGE_DETAIL, $send)
            ->update(Crud::PAGE_INDEX, Action::EDIT, static fn (Action $action): Action => $action->displayIf($notSent))
            ->update(Crud::PAGE_INDEX, Action::DELETE, static fn (Action $action): Action => $action->displayIf($notSent))
            ->update(Crud::PAGE_DETAIL, Action::EDIT, static fn (Action $action): Action => $action->displayIf($notSent))
            ->update(Crud::PAGE_DETAIL, Action::DELETE, static fn (Action $action): Action => $action->displayIf($notSent));
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('subject', 'admin.newsletter.subject');
        yield ChoiceField::new('locale', 'admin.newsletter.locale')
            ->setChoices(['Français' => 'fr', 'English' => 'en', 'العربية' => 'ar'])
            // Empty: the newsletter goes to the subscribers of all the languages.
            ->setRequired(false)
            ->setFormTypeOption('placeholder', 'admin.newsletter.all_locales')
            ->setHelp('admin.newsletter.locale_help');
        yield TextareaField::new('content', 'admin.newsletter.content')
            ->setNumOfRows(16)
            ->setHelp('admin.newsletter.content_help')
            ->hideOnIndex();
        yield DateTimeField::new('createdAt', 'admin.common.created_at')->setFormat('short', 'short')->hideOnForm();
        yield DateTimeField::new('sentAt', 'admin.newsletter.sent_at')->setFormat('short', 'short')->hideOnForm();
        yield IntegerField::new('recipientCount', 'admin.newsletter.recipient_count')->hideOnForm();
    }

    #[AdminRoute('/{id}/send-test', name: 'send_test', options: ['methods' => ['POST']])]
    public function sendTest(#[MapEntity] Newsletter $newsletter, Request $request): RedirectResponse
    {
        $user = $this->getUser();
        if ($user instanceof User && !$newsletter->isSent()) {
            $this->newsletterMailer->sendTest($newsletter, (string) $user->getEmail(), $request->getLocale());
            $this->addFlash('success', new TranslatableMessage('admin.newsletter.test_sent', ['%email%' => $user->getEmail()]));
        }

        return $this->redirectToRoute('admin_newsletter_detail', ['entityId' => $newsletter->getId()]);
    }

    #[AdminRoute('/{id}/send', name: 'send', options: ['methods' => ['POST']])]
    public function send(#[MapEntity] Newsletter $newsletter): RedirectResponse
    {
        if (!$newsletter->isSent()) {
            $count = $this->newsletterMailer->sendNewsletter($newsletter);
            $this->addFlash('success', new TranslatableMessage('admin.newsletter.sent', ['%count%' => $count]));
        }

        return $this->redirectToRoute('admin_newsletter_detail', ['entityId' => $newsletter->getId()]);
    }
}
