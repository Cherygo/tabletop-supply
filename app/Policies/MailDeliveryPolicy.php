<?php

namespace App\Policies;

use App\Models\User;

class MailDeliveryPolicy extends CataloguePolicy
{
    public function create(User $user): bool
    {
        return false;
    }
}
