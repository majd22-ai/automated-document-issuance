<?php

namespace App\Policies;

use App\Models\PassportApplication;
use App\Models\PassportOfficeEmployee;
use App\Models\User;
use App\Services\Registration\MockCivilSystems;

class PassportApplicationPolicy
{
    public function view(User $user, PassportApplication $application): bool
    {
        if (! MockCivilSystems::enabled() || ! $user->is_active) {
            return false;
        }
        if ($user->role === 'citizen') {
            return $application->applicant_user_id === $user->id;
        }

        return $user->role === 'admin' || PassportOfficeEmployee::where('office_id', $application->office_id)
            ->where('user_id', $user->id)->where('is_active', true)
            ->where(fn ($query) => $query->where('can_review', true)->orWhere('can_approve', true)
                ->orWhere('can_issue', true)->orWhere('can_deliver', true)->orWhere('can_view_reports', true))
            ->exists();
    }

    public function operate(User $user, PassportApplication $application, string $permission): bool
    {
        return $user->role === 'employee' && $this->view($user, $application)
            && in_array($permission, ['can_review', 'can_approve', 'can_issue', 'can_deliver'], true)
            && PassportOfficeEmployee::where('office_id', $application->office_id)->where('user_id', $user->id)
                ->where('is_active', true)->where($permission, true)->exists();
    }
}
