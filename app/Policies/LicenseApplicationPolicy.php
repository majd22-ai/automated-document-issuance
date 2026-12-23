<?php

namespace App\Policies;

use App\Models\LicenseApplication;
use App\Models\User;

class LicenseApplicationPolicy
{
    public function view(User $user, LicenseApplication $app): bool
    {
        return ($user->role === 'citizen' && (int) $app->user_id === (int) $user->id)
            || in_array($user->role, ['traffic_officer', 'license_head', 'admin'], true) && $user->is_active;
    }

    public function edit(User $user, LicenseApplication $app): bool
    {
        return $user->role === 'citizen' && (int) $app->user_id === (int) $user->id && $app->isEditableByCitizen();
    }

    public function review(User $user, LicenseApplication $app): bool
    {
        return $user->role === 'traffic_officer' && $user->is_active && $app->status === 'submitted';
    }

    public function decide(User $user, LicenseApplication $app): bool
    {
        return $user->role === 'license_head' && $user->is_active && $app->status === 'referred';
    }

    public function print(User $user, LicenseApplication $app): bool
    {
        return $this->view($user, $app) && $app->status !== 'draft';
    }
}
