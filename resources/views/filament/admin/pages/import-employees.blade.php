<x-filament-panels::page>
    <x-filament::section heading="Upload employee spreadsheet" description="Import employee records and login accounts from an Excel or CSV file. Duplicates are detected and excluded before you confirm.">
        {{ $this->form }}

        <div class="flex gap-3 mt-4">
            <x-filament::button wire:click="preview" color="primary">
                Preview import
            </x-filament::button>
            @if($hasFile)
                <x-filament::button wire:click="resetImport" color="gray">
                    Reset
                </x-filament::button>
            @endif
        </div>
    </x-filament::section>

    @if($hasFile)
        <div class="mt-6 space-y-6">
            @if(!empty($preview['errors']))
                <div class="bg-danger-50 dark:bg-danger-900/20 text-danger-700 dark:text-danger-300 rounded-xl border border-danger-200 p-4">
                    <strong>File could not be processed:</strong>
                    <ul class="list-disc list-inside mt-2">
                        @foreach($preview['errors'] as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-filament::section heading="Import review" description="Review before committing.">
                <div class="grid grid-cols-3 gap-4 mb-4">
                    <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4 text-center">
                        <p class="text-2xl font-bold text-green-700 dark:text-green-300">{{ collect($preview['rows'] ?? [])->count() }}</p>
                        <p class="text-sm text-gray-500">Ready to import</p>
                    </div>
                    <div class="bg-amber-50 dark:bg-amber-900/20 rounded-lg p-4 text-center">
                        <p class="text-2xl font-bold text-amber-700 dark:text-amber-300">{{ collect($preview['duplicates'] ?? [])->count() }}</p>
                        <p class="text-sm text-gray-500">Excluded duplicates</p>
                    </div>
                    <div class="bg-red-50 dark:bg-red-900/20 rounded-lg p-4 text-center">
                        <p class="text-2xl font-bold text-red-700 dark:text-red-300">{{ collect($preview['unmappable'] ?? [])->count() }}</p>
                        <p class="text-sm text-gray-500">Unmappable rows</p>
                    </div>
                </div>

                @if(collect($preview['duplicates'] ?? [])->isNotEmpty())
                    <div class="mt-4">
                        <h4 class="text-sm font-semibold text-gray-500 uppercase mb-2">Excluded probable duplicates</h4>
                        <ul class="text-sm text-gray-600 dark:text-gray-300 list-disc list-inside">
                            @foreach($preview['duplicates'] as $dup)
                                <li>{{ $dup['full_name'] }} ({{ $dup['email'] ?? 'no email' }})</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(collect($preview['unmappable'] ?? [])->isNotEmpty())
                    <div class="mt-4">
                        <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-2">Unmappable / invalid rows</h4>
                        <ul class="text-sm text-red-600 dark:text-red-300 list-disc list-inside">
                            @foreach($preview['unmappable'] as $row)
                                <li>{{ $row['full_name'] ?: '(unnamed)' }} — {{ implode('; ', $row['errors']) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(collect($preview['rows'] ?? [])->isNotEmpty())
                    <div class="mt-6">
                        <x-filament::button wire:click="confirm" color="success" class="w-full sm:w-auto">
                            Confirm and import {{ collect($preview['rows'])->count() }} record(s)
                        </x-filament::button>
                    </div>
                @else
                    <p class="text-gray-500 mt-4">No valid rows to import.</p>
                @endif
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
