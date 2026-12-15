<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { confirmDialog } from '@/lib/dialog';
    import { categoryGenderLabels, type AdminCategoryRow } from '../../../types';

    interface Props {
        categories: AdminCategoryRow[];
        errors?: { category?: string };
    }

    let { categories, errors = {} }: Props = $props();

    async function remove(category: AdminCategoryRow) {
        if (!(await confirmDialog({ title: `Hapus kategori ${category.name}?`, confirmText: 'Hapus kategori', danger: true }))) {
            return;
        }

        router.delete(`/admin/categories/${category.id}`, { preserveScroll: true });
    }
</script>

<AdminLayout title="Kategori">
    {#snippet actions()}
        <Link href="/admin/categories/create"
            class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Tambah kategori
        </Link>
    {/snippet}

    {#if errors.category}
        <p role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{errors.category}</p>
    {/if}

    {#if categories.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">Belum ada kategori.</p>
    {:else}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Nama</th>
                        <th scope="col" class="px-4 py-3 font-medium">Slug</th>
                        <th scope="col" class="px-4 py-3 font-medium">Gender</th>
                        <th scope="col" class="px-4 py-3 font-medium">Size chart</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Produk</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    {#each categories as category (category.id)}
                        <tr>
                            <td class="px-4 py-3 font-medium text-neutral-900">
                                <span style:padding-left="{category.depth * 1.25}rem" class="inline-block">
                                    {#if category.depth > 0}<span aria-hidden="true" class="text-neutral-400">└ </span>{/if}{category.name}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-neutral-700">{category.slug}</td>
                            <td class="px-4 py-3 text-neutral-700">{categoryGenderLabels[category.gender]}</td>
                            <td class="px-4 py-3 text-neutral-700">{category.requires_size_chart ? 'Wajib' : 'Tidak perlu'}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-neutral-700">{category.products_count}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {category.is_active ? 'bg-green-100 text-green-800' : 'bg-neutral-200 text-neutral-700'}">
                                    {category.is_active ? 'Aktif' : 'Nonaktif'}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link href="/admin/categories/{category.id}/edit" class="font-medium text-neutral-900 underline-offset-2 hover:underline">
                                    Ubah <span class="sr-only">{category.name}</span>
                                </Link>
                                <button type="button" onclick={() => remove(category)}
                                    class="ml-3 font-medium text-red-700 underline-offset-2 hover:underline">
                                    Hapus <span class="sr-only">{category.name}</span>
                                </button>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {/if}
</AdminLayout>
