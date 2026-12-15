<?php

namespace Wexample\SymfonyAnalytics\Service\ChartPoint;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;
use Wexample\SymfonyAnalytics\Class\AnalyticsPeriod;
use Wexample\SymfonyAnalytics\Enum\AnalyticsApiOutcome;
use Wexample\SymfonyAnalytics\Helper\AnalyticsChartHelper;
use Wexample\SymfonyAnalytics\Service\AnalyticsAccessService;
use Wexample\SymfonyAnalytics\Service\AnalyticsApiStatsService;
use Wexample\SymfonyApi\Api\Attribute\Computed;
use Wexample\SymfonyCharts\Helper\ChartPointHelper;
use Wexample\SymfonyCharts\Interface\ChartPointProviderInterface;

/**
 * The calls to the api along the period, a series per outcome to stack:
 * answered, refused, stopped by a limit, failed.
 */
#[Computed(maxAge: 300, stale: 3600, defer: true, retryAfter: 1)]
class AnalyticsApiChartPointProvider implements ChartPointProviderInterface
{
    private const string DOMAIN = 'WexampleSymfonyAnalyticsBundle.common.analytics::api_outcome.';

    public function __construct(
        private readonly AnalyticsApiStatsService $stats,
        private readonly AnalyticsAccessService $access,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getChartName(): string
    {
        return 'analytics-api';
    }

    public function getParameters(Request $request): array
    {
        return [
            ...AnalyticsPeriod::fromQuery($request->query->get('from'), $request->query->get('to'))->toParameters(),
            'locale' => $request->getLocale(),
        ];
    }

    public function denyUnlessGranted(array $parameters): void
    {
        $this->access->denyUnlessGranted();
    }

    public function compute(array $parameters): iterable
    {
        $period = AnalyticsPeriod::fromParameters($parameters);
        $series = $this->stats->getSeries($period);
        $categories = AnalyticsChartHelper::getCategories($period, array_keys($series), $parameters['locale']);
        $points = [];

        foreach (AnalyticsApiOutcome::cases() as $outcome) {
            $points = [...$points, ...ChartPointHelper::seriesFromList(
                self::getChartName(),
                $outcome->value,
                $categories,
                array_column($series, $outcome->value),
                $this->translator->trans(self::DOMAIN . $outcome->value, [], null, $parameters['locale']),
                $outcome->getColor()
            )];
        }

        return $points;
    }
}
