<?php

namespace App\Controller\Admin;

use App\Controller\Admin\Account\UserCrudController;
use App\Controller\Admin\Account\UserLoginCrudController;
use App\Controller\Admin\Analytics\ApiCallCrudController;
use App\Controller\Admin\Analytics\DownloadCrudController;
use App\Controller\Admin\Analytics\PageVisitCrudController;
use App\Controller\Admin\Analytics\SentEmailCrudController;
use App\Controller\Admin\Analytics\VisitStatisticsController;
use App\Controller\Admin\Api\ApiServiceCrudController;
use App\Controller\Admin\Backup\DatabaseBackupController;
use App\Controller\Admin\Api\ApiTokenCrudController;
use App\Controller\Admin\Calendar\AlgerianHolidayCrudController;
use App\Controller\Admin\Calendar\AlgerianSchoolHolidayCrudController;
use App\Controller\Admin\Contact\ContactMessageCrudController;
use App\Controller\Admin\Docs\ChangelogVersionCrudController;
use App\Controller\Admin\Finance\AlgerianExchangeRateCrudController;
use App\Controller\Admin\Newsletter\NewsletterCrudController;
use App\Controller\Admin\Newsletter\NewsletterSubscriberCrudController;
use App\Controller\Admin\Territory\AlgerianCommuneCrudController;
use App\Controller\Admin\Territory\AlgerianDairaCrudController;
use App\Controller\Admin\Territory\AlgerianPostalCodeCrudController;
use App\Controller\Admin\Territory\AlgerianWilayaCrudController;
use App\Repository\Account\UserRepository;
use App\Repository\Analytics\ApiCallRepository;
use App\Repository\Analytics\PageVisitRepository;
use App\Repository\Analytics\SentEmailRepository;
use App\Repository\Contact\ContactMessageRepository;
use App\Service\Analytics\VisitStatistics;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

