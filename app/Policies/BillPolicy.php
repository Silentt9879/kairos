<?php

namespace App\Policies;

use App\Models\Bill;
use App\Models\User;

class BillPolicy
{
    /**
     * Users can only see their own bills.
     */
    public function view(User $user, Bill $bill): bool
    {
        return $bill->user_id === $user->id;
    }

    /**
     * Users can only change their own bills.
     */
    public function update(User $user, Bill $bill): bool
    {
        return $bill->user_id === $user->id;
    }

    /**
     * Users can only delete their own bills.
     */
    public function delete(User $user, Bill $bill): bool
    {
        return $bill->user_id === $user->id;
    }
}
