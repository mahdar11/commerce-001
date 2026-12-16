<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import BackLink from '@/components/store/BackLink.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import { confirmDialog } from '@/lib/dialog';

    interface Address {
        id: number;
        label: string;
        recipient_name: string;
        phone: string;
        address_line: string;
        location: string;
        postal_code: string;
        is_default: boolean;
    }

    interface Props {
        addresses: Address[];
        max: number;
    }

    let { addresses, max }: Props = $props();
    let flash = $derived(($page.props as { flash?: { success?: string | null } }).flash?.success ?? null);

    function makeDefault(address: Address) {
        router.post(`/account/addresses/${address.id}/default`, {}, { preserveScroll: true });
    }

    async function remove(address: Address) {
        if (await confirmDialog({ title: `Hapus alamat “${address.label}”?`, confirmText: 'Hapus alamat', danger: true })) {
            router.delete(`/account/addresses/${address.id}`, { preserveScroll: true });
        }
    }
</script>

<svelte:head>
    <title>Alamat saya</title>
</svelte:head>

<StoreLayout>
    <main class="mx-auto grid w-full max-w-2xl gap-6">
        <header class="grid gap-1">
            <BackLink href="/account" label="Akun saya" />
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-headline-mobile text-on-surface sm:text-headline">Alamat saya</h1>
                {#if addresses.length < max}
                    <Link href="/account/addresses/create" class="btn-primary">Tambah alamat</Link>
                {/if}
            </div>
        </header>

        {#if flash}
            <p role="status" class="rounded-control bg-success-soft px-4 py-3 text-sm text-success">{flash}</p>
        {/if}

        {#if addresses.length === 0}
            <p class="rounded-card border border-dashed border-outline-variant bg-surface-lowest p-8 text-center text-sm text-on-surface-variant">
                Belum ada alamat. Tambahkan alamat pengiriman sebelum checkout.
            </p>
        {:else}
            <ul class="grid gap-3">
                {#each addresses as address (address.id)}
                    <li class="grid gap-2 rounded-card border bg-surface-lowest p-5 text-sm {address.is_default ? 'border-primary' : 'border-surface-container'}">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold text-on-surface">{address.label}</h2>
                            {#if address.is_default}
                                <span class="rounded-full bg-primary-tint px-2.5 py-0.5 text-xs font-medium text-primary">Utama</span>
                            {/if}
                        </div>
                        <p class="text-on-surface">{address.recipient_name} · {address.phone}</p>
                        <p class="text-on-surface-variant">{address.address_line}</p>
                        <p class="text-on-surface-variant">{address.location} {address.postal_code}</p>
                        <div class="flex flex-wrap gap-3 pt-1">
                            <Link href="/account/addresses/{address.id}/edit" class="font-medium text-on-surface underline underline-offset-2">
                                Ubah <span class="sr-only">{address.label}</span>
                            </Link>
                            {#if !address.is_default}
                                <button type="button" onclick={() => makeDefault(address)} class="font-medium text-on-surface underline underline-offset-2">
                                    Jadikan utama <span class="sr-only">{address.label}</span>
                                </button>
                            {/if}
                            <button type="button" onclick={() => remove(address)} class="font-medium text-red-700 underline underline-offset-2">
                                Hapus <span class="sr-only">{address.label}</span>
                            </button>
                        </div>
                    </li>
                {/each}
            </ul>
        {/if}
</main>
</StoreLayout>
