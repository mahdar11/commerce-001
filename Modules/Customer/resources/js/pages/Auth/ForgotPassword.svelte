<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import BackLink from '@/components/store/BackLink.svelte';
    import FormField from '@/components/FormField.svelte';
    import AuthLayout from '../../components/AuthLayout.svelte';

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

<AuthLayout title="Lupa kata sandi">
    {#snippet intro()}Masukkan email akun Anda. Kami kirim link untuk membuat kata sandi baru.{/snippet}

    {#if flash}
        <p role="status" class="rounded-control bg-success-soft px-4 py-3 text-sm text-success">{flash}</p>
    {/if}

    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField id="email" name="email" label="Email" type="email" autocomplete="email" required
            value={$form.email} error={$form.errors.email}
            oninput={(event) => ($form.email = (event.currentTarget as HTMLInputElement).value)} />
        <button type="submit" disabled={$form.processing} class="btn-primary w-full">
            {$form.processing ? 'Mengirim…' : 'Kirim link'}
        </button>
    </form>

    <BackLink href="/login" label="Kembali ke halaman masuk" />
</AuthLayout>
