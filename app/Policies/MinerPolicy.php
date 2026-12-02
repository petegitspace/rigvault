<?php

namespace App\Policies;

use App\Models\Miner;
use App\Models\User;

class MinerPolicy
{
    public function view(User $user, Miner $miner): bool
    {
        return $user->getKey() === $miner->user_id;
    }

    public function updatePool(User $user, Miner $miner): bool
    {
        return $this->view($user, $miner);
    }
}
