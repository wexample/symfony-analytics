<?php

namespace Wexample\SymfonyAnalytics\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Wexample\SymfonyAnalytics\Service\AnalyticsAccessService;

/**
 * Names in an attribute what AnalyticsAccessService decides — who reads the
 * audience —, so that a screen asks for it where a menu can read it before
 * drawing a link to it.
 */
final class AnalyticsAccessVoter extends Voter
{
    public const string ATTRIBUTE = 'ANALYTICS_ACCESS';

    public function __construct(
        private readonly AnalyticsAccessService $access,
    ) {
    }

    protected function supports(
        string $attribute,
        mixed $subject
    ): bool {
        return self::ATTRIBUTE === $attribute;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null
    ): bool {
        return $this->access->isGranted();
    }
}
