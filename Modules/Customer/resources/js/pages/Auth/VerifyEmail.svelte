<script lang="ts">
    import { page, router } from '@inertiajs/svelte';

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

<main class="mx-auto flex min-h-screen max-w-md flex-col justify-center gap-4 px-4 py-10">
    <h1 class="text-2xl font-semibold text-neutral-900">Cek email Anda</h1>
    <p class="text-sm text-neutral-700">
        Kami sudah mengirim link verifikasi ke email Anda. Klik link itu untuk mengaktifkan akun. Tidak ada di kotak masuk?
        Cek folder Spam atau Promosi.
    </p>
    {#if flash}
        <p role="status" class="rounded-md bg-green-50 px-3 py-2 text-sm text-green-800">{flash}</p>
    {/if}
    <button type="button" onclick={resend} disabled={sending}
        class="justify-self-start rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
        {sending ? 'Mengirim…' : 'Kirim ulang link'}
    </button>
</main>
