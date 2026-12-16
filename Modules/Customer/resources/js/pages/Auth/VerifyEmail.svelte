<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import AuthLayout from '../../components/AuthLayout.svelte';

    let sending = $state(false);
    let flash = $derived(($page.props as { flash?: { success?: string | null } }).flash?.success ?? null);

    function resend() {
        router.post('/email/verification-notification', {}, {
            onStart: () => (sending = true),
            onFinish: () => (sending = false),
        });
    }
</script>

<svelte:head>
    <title>Verifikasi email</title>
</svelte:head>

<AuthLayout title="Cek email Anda">
    {#snippet intro()}Kami sudah mengirim link verifikasi ke email Anda. Klik link itu untuk mengaktifkan akun. Tidak ada di kotak masuk? Cek folder Spam atau Promosi.{/snippet}

    {#if flash}
        <p role="status" class="rounded-control bg-success-soft px-4 py-3 text-sm text-success">{flash}</p>
    {/if}
    <button type="button" onclick={resend} disabled={sending}
        class="justify-self-start btn-primary">
        {sending ? 'Mengirim…' : 'Kirim ulang link'}
    </button>
</AuthLayout>
