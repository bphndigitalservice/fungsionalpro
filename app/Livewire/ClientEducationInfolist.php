<?php

namespace App\Livewire;

use App\Infolists\Components\MinioFileEntry;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Concerns\InteractsWithInfolists;
use Filament\Infolists\Contracts\HasInfolists;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\Section;
use App\Models\Client;
use App\Services\ClientAccessService;
use Hugomyb\FilamentMediaAction\Infolists\Components\Actions\MediaAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class ClientEducationInfolist extends Component implements HasForms, HasInfolists
{
    use InteractsWithInfolists;
    use InteractsWithForms;

    public ?Client $record = null;

    public function mount(?Client $record = null): void
    {
        if ($record !== null) {
            $user = auth()->user();
            abort_unless($user !== null && app(ClientAccessService::class)->canAccess($user, $record), 403);
        }

        $this->record = $record;
    }

    public function educationInfolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->record($this->record)
            ->schema([
                Section::make('Riwayat Pendidikan')
                    ->schema([
                        RepeatableEntry::make('educations')
                            ->schema([
                                TextEntry::make('level')->label('Jenjang'),
                                TextEntry::make('program_name')->label('Jurusan'),
                                TextEntry::make('university_name')->label('Sekolah/Universitas'),

                                TextEntry::make('certificate_date')
                                    ->label('Tanggal Ijazah')
                                    ->date('d F Y'),

                                MinioFileEntry::make('certificate')->label('Ijazah'),

                                MinioFileEntry::make('title_inclusion_file')
                                    ->label('Lembar Pencantuman Gelar')
                                    ->placeholder('Tidak ada file pencantuman gelar')
                                    ->hidden(fn ($record) => empty($record?->title_inclusion_file)),
                            ])
                            ->columns(2),
                    ]),
            ]);
    }

    public function render()
    {
        return view('livewire.client-education-infolist');
    }
}
