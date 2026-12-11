<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}BASO STOCK</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%23b91c1c'/%3E%3Cpath d='M9 12l7-4 7 4v8l-7 4-7-4z' fill='none' stroke='white' stroke-width='2' stroke-linejoin='round'/%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@php($user = auth()->user())

<div class="min-h-screen lg:flex">
    <aside id="main-nav" data-nav class="fixed inset-x-0 top-14 z-20 hidden max-h-[calc(100vh-3.5rem)] overflow-y-auto border-b border-gray-200 bg-white shadow-sm lg:sticky lg:top-0 lg:z-auto lg:flex lg:h-screen lg:max-h-none lg:w-64 lg:shrink-0 lg:flex-col lg:border-b-0 lg:border-r lg:shadow-none">
        <div class="hidden h-14 items-center border-b border-gray-200 px-5 text-lg font-bold text-red-700 lg:flex">BASO STOCK</div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-3" aria-label="Menu utama">
            @include('layouts.nav')
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-gray-200 bg-white px-4 md:px-8">
            <button type="button" class="btn-secondary btn-sm !px-2 lg:hidden" data-nav-toggle aria-expanded="false" aria-controls="main-nav" aria-label="Menu">
                <x-icon name="menu" />
            </button>
            <span class="font-semibold text-red-700 lg:hidden">BASO STOCK</span>

            @if ($activeBranch)
                <span class="hidden truncate text-sm font-medium text-gray-700 lg:inline">{{ $activeBranch->name }}</span>
            @endif

            <div class="ml-auto">
                <x-profile-menu :user="$user" />
            </div>
        </header>

        <main class="min-w-0 flex-1 px-4 py-5 md:px-8 md:py-8">
            <div class="mx-auto max-w-6xl">
                @if ($branchOptions->isNotEmpty())
                    <form method="POST" action="{{ route('branch.switch') }}" class="mb-5 flex flex-wrap items-center gap-2">
                        @csrf
                        <label for="branch-switch" class="text-sm font-medium text-gray-800">Cabang</label>
                        <select id="branch-switch" name="branch" class="input !w-auto min-w-48" data-autosubmit>
                            <option value="all" @selected(! $activeBranch)>Semua Cabang</option>
                            @foreach ($branchOptions as $branch)
                                <option value="{{ $branch->id }}" @selected($activeBranch?->id === $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        <noscript><button class="btn-secondary btn-sm">Pilih</button></noscript>
                    </form>
                @endif

                <div class="mb-4 space-y-3 empty:hidden">
                    @if (session('success')) <x-alert type="success">{{ session('success') }}</x-alert> @endif
                    @if (session('error')) <x-alert type="error">{{ session('error') }}</x-alert> @endif
                    @if (session('temp_password'))
                        <x-alert type="warning">
                            Password sementara (hanya tampil sekali, catat sekarang):
                            <code class="ml-1 select-all rounded border border-amber-700 bg-white px-2 py-0.5 font-mono text-base font-semibold text-gray-900">{{ session('temp_password') }}</code>
                        </x-alert>
                    @endif
                </div>

                {{ $slot }}
            </div>
        </main>
    </div>
</div>
</body>
</html>
