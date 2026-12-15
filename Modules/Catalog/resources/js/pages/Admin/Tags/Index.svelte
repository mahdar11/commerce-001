<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { confirmDialog } from '@/lib/dialog';
    import type { AdminTagRow } from '../../../types';

    let { tags }: { tags: AdminTagRow[] } = $props();

    async function remove(tag: AdminTagRow) {
        const used = tag.products_count > 0 ? `Tag ini akan dilepas dari ${tag.products_count} produk; produknya tetap ada.` : undefined;
        if (!(await confirmDialog({ title: `Hapus tag ${tag.name}?`, text: used, confirmText: 'Hapus tag', danger: true }))) {
            return;
        }

        router.delete(`/admin/tags/${tag.id}`, { preserveScroll: true });
    }
</script>

<AdminLayout title="Tag">
    {#snippet actions()}
        <Link href="/admin/tags/create" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Tambah tag
        </Link>
    {/snippet}

    {#if tags.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">
            Belum ada tag. Buat tag seperti "Lebaran" atau "Best Seller", lalu pasang di form produk.
        </p>
    {:else}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Tag</th>
                        <th scope="col" class="px-4 py-3 font-medium">Halaman</th>
                        <th scope="col" class="px-4 py-3 font-medium">Label di kartu</th>
                        <th scope="col" class="px-4 py-3 font-medium">Rak beranda</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Produk</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    {#each tags as tag (tag.id)}
                        <tr>
                            <td class="px-4 py-3 font-medium text-neutral-900">{tag.name}</td>
                            <td class="px-4 py-3 text-neutral-700">
                                <a href={`/t/${tag.slug}`} target="_blank" rel="noopener" class="underline-offset-2 hover:underline">/t/{tag.slug}</a>
                            </td>
                            <td class="px-4 py-3 text-neutral-700">{tag.show_badge ? 'Ya' : 'Tidak'}</td>
                            <td class="px-4 py-3 text-neutral-700">{tag.home_position === null ? 'Tidak' : `Urutan ${tag.home_position}`}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-neutral-700">{tag.products_count}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link href={`/admin/tags/${tag.id}/edit`} class="font-medium text-neutral-900 underline-offset-2 hover:underline">
                                    Ubah <span class="sr-only">{tag.name}</span>
                                </Link>
                                <button type="button" onclick={() => remove(tag)} class="ml-3 font-medium text-red-700 underline-offset-2 hover:underline">
                                    Hapus <span class="sr-only">{tag.name}</span>
                                </button>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {/if}
</AdminLayout>
