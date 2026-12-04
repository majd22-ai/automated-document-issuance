<?php

namespace App\Policies;

use App\Enums\ServiceRequestStatus;
use App\Models\CitizenServiceRequest;
use App\Models\User;
use App\Services\FingerprintService;
use App\Services\Identity\IdentityJourney;
use App\Services\Workspace\EmployeeWorkspace;

class CitizenServiceRequestPolicy
{
    public function verifyExternal(User $user, CitizenServiceRequest $application): bool
    {
        if ($application->service_code === 'passport-first-issue' && $application->passportApplication) {
            return false;
        }

        return $user->canReviewService($application->government_service_id, 'can_verify');
    }

    public function viewVerification(User $user, CitizenServiceRequest $application): bool
    {
        return ($user->is_active && $user->role === 'citizen' && $application->user_id === $user->id)
            || $this->verifyExternal($user, $application);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->role === 'citizen' && (! $user->needsCitizenActivation());
    }

    public function track(User $user, CitizenServiceRequest $application): bool
    {
        if ($application->service_code === 'passport-first-issue' && $application->passportApplication) {
            return $user->can('view', $application->passportApplication);
        }

        if (! $user->is_active) {
            return false;
        }
        if ($user->role === 'citizen') {
            return $application->user_id === $user->id;
        }
        foreach (['can_review', 'can_approve', 'can_assign', 'can_issue', 'can_deliver'] as $ability) {
            if ($user->canReviewService($application->government_service_id, $ability)) {
                return true;
            }
        }

        return false;
    }

    public function view(User $user, CitizenServiceRequest $application): bool
    {
        if ($application->service_code === 'passport-first-issue' && $application->passportApplication) {
            return $user->is_active && $user->role === 'citizen' && $application->user_id === $user->id;
        }

        return $user->is_active && (($user->role === 'citizen' && $application->user_id === $user->id)
            || ($user->role === 'employee' && in_array((int) $application->government_service_id, app(EmployeeWorkspace::class)->serviceIds($user), true)));
    }

    public function viewReview(User $user, CitizenServiceRequest $application): bool
    {
        return $this->view($user, $application) && ($user->canReviewService($application->government_service_id, 'can_review') || $user->canReviewService($application->government_service_id, 'can_approve') || $user->canReviewService($application->government_service_id, 'can_assign'));
    }

    public function assignReview(User $user, CitizenServiceRequest $application): bool
    {
        return $this->viewReview($user, $application) && $user->canReviewService($application->government_service_id, 'can_assign');
    }

    public function resolveReview(User $user, CitizenServiceRequest $application): bool
    {
        return $this->viewReview($user, $application) && $user->canReviewService($application->government_service_id, 'can_review') && $application->assigned_to === $user->id && $application->status === 'under_review';
    }

    public function transition(User $user, CitizenServiceRequest $application, ?ServiceRequestStatus $next = null): bool
    {
        if ($application->service_code === 'passport-first-issue' && $application->passportApplication) {
            return false;
        }

        if (in_array($next, [ServiceRequestStatus::Processing, ServiceRequestStatus::Completed], true)) {
            return $this->issueDocument($user, $application) || ($next === ServiceRequestStatus::Completed && $this->deliverDocument($user, $application));
        }
        if ($next === ServiceRequestStatus::Submitted) {
            return $user->is_active && $user->role === 'citizen' && $application->user_id === $user->id;
        }
        if ($next === ServiceRequestStatus::Approved && $this->simulateIdentityVisit($user, $application)) {
            return $application->identityCardForm()->where('status', 'demo_completed')->exists();
        }
        if (! $this->viewReview($user, $application)) {
            return false;
        }
        if (in_array($application->status, ['accepted', 'approved'], true) && in_array($next, [ServiceRequestStatus::RequiresCorrection, ServiceRequestStatus::Rejected], true)
            && \App\Services\Identity\IdentityJourney::applies($application)) {
            return $user->canReviewService($application->government_service_id, 'can_approve');
        }
        if ($next === ServiceRequestStatus::Approved) {
            $separate = ($application->service_snapshot['require_separate_approver'] ?? false) || $application->service?->require_separate_approver;
            $accept = $application->reviewDecisions()->where('action', 'accept')->latest('id')->first();

            return $user->canReviewService($application->government_service_id, 'can_approve') && (! $separate || ! $accept || $accept->actor_id !== $user->id);
        }

        return in_array($next, [ServiceRequestStatus::UnderReview, ServiceRequestStatus::RequiresCorrection, ServiceRequestStatus::Rejected, ServiceRequestStatus::Accepted], true)
            && $user->canReviewService($application->government_service_id, 'can_review')
            && ($application->assigned_to === $user->id || ($next === ServiceRequestStatus::UnderReview && ! $application->assigned_to));
    }

    public function operate(User $user, CitizenServiceRequest $application): bool
    {
        if ($application->service_code === 'passport-first-issue' && $application->passportApplication) {
            return false;
        }

        if (\App\Services\Identity\IdentityJourney::applies($application) && ($user->role !== 'employee' || ! $user->canReviewService($application->government_service_id, 'can_review'))) { return false; }
        return $this->view($user, $application) && in_array($application->status, ['submitted', 'under_review', 'requires_correction', 'accepted', 'approved'], true);
    }

    public function issueDocument(User $user, CitizenServiceRequest $application): bool
    {
        if ($application->service_code === 'passport-first-issue' && $application->passportApplication) {
            return false;
        }

        return $user->canReviewService($application->government_service_id, 'can_issue') || $this->simulateIdentityVisit($user, $application);
    }

    public function simulateIdentityVisit(User $user, CitizenServiceRequest $application): bool
    {
        return FingerprintService::enabled() && $user->is_active && $user->role === 'admin'
            && $user->id !== $application->user_id && $application->service_code === 'identity-first-issue'
            && IdentityJourney::applies($application);
    }

    public function deliverDocument(User $user, CitizenServiceRequest $application): bool
    {
        if ($application->service_code === 'passport-first-issue' && $application->passportApplication) {
            return false;
        }

        return $user->canReviewService($application->government_service_id, 'can_deliver');
    }

    public function recordOperations(User $user, CitizenServiceRequest $application): bool
    {
        $licenseOperator = $application->service_code === 'license-first-issue'
            && collect(['can_review', 'can_manage_medical', 'can_manage_tests', 'can_manage_finance'])
                ->contains(fn ($ability) => $user->canReviewService($application->government_service_id, $ability));

        return ($licenseOperator || $user->canReviewService($application->government_service_id, 'can_review')) && $this->operate($user, $application);
    }
}
