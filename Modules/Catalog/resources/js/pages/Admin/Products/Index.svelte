<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import type { AdminProductRow } from '../../../types';

    interface Props {
        filters: { search: string };
        products: {
            data: AdminProductRow[];
            total: number;
            prev_page_url: string | null;
            next_page_url: string | null;
        };
    }

    let { filters, products }: Props = $props();

    // svelte-ignore state_referenced_locally
    let search = $state(filters.search);

    const statusClass: Record<AdminProductRow['status'], string> = {
        draft: 'bg-amber-100 text-amber-800',
        active: 'bg-green-100 text-green-800',
        archived: 'bg-neutral-200 text-neutral-700',
    };

    function submit(event: SubmitEvent) {
        event.preventDefault();
        router.get('/admin/products', search ? { search } : {}, { preserveState: true, replace: true });
    }
</script>

<AdminLayout title="Produk">
    {#snippet actions()}
        <Link
            href="/admin/products/create"
            class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800"
        >
            Tambah produk
        </Link>
    {/snippet}

    <form class="flex max-w-md gap-2" role="search" onsubmit={submit}>
        <label for="search" class="sr-only">Cari nama atau kode produk</label>
        <input
            id="search"
            type="search"
            bind:value={search}
            placeholder="Cari nama atau kode"
            class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm focus:border-neutral-900 focus:outline-none"
        />
        <button type="submit" class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium hover:bg-neutral-100">
            Cari
        </button>
    </form>

    {#if products.data.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">
            {filters.search ? `Tidak ada produk yang cocok dengan "${filters.search}".` : 'Belum ada produk.'}
        </p>
    {:else}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Nama</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kode</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kategori</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Varian</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    {#each products.data as product (product.id)}
                        <tr>
                            <td class="px-4 py-3 font-medium text-neutral-900">{product.name}</td>
                            <td class="px-4 py-3 font-mono text-neutral-700">{product.code ?? '—'}</td>
                            <td class="px-4 py-3 text-neutral-700">{product.category ?? '—'}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-neutral-700">{product.variants_count}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {statusClass[product.status]}">
                                    {product.status_label}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Link href="/admin/products/{product.id}/edit" class="font-medium text-neutral-900 underline">
                                    Ubah<span class="sr-only"> {product.name}</span>
                                </Link>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <nav aria-label="Halaman produk" class="flex items-center justify-between text-sm text-neutral-600">
            <span>{products.total} produk</span>
            <span class="flex gap-2">
                {#if products.prev_page_url}
                    <Link href={products.prev_page_url} class="rounded-md border border-neutral-300 px-3 py-1.5 hover:bg-neutral-100">Sebelumnya</Link>
                {/if}
                {#if products.next_page_url}
                    <Link href={products.next_page_url} class="rounded-md border border-neutral-300 px-3 py-1.5 hover:bg-neutral-100">Berikutnya</Link>
                {/if}
            </span>
        </nav>
    {/if}
</AdminLayout>
