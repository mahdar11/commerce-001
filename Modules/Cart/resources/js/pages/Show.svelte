<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import { apiRequest, firstError } from '@/lib/api';
    import { countCart } from '@/lib/cartCount.svelte';
    import { confirmDialog } from '@/lib/dialog';
    import { formatRupiah } from '@/lib/money';
    import { lineNotice, qtyChoices } from '../lib/cartLine';
    import type { Cart, CartLine } from '../types';

    interface Props {
        cart: Cart;
        max_qty: number;
    }

    let { cart: initialCart, max_qty }: Props = $props();

    // Isi keranjang setelah dimuat dikelola di sini dari respons API, tanpa memuat ulang halaman.
    // svelte-ignore state_referenced_locally
    let cart = $state<Cart>(initialCart);
    let busyLine = $state<number | null>(null);
    let error = $state<string | null>(null);

    async function send(lineId: number, request: Promise<{ ok: boolean; status: number; data: unknown }>) {
        busyLine = lineId;
        error = null;
        const result = await request;
        busyLine = null;
        if (result.ok) {
            cart = result.data as Cart;
            countCart(cart);
        } else {
            error = result.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar.' : firstError(result.data);
        }
    }

    function changeQty(line: CartLine, qty: number) {
        send(line.id, apiRequest('PATCH', `/api/v1/cart/items/${line.id}`, { qty }));
    }

    async function remove(line: CartLine) {
        if (!(await confirmDialog({ title: `Hapus ${line.product_name} dari keranjang?`, text: `${line.label} · ${line.qty} pcs`, confirmText: 'Hapus barang', danger: true }))) {
            return;
        }
        send(line.id, apiRequest('DELETE', `/api/v1/cart/items/${line.id}`));
    }
</script>

<svelte:head>
    <title>Keranjang</title>
</svelte:head>

<StoreLayout>
    <main class="grid gap-6">
        <h1 class="text-2xl font-semibold text-neutral-900">Keranjang</h1>

        {#if error}
            <p role="alert" class="animate-enter rounded-md bg-red-50 px-3 py-2 text-sm text-red-800">{error}</p>
        {/if}

        {#if cart.items.length === 0}
            <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">
                Keranjang masih kosong.
            </p>
        {:else}
            <div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
                <ul class="grid content-start gap-3" aria-label="Isi keranjang">
                    {#each cart.items as line (line.id)}
                        {@const notice = lineNotice(line)}
                        <!-- Baris yang sedang diperbarui meredup sampai respons datang. -->
                        <li class="grid grid-cols-[4.5rem_1fr] gap-4 rounded-lg border bg-white p-4 text-sm transition-opacity duration-150 ease-snappy aria-[busy=true]:opacity-60 {line.status === 'ok' ? 'border-neutral-200' : 'border-amber-300'}"
                            aria-busy={busyLine === line.id}>
                            <div class="h-24 w-[4.5rem] overflow-hidden rounded-md bg-neutral-100">
                                {#if line.image_url}
                                    <img src={line.image_url} alt="" loading="lazy" class="h-full w-full object-cover" />
                                {/if}
                            </div>
                            <div class="grid gap-2">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="grid gap-0.5">
                                        {#if line.product_slug && line.status !== 'unavailable'}
                                            <Link href="/p/{line.product_slug}" class="font-medium text-neutral-900 hover:underline">{line.product_name}</Link>
                                        {:else}
                                            <span class="font-medium text-neutral-900">{line.product_name}</span>
                                        {/if}
                                        <span class="text-neutral-600">{line.label}</span>
                                        <span class="text-neutral-600">{formatRupiah(line.unit_price)} / pcs</span>
                                    </div>
                                    <p class="font-semibold text-neutral-900">{formatRupiah(line.line_total)}</p>
                                </div>

                                {#if notice}
                                    <p class="{line.status === 'ok' ? 'text-neutral-700' : 'text-amber-800'}">{notice}</p>
                                {/if}

                                <div class="flex flex-wrap items-center gap-4">
                                    {#if line.status !== 'unavailable' && line.status !== 'out_of_stock'}
                                        <label class="flex items-center gap-2 text-neutral-700">
                                            Jumlah
                                            <select value={line.qty} disabled={busyLine !== null}
                                                onchange={(event) => changeQty(line, Number(event.currentTarget.value))}
                                                class="rounded-md border border-neutral-300 px-2 py-1 text-neutral-900">
                                                {#each qtyChoices(line, max_qty) as choice (choice)}
                                                    <option value={choice}>{choice}</option>
                                                {/each}
                                            </select>
                                        </label>
                                    {:else}
                                        <span class="text-neutral-700">Jumlah {line.qty}</span>
                                    {/if}
                                    <button type="button" onclick={() => remove(line)} disabled={busyLine !== null}
                                        class="font-medium text-red-700 underline underline-offset-2 disabled:opacity-50">
                                        Hapus <span class="sr-only">{line.product_name} {line.label}</span>
                                    </button>
                                </div>
                            </div>
                        </li>
                    {/each}
                </ul>

                <aside class="grid content-start gap-4 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-label="Ringkasan">
                    <dl class="grid grid-cols-[1fr_auto] gap-2">
                        <dt class="text-neutral-600">Subtotal ({cart.item_count} barang)</dt>
                        <dd class="font-semibold text-neutral-900">{formatRupiah(cart.subtotal)}</dd>
                    </dl>
                    <p class="text-xs text-neutral-600">Ongkir JNE dihitung di halaman checkout setelah alamat dipilih.</p>
                    {#if cart.checkout_ready}
                        <Link href="/checkout" class="rounded-md bg-neutral-900 px-4 py-2.5 text-center font-medium text-white hover:bg-neutral-800">
                            Lanjut ke checkout
                        </Link>
                    {:else}
                        <button type="button" disabled class="cursor-not-allowed rounded-md bg-neutral-400 px-4 py-2.5 font-medium text-white">
                            Lanjut ke checkout
                        </button>
                        <p class="text-xs text-amber-800">Perbaiki barang yang ditandai dulu.</p>
                    {/if}
                </aside>
            </div>
        {/if}
    </main>
</StoreLayout>
