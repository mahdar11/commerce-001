<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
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

<main class="mx-auto grid max-w-2xl gap-6 px-4 py-10">
    <header class="grid gap-1">
        <Link href="/account" class="text-sm text-neutral-600 underline underline-offset-2">← Akun saya</Link>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold text-neutral-900">Alamat saya</h1>
            {#if addresses.length < max}
                <Link href="/account/addresses/create"
                    class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">Tambah alamat</Link>
            {/if}
        </div>
    </header>

    {#if flash}
        <p role="status" class="rounded-md bg-green-50 px-3 py-2 text-sm text-green-800">{flash}</p>
    {/if}

    {#if addresses.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">
            Belum ada alamat. Tambahkan alamat pengiriman sebelum checkout.
        </p>
    {:else}
        <ul class="grid gap-3">
            {#each addresses as address (address.id)}
                <li class="grid gap-2 rounded-lg border bg-white p-4 text-sm {address.is_default ? 'border-neutral-900' : 'border-neutral-200'}">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-neutral-900">{address.label}</h2>
                        {#if address.is_default}
                            <span class="rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">Utama</span>
                        {/if}
                    </div>
                    <p class="text-neutral-900">{address.recipient_name} · {address.phone}</p>
                    <p class="text-neutral-700">{address.address_line}</p>
                    <p class="text-neutral-700">{address.location} {address.postal_code}</p>
                    <div class="flex flex-wrap gap-3 pt-1">
                        <Link href="/account/addresses/{address.id}/edit" class="font-medium text-neutral-900 underline underline-offset-2">
                            Ubah <span class="sr-only">{address.label}</span>
                        </Link>
                        {#if !address.is_default}
                            <button type="button" onclick={() => makeDefault(address)} class="font-medium text-neutral-900 underline underline-offset-2">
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
