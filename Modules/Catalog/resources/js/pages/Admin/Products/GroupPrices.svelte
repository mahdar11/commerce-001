<script lang="ts">
    import { Link, router, useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { confirmDialog } from '@/lib/dialog';
    import { formatRupiah } from '@/lib/money';
    import { hasTierAboveRetail, tierSummary, type Tier } from '../../../lib/groupTiers';

    interface Variant {
        id: number;
        sku: string;
        label: string;
        price: number;
        status: string;
        tiers: Tier[];
    }

    interface Props {
        product: { id: number; name: string };
        group: { name: string };
        max_tiers: number;
        variants: Variant[];
    }

    let { product, group, max_tiers, variants }: Props = $props();

    // Isian awal: tier varian pertama yang sudah punya harga reseller, agar mudah disalin ke varian lain.
    // svelte-ignore state_referenced_locally
    const startTiers = variants.find((v) => v.tiers.length > 0)?.tiers ?? [{ min_qty: 1, price: 0 }];

    // svelte-ignore state_referenced_locally
    const form = useForm<{ variant_ids: number[]; tiers: { min_qty: number | ''; price: number | '' }[] }>({
        variant_ids: variants.map((v) => v.id),
        tiers: startTiers.map((t) => ({ min_qty: t.min_qty, price: t.price === 0 ? '' : t.price })),
    });

    let allSelected = $derived($form.variant_ids.length === variants.length && variants.length > 0);
    let tierErrors = $derived(
        Object.entries($form.errors as Record<string, string>)
            .filter(([key]) => key === 'tiers' || key.startsWith('tiers.'))
            .map(([, message]) => message),
    );
    let removing = $state(false);

    function toggleAll() {
        $form.variant_ids = allSelected ? [] : variants.map((v) => v.id);
    }

    function toggle(id: number) {
        $form.variant_ids = $form.variant_ids.includes(id) ? $form.variant_ids.filter((v) => v !== id) : [...$form.variant_ids, id];
    }

    function addTier() {
        const last = $form.tiers.at(-1);
        $form.tiers = [...$form.tiers, { min_qty: typeof last?.min_qty === 'number' ? last.min_qty * 2 : 1, price: '' }];
    }

    function removeTier(index: number) {
        $form.tiers = $form.tiers.filter((_, i) => i !== index);
    }

    function save(event: SubmitEvent) {
        event.preventDefault();
        $form.put(`/admin/products/${product.id}/group-prices`, { preserveScroll: true });
    }

    async function clearSelected() {
        const count = $form.variant_ids.length;
        if (!(await confirmDialog({ title: `Hapus harga ${group.name.toLowerCase()} untuk ${count} varian?`, text: 'Varian itu kembali ke harga retail.', confirmText: 'Hapus harga', danger: true }))) {
            return;
        }
        router.put(`/admin/products/${product.id}/group-prices`, { variant_ids: $form.variant_ids, tiers: [] }, {
            preserveScroll: true,
            onStart: () => (removing = true),
            onFinish: () => (removing = false),
        });
    }
</script>

<AdminLayout title="Harga {group.name.toLowerCase()}: {product.name}">
    <div class="grid gap-1">
        <Link href="/admin/products/{product.id}/edit" class="text-sm text-neutral-600 underline underline-offset-2">← Kembali ke produk</Link>
        <p class="text-sm text-neutral-700">
            Jumlah dihitung per produk, jadi reseller boleh campur ukuran dan warna. Tier dengan jumlah minimum terbesar yang terpenuhi
            yang dipakai. Tanpa tier yang cocok, reseller membayar harga retail.
        </p>
    </div>

    <form class="grid gap-6" onsubmit={save} novalidate>
        <section aria-labelledby="variants-heading" class="grid gap-3">
            <h2 id="variants-heading" class="text-lg font-semibold text-neutral-900">Varian ({$form.variant_ids.length} dari {variants.length} dipilih)</h2>
            {#if $form.errors.variant_ids}
                <p role="alert" class="text-sm text-red-700">{$form.errors.variant_ids}</p>
            {/if}

            {#if variants.length === 0}
                <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-6 text-sm text-neutral-600">
                    Produk ini belum punya varian.
                </p>
            {:else}
                <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                            <tr>
                                <th scope="col" class="w-10 px-4 py-3">
                                    <input type="checkbox" checked={allSelected} onchange={toggleAll} aria-label="Pilih semua varian" />
                                </th>
                                <th scope="col" class="px-4 py-3 font-medium">SKU</th>
                                <th scope="col" class="px-4 py-3 text-right font-medium">Harga retail</th>
                                <th scope="col" class="px-4 py-3 font-medium">Harga {group.name.toLowerCase()} sekarang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            {#each variants as variant (variant.id)}
                                <tr>
                                    <td class="px-4 py-3">
                                        <input type="checkbox" checked={$form.variant_ids.includes(variant.id)} onchange={() => toggle(variant.id)}
                                            aria-label="Pilih {variant.sku}" />
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-mono text-neutral-900">{variant.sku}</div>
                                        <div class="text-neutral-600">{variant.label}{variant.status === 'inactive' ? ' · nonaktif' : ''}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums text-neutral-900">{formatRupiah(variant.price)}</td>
                                    <td class="px-4 py-3 text-neutral-700">
                                        {tierSummary(variant.tiers)}
                                        {#if hasTierAboveRetail(variant.tiers, variant.price)}
                                            <p class="mt-1 text-xs text-amber-800">Ada tier di atas harga retail; untuk tier itu reseller membayar harga retail.</p>
                                        {/if}
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
            {/if}
        </section>

        <fieldset class="grid gap-3 rounded-lg border border-neutral-200 bg-white p-6">
            <legend class="px-1 text-base font-semibold text-neutral-900">Tier harga untuk varian terpilih</legend>

            {#each $form.tiers as tier, i (i)}
                <div class="flex flex-wrap items-end gap-3">
                    <div class="grid gap-1.5">
                        <label for="tier-qty-{i}" class="text-sm font-medium text-neutral-800">Mulai dari (pcs)</label>
                        <input id="tier-qty-{i}" type="number" min="1" step="1" inputmode="numeric" bind:value={tier.min_qty}
                            aria-invalid={$form.errors[`tiers.${i}.min_qty` as keyof typeof $form.errors] ? 'true' : undefined}
                            class="w-28 rounded-md border border-neutral-300 px-3 py-2 text-sm aria-invalid:border-red-600" />
                    </div>
                    <div class="grid gap-1.5">
                        <label for="tier-price-{i}" class="text-sm font-medium text-neutral-800">Harga per pcs (Rp)</label>
                        <input id="tier-price-{i}" type="number" min="1" step="1" inputmode="numeric" bind:value={tier.price}
                            aria-invalid={$form.errors[`tiers.${i}.price` as keyof typeof $form.errors] ? 'true' : undefined}
                            class="w-40 rounded-md border border-neutral-300 px-3 py-2 text-sm aria-invalid:border-red-600" />
                    </div>
                    <button type="button" onclick={() => removeTier(i)}
                        class="rounded-md border border-neutral-300 px-3 py-2 text-sm text-neutral-700 hover:bg-neutral-100">
                        Hapus <span class="sr-only">tier {i + 1}</span>
                    </button>
                </div>
            {/each}

            {#if tierErrors.length > 0}
                <ul role="alert" class="grid gap-1 text-sm text-red-700">
                    {#each tierErrors as message (message)}
                        <li>{message}</li>
                    {/each}
                </ul>
            {/if}

            <div class="flex flex-wrap gap-3">
                {#if $form.tiers.length < max_tiers}
                    <button type="button" onclick={addTier}
                        class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-900 hover:bg-neutral-100">
                        Tambah tier
                    </button>
                {/if}
            </div>
        </fieldset>

        <div class="flex flex-wrap gap-3">
            <button type="submit" disabled={$form.processing || $form.variant_ids.length === 0 || $form.tiers.length === 0}
                class="rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
                Simpan untuk {$form.variant_ids.length} varian
            </button>
            <button type="button" onclick={clearSelected} disabled={removing || $form.variant_ids.length === 0}
                class="rounded-md border border-red-300 px-4 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50 disabled:opacity-60">
                Hapus harga {group.name.toLowerCase()} varian terpilih
            </button>
        </div>
    </form>
</AdminLayout>
