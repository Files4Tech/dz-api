<?php

namespace App\Controller\Admin\Analytics;

use App\Entity\Analytics\SentEmail;
use App\Entity\Analytics\SentEmailRecipient;
use App\Enum\Analytics\EmailStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The copies of the emails of the site, in read-only mode: App\Service\Analytics\SentEmailRecorder records them.
 *
 * @extends AbstractCrudController<SentEmail>
 */
final class SentEmailCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return SentEmail::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.sent_email.singular')
            ->setEntityLabelInPlural('admin.sent_email.plural')
            ->setHelp(Crud::PAGE_INDEX, 'admin.sent_email.index_help')
            ->setSearchFields(['subject', 'fromEmail', 'template', 'recipients.email'])
            ->setDefaultSort(['sentAt' => 'DESC'])
            ->setPaginatorPageSize(50);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('sentAt')
            ->add('failed')
            ->add('subject')
            ->add('template');
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('sentAt', 'admin.sent_email.sent_at')->setFormat('short', 'medium');
        yield TextField::new('subject', 'admin.sent_email.subject');
        yield TextField::new('recipientsSummary', 'admin.sent_email.recipients')->onlyOnIndex();
        yield BooleanField::new('failed', 'admin.sent_email.failed')->renderAsSwitch(false);
        yield TextField::new('template', 'admin.sent_email.template');
        yield TextField::new('fromEmail', 'admin.sent_email.from')->onlyOnDetail()
            // A string returned here is printed as HTML: it must be escaped.
            ->formatValue(static fn (string $value, SentEmail $email): string => htmlspecialchars($email->getFromName() ? \sprintf('%s <%s>', $email->getFromName(), $value) : $value));
        yield TextField::new('replyTo', 'admin.sent_email.reply_to')->onlyOnDetail();
        yield Field::new('recipients', 'admin.sent_email.recipients')->onlyOnDetail()
            ->setTemplatePath('admin/field/raw_html.html.twig')
            ->formatValue(fn (mixed $value, SentEmail $email): string => $this->formatRecipients($email));

        yield FormField::addFieldset('admin.sent_email.content')->onlyOnDetail();
        // The HTML is shown in a sandboxed frame: no script runs and no style reaches the back office.
        yield Field::new('htmlBody', 'admin.sent_email.html_body')->onlyOnDetail()
            ->setTemplatePath('admin/field/raw_html.html.twig')
            ->formatValue(static fn (?string $value): string => null === $value ? '' : \sprintf(
                '<iframe class="dz-email-preview" sandbox="" title="Email" srcdoc="%s"></iframe>',
                htmlspecialchars($value),
            ));
        yield TextField::new('textBody', 'admin.sent_email.text_body')->onlyOnDetail();
    }

    private function formatRecipients(SentEmail $email): string
    {
        $lines = [];
        foreach ($email->getRecipients() as $recipient) {
            $failed = EmailStatus::Failed === $recipient->getStatus();
            $lines[] = \sprintf(
                '<div><span class="badge %s">%s</span> <span class="badge badge-secondary">%s</span> %s%s</div>',
                $failed ? 'badge-danger' : 'badge-success',
                htmlspecialchars($recipient->getStatus()->trans($this->translator)),
                strtoupper($recipient->getType()),
                htmlspecialchars($this->formatAddress($recipient)),
                $failed && $recipient->getError() ? ' : '.htmlspecialchars($recipient->getError()) : '',
            );
        }

        return implode('', $lines);
    }

    private function formatAddress(SentEmailRecipient $recipient): string
    {
        return $recipient->getName() ? \sprintf('%s <%s>', $recipient->getName(), $recipient->getEmail()) : $recipient->getEmail();
    }
}
