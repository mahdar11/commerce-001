<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';

    interface Props {
        qrCodeSvg: string;
        setupKey: string;
    }

    let { qrCodeSvg, setupKey }: Props = $props();

    const form = useForm({ code: '' });

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post('/admin/user/confirmed-two-factor-authentication', {
            onFinish: () => $form.reset('code'),
        });
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<svelte:head>
    <title>Aktifkan 2FA</title>
</svelte:head>

<main class="mx-auto flex min-h-screen max-w-md flex-col justify-center gap-6 px-4 py-10">
    <header class="grid gap-1">
        <h1 class="text-2xl font-semibold text-neutral-900">Aktifkan 2FA</h1>
        <p class="text-sm text-neutral-600">
            Panel admin wajib memakai verifikasi dua langkah. Pindai kode QR berikut dengan aplikasi autentikator,
            lalu masukkan kode 6 digit untuk mengonfirmasi.
        </p>
    </header>

    <!-- SVG dihasilkan server oleh Fortify dari secret milik admin sendiri. -->
    <!-- eslint-disable-next-line svelte/no-at-html-tags -->
    <div class="w-48 rounded-md bg-white p-3" aria-label="Kode QR 2FA">{@html qrCodeSvg}</div>

    <p class="text-sm text-neutral-700">
        Atau masukkan kunci manual: <code class="font-mono break-all">{setupKey}</code>
    </p>

    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField
            id="code"
            name="code"
            label="Kode 6 digit"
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
            Konfirmasi 2FA
        </button>
    </form>
</main>
