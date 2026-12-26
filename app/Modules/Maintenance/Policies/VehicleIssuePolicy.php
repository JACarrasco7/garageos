<?php

namespace App\Modules\Maintenance\Policies;

use App\Models\User;
use App\Modules\Maintenance\Models\VehicleIssue;

class VehicleIssuePolicy
{
    public function view(User $user, VehicleIssue $issue): bool
    {
        return $this->owns($user, $issue);
    }

    public function update(User $user, VehicleIssue $issue): bool
    {
        return $this->owns($user, $issue);
    }

    public function delete(User $user, VehicleIssue $issue): bool
    {
        return $this->owns($user, $issue);
    }

    private function owns(User $user, VehicleIssue $issue): bool
    {
        return $issue->vehicle->garage->user_id === $user->id;
    }
}
