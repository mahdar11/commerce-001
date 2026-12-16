<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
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

<StoreLayout>
    <main class="mx-auto grid w-full max-w-md gap-4">
        <h1 class="text-headline-mobile text-on-surface sm:text-headline">Hapus akun ini?</h1>

        {#if blockers.length > 0}
            <DeletionBlockers {blockers} />
        {:else}
            <p class="text-sm text-on-surface-variant">Akun <strong class="font-medium text-on-surface">{email}</strong> langsung nonaktif dan dihapus permanen dalam 3 hari. Selama itu Anda bisa masuk lagi untuk membatalkan.</p>
            <div class="flex flex-wrap items-center gap-4">
                <button type="button" onclick={remove} disabled={deleting} class="btn-danger">
                    {deleting ? 'Memproses…' : 'Ya, hapus akun saya'}
                </button>
                <Link href="/account" class="text-sm text-on-surface-variant underline underline-offset-2">Batal</Link>
            </div>
        {/if}
</main>
</StoreLayout>
