<?php

namespace App\Controller;

use App\Entity\Account\User;
use App\Entity\Contact\ContactMessage;
use App\Form\Contact\ContactType;
use App\Service\Admin\AdminNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ContactController extends AbstractController
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly TranslatorInterface $translator,
        #[Target('contact_form')]
        private readonly RateLimiterFactoryInterface $contactFormLimiter,
        private readonly EntityManagerInterface $entityManager,
        private readonly AdminNotifier $adminNotifier,
        #[Autowire(env: 'CONTACT_EMAIL')]
        private readonly string $contactEmail,
        #[Autowire(env: 'MARQUE')]
        private readonly string $brand,
    ) {
    }

    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $contactMessage = (new ContactMessage())->setLocale($request->getLocale());
        $user = $this->getUser();
        if ($user instanceof User) {
            $contactMessage
                ->setMember($user)
                ->setName(trim($user->getFirstName().' '.$user->getLastName()))
                ->setEmail($user->getEmail());
        }

        $form = $this->createForm(ContactType::class, $contactMessage);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // A filled honeypot means a bot: it gets the normal confirmation, and nothing is saved or sent.
            if ('' !== (string) $form->get('website')->getData()) {
                return $this->redirectAfterSending();
            }

            if ($this->contactFormLimiter->create($request->getClientIp())->consume()->isAccepted()) {
                $this->entityManager->persist($contactMessage);
                $this->entityManager->flush();
                $this->send($contactMessage);
                $this->adminNotifier->notifyNewContactMessage($contactMessage);

                return $this->redirectAfterSending();
            }

            $form->addError(new FormError($this->translator->trans('contact.too_many_messages')));

            return $this->render('contact/index.html.twig', ['form' => $form], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
        }

        return $this->render('contact/index.html.twig', ['form' => $form]);
    }

    private function send(ContactMessage $contactMessage): void
    {
        $subjectLabel = $this->translator->trans('contact.subjects.'.$contactMessage->getSubject()?->value, locale: 'fr');

        // The team reads the messages in French, whatever the language of the visitor.
        $email = (new TemplatedEmail())
            ->from(new Address($this->contactEmail, $this->brand))
            ->to($this->contactEmail)
            ->replyTo(new Address((string) $contactMessage->getEmail(), (string) $contactMessage->getName()))
            ->subject(\sprintf('[Contact] %s : %s', $subjectLabel, $contactMessage->getName()))
            ->locale('fr')
            ->htmlTemplate('contact/email.html.twig')
            ->context([
                'contact' => $contactMessage,
                'subject_label' => $subjectLabel,
                'member' => $contactMessage->getMember(),
            ])
        ;

        $this->mailer->send($email);
    }

    private function redirectAfterSending(): Response
    {
        $this->addFlash('success', $this->translator->trans('contact.sent'));

        return $this->redirectToRoute('app_contact');
    }
}
