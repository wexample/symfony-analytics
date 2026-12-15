<?php

namespace Wexample\SymfonyAnalytics\Service\ComputedData;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Wexample\SymfonyAnalytics\Api\Controller\AnalyticsBreakdownController;
use Wexample\SymfonyAnalytics\Class\AnalyticsPeriod;
use Wexample\SymfonyAnalytics\Entity\AnalyticsBreakdown;
use Wexample\SymfonyAnalytics\Enum\AnalyticsAudienceView;
use Wexample\SymfonyAnalytics\Enum\AnalyticsDimension;
use Wexample\SymfonyAnalytics\Service\AnalyticsAccessService;
use Wexample\SymfonyAnalytics\Service\AnalyticsStatsService;
use Wexample\SymfonyApi\Api\Attribute\Computed;
use Wexample\SymfonyApi\Interface\ComputedDataInterface;

/**
 * The audience over a period broken down by a dimension, for an audience, as
 * a table of it reads it (AnalyticsBreakdownController): kept for every
 * reader of the same period, ordered and paged afterwards.
 */
#[Computed(maxAge: 300, stale: 3600, defer: true, retryAfter: 1)]
class AnalyticsBreakdownComputedData implements ComputedDataInterface
{
    public function __construct(
        private readonly AnalyticsStatsService $stats,
        private readonly AnalyticsAccessService $access,
    ) {
    }

    public function getParameters(Request $request): array
    {
        $dimension = AnalyticsDimension::tryFrom((string) $request->query->get(AnalyticsBreakdownController::QUERY_OPTION_DIMENSION, 'total'))
            ?? throw new BadRequestHttpException('Unknown `dimension`.');
        $view = AnalyticsAudienceView::tryFrom((string) $request->query->get(AnalyticsBreakdownController::QUERY_OPTION_AUDIENCE, AnalyticsAudienceView::HUMANS->value))
            ?? throw new BadRequestHttpException('Unknown `audience`.');

        return [
            ...AnalyticsPeriod::fromQuery(
                (string) $request->query->get(AnalyticsBreakdownController::QUERY_OPTION_FROM, ''),
                (string) $request->query->get(AnalyticsBreakdownController::QUERY_OPTION_TO, '')
            )->toParameters(),
            'dimension' => $dimension->value,
            'audience' => $view->value,
        ];
    }

    public function denyUnlessGranted(array $parameters): void
    {
        $this->access->denyUnlessGranted();
    }

    /**
     * @return list<AnalyticsBreakdown>
     */
    public function compute(array $parameters): array
    {
        return $this->stats->getBreakdown(
            AnalyticsDimension::from($parameters['dimension']),
            AnalyticsPeriod::fromParameters($parameters),
            AnalyticsAudienceView::from($parameters['audience'])->getAudiences()
        );
    }
}
