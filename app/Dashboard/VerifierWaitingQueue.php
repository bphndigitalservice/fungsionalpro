<?php

namespace App\Dashboard;

use App\Enums\PointSubmissionStatus;
use App\Enums\Verified;
use App\Models\Client;
use App\Models\ClientActivity;
use App\Models\ClientPointSubmission;
use App\Models\User;
use App\Models\VerifierAccess;
use Illuminate\Database\Eloquent\Builder;

final class VerifierWaitingQueue
{
    public function identityBase(User $user): Builder
    {
        return $this->constrainVerifierAccess(
            Client::query()
                ->with([
                    'identity',
                    'crole',
                    'croleLevel',
                    'agenciable',
                    'echelonable',
                    'note',
                ])
                ->where('is_profile_draft', false),
            $user,
        );
    }

    public function newIdentity(User $user): Builder
    {
        return $this->constrainNewIdentity($this->identityBase($user));
    }

    public function constrainNewIdentity(Builder $query): Builder
    {
        return $query
            ->where('is_verified', Verified::Unverified)
            ->whereDoesntHave('note', fn (Builder $note) => $note->whereNotNull('verifier_notes'));
    }

    public function activityBase(User $user): Builder
    {
        return $this->constrainVerifierAccess(
            ClientActivity::query()
                ->with('client.identity')
                ->join('clients', 'client_activities.client_id', '=', 'clients.id')
                ->select('client_activities.*'),
            $user,
        );
    }

    public function newActivity(User $user): Builder
    {
        return $this->constrainNewActivity($this->activityBase($user));
    }

    public function constrainNewActivity(Builder $query): Builder
    {
        return $query->whereNull('client_activities.is_verified');
    }

    public function pointSubmissionBase(User $user): Builder
    {
        return $this->constrainVerifierAccess(
            ClientPointSubmission::query()
                ->with([
                    'client.identity',
                    'client.agenciable',
                    'client.echelonable',
                ])
                ->join('clients', 'client_point_submissions.client_id', '=', 'clients.id')
                ->select('client_point_submissions.*'),
            $user,
        );
    }

    public function newPointSubmissions(User $user): Builder
    {
        return $this->constrainNewPointSubmissions($this->pointSubmissionBase($user));
    }

    public function constrainNewPointSubmissions(Builder $query): Builder
    {
        return $query->where('client_point_submissions.status', PointSubmissionStatus::Submitted);
    }

    private function constrainVerifierAccess(Builder $query, User $user): Builder
    {
        return $query->whereExists(function ($sub) use ($user): void {
            $sub->selectRaw('1')
                ->from('verifier_accesses as va')
                ->whereColumn('va.c_role_id', 'clients.c_role_id')
                ->where('va.user_id', $user->id);
            VerifierAccess::constrainMatchingClientAgency($sub, 'va');
        });
    }
}
