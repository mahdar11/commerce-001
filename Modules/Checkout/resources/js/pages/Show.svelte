<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import { apiRequest, firstError, type ApiError } from '@/lib/api';
    import { formatRupiah } from '@/lib/money';
    import { IdempotencyKeys } from '../lib/idempotency';

    interface Line {
        id: number;
        product_name: string;
        label: string;
        image_url: string | null;
        qty: number;
        unit_price: number;
        added_unit_price: number;
        price_changed: boolean;
        line_total: number;
    }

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

    interface Quote {
        service: string;
        name: string;
        cost: number;
        etd_from: number | null;
        etd_to: number | null;
    }

    interface Placed {
        data: { ulid: string; payment_url: string | null; payment_error: string | null };
    }

    interface Voucher {
        code: string;
        discount_total: number;
    }

    interface Props {
        cart: { items: Line[]; subtotal: number; item_count: number; total_weight_g: number };
        addresses: Address[];
    }

    let { cart, addresses }: Props = $props();

    // svelte-ignore state_referenced_locally
    let addressId = $state<number | null>(addresses[0]?.id ?? null);
    let quotes = $state<Quote[]>([]);
    let quoteStatus = $state<'idle' | 'loading' | 'error'>('idle');
    let quoteError = $state<string | null>(null);
    let service = $state<string | null>(null);
    let notes = $state('');
    let voucher = $state<Voucher | null>(null);
    let voucherInput = $state('');
    let voucherError = $state<string | null>(null);
    let checkingVoucher = $state(false);
    let placing = $state(false);
    let error = $state<string | null>(null);
    let backToCart = $state(false);
    let toOrders = $state(false);

    const keys = new IdempotencyKeys();
    let quoteRequest = 0;

    let chosen = $derived(quotes.find((quote) => quote.service === service) ?? null);
    // Hanya tampilan; server menghitung ulang semuanya dan menolak bila expected_total berbeda.
    let total = $derived(cart.subtotal - (voucher?.discount_total ?? 0) + (chosen?.cost ?? 0));
    let ready = $derived(addressId !== null && chosen !== null && !placing && !checkingVoucher);

    $effect(() => {
        if (addressId !== null) {
            loadQuotes(addressId);
        }
    });

    async function loadQuotes(id: number) {
        const request = ++quoteRequest;
        quoteStatus = 'loading';
        quoteError = null;
        const result = await apiRequest<{ data: Quote[] } & ApiError>('POST', '/api/v1/shipping/quotes', { address_id: id });
        if (request !== quoteRequest) {
            return;
        }
        if (result.ok) {
            quotes = result.data.data;
            quoteStatus = 'idle';
            if (!quotes.some((quote) => quote.service === service)) {
                service = quotes.find((quote) => quote.service === 'REG')?.service ?? quotes[0]?.service ?? null;
            }
        } else {
            quotes = [];
            service = null;
            quoteStatus = 'error';
            quoteError = result.status === 429 ? 'Terlalu banyak permintaan ongkir. Tunggu sebentar.' : firstError(result.data);
        }
    }

    async function checkVoucher(code: string) {
        checkingVoucher = true;
        voucherError = null;
        const result = await apiRequest<{ data: Voucher } & ApiError>('POST', '/api/v1/checkout/voucher', { voucher_code: code });
        checkingVoucher = false;

        if (result.ok) {
            voucher = result.data.data;
            voucherInput = '';
        } else {
            refuseVoucher(code, result.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar.' : firstError(result.data));
        }
    }

    function applyVoucher(event: SubmitEvent) {
        event.preventDefault();
        const code = voucherInput.trim();
        if (code === '') {
            voucherError = 'Isi kode voucher.';
        } else if (!checkingVoucher) {
            checkVoucher(code);
        }
    }

    /** Kode dikembalikan ke kotak isian bersama alasannya. */
    function refuseVoucher(code: string, reason: string) {
        voucher = null;
        voucherInput = code;
        voucherError = reason;
    }

    function estimate(quote: Quote): string {
        if (quote.etd_from === null) {
            return '';
        }

        return quote.etd_to !== null && quote.etd_to !== quote.etd_from ? `${quote.etd_from}–${quote.etd_to} hari` : `${quote.etd_from} hari`;
    }

    async function placeOrder() {
        if (!ready || addressId === null || service === null) {
            return;
        }
        const body = {
            address_id: addressId, shipping_service: service, notes: notes.trim(), expected_total: total,
            ...(voucher ? { voucher_code: voucher.code } : {}),
        };
        placing = true;
        error = null;
        backToCart = false;
        toOrders = false;
        const result = await apiRequest<Placed & ApiError>('POST', '/api/v1/checkout', body, { 'Idempotency-Key': keys.keyFor(body) });

        if (result.ok) {
            const { ulid, payment_url } = result.data.data;
            if (payment_url) {
                window.location.assign(payment_url);
            } else {
                router.visit(`/account/orders/${ulid}`);
            }
            return;
        }

        placing = false;
        const code = result.data.code;
        if (code === 'TOTAL_CHANGED') {
            error = `${firstError(result.data)} Ringkasan sudah diperbarui; periksa lalu bayar lagi.`;
            router.reload({ only: ['cart'] });
            loadQuotes(addressId);
            if (voucher) {
                checkVoucher(voucher.code);
            }
        } else if (voucher && result.status === 422 && result.data.errors?.voucher_code) {
            refuseVoucher(voucher.code, firstError(result.data));
        } else if (result.status === 429) {
            error = 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.';
        } else {
            error = firstError(result.data);
            backToCart = result.status === 422 && Boolean(result.data.errors?.cart);
            toOrders = result.status === 422 && Boolean(result.data.errors?.orders);
        }
    }
</script>

<svelte:head>
    <title>Checkout</title>
</svelte:head>

<StoreLayout>
    <main class="grid gap-6">
        <header class="grid gap-1">
            <Link href="/cart" class="text-sm text-neutral-600 underline underline-offset-2">← Keranjang</Link>
            <h1 class="text-2xl font-semibold text-neutral-900">Checkout</h1>
        </header>

        <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
            <div class="grid content-start gap-6">
                <section class="grid gap-3" aria-labelledby="judul-alamat">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="judul-alamat" class="text-lg font-semibold text-neutral-900">Alamat pengiriman</h2>
                        <Link href="/account/addresses/create" class="text-sm font-medium text-neutral-900 underline underline-offset-2">Tambah alamat</Link>
                    </div>
                    {#if addresses.length === 0}
                        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-6 text-sm text-neutral-700">
                            Belum ada alamat. <Link href="/account/addresses/create" class="font-medium underline underline-offset-2">Tambahkan alamat</Link>, lalu kembali ke checkout.
                        </p>
                    {:else}
                        <div class="grid gap-2" role="radiogroup" aria-labelledby="judul-alamat">
                            {#each addresses as address (address.id)}
                                <label class="grid cursor-pointer grid-cols-[auto_1fr] gap-3 rounded-lg border bg-white p-4 text-sm transition-[border-color,box-shadow] duration-150 ease-snappy has-[:checked]:border-neutral-900 has-[:checked]:ring-1 has-[:checked]:ring-neutral-900 border-neutral-200">
                                    <input type="radio" name="address" value={address.id} bind:group={addressId} class="mt-1" />
                                    <span class="grid gap-0.5">
                                        <span class="font-medium text-neutral-900">
                                            {address.label}
                                            {#if address.is_default}<span class="ml-1 rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">Utama</span>{/if}
                                        </span>
                                        <span class="text-neutral-900">{address.recipient_name} · {address.phone}</span>
                                        <span class="text-neutral-700">{address.address_line}</span>
                                        <span class="text-neutral-700">{address.location} {address.postal_code}</span>
                                    </span>
                                </label>
                            {/each}
                        </div>
                    {/if}
                </section>

                <section class="grid gap-3" aria-labelledby="judul-kurir" aria-busy={quoteStatus === 'loading'}>
                    <h2 id="judul-kurir" class="text-lg font-semibold text-neutral-900">Pengiriman JNE</h2>
                    {#if addressId === null}
                        <p class="text-sm text-neutral-600">Pilih alamat untuk melihat ongkir.</p>
                    {:else if quoteStatus === 'loading'}
                        <p class="text-sm text-neutral-600" role="status">Menghitung ongkir…</p>
                    {:else if quoteStatus === 'error'}
                        <div class="flex animate-enter flex-wrap items-center gap-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">
                            {quoteError}
                            <button type="button" onclick={() => addressId !== null && loadQuotes(addressId)} class="font-medium underline underline-offset-2">Coba lagi</button>
                        </div>
                    {:else if quotes.length === 0}
                        <p class="text-sm text-neutral-700">Belum ada layanan JNE ke alamat ini.</p>
                    {:else}
                        <div class="grid gap-2" role="radiogroup" aria-labelledby="judul-kurir">
                            {#each quotes as quote (quote.service)}
                                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-neutral-200 bg-white p-4 text-sm transition-[border-color,box-shadow] duration-150 ease-snappy has-[:checked]:border-neutral-900 has-[:checked]:ring-1 has-[:checked]:ring-neutral-900">
                                    <input type="radio" name="service" value={quote.service} bind:group={service} />
                                    <span class="grid flex-1 gap-0.5">
                                        <span class="font-medium text-neutral-900">{quote.name}</span>
                                        {#if estimate(quote)}<span class="text-neutral-600">Estimasi {estimate(quote)}</span>{/if}
                                    </span>
                                    <span class="font-medium text-neutral-900">{formatRupiah(quote.cost)}</span>
                                </label>
                            {/each}
                        </div>
                    {/if}
                </section>

                <section class="grid gap-2">
                    <label for="catatan" class="text-lg font-semibold text-neutral-900">Catatan <span class="text-sm font-normal text-neutral-600">(opsional)</span></label>
                    <textarea id="catatan" bind:value={notes} maxlength="500" rows="3" placeholder="Mis. warna cadangan, titip ke satpam"
                        class="rounded-md border border-neutral-300 px-3 py-2 text-sm"></textarea>
                </section>
            </div>

            <aside class="grid content-start gap-4 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-label="Ringkasan pesanan">
                <h2 class="text-lg font-semibold text-neutral-900">Ringkasan</h2>
                <ul class="grid gap-3">
                    {#each cart.items as line (line.id)}
                        <li class="grid gap-0.5">
                            <div class="flex justify-between gap-2">
                                <span class="text-neutral-900">{line.product_name} <span class="text-neutral-600">× {line.qty}</span></span>
                                <span class="text-neutral-900">{formatRupiah(line.line_total)}</span>
                            </div>
                            <span class="text-neutral-600">{line.label}</span>
                            {#if line.price_changed}
                                <span class="text-amber-800">Harga berubah dari {formatRupiah(line.added_unit_price)} menjadi {formatRupiah(line.unit_price)}.</span>
                            {/if}
                        </li>
                    {/each}
                </ul>
                <div class="border-t border-neutral-200 pt-3" aria-live="polite">
                    {#if voucher}
                        <div class="flex animate-enter items-center justify-between gap-2 rounded-md bg-green-50 px-3 py-2 text-green-900">
                            <span>Voucher <strong class="font-semibold">{voucher.code}</strong> dipakai</span>
                            <button type="button" onclick={() => (voucher = null)} class="font-medium underline underline-offset-2">
                                Lepas <span class="sr-only">voucher {voucher.code}</span>
                            </button>
                        </div>
                    {:else}
                        <form class="grid gap-1.5" onsubmit={applyVoucher} novalidate>
                            <label for="voucher" class="font-medium text-neutral-800">Kode voucher</label>
                            <div class="flex gap-2">
                                <input id="voucher" name="voucher_code" bind:value={voucherInput} maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false"
                                    aria-invalid={voucherError ? 'true' : undefined} aria-describedby={voucherError ? 'voucher-error' : undefined}
                                    class="min-w-0 flex-1 rounded-md border border-neutral-300 px-3 py-2 uppercase aria-[invalid=true]:border-red-600" />
                                <button type="submit" disabled={checkingVoucher}
                                    class="rounded-md border border-neutral-300 px-3 py-2 font-medium text-neutral-900 hover:bg-neutral-50 disabled:opacity-60">
                                    {checkingVoucher ? 'Mengecek…' : 'Pakai'}
                                </button>
                            </div>
                            {#if voucherError}<p id="voucher-error" role="alert" class="animate-enter text-red-700">{voucherError}</p>{/if}
                        </form>
                    {/if}
                </div>

                <dl class="grid grid-cols-[1fr_auto] gap-2 border-t border-neutral-200 pt-3">
                    <dt class="text-neutral-600">Subtotal ({cart.item_count} barang)</dt>
                    <dd class="text-neutral-900">{formatRupiah(cart.subtotal)}</dd>
                    {#if voucher}
                        <dt class="text-neutral-600">Diskon</dt>
                        <dd class="text-green-800">−{formatRupiah(voucher.discount_total)}</dd>
                    {/if}
                    <dt class="text-neutral-600">Ongkir</dt>
                    <dd class="text-neutral-900">{chosen ? formatRupiah(chosen.cost) : '—'}</dd>
                    <dt class="font-semibold text-neutral-900">Total</dt>
                    <dd class="font-semibold text-neutral-900">{chosen ? formatRupiah(total) : '—'}</dd>
                </dl>

                <div aria-live="polite">
                    {#if error}
                        <p role="alert" class="grid animate-enter gap-1 rounded-md bg-red-50 px-3 py-2 text-red-800">
                            {error}
                            {#if backToCart}<Link href="/cart" class="font-medium underline underline-offset-2">Kembali ke keranjang</Link>{/if}
                            {#if toOrders}<Link href="/account/orders" class="font-medium underline underline-offset-2">Lihat pesanan saya</Link>{/if}
                        </p>
                    {/if}
                </div>

                <button type="button" onclick={placeOrder} disabled={!ready}
                    class="rounded-md bg-neutral-900 px-4 py-2.5 font-medium text-white hover:bg-neutral-800 disabled:cursor-not-allowed disabled:bg-neutral-400">
                    {placing ? 'Membuat pesanan…' : 'Buat pesanan & bayar'}
                </button>
                <p class="text-xs text-neutral-600">Anda akan diarahkan ke halaman pembayaran Xendit. Stok ditahan sampai batas waktu bayar.</p>
            </aside>
        </div>
    </main>
</StoreLayout>
