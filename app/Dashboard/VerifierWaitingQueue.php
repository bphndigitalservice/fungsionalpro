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
use Illuminate\Database\Query\JoinClause;

final class VerifierWaitingQueue
{
    public function identityBase(User $user): Builder
    {
        return Client::query()
            ->with([
                'identity',
                'crole',
                'croleLevel',
                'agenciable',
                'echelonable',
                'note',
            ])
            ->where('is_profile_draft', false)
            ->joinSub($this->access($user), 'va', function (JoinClause $join): void {
                VerifierAccess::joinClientAgencyMatch($join);
            })
            ->select('clients.*');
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
        return ClientActivity::query()
            ->with('client.identity')
            ->join('clients', 'client_activities.client_id', '=', 'clients.id')
            ->joinSub($this->access($user), 'va', function (JoinClause $join): void {
                VerifierAccess::joinClientAgencyMatch($join);
            })
            ->select('client_activities.*');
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
        $query = ClientPointSubmission::query()
            ->with([
                'client.identity',
                'client.agenciable',
                'client.echelonable',
            ])
            ->join('clients', 'client_point_submissions.client_id', '=', 'clients.id')
            ->joinSub($this->access($user), 'va', function (JoinClause $join): void {
                VerifierAccess::joinClientAgencyMatch($join);
            })
            ->select('client_point_submissions.*');

        if ($query->getConnection()->getDriverName() === 'pgsql') {
            $query->distinct('client_point_submissions.id');
        } else {
            $query->distinct();
        }

        return $query;
    }

    public function newPointSubmissions(User $user): Builder
    {
        return $this->constrainNewPointSubmissions($this->pointSubmissionBase($user));
    }

    public function constrainNewPointSubmissions(Builder $query): Builder
    {
        return $query->where('client_point_submissions.status', PointSubmissionStatus::Submitted);
    }

    private function access(User $user): Builder
    {
        return VerifierAccess::query()->where('user_id', $user->id);
    }
}
