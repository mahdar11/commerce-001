<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';

    const form = useForm({ email: '' });
    let flash = $derived(($page.props as { flash?: { success?: string | null } }).flash?.success ?? null);

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post('/forgot-password');
    }
</script>

<svelte:head>
    <title>Lupa kata sandi</title>
</svelte:head>

<main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center gap-6 px-4 py-10">
    <header class="grid gap-1">
        <h1 class="text-2xl font-semibold text-neutral-900">Lupa kata sandi</h1>
        <p class="text-sm text-neutral-600">Masukkan email akun Anda. Kami kirim link untuk membuat kata sandi baru.</p>
    </header>

    {#if flash}
        <p role="status" class="rounded-md bg-green-50 px-3 py-2 text-sm text-green-800">{flash}</p>
    {/if}

    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField id="email" name="email" label="Email" type="email" autocomplete="email" required
            value={$form.email} error={$form.errors.email}
            oninput={(event) => ($form.email = (event.currentTarget as HTMLInputElement).value)} />
        <button type="submit" disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {$form.processing ? 'Mengirim…' : 'Kirim link'}
        </button>
    </form>

    <Link href="/login" class="text-sm font-medium text-neutral-900 underline underline-offset-2">Kembali ke halaman masuk</Link>
</main>
