<?php

namespace App\Policies;

use App\Models\LicenseExam;
use App\Models\User;
use App\Services\Licensing\Partners;

abstract class BaseExamPolicy
{
    abstract protected function type(): string;

    public function record(User $user): bool
    {
        return Partners::canRecord($user) && Partners::examTypeFor($user) === $this->type();
    }

    public function viewAny(User $user): bool
    {
        return (Partners::canRecord($user) || Partners::canManage($user)) && Partners::examTypeFor($user) === $this->type();
    }

    public function view(User $user, LicenseExam $exam): bool
    {
        return $this->viewAny($user) && Partners::sameScope($user, $exam);
    }

    public function approve(User $user, LicenseExam $exam): bool
    {
        return Partners::canRecord($user) && Partners::sameScope($user, $exam) && $exam->status === 'pending_approval';
    }

    public function manage(User $user, LicenseExam $exam): bool
    {
        return Partners::canManage($user) && Partners::sameScope($user, $exam);
    }
}
