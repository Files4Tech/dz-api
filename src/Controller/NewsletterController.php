<?php

namespace App\Controller;

use App\Entity\Newsletter\NewsletterSubscriber;
use App\Form\Newsletter\NewsletterSubscriptionType;
use App\Form\Newsletter\UnsubscribeRequestType;
use App\Repository\Newsletter\NewsletterSubscriberRepository;
use App\Service\Newsletter\NewsletterMailer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The newsletter: the form at the bottom of the home page, the confirmation link,
 * and the unsubscribe pages.
 *
 * The answers never tell whether an address is registered: the same message is shown
 * for a new address, a pending one and a confirmed one.
 */
#[Route('/newsletter')]
final class NewsletterController extends AbstractController
{
    private const TOKEN = '[a-f0-9]{64}';

    public function __construct(
        private readonly NewsletterSubscriberRepository $subscriberRepository,
        private readonly NewsletterMailer $newsletterMailer,
        private readonly EntityManagerInterface $entityManager,
        #[Target('newsletter_form')]
        private readonly RateLimiterFactoryInterface $newsletterFormLimiter,
        private readonly ClockInterface $clock,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('', name: 'app_newsletter_subscribe', methods: ['POST'])]
    public function subscribe(Request $request): Response
    {
        $subscriber = new NewsletterSubscriber();
        $form = $this->createForm(NewsletterSubscriptionType::class, $subscriber);
        $form->handleRequest($request);
        $redirect = $this->redirectToRoute('app_home', ['_fragment' => 'newsletter']);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $error = $form->getErrors(true)->current();
            $this->addFlash('newsletter_error', $error instanceof FormError ? $error->getMessage() : $this->translator->trans('newsletter.invalid'));

            return $redirect;
        }

        // A filled honeypot means a bot: it gets the normal message, and nothing is saved or sent.
        if ('' !== (string) $form->get('website')->getData()) {
            $this->addFlash('newsletter_success', 'newsletter.subscribed');

            return $redirect;
        }

        if (!$this->newsletterFormLimiter->create($request->getClientIp())->consume()->isAccepted()) {
            $this->addFlash('newsletter_error', 'newsletter.too_many_requests');

            return $redirect;
        }

        $known = $this->subscriberRepository->findOneByEmail((string) $subscriber->getEmail());
        if (null === $known) {
            $subscriber->setLocale($request->getLocale())->setIpAddress($request->getClientIp());
            $this->entityManager->persist($subscriber);
            $this->entityManager->flush();
            $this->newsletterMailer->sendConfirmation($subscriber);
        } elseif (!$known->isActive()) {
            // A pending address gets the link again, an address that unsubscribed starts again.
            if ($known->isUnsubscribed()) {
                $known->subscribeAgain($request->getLocale(), $request->getClientIp());
                $this->entityManager->flush();
            }
            $this->newsletterMailer->sendConfirmation($known);
        }

        $this->addFlash('newsletter_success', 'newsletter.subscribed');

        return $redirect;
    }

    /**
     * The link of the confirmation email. The page asks for a click: the robots of the
     * mailboxes open the links of the emails, and they must not subscribe anybody.
     */
    #[Route('/confirm/{token}', name: 'app_newsletter_confirm', requirements: ['token' => self::TOKEN], methods: ['GET', 'POST'])]
    public function confirm(Request $request, string $token): Response
    {
        $subscriber = $this->subscriberRepository->findOneByToken($token);
        if (null === $subscriber) {
            return $this->render('newsletter/confirm.html.twig', ['subscriber' => null], new Response(status: Response::HTTP_NOT_FOUND));
        }

        $form = $this->createFormBuilder()->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $subscriber->confirm($this->clock->now());
            $this->entityManager->flush();
        }

        return $this->render('newsletter/confirm.html.twig', [
            'subscriber' => $subscriber,
            'form' => $form,
        ]);
    }

    /**
     * The personal link of every email. The page asks for a click: the robots of the
     * mailboxes open the links of the emails, and they must not unsubscribe anybody.
     */
    #[Route('/unsubscribe/{token}', name: 'app_newsletter_unsubscribe', requirements: ['token' => self::TOKEN], methods: ['GET', 'POST'])]
    public function unsubscribe(Request $request, string $token): Response
    {
        $subscriber = $this->subscriberRepository->findOneByToken($token);
        if (null === $subscriber) {
            return $this->render('newsletter/unsubscribe.html.twig', ['subscriber' => null], new Response(status: Response::HTTP_NOT_FOUND));
        }

        // The "Unsubscribe" button of Gmail, Outlook and Yahoo sends this request (RFC 8058).
        if ($request->isMethod('POST') && 'One-Click' === $request->request->getString('List-Unsubscribe')) {
            $this->unsubscribeSubscriber($subscriber);

            return new Response();
        }

        $form = $this->createFormBuilder()->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->unsubscribeSubscriber($subscriber);
        }

        return $this->render('newsletter/unsubscribe.html.twig', [
            'subscriber' => $subscriber,
            'form' => $form,
        ]);
    }

    /**
     * The link to put in emails that are not sent by the back office: the person types
     * the address and receives the personal link.
     */
    #[Route('/unsubscribe', name: 'app_newsletter_unsubscribe_request', methods: ['GET', 'POST'])]
    public function requestUnsubscribe(Request $request): Response
    {
        $form = $this->createForm(UnsubscribeRequestType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$this->newsletterFormLimiter->create($request->getClientIp())->consume()->isAccepted()) {
                $form->addError(new FormError($this->translator->trans('newsletter.too_many_requests')));

                return $this->render('newsletter/unsubscribe_request.html.twig', ['form' => $form], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
            }

            $subscriber = $this->subscriberRepository->findOneByEmail((string) $form->get('email')->getData());
            if (null !== $subscriber && !$subscriber->isUnsubscribed()) {
                $this->newsletterMailer->sendUnsubscribeLink($subscriber);
            }
            $this->addFlash('success', 'newsletter.unsubscribe_request.sent');

            return $this->redirectToRoute('app_newsletter_unsubscribe_request');
        }

        return $this->render('newsletter/unsubscribe_request.html.twig', ['form' => $form]);
    }

    private function unsubscribeSubscriber(NewsletterSubscriber $subscriber): void
    {
        $subscriber->unsubscribe($this->clock->now());
        $this->entityManager->flush();
    }
}
