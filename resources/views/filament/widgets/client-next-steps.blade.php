<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Tindakan Berikutnya</x-slot>

        @php($steps = $this->steps())

        @if ($steps === [])
            <div class="flex items-center gap-3 rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:bg-white/5 dark:text-gray-300">
                <x-filament::icon icon="heroicon-o-check-circle" class="h-5 w-5 text-success-600" />
                <span>Tidak Ada Tindakan Yang Menunggu.</span>
            </div>
        @else
            <ul class="space-y-2">
                @foreach ($steps as $step)
                    <li wire:key="next-step-{{ $step->key }}">
                        <a
                            href="{{ $step->url }}"
                            class="flex items-center gap-3 rounded-xl border border-gray-200 px-3 py-3 transition hover:border-primary-300 hover:bg-gray-50 dark:border-white/10 dark:hover:bg-white/5"
                        >
                            <span @class([
                                'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg',
                                'bg-warning-50 text-warning-600 dark:bg-warning-400/10 dark:text-warning-400' => $step->color === 'warning',
                                'bg-danger-50 text-danger-600 dark:bg-danger-400/10 dark:text-danger-400' => $step->color === 'danger',
                                'bg-info-50 text-info-600 dark:bg-info-400/10 dark:text-info-400' => $step->color === 'info',
                                'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => ! in_array($step->color, ['warning', 'danger', 'info'], true),
                            ])>
                                <x-filament::icon :icon="$this->iconFor($step->key)" class="h-5 w-5" />
                            </span>

                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-gray-950 dark:text-white">{{ $step->label }}</span>
                                @if (filled($step->detail))
                                    <span class="mt-0.5 block truncate text-sm text-gray-500 dark:text-gray-400">{{ $step->detail }}</span>
                                @endif
                            </span>

                            @if ($step->count !== null)
                                <x-filament::badge :color="$step->color">{{ $step->count }}</x-filament::badge>
                            @endif

                            <x-filament::icon icon="heroicon-m-chevron-right" class="h-5 w-5 shrink-0 text-gray-400" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
