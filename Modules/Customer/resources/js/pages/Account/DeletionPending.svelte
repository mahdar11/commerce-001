<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { formatDateTime } from '@/lib/datetime';
    import AuthLayout from '../../components/AuthLayout.svelte';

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

<AuthLayout title="Akun ini akan dihapus">
    <p class="text-sm text-on-surface-variant">
        Akun <strong class="font-medium text-on-surface">{email}</strong> dinonaktifkan dan akan dihapus permanen pada
        <strong class="font-medium text-on-surface">{formatDateTime(scheduled_at)}</strong>.
    </p>
    <p class="text-sm text-on-surface-variant">Batalkan bila Anda masih ingin memakainya. Data Anda belum berubah.</p>
    <div class="flex flex-wrap items-center gap-4">
        <button type="button" onclick={cancel} disabled={cancelling} class="btn-primary">
            {cancelling ? 'Membatalkan…' : 'Batalkan penghapusan'}
        </button>
        <button type="button" onclick={() => router.post('/logout')} class="text-sm text-on-surface-variant underline underline-offset-2">Keluar</button>
    </div>
</AuthLayout>
