<?php

namespace App\Security\Voter;

use App\Entity\Project;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Only the owner of a project can access it. A completed project is locked: it can only be viewed and deleted.
 *
 * @extends Voter<string, Project>
 */
final class ProjectVoter extends Voter
{
    public const VIEW = 'PROJECT_VIEW';
    public const EDIT = 'PROJECT_EDIT';
    public const DELETE = 'PROJECT_DELETE';
    public const COMPLETE = 'PROJECT_COMPLETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::EDIT, self::DELETE, self::COMPLETE], true)
            && $subject instanceof Project;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || $subject->getOwner() !== $user) {
            $vote?->addReason('Ce projet ne t\'appartient pas.');

            return false;
        }

        return match ($attribute) {
            self::VIEW, self::DELETE => true,
            self::EDIT => !$subject->isCompleted(),
            self::COMPLETE => $subject->isReadyToComplete(),
        };
    }
}
