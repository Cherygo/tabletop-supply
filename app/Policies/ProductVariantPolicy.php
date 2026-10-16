<?php

namespace App\Policies;

use App\Models\ProductVariant;
use App\Models\User;

class ProductVariantPolicy extends CataloguePolicy
{
    public function adjustStock(User $user, ProductVariant $variant): bool
    {
        return $user->is_admin;
    }
}
