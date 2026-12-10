<script lang="ts">
    import { Link } from '@inertiajs/svelte';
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
            <Link href="/account" class="text-sm text-neutral-600 underline underline-offset-2">← Akun saya</Link>
            <h1 class="text-2xl font-semibold text-neutral-900">Pesanan saya</h1>
        </header>

        {#if orders.data.length === 0}
            <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">Belum ada pesanan.</p>
        {:else}
            <ul class="grid gap-3">
                {#each orders.data as order (order.ulid)}
                    <li>
                        <Link href="/account/orders/{order.ulid}" class="grid gap-2 rounded-lg border border-neutral-200 bg-white p-4 text-sm hover:border-neutral-400">
                            <span class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-medium text-neutral-900">{order.number}</span>
                                <span class="rounded-full border px-2 py-0.5 text-xs font-medium {statusTone(order.status)}">{order.status_label}</span>
                            </span>
                            <span class="flex flex-wrap items-center justify-between gap-2 text-neutral-600">
                                <span>{formatDateTime(order.created_at)} · {order.item_count} barang</span>
                                <span class="font-semibold text-neutral-900">{formatRupiah(order.grand_total)}</span>
                            </span>
                        </Link>
                    </li>
                {/each}
            </ul>

            {#if orders.last_page > 1}
                <nav aria-label="Halaman" class="flex items-center justify-between text-sm">
                    {#if orders.prev_page_url}
                        <Link href={orders.prev_page_url} class="font-medium underline underline-offset-2">← Sebelumnya</Link>
                    {:else}<span></span>{/if}
                    <span class="text-neutral-600">Halaman {orders.current_page} dari {orders.last_page}</span>
                    {#if orders.next_page_url}
                        <Link href={orders.next_page_url} class="font-medium underline underline-offset-2">Berikutnya →</Link>
                    {:else}<span></span>{/if}
                </nav>
            {/if}
        {/if}
    </main>
</StoreLayout>
