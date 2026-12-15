<?php

namespace Wexample\SymfonyAnalytics\Service\ComputedData;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Wexample\SymfonyAnalytics\Api\Controller\AnalyticsApiBreakdownController;
use Wexample\SymfonyAnalytics\Class\AnalyticsPeriod;
use Wexample\SymfonyAnalytics\Entity\AnalyticsApiBreakdown;
use Wexample\SymfonyAnalytics\Enum\AnalyticsApiDimension;
use Wexample\SymfonyAnalytics\Service\AnalyticsAccessService;
use Wexample\SymfonyAnalytics\Service\AnalyticsApiStatsService;
use Wexample\SymfonyApi\Api\Attribute\Computed;
use Wexample\SymfonyApi\Interface\ComputedDataInterface;

/**
 * The calls to the api over a period broken down by a dimension, as a table
 * of it reads them (AnalyticsApiBreakdownController): kept for every reader
 * of the same period, ordered and paged afterwards, each request its own.
 */
#[Computed(maxAge: 300, stale: 3600, defer: true, retryAfter: 1)]
class AnalyticsApiBreakdownComputedData implements ComputedDataInterface
{
    public function __construct(
        private readonly AnalyticsApiStatsService $stats,
        private readonly AnalyticsAccessService $access,
    ) {
    }

    public function getParameters(Request $request): array
    {
        $dimension = AnalyticsApiDimension::tryFrom((string) $request->query->get(AnalyticsApiBreakdownController::QUERY_OPTION_DIMENSION, 'total'))
            ?? throw new BadRequestHttpException('Unknown `dimension`.');

        return [
            ...AnalyticsPeriod::fromQuery(
                (string) $request->query->get(AnalyticsApiBreakdownController::QUERY_OPTION_FROM, ''),
                (string) $request->query->get(AnalyticsApiBreakdownController::QUERY_OPTION_TO, '')
            )->toParameters(),
            'dimension' => $dimension->value,
        ];
    }

    public function denyUnlessGranted(array $parameters): void
    {
        $this->access->denyUnlessGranted();
    }

    /**
     * @return list<AnalyticsApiBreakdown>
     */
    public function compute(array $parameters): array
    {
        return $this->stats->getBreakdown(AnalyticsApiDimension::from($parameters['dimension']), AnalyticsPeriod::fromParameters($parameters));
    }
}
