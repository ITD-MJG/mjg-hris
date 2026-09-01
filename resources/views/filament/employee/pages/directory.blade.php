<x-filament-panels::page>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($this->employees as $employee)
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
                <div class="flex items-center gap-4">
                    @if($employee->photo_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($employee->photo_path) }}"
                             alt="{{ $employee->full_name }}"
                             class="h-12 w-12 rounded-full object-cover">
                    @else
                        <div class="h-12 w-12 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-gray-500 dark:text-gray-300 font-semibold">
                            {{ strtoupper(substr($employee->full_name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-white">{{ $employee->full_name }}</h3>
                        <p class="text-sm text-gray-500">{{ $employee->position?->name }}</p>
                    </div>
                </div>
                <dl class="mt-4 text-sm space-y-1">
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Department</dt>
                        <dd class="text-gray-900 dark:text-white">{{ $employee->department?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Manager</dt>
                        <dd class="text-gray-900 dark:text-white">{{ $employee->manager?->full_name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Email</dt>
                        <dd class="text-gray-900 dark:text-white">{{ $employee->email ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        @empty
            <p class="text-gray-500 col-span-full text-center py-12">No active employees found.</p>
        @endforelse
    </div>
</x-filament-panels::page>
