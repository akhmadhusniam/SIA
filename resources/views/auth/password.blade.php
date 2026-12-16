<x-layout title="Ganti Password">
    <form class="kartu" method="post" action="{{ route('password.update') }}" style="max-width: 420px; display: grid; gap: 1rem">
        @csrf
        @method('put')
        @if (auth()->user()->harus_ganti_password)
            <p>Ganti password awal Anda sebelum melanjutkan.</p>
        @endif
        <x-input name="password_lama" label="Password lama" type="password" required autocomplete="current-password" />
        <x-input name="password" label="Password baru (minimal 8 karakter)" type="password" required minlength="8" autocomplete="new-password" />
        <x-input name="password_confirmation" label="Ulangi password baru" type="password" required autocomplete="new-password" />
        <button>Simpan password</button>
    </form>
</x-layout>
