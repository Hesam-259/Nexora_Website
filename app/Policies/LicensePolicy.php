<?php

namespace App\Policies;

use App\Models\License;
use App\Models\User;

class LicensePolicy
{
    public function view(User $user, License $license): bool
    {
        return $license->user_id === $user->id || $user->hasPermission('licenses.view');
    }

    public function download(User $user, License $license): bool
    {
        return $license->user_id === $user->id && $license->isValid();
    }
}
