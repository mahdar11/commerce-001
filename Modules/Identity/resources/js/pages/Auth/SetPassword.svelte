<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';

    interface Props {
        token: string;
        email: string;
    }

    let { token, email }: Props = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post('/admin/password', { onFinish: () => $form.reset('password', 'password_confirmation') });
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<svelte:head>
    <title>Buat kata sandi admin</title>
</svelte:head>

<main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center gap-6 px-4 py-10">
    <header class="grid gap-1">
        <h1 class="text-2xl font-semibold text-neutral-900">Buat kata sandi admin</h1>
        <p class="text-sm text-neutral-600">Setelah disimpan, masuk ke panel admin dengan verifikasi dua langkah.</p>
    </header>

    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField id="email" name="email" label="Email" type="email" autocomplete="username" readonly required
            value={$form.email} error={$form.errors.email} />
        <FormField id="password" name="password" label="Kata sandi baru" type="password" autocomplete="new-password" required
            hint="Minimal 12 karakter, berisi huruf dan angka."
            value={$form.password} error={$form.errors.password} oninput={(event) => ($form.password = valueOf(event))} />
        <FormField id="password_confirmation" name="password_confirmation" label="Ulangi kata sandi baru" type="password"
            autocomplete="new-password" required
            value={$form.password_confirmation} oninput={(event) => ($form.password_confirmation = valueOf(event))} />
        <button type="submit" disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {$form.processing ? 'Menyimpan…' : 'Simpan kata sandi'}
        </button>
    </form>
</main>
