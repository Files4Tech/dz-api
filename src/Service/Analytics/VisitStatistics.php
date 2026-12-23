<?php

namespace App\Service\Analytics;

use App\Repository\Analytics\PageVisitRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Intl\Languages;

/**
 * The figures of the statistics page of the back office, for one period.
 *
 * @phpstan-type Row array{label: string|null, count: int, share: float}
 * @phpstan-type Slice array{label: string|null, count: int, share: float, offset: float, slot: int}
 */
final readonly class VisitStatistics
{
    /** Periods in days. The last one is shown by month. The traces are kept 13 months (app:analytics:purge-traces). */
    public const PERIODS = [7, 30, 90, 365];
    public const DEFAULT_PERIOD = 30;

    /**
     * The position of a value gives its color (--dz-series-1, 2...) and its place in the donut,
     * so a browser keeps its color when the period changes. Color-blind readers can tell apart
     * two colors that follow each other in this order: do not sort the slices by size.
     */
    private const SERIES = [
        'browser' => ['Chrome', 'Safari', 'Firefox', 'Edge', 'Samsung Internet', 'Opera', 'Yandex'],
        'operatingSystem' => ['Windows', 'Android', 'iOS', 'macOS', 'Linux', 'ChromeOS'],
        'locale' => ['fr', 'en', 'ar'],
    ];
    private const MAX_SLICES = 5;
    private const MAX_ROWS = 10;

    public function __construct(
        private PageVisitRepository $visits,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function get(int $days, string $locale): array
    {
        $now = $this->clock->now();
        $byMonth = 365 === $days;
        $since = $byMonth
            ? $now->modify('first day of this month midnight')->modify('-11 months')
            : $now->modify('midnight')->modify(\sprintf('-%d days', $days - 1));

        $visits = $this->visits->countBetween($since, $now);
        $visitors = $this->visits->countVisitorsBetween($since, $now);
        $downloads = $this->visits->countBetween($since, $now, true);

        // The same duration just before. Over a year, the purge already deleted the older visits.
        $previousVisits = $previousVisitors = $previousDownloads = 0;
        if (!$byMonth) {
            $shift = \sprintf('-%d days', $days);
            $previousSince = $since->modify($shift);
            $previousUntil = $now->modify($shift);
            $previousVisits = $this->visits->countBetween($previousSince, $previousUntil);
            $previousVisitors = $this->visits->countVisitorsBetween($previousSince, $previousUntil);
            $previousDownloads = $this->visits->countBetween($previousSince, $previousUntil, true);
        }

        return [
            'visits' => $visits,
            'visits_change' => $this->getChange($visits, $previousVisits),
            'visitors' => $visitors,
            'visitors_change' => $this->getChange($visitors, $previousVisitors),
            'downloads' => $downloads,
            'downloads_change' => $this->getChange($downloads, $previousDownloads),
            'visits_per_visitor' => $visitors > 0 ? $visits / $visitors : 0.0,
            'by_month' => $byMonth,
            'timeline' => $this->getTimeline($since, $now, $byMonth),
            'hours' => $this->getHours($since, $now),
            'browsers' => $this->getSlices('browser', $since, $now, $visits),
            'operating_systems' => $this->getSlices('operatingSystem', $since, $now, $visits),
            'languages' => array_map(
                static fn (array $slice): array => [...$slice, 'label' => null === $slice['label'] ? null : mb_convert_case(Languages::getName($slice['label'], $locale), \MB_CASE_TITLE)],
                $this->getSlices('locale', $since, $now, $visits),
            ),
            'global_pages' => $this->getRows('globalPage', $since, $now, $visits),
            'exact_pages' => $this->getRows('page', $since, $now, $visits),
            'countries' => array_map(
                static fn (array $row): array => [...$row, 'label' => null !== $row['label'] && Countries::exists($row['label']) ? Countries::getName($row['label'], $locale) : $row['label']],
                $this->getRows('country', $since, $now, $visits),
            ),
            'referrers' => $this->getRows('referrer', $since, $now, $visits),
            'files' => $this->getRows('globalPage', $since, $now, $downloads, true),
        ];
    }

    /**
     * The most visited pages for a small donut, the languages of a page together. The other
     * pages are in one slice without a label.
     *
     * @return array{visits: int, slices: list<Slice>}
     */
    public function getTopPages(int $days): array
    {
        $now = $this->clock->now();
        $since = $now->modify(\sprintf('-%d days', $days));
        $visits = $this->visits->countBetween($since, $now);

        $slices = [];
        $offset = 0.0;
        foreach ($this->visits->countByField('globalPage', $since, $now, self::MAX_SLICES) as $index => $row) {
            $share = $row['count'] / $visits * 100;
            $slices[] = [...$row, 'share' => $share, 'offset' => $offset, 'slot' => $index + 1];
            $offset += $share;
        }

        $others = $visits - array_sum(array_column($slices, 'count'));
        if ($others > 0) {
            $slices[] = ['label' => null, 'count' => $others, 'share' => $others / $visits * 100, 'offset' => $offset, 'slot' => 0];
        }

        return ['visits' => $visits, 'slices' => $slices];
    }

    /**
     * Change in percent. Null when there is nothing to compare with.
     */
    private function getChange(int $current, int $previous): ?int
    {
        return $previous > 0 ? (int) round(($current - $previous) / $previous * 100) : null;
    }

    /**
     * @return array{points: list<array{date: \DateTimeImmutable, visits: int, visitors: int}>, scale: array{max: int, ticks: list<int>}}
     */
    private function getTimeline(\DateTimeImmutable $since, \DateTimeImmutable $until, bool $byMonth): array
    {
        $rows = $this->visits->countByDate($since, $until, $byMonth);
        $points = [];
        // The days without any visit are not in the rows: the chart must show them as 0.
        for ($date = $since; $date <= $until; $date = $date->modify($byMonth ? '+1 month' : '+1 day')) {
            $row = $rows[$date->format($byMonth ? 'Y-m' : 'Y-m-d')] ?? ['visits' => 0, 'visitors' => 0];
            $points[] = ['date' => $date, ...$row];
        }

        return ['points' => $points, 'scale' => $this->getScale(array_column($points, 'visits'))];
    }

    /**
     * @return array{points: list<array{hour: int, visits: int}>, scale: array{max: int, ticks: list<int>}}
     */
    private function getHours(\DateTimeImmutable $since, \DateTimeImmutable $until): array
    {
        $rows = $this->visits->countByHour($since, $until);
        $points = array_map(static fn (int $hour): array => ['hour' => $hour, 'visits' => $rows[$hour] ?? 0], range(0, 23));

        return ['points' => $points, 'scale' => $this->getScale(array_column($points, 'visits'))];
    }

    /**
     * Round values for the axis of a chart, for example 0, 5, 10, 15.
     *
     * @param list<int> $values
     *
     * @return array{max: int, ticks: list<int>}
     */
    private function getScale(array $values): array
    {
        $max = max(1, ...$values);
        $power = 10 ** (int) floor(log10(max(1, $max / 4)));
        $step = $power;
        foreach ([1, 2, 5, 10] as $factor) {
            $step = $factor * $power;
            if ($step * 4 >= $max) {
                break;
            }
        }
        $top = $step * (int) ceil($max / $step);

        return ['max' => $top, 'ticks' => range(0, $top, $step)];
    }

    /**
     * @param 'country'|'globalPage'|'page'|'referrer' $field
     *
     * @return list<Row>
     */
    private function getRows(string $field, \DateTimeImmutable $since, \DateTimeImmutable $until, int $total, bool $download = false): array
    {
        return array_map(
            static fn (array $row): array => [...$row, 'share' => $total > 0 ? $row['count'] / $total * 100 : 0.0],
            $this->visits->countByField($field, $since, $until, self::MAX_ROWS, $download),
        );
    }

    /**
     * The slices of a donut. The rare and the unknown values are in one slice without a label.
     *
     * @param 'browser'|'locale'|'operatingSystem' $field
     *
     * @return list<Slice>
     */
    private function getSlices(string $field, \DateTimeImmutable $since, \DateTimeImmutable $until, int $total): array
    {
        $counts = [];
        foreach ($this->visits->countByField($field, $since, $until) as $row) {
            $slot = array_search($row['label'], self::SERIES[$field], true);
            if (false !== $slot && \count($counts) < self::MAX_SLICES) {
                $counts[$slot] = $row['count'];
            }
        }
        ksort($counts);

        $slices = [];
        $offset = 0.0;
        foreach ($counts as $slot => $count) {
            $share = $count / $total * 100;
            $slices[] = ['label' => self::SERIES[$field][$slot], 'count' => $count, 'share' => $share, 'offset' => $offset, 'slot' => $slot + 1];
            $offset += $share;
        }

        $others = $total - array_sum($counts);
        if ($others > 0) {
            $slices[] = ['label' => null, 'count' => $others, 'share' => $others / $total * 100, 'offset' => $offset, 'slot' => 0];
        }

        return $slices;
    }
}
