<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                Status Sistem
            </h2>
            <x-filament::button size="sm" color="gray" wire:click="refresh">
                <x-heroicon-m-arrow-path class="w-4 h-4 mr-1" /> Refresh
            </x-filament::button>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">

            {{-- Status GeoServer --}}
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 flex items-center gap-4">
                <div @class([
                    'w-3 h-3 rounded-full flex-shrink-0',
                    'bg-green-500' => $isOnline,
                    'bg-red-500' => !$isOnline,
                ])></div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">GeoServer</p>
                    <p @class([
                        'text-sm font-semibold',
                        'text-green-600' => $isOnline,
                        'text-red-600' => !$isOnline,
                    ])>
                        {{ $isOnline ? 'Online' : 'Offline' }}
                    </p>
                </div>
            </div>

            {{-- Versi GeoServer --}}
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 flex items-center gap-4">
                <x-heroicon-o-cpu-chip class="w-6 h-6 text-blue-500 flex-shrink-0" />
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Versi GeoServer</p>
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $version }}</p>
                </div>
            </div>

            {{-- URL GeoServer --}}
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 flex items-center gap-4">
                <x-heroicon-o-link class="w-6 h-6 text-gray-400 flex-shrink-0" />
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">URL GeoServer</p>
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-100 truncate">{{ $url }}</p>
                </div>
            </div>

        </div>
    </x-filament::section>
</x-filament-widgets::widget>
