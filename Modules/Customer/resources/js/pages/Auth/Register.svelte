<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';
    import GoogleSignIn from '../../components/GoogleSignIn.svelte';
    import LegalConsent from '../../components/LegalConsent.svelte';
    import AuthLayout from '../../components/AuthLayout.svelte';

    let { google_login = false }: { google_login?: boolean } = $props();
    let googleError = $derived(($page.props as { errors?: Record<string, string> }).errors?.google ?? null);

    const form = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '' });

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post('/register', { onFinish: () => $form.reset('password', 'password_confirmation') });
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<svelte:head>
    <title>Daftar</title>
</svelte:head>

<AuthLayout title="Buat akun">
    {#snippet intro()}Sudah punya akun? <Link href="/login" class="font-semibold text-primary underline underline-offset-2">Masuk</Link>{/snippet}

    {#if google_login}
        <GoogleSignIn label="Daftar dengan Google" error={googleError} />
    {/if}

    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField id="name" name="name" label="Nama lengkap" autocomplete="name" required
            value={$form.name} error={$form.errors.name} oninput={(event) => ($form.name = valueOf(event))} />
        <FormField id="email" name="email" label="Email" type="email" autocomplete="email" required
            value={$form.email} error={$form.errors.email} oninput={(event) => ($form.email = valueOf(event))} />
        <FormField id="phone" name="phone" label="Nomor HP (opsional)" type="tel" autocomplete="tel" hint="Untuk kabar pengiriman, mis. 081234567890."
            value={$form.phone} error={$form.errors.phone} oninput={(event) => ($form.phone = valueOf(event))} />
        <FormField id="password" name="password" label="Kata sandi" type="password" autocomplete="new-password" required
            hint="Minimal 8 karakter, berisi huruf dan angka."
            value={$form.password} error={$form.errors.password} oninput={(event) => ($form.password = valueOf(event))} />
        <FormField id="password_confirmation" name="password_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" required
            value={$form.password_confirmation} oninput={(event) => ($form.password_confirmation = valueOf(event))} />

        <button type="submit" disabled={$form.processing} class="btn-primary w-full">
            {$form.processing ? 'Memproses…' : 'Daftar'}
        </button>
    </form>

    <LegalConsent />
</AuthLayout>
