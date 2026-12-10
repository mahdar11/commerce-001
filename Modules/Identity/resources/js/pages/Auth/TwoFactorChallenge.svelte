<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';

    const form = useForm({ code: '' });

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post('/admin/two-factor-challenge', {
            onFinish: () => $form.reset('code'),
        });
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<svelte:head>
    <title>Verifikasi 2FA</title>
</svelte:head>

<main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center gap-6 px-4 py-10">
    <header class="grid gap-1">
        <h1 class="text-2xl font-semibold text-neutral-900">Kode verifikasi</h1>
        <p class="text-sm text-neutral-600">Masukkan kode 6 digit dari aplikasi autentikator Anda.</p>
    </header>

    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField
            id="code"
            name="code"
            label="Kode 2FA"
            autocomplete="one-time-code"
            required
            value={$form.code}
            error={$form.errors.code}
            oninput={(event) => ($form.code = valueOf(event))}
        />

        <button
            type="submit"
            disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60"
        >
            Verifikasi
        </button>
    </form>
</main>
