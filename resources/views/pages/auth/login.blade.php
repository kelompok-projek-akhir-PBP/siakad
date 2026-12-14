<x-layout.auth title="Masuk" heading="Masuk" subheading="Pakai email dan password dari sekolah.">
    <form action="{{ route('login.post') }}" method="POST" class="space-y-5">
        @csrf

        <x-ui.input name="email" type="email" label="Email" autocomplete="username" autofocus required icon="mail"/>
        <x-ui.input name="password" type="password" label="Password" autocomplete="current-password" required icon="lock"/>

        <div class="flex items-center justify-between">
            <label for="remember" class="flex cursor-pointer select-none items-center gap-2 text-sm text-fg-soft">
                <input type="checkbox" name="remember" id="remember" class="h-4 w-4 rounded border-line-strong accent-primary">
                Ingat saya
            </label>
            <a href="{{ route('password.request') }}" class="text-sm font-medium text-primary hover:underline dark:text-primary-light">
                Lupa password?
            </a>
        </div>

        <x-ui.button type="submit" size="lg" class="w-full">Masuk</x-ui.button>
    </form>
    @if (class_exists(\Laravel\Socialite\Facades\Socialite::class))
        <div class="my-5 flex items-center gap-3 text-xs text-fg-muted">
            <span class="h-px flex-1 bg-line"></span> atau <span class="h-px flex-1 bg-line"></span>
        </div>

        <x-ui.button variant="outline" :href="route('login.google')" size="lg" class="w-full">
            Masuk dengan Google
        </x-ui.button>
    @endif
</x-layout.auth>
