<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { confirmDialog } from '@/lib/dialog';
    import type { AdminBrandRow } from '../../../types';

    interface Props {
        brands: AdminBrandRow[];
        errors?: { brand?: string };
    }

    let { brands, errors = {} }: Props = $props();

    async function remove(brand: AdminBrandRow) {
        if (!(await confirmDialog({ title: `Hapus brand ${brand.name}?`, confirmText: 'Hapus brand', danger: true }))) {
            return;
        }

        router.delete(`/admin/brands/${brand.id}`, { preserveScroll: true });
    }
</script>

<AdminLayout title="Brand">
    {#snippet actions()}
        <Link href="/admin/brands/create" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Tambah brand
        </Link>
    {/snippet}

    {#if errors.brand}
        <p role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{errors.brand}</p>
    {/if}

    {#if brands.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">
            Belum ada brand. Brand bersifat opsional per produk.
        </p>
    {:else}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Brand</th>
                        <th scope="col" class="px-4 py-3 font-medium">Halaman</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Produk</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    {#each brands as brand (brand.id)}
                        <tr>
                            <td class="px-4 py-3">
                                <span class="flex items-center gap-3 font-medium text-neutral-900">
                                    {#if brand.logo_url}
                                        <img src={brand.logo_url} alt="" class="h-8 w-12 rounded border border-neutral-200 bg-white object-contain" />
                                    {:else}
                                        <span aria-hidden="true" class="h-8 w-12 rounded border border-dashed border-neutral-300"></span>
                                    {/if}
                                    {brand.name}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-neutral-700">
                                <a href={`/b/${brand.slug}`} target="_blank" rel="noopener" class="underline-offset-2 hover:underline">/b/{brand.slug}</a>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-neutral-700">{brand.products_count}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link href={`/admin/brands/${brand.id}/edit`} class="font-medium text-neutral-900 underline-offset-2 hover:underline">
                                    Ubah <span class="sr-only">{brand.name}</span>
                                </Link>
                                <button type="button" onclick={() => remove(brand)} class="ml-3 font-medium text-red-700 underline-offset-2 hover:underline">
                                    Hapus <span class="sr-only">{brand.name}</span>
                                </button>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {/if}
</AdminLayout>
