<x-filament-widgets::widget>
    <x-filament::section heading="Recent Activity" icon="heroicon-o-clock" collapsible>
        <div class="space-y-4">
            @forelse($this->getActivities() as $activity)
                <div class="flex items-start gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-800/50">
                    <div @class([
                        'flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center',
                        'bg-blue-100 dark:bg-blue-900/30' => $activity['color'] === 'info',
                        'bg-green-100 dark:bg-green-900/30' => $activity['color'] === 'success',
                        'bg-red-100 dark:bg-red-900/30' => $activity['color'] === 'danger',
                        'bg-emerald-100 dark:bg-emerald-900/30' => $activity['color'] === 'primary',
                        'bg-amber-100 dark:bg-amber-900/30' => $activity['color'] === 'warning',
                    ])>
                        <x-filament::icon
                            :icon="$activity['icon']"
                            @class([
                                'w-5 h-5',
                                'text-blue-600 dark:text-blue-400' => $activity['color'] === 'info',
                                'text-green-600 dark:text-green-400' => $activity['color'] === 'success',
                                'text-red-600 dark:text-red-400' => $activity['color'] === 'danger',
                                'text-emerald-600 dark:text-emerald-400' => $activity['color'] === 'primary',
                                'text-amber-600 dark:text-amber-400' => $activity['color'] === 'warning',
                            ])
                        />
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                            {{ $activity['title'] }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                            {{ $activity['description'] }}
                        </p>
                    </div>
                    <div class="flex-shrink-0">
                        <span class="text-xs text-gray-400 dark:text-gray-500">
                            {{ $activity['time']?->diffForHumans() ?? 'N/A' }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-gray-400 dark:text-gray-500">
                    <x-filament::icon icon="heroicon-o-inbox" class="w-12 h-12 mx-auto mb-2" />
                    <p>No recent activity</p>
                </div>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
