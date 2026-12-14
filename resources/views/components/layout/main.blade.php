@props([
    'title' => '',
])

<x-layout.app :title="$title">
    <div class="flex min-h-screen bg-canvas font-sans transition-colors duration-200">
        <x-sidebar />
        <div class="flex-1 flex flex-col min-w-0">
            <x-navbar />
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="mx-auto w-full max-w-7xl">
                    {{ $slot }}
                </div>
            </main>
            <x-footer />
        </div>
    </div>
</x-layout.app>
