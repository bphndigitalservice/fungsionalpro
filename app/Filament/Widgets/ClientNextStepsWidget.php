<?php

namespace App\Filament\Widgets;

use App\Dashboard\DashboardWorkQueue;
use App\Dashboard\WorkQueueItem;
use App\Enums\SystemRole;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class ClientNextStepsWidget extends Widget
{
    use HasWidgetShield;

    protected static string $view = 'filament.widgets.client-next-steps';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        if ($user === null || ! $user->can(static::getPermissionName())) {
            return false;
        }

        return $user->hasSystemRole(SystemRole::Client) || $user->isActiveCalonJf();
    }

    /**
     * @return list<WorkQueueItem>
     */
    public function steps(): array
    {
        $user = Filament::auth()->user();

        if ($user === null) {
            return [];
        }

        return app(DashboardWorkQueue::class)->clientSteps($user);
    }

    public function iconFor(string $key): string
    {
        return match ($key) {
            'profile-draft' => 'heroicon-o-pencil-square',
            'identity-rejected', 'kegiatan-rejected' => 'heroicon-o-x-circle',
            'identity-waiting' => 'heroicon-o-clock',
            'education-missing' => 'heroicon-o-academic-cap',
            'ak-revise' => 'heroicon-o-document-text',
            'ukom' => 'heroicon-o-clipboard-document-check',
            default => 'heroicon-o-arrow-right-circle',
        };
    }
}
