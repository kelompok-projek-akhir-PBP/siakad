<x-layout.auth title="Password Baru" heading="Buat password baru" subheading="Isi password baru untuk akunmu.">
    <form action="{{ route('password.update') }}" method="POST" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-ui.input name="email" type="email" label="Email" value="{{ request('email') }}" autocomplete="username" required icon="mail"/>
        <x-ui.input name="password" type="password" label="Password baru" hint="Minimal 8 karakter." autocomplete="new-password" required icon="lock"/>
        <x-ui.input name="password_confirmation" type="password" label="Ulangi password baru" autocomplete="new-password" required icon="lock"/>

        <x-ui.button type="submit" size="lg" class="w-full">Simpan password</x-ui.button>
    </form>
</x-layout.auth>
