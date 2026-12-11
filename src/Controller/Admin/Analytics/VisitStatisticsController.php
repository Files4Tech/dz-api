<?php

namespace App\Controller\Admin\Analytics;

use App\Service\Analytics\VisitStatistics;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[AdminRoute('/statistics', name: 'statistics')]
final class VisitStatisticsController extends AbstractController
{
    public function __construct(
        private readonly VisitStatistics $statistics,
    ) {
    }

    #[AdminRoute('/', name: 'index')]
    public function index(Request $request): Response
    {
        $period = (int) $request->query->getString('period');
        if (!\in_array($period, VisitStatistics::PERIODS, true)) {
            $period = VisitStatistics::DEFAULT_PERIOD;
        }

        return $this->render('admin/analytics/statistics.html.twig', [
            'period' => $period,
            'periods' => VisitStatistics::PERIODS,
            'stats' => $this->statistics->get($period, $request->getLocale()),
        ]);
    }
}
