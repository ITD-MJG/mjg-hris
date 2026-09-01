<x-filament-panels::page>
    <div class="space-y-6">
        @forelse($this->roots as $root)
            <div class="border border-gray-200 dark:border-gray-700 rounded-xl p-4 bg-white dark:bg-gray-900">
                <div class="flex items-center gap-3">
                    <span class="h-9 w-9 rounded-full bg-primary-100 dark:bg-primary-900 text-primary-700 dark:text-primary-300 flex items-center justify-center font-semibold">
                        {{ strtoupper(substr($root->full_name, 0, 1)) }}
                    </span>
                    <div>
                        <p class="font-semibold text-gray-900 dark:text-white">{{ $root->full_name }}</p>
                        <p class="text-xs text-gray-500">{{ $root->position?->name }} · {{ $root->department?->name }}</p>
                    </div>
                </div>
                @if($root->reports->isNotEmpty())
                    <div class="mt-4 ml-4 pl-4 border-l border-gray-200 dark:border-gray-700 space-y-3">
                        @foreach($root->reports as $report)
                            <div class="flex items-center gap-3">
                                <span class="h-8 w-8 rounded-full bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 flex items-center justify-center font-semibold text-sm">
                                    {{ strtoupper(substr($report->full_name, 0, 1)) }}
                                </span>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $report->full_name }}</p>
                                    <p class="text-xs text-gray-500">{{ $report->position?->name }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <p class="text-gray-500 text-center py-12">No reporting structure found.</p>
        @endforelse
    </div>
</x-filament-panels::page>
