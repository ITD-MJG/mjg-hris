<x-filament-panels::page>
    <div>
        <form wire:submit="search" class="flex gap-3 max-w-2xl">
            <input
                wire:model="term"
                type="text"
                placeholder="Search employees, departments, or documents (title, type, tag)…"
                class="flex-1 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-2 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-500"
            >
            <x-filament::button type="submit">Search</x-filament::button>
        </form>

        @if($term !== '')
            <div class="mt-8 space-y-8">
                <section>
                    <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">Employees ({{ collect($results['employees'])->count() }})</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse($results['employees'] as $employee)
                            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $employee->full_name }}</p>
                                <p class="text-sm text-gray-500">{{ $employee->position }} · {{ $employee->department }}</p>
                            </div>
                        @empty
                            <p class="text-gray-500 col-span-full">No employees found.</p>
                        @endforelse
                    </div>
                </section>

                <section>
                    <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">Documents ({{ collect($results['documents'])->count() }})</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse($results['documents'] as $document)
                            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $document->title }}</p>
                                <p class="text-sm text-gray-500">
                                    {{ $document->type }} · {{ $document->employee?->full_name }}
                                </p>
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @foreach($document->tags as $tag)
                                        <span class="text-xs bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 rounded-full px-2 py-0.5">{{ $tag }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-gray-500 col-span-full">No documents found you can view.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @else
            <p class="text-gray-500 mt-8">Type a term to search the directory and document metadata.</p>
        @endif
    </div>
</x-filament-panels::page>
