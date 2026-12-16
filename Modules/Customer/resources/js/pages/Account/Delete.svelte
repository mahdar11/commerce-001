<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import BackLink from '@/components/store/BackLink.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import DeletionBlockers from '../../components/DeletionBlockers.svelte';

    let { email, blockers }: { email: string; blockers: string[] } = $props();

    let sending = $state(false);
    let flash = $derived(($page.props as { flash?: { success?: string | null } }).flash?.success ?? null);

    function send() {
        router.post('/account/delete', {}, {
            preserveScroll: true,
            onStart: () => (sending = true),
            onFinish: () => (sending = false),
        });
    }
</script>

<svelte:head>
    <title>Hapus akun</title>
</svelte:head>

<StoreLayout>
    <main class="mx-auto grid w-full max-w-2xl gap-6">
        <header class="grid gap-2">
            <BackLink href="/account" label="Akun saya" />
            <h1 class="text-headline-mobile text-on-surface sm:text-headline">Hapus akun</h1>
        </header>

        {#if flash}
            <p role="status" class="rounded-control bg-success-soft px-4 py-3 text-sm text-success">{flash}</p>
        {/if}

        <ul class="grid list-disc gap-2 pl-5 text-sm text-on-surface">
            <li>Akun langsung nonaktif. Anda punya 3 hari untuk masuk lagi dan membatalkan.</li>
            <li>Setelah 3 hari, nama, email, nomor HP, alamat, wishlist, dan keranjang Anda dihapus permanen.</li>
            <li>Harga dan pengajuan reseller ikut hilang.</li>
            <li>Catatan pesanan yang pernah dibayar tetap kami simpan 10 tahun untuk pembukuan, lalu nama, telepon, dan alamat di dalamnya dihapus. Simpan dulu invoice yang Anda perlukan.</li>
        </ul>

        {#if blockers.length > 0}
            <DeletionBlockers {blockers} />
        {:else}
            <div class="grid gap-3">
                <p class="text-sm text-on-surface-variant">Untuk memastikan ini benar Anda, kami kirim link konfirmasi ke email.</p>
                <button type="button" onclick={send} disabled={sending}
                    class="justify-self-start rounded-control border border-red-700 px-4 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50 disabled:opacity-60">
                    {sending ? 'Mengirim…' : `Kirim link ke ${email}`}
                </button>
            </div>
        {/if}
</main>
</StoreLayout>
