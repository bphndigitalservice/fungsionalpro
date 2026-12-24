<?php

namespace App\Models;

use App\Enums\Acceptance;
use App\Enums\PointSubmissionPeriod;
use App\Enums\PointSubmissionStatus;
use App\Events\PointSubmissionAccepted;
use App\Events\PointSubmissionRejected;
use App\Models\Concern\BelongsToClient;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ClientPointSubmission extends Model
{
    use HasFactory, HasUlids;
    use BelongsToClient;

    protected $guarded = ['id'];


    protected $primaryKey = 'id';

    protected $casts = [
        'submission_type' => PointSubmissionPeriod::class,
        'status' => PointSubmissionStatus::class,
        'is_approved' => Acceptance::class,
        'x_skp2ak_conversions' => 'array',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ClientPointSubmissionFile::class);
    }

    public function bag(): BelongsTo
    {
        return $this->belongsTo(ClientPointSubmissionBag::class, 'submission_bag_id', 'id');
    }

    protected function unprocessedLabel(): string
    {
        return 'Menunggu Verifikasi';
    }

    private function prepareVerificationData(bool $isApproved): array
    {
        return [
            'is_approved' => $isApproved,
            'verifier_note' => null,
            'verified_at' => now(),
            'status' => PointSubmissionStatus::Verified->value,
        ];
    }

    public function verify(bool $accept, ?string $note): bool
    {
        if ($accept) {
            return $this->accept($note);
        }

        return $this->reject($note);
    }

    public function accept(?string $note): bool
    {
        $transitioned = DB::transaction(function () use ($note): bool {
            $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PointSubmissionStatus::Submitted) {
                return false;
            }

            $data = $this->prepareVerificationData(true);

            if (! is_null($note)) {
                $data['verifier_note'] = $note;
            }

            $locked->update($data);
            $this->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if (! $transitioned) {
            return false;
        }

        event(new PointSubmissionAccepted($this));

        return true;
    }

    public function reject(?string $note): bool
    {
        $verifierNote = $note ?? 'No reason provided';

        $transitioned = DB::transaction(function () use ($verifierNote): bool {
            $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PointSubmissionStatus::Submitted) {
                return false;
            }

            $data = $this->prepareVerificationData(false);
            $data['verifier_note'] = $verifierNote;
            unset($data['verified_at']);
            $data['status'] = PointSubmissionStatus::ShouldRevise;

            $locked->update($data);
            $this->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if (! $transitioned) {
            return false;
        }

        event(new PointSubmissionRejected($this, $verifierNote));

        return true;
    }
}
