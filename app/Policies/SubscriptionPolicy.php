<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;

class SubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('subscriptions.view');
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $user->hasPermission('subscriptions.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('subscriptions.create');
    }

    public function renew(User $user, Subscription $subscription): bool
    {
        return $user->hasPermission('subscriptions.renew');
    }

    public function cancel(User $user, Subscription $subscription): bool
    {
        return $user->hasPermission('subscriptions.cancel');
    }

    public function update(User $user, Subscription $subscription): bool
    {
        return $user->hasPermission('subscriptions.update');
    }
}