// The access_control rule on ^/admin in config/packages/security.yaml requires ROLE_ADMIN.
// The labels are translation keys (translations/messages.*.yaml, under "admin"). The locale
// of the back office comes from App\EventListener\AdminLocaleListener.
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly ContactMessageRepository $contactMessageRepository,
        private readonly PageVisitRepository $pageVisitRepository,
        private readonly ApiCallRepository $apiCallRepository,
        private readonly SentEmailRepository $sentEmailRepository,
        private readonly VisitStatistics $visitStatistics,
        #[Autowire(env: 'MARQUE')]
        private readonly string $brand,
    ) {
    }

    public function index(): Response
    {
        $thirtyDaysAgo = new \DateTimeImmutable('-30 days');

        return $this->render('admin/dashboard.html.twig', [
            'visits_today' => $this->pageVisitRepository->countSince(new \DateTimeImmutable('today')),
            'visits_30_days' => $this->pageVisitRepository->countSince($thirtyDaysAgo),
            'visitors_30_days' => $this->pageVisitRepository->countVisitorsSince($thirtyDaysAgo),
            'api_calls_today' => $this->apiCallRepository->countSince(new \DateTimeImmutable('today')),
            'top_pages' => $this->visitStatistics->getTopPages(30),
            'user_count' => $this->userRepository->count(),
            'admin_count' => $this->userRepository->countAdmins(),
            'new_user_count' => $this->userRepository->countCreatedSince($thirtyDaysAgo),
            'latest_users' => $this->userRepository->findLatest(5),
            'unread_message_count' => $this->contactMessageRepository->countUnread(),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        // The first word of the name, then the rest in a span, as in the logo of the site.
        $words = explode(' ', $this->brand, 2);

        return Dashboard::new()
            ->setTitle(\sprintf(
                '<span class="admin-brand"><img src="/images/logo.svg" alt="" width="30" height="30"> %s<span>%s</span></span>',
                htmlspecialchars($words[0]),
                htmlspecialchars($words[1] ?? ''),
            ))
            ->setFaviconPath('images/logo.svg');
    }

    public function configureAssets(): Assets
    {
        return parent::configureAssets()->addCssFile('css/admin.css');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('admin.menu.dashboard', 'fa fa-gauge-high');

        yield MenuItem::section('admin.menu.users_section');
        yield MenuItem::linkTo(UserCrudController::class, 'admin.menu.users', 'fa fa-users');

        yield MenuItem::section('admin.menu.analytics_section');
        yield MenuItem::linkTo(VisitStatisticsController::class, 'admin.menu.statistics', 'fa fa-chart-pie')->setAction('index');
        yield MenuItem::linkTo(PageVisitCrudController::class, 'admin.menu.page_visits', 'fa fa-chart-line');
        yield MenuItem::linkTo(DownloadCrudController::class, 'admin.menu.downloads', 'fa fa-download');
        yield MenuItem::linkTo(ApiCallCrudController::class, 'admin.menu.api_calls', 'fa fa-satellite-dish');
        yield MenuItem::linkTo(UserLoginCrudController::class, 'admin.menu.user_logins', 'fa fa-right-to-bracket');
        // The badge counts the emails that the mail server refused in the last 7 days.
        $failedEmailCount = $this->sentEmailRepository->countFailedSince(new \DateTimeImmutable('-7 days'));
        yield MenuItem::linkTo(SentEmailCrudController::class, 'admin.menu.sent_emails', 'fa fa-envelope-open-text')
            ->setBadge($failedEmailCount > 0 ? $failedEmailCount : null, 'danger');

        yield MenuItem::section('admin.menu.contact_section');
        $unreadMessageCount = $this->contactMessageRepository->countUnread();
        yield MenuItem::linkTo(ContactMessageCrudController::class, 'admin.menu.contact_messages', 'fa fa-inbox')
            ->setBadge($unreadMessageCount > 0 ? $unreadMessageCount : null, 'danger');

        yield MenuItem::section('admin.menu.newsletter_section');
        yield MenuItem::linkTo(NewsletterCrudController::class, 'admin.menu.newsletters', 'fa fa-paper-plane');
        yield MenuItem::linkTo(NewsletterSubscriberCrudController::class, 'admin.menu.newsletter_subscribers', 'fa fa-address-book');

        yield MenuItem::section('admin.menu.calendar_section');
        yield MenuItem::linkTo(AlgerianHolidayCrudController::class, 'admin.menu.holidays', 'fa fa-calendar-days');
        yield MenuItem::linkTo(AlgerianSchoolHolidayCrudController::class, 'admin.menu.school_holidays', 'fa fa-graduation-cap');

        yield MenuItem::section('admin.menu.finance_section');
        yield MenuItem::linkTo(AlgerianExchangeRateCrudController::class, 'admin.menu.exchange_rates', 'fa fa-money-bill-transfer');

        yield MenuItem::section('admin.menu.territory_section');
        yield MenuItem::linkTo(AlgerianWilayaCrudController::class, 'admin.menu.wilayas', 'fa fa-map');
        yield MenuItem::linkTo(AlgerianDairaCrudController::class, 'admin.menu.dairas', 'fa fa-draw-polygon');
        yield MenuItem::linkTo(AlgerianCommuneCrudController::class, 'admin.menu.communes', 'fa fa-location-dot');
        yield MenuItem::linkTo(AlgerianPostalCodeCrudController::class, 'admin.menu.postal_codes', 'fa fa-envelopes-bulk');

        yield MenuItem::section('admin.menu.site_section');
        yield MenuItem::linkToRoute('admin.menu.view_site', 'fa fa-globe', 'app_home');
        yield MenuItem::linkToRoute('admin.menu.contact_form', 'fa fa-envelope', 'app_contact');
        yield MenuItem::linkToRoute('admin.menu.docs', 'fa fa-book', 'app_docs');
        yield MenuItem::linkTo(ChangelogVersionCrudController::class, 'admin.menu.changelog', 'fa fa-bolt');

        yield MenuItem::section('admin.menu.api_section');
        yield MenuItem::linkTo(ApiServiceCrudController::class, 'admin.menu.api_services', 'fa fa-plug');
        yield MenuItem::linkTo(ApiTokenCrudController::class, 'admin.menu.api_tokens', 'fa fa-key');
        // The administrators manage their own tokens on the account page, like the members.
        // linkToRoute() would lose the fragment: EasyAdmin puts the route in the query string of /admin.
        yield MenuItem::linkToUrl('admin.menu.my_tokens', 'fa fa-user-lock', $this->generateUrl('app_account', ['_fragment' => 'tokens']));
        yield MenuItem::linkToUrl('admin.menu.openapi', 'fa fa-file-code', '/api/docs');

        yield MenuItem::section('admin.menu.system_section');
        yield MenuItem::linkTo(DatabaseBackupController::class, 'admin.menu.backups', 'fa fa-database')->setAction('index');
        // A direct link, opened in a new tab: the relative links of the pages (assets/style.css)
        // must resolve against /admin/documentation/.
        yield MenuItem::linkToUrl('admin.menu.documentation', 'fa fa-book-open', '/admin/documentation/index.html')
            ->setLinkTarget('_blank');
    }

    public function configureUserMenu(UserInterface $user): UserMenu
    {
        return parent::configureUserMenu($user)
            // The name is a link next to the menu: templates/bundles/EasyAdminBundle/layout.html.twig.
            ->displayUserName(false)
            ->addMenuItems([
                MenuItem::linkToRoute('admin.menu.my_account', 'fa fa-user', 'app_account'),
                MenuItem::section('admin.menu.language'),
                // The language names stay in their own language, as in the switcher of the site.
                MenuItem::linkToUrl('Français', 'fa fa-language', '/admin?_locale=fr'),
                MenuItem::linkToUrl('English', 'fa fa-language', '/admin?_locale=en'),
                MenuItem::linkToUrl('العربية', 'fa fa-language', '/admin?_locale=ar'),
            ]);
    }
}
