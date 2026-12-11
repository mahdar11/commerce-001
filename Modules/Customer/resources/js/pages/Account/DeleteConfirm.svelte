<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import DeletionBlockers from '../../components/DeletionBlockers.svelte';

    interface Props {
        email: string;
        blockers: string[];
        /** URL bertanda tangan dari email. */
        action: string;
    }

    let { email, blockers, action }: Props = $props();

    let deleting = $state(false);

    function remove() {
        router.delete(action, {
            onStart: () => (deleting = true),
            onFinish: () => (deleting = false),
        });
    }
</script>

<svelte:head>
    <title>Konfirmasi hapus akun</title>
</svelte:head>

<main class="mx-auto grid max-w-md gap-4 px-4 py-16">
    <h1 class="text-2xl font-semibold text-neutral-900">Hapus akun ini?</h1>

    {#if blockers.length > 0}
        <DeletionBlockers {blockers} />
    {:else}
        <p class="text-sm text-neutral-700">Akun <strong class="font-medium text-neutral-900">{email}</strong> langsung nonaktif dan dihapus permanen dalam 3 hari. Selama itu Anda bisa masuk lagi untuk membatalkan.</p>
        <div class="flex flex-wrap items-center gap-4">
            <button type="button" onclick={remove} disabled={deleting}
                class="rounded-md bg-red-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-red-800 disabled:opacity-60">
                {deleting ? 'Memproses…' : 'Ya, hapus akun saya'}
            </button>
            <Link href="/account" class="text-sm text-neutral-700 underline underline-offset-2">Batal</Link>
        </div>
    {/if}
</main>
