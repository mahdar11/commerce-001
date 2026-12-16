<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import BackLink from '@/components/store/BackLink.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import { formatDateTime } from '@/lib/datetime';
    import { formatRupiah } from '@/lib/money';
    import { statusTone, type OrderSummary } from '../../types';

    interface Props {
        orders: { data: OrderSummary[]; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
    }

    let { orders }: Props = $props();
</script>

<svelte:head>
    <title>Pesanan saya</title>
</svelte:head>

<StoreLayout>
    <main class="mx-auto grid max-w-3xl gap-6">
        <header class="grid gap-1">
            <BackLink href="/account" label="Akun saya" />
            <h1 class="text-headline-mobile text-on-surface sm:text-headline">Pesanan saya</h1>
        </header>

        {#if orders.data.length === 0}
            <p class="rounded-card border border-dashed border-outline-variant bg-surface-lowest p-8 text-center text-sm text-on-surface-variant">Belum ada pesanan.</p>
        {:else}
            <ul class="grid gap-3">
                {#each orders.data as order (order.ulid)}
                    <li>
                        <Link href="/account/orders/{order.ulid}" class="grid gap-2 store-card text-sm hover:border-outline">
                            <span class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-medium text-on-surface">{order.number}</span>
                                <span class="rounded-full border px-2 py-0.5 text-xs font-medium {statusTone(order.status)}">{order.status_label}</span>
                            </span>
                            <span class="flex flex-wrap items-center justify-between gap-2 text-on-surface-variant">
                                <span>{formatDateTime(order.created_at)} · {order.item_count} barang</span>
                                <span class="font-semibold text-on-surface">{formatRupiah(order.grand_total)}</span>
                            </span>
                        </Link>
                    </li>
                {/each}
            </ul>

            {#if orders.last_page > 1}
                <nav aria-label="Halaman" class="flex items-center justify-between text-sm">
                    {#if orders.prev_page_url}
                        <Link href={orders.prev_page_url} class="btn-secondary px-4"><ChevronLeft class="size-4" strokeWidth={1.75} aria-hidden="true" /> Sebelumnya</Link>
                    {:else}<span></span>{/if}
                    <span class="text-on-surface-variant">Halaman {orders.current_page} dari {orders.last_page}</span>
                    {#if orders.next_page_url}
                        <Link href={orders.next_page_url} class="btn-secondary px-4">Berikutnya <ChevronRight class="size-4" strokeWidth={1.75} aria-hidden="true" /></Link>
                    {:else}<span></span>{/if}
                </nav>
            {/if}
        {/if}
    </main>
</StoreLayout>
