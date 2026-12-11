<script lang="ts">
    import { Link, useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';

    let { profile }: { profile: { name: string; email: string; phone: string | null } } = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm({ name: profile.name, phone: profile.phone ?? '' });
    const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });

    function saveProfile(event: SubmitEvent) {
        event.preventDefault();
        $form.put('/account/profile', { preserveScroll: true });
    }

    function savePassword(event: SubmitEvent) {
        event.preventDefault();
        $passwordForm.put('/account/password', { preserveScroll: true, onFinish: () => $passwordForm.reset() });
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }

    const button = 'justify-self-start rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60';
</script>

<svelte:head>
    <title>Profil</title>
</svelte:head>

<main class="mx-auto grid max-w-md gap-8 px-4 py-10">
    <header class="grid gap-2">
        <Link href="/account" class="justify-self-start text-sm text-neutral-700 underline underline-offset-2">Kembali ke akun</Link>
        <h1 class="text-2xl font-semibold text-neutral-900">Profil</h1>
    </header>

    <form class="grid gap-4" onsubmit={saveProfile} novalidate aria-label="Profil">
        <FormField id="name" name="name" label="Nama lengkap" autocomplete="name" required
            value={$form.name} error={$form.errors.name} oninput={(event) => ($form.name = valueOf(event))} />
        <FormField id="email" name="email" label="Email" type="email" readonly value={profile.email} hint="Email belum bisa diubah." />
        <FormField id="phone" name="phone" label="Nomor HP (opsional)" type="tel" autocomplete="tel" hint="Untuk kabar pengiriman, mis. 081234567890."
            value={$form.phone} error={$form.errors.phone} oninput={(event) => ($form.phone = valueOf(event))} />
        <button type="submit" disabled={$form.processing} class={button}>{$form.processing ? 'Menyimpan…' : 'Simpan profil'}</button>
    </form>

    <form class="grid gap-4 border-t border-neutral-200 pt-8" onsubmit={savePassword} novalidate aria-labelledby="judul-kata-sandi">
        <div class="grid gap-1">
            <h2 id="judul-kata-sandi" class="text-lg font-semibold text-neutral-900">Ganti kata sandi</h2>
            <p class="text-sm text-neutral-600">Mendaftar dengan Google dan belum punya kata sandi? Keluar dulu, lalu pilih "Lupa kata sandi" di halaman masuk.</p>
        </div>
        <FormField id="current_password" name="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" required
            value={$passwordForm.current_password} error={$passwordForm.errors.current_password}
            oninput={(event) => ($passwordForm.current_password = valueOf(event))} />
        <FormField id="password" name="password" label="Kata sandi baru" type="password" autocomplete="new-password" required
            hint="Minimal 8 karakter, berisi huruf dan angka."
            value={$passwordForm.password} error={$passwordForm.errors.password} oninput={(event) => ($passwordForm.password = valueOf(event))} />
        <FormField id="password_confirmation" name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" required
            value={$passwordForm.password_confirmation} oninput={(event) => ($passwordForm.password_confirmation = valueOf(event))} />
        <button type="submit" disabled={$passwordForm.processing} class={button}>{$passwordForm.processing ? 'Menyimpan…' : 'Ganti kata sandi'}</button>
    </form>
</main>
