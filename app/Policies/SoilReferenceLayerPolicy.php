<?php

namespace App\Policies;

use App\Models\SoilReferenceLayer;
use App\Models\User;

/**
 * Soil and land-suitability maps are managed like municipality boundaries: the
 * System Owner for any province and a Super Administrator for their own province.
 * Parcel pages read active layers through the already-authorized parcel instead.
 */
class SoilReferenceLayerPolicy
{
    public function before(User $user): ?bool
    {
        if (! $user->isActive() || ! $user->hasAnyRole(User::ROLES)) {
            return false;
        }

        if ($user->isProvincialVeterinaryOffice() || $user->isGisEvaluator() || $user->isVisitor()) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return ($user->isSystemOwner() || $user->isSuperAdmin()) && $user->hasUsableScope();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** Upload target check: the System Owner may choose any province, a Super Administrator only their own. */
    public function createForProvince(User $user, int $provinceId): bool
    {
        return $this->create($user) && $this->managesProvince($user, $provinceId);
    }

    public function view(User $user, SoilReferenceLayer $layer): bool
    {
        return $this->viewAny($user) && $this->managesProvince($user, (int) $layer->province_id);
    }

    public function update(User $user, SoilReferenceLayer $layer): bool
    {
        return $this->view($user, $layer);
    }

    public function activate(User $user, SoilReferenceLayer $layer): bool
    {
        return $this->update($user, $layer);
    }

    public function deactivate(User $user, SoilReferenceLayer $layer): bool
    {
        return $this->update($user, $layer);
    }

    public function delete(User $user, SoilReferenceLayer $layer): bool
    {
        return $this->update($user, $layer);
    }

    private function managesProvince(User $user, int $provinceId): bool
    {
        return $provinceId > 0 && ($user->isSystemOwner()
            || ($user->isSuperAdmin() && $user->province_id !== null && (int) $user->province_id === $provinceId));
    }
}
