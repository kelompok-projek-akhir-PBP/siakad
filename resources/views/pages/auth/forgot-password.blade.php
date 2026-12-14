<x-layout.auth title="Lupa Password" heading="Lupa password?" subheading="Tulis email akunmu. Kami kirim tautan untuk membuat password baru.">
    <form action="{{ route('password.email') }}" method="POST" class="space-y-5">
        @csrf

        <x-ui.input name="email" type="email" label="Email" autocomplete="username" autofocus required icon="mail"/>
        <x-ui.button type="submit" size="lg" class="w-full">Kirim tautan</x-ui.button>

        <a href="{{ route('login') }}" class="flex items-center justify-center gap-1.5 text-sm font-medium text-fg-soft hover:text-fg">
            <x-lucide-arrow-left class="h-4 w-4" /> Kembali ke login
        </a>
    </form>
</x-layout.auth>
