<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { formatDateTime } from '@/lib/datetime';

    let { email, scheduled_at }: { email: string; scheduled_at: string } = $props();

    let cancelling = $state(false);

    function cancel() {
        router.post('/account/deletion/cancel', {}, {
            onStart: () => (cancelling = true),
            onFinish: () => (cancelling = false),
        });
    }
</script>

<svelte:head>
    <title>Akun menunggu dihapus</title>
</svelte:head>

<main class="mx-auto grid max-w-md gap-4 px-4 py-16">
    <h1 class="text-2xl font-semibold text-neutral-900">Akun ini akan dihapus</h1>
    <p class="text-sm text-neutral-700">
        Akun <strong class="font-medium text-neutral-900">{email}</strong> dinonaktifkan dan akan dihapus permanen pada
        <strong class="font-medium text-neutral-900">{formatDateTime(scheduled_at)}</strong>.
    </p>
    <p class="text-sm text-neutral-700">Batalkan bila Anda masih ingin memakainya. Data Anda belum berubah.</p>
    <div class="flex flex-wrap items-center gap-4">
        <button type="button" onclick={cancel} disabled={cancelling}
            class="rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {cancelling ? 'Membatalkan…' : 'Batalkan penghapusan'}
        </button>
        <button type="button" onclick={() => router.post('/logout')} class="text-sm text-neutral-700 underline underline-offset-2">Keluar</button>
    </div>
</main>
