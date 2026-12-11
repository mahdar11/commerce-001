<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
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

<main class="mx-auto grid max-w-2xl gap-6 px-4 py-10">
    <header class="grid gap-2">
        <Link href="/account" class="justify-self-start text-sm text-neutral-700 underline underline-offset-2">Kembali ke akun</Link>
        <h1 class="text-2xl font-semibold text-neutral-900">Hapus akun</h1>
    </header>

    {#if flash}
        <p role="status" class="rounded-md bg-green-50 px-3 py-2 text-sm text-green-800">{flash}</p>
    {/if}

    <ul class="grid list-disc gap-2 pl-5 text-sm text-neutral-800">
        <li>Akun langsung nonaktif. Anda punya 3 hari untuk masuk lagi dan membatalkan.</li>
        <li>Setelah 3 hari, nama, email, nomor HP, alamat, wishlist, dan keranjang Anda dihapus permanen.</li>
        <li>Harga dan pengajuan reseller ikut hilang.</li>
        <li>Catatan pesanan yang pernah dibayar tetap kami simpan 10 tahun untuk pembukuan, lalu nama, telepon, dan alamat di dalamnya dihapus. Simpan dulu invoice yang Anda perlukan.</li>
    </ul>

    {#if blockers.length > 0}
        <DeletionBlockers {blockers} />
    {:else}
        <div class="grid gap-3">
            <p class="text-sm text-neutral-700">Untuk memastikan ini benar Anda, kami kirim link konfirmasi ke email.</p>
            <button type="button" onclick={send} disabled={sending}
                class="justify-self-start rounded-md border border-red-700 px-4 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50 disabled:opacity-60">
                {sending ? 'Mengirim…' : `Kirim link ke ${email}`}
            </button>
        </div>
    {/if}
</main>
