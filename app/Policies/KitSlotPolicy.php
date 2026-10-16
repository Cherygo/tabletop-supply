<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class KitSlotPolicy extends CataloguePolicy
{
    public function delete(User $user, Model $record): bool
    {
        return $user->is_admin;
    }
}
