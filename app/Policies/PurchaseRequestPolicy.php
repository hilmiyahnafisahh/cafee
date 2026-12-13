<?php

namespace App\Policies;

use App\Models\PurchaseRequest;
use App\Models\User;

class PurchaseRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isEmployee();
    }

    public function view(User $user, PurchaseRequest $request): bool
    {
        return $request->requester_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isEmployee();
    }

    /** Pengaju hanya bisa mengubah selama masih "submitted". */
    public function update(User $user, PurchaseRequest $request): bool
    {
        return $request->requester_id === $user->id && $request->status === 'submitted';
    }

    public function delete(User $user, PurchaseRequest $request): bool
    {
        return $this->update($user, $request);
    }

    /** Approve/reject: owner saja, dan bukan pengajuan miliknya sendiri. */
    public function approve(User $user, PurchaseRequest $request): bool
    {
        return $user->isOwner() && $request->requester_id !== $user->id && $request->status === 'submitted';
    }

    public function complete(User $user, PurchaseRequest $request): bool
    {
        return $request->status === 'approved' && ($user->isOwner() || $request->requester_id === $user->id);
    }
}
