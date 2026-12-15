<x-layouts.guest title="Masuk">
    <h1 class="mb-4 text-lg font-semibold">Masuk</h1>

    @if (session('success'))
        <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4" data-once>
        @csrf
        <x-field label="Username" name="username">
            <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                   autocomplete="username" autocapitalize="none" class="input @error('username') input-invalid @enderror">
        </x-field>
        <x-field label="Password" name="password">
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
        </x-field>
        <button type="submit" class="btn-primary w-full">Masuk</button>
    </form>

    <div class="mt-4 text-center">
        <a href="{{ route('password.forgot') }}" class="text-sm font-medium text-red-700 underline">Lupa password?</a>
    </div>
</x-layouts.guest>
