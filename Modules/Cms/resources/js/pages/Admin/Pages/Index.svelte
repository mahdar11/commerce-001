<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatDateTime } from '@/lib/datetime';
    import { confirmDialog } from '@/lib/dialog';
    import type { AdminPageRow } from '../../../types';

    interface Props {
        pages: AdminPageRow[];
        errors?: { page?: string };
    }

    let { pages, errors = {} }: Props = $props();

    async function remove(row: AdminPageRow) {
        if (!(await confirmDialog({ title: `Hapus halaman ${row.title}?`, confirmText: 'Hapus halaman', danger: true }))) {
            return;
        }

        router.delete(`/admin/pages/${row.id}`, { preserveScroll: true });
    }
</script>

<AdminLayout title="Halaman">
    {#snippet actions()}
        <Link href="/admin/pages/create" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">Tambah halaman</Link>
    {/snippet}

    {#if errors.page}
        <p role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{errors.page}</p>
    {/if}

    <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Judul</th>
                    <th scope="col" class="px-4 py-3 font-medium">Alamat</th>
                    <th scope="col" class="px-4 py-3 font-medium">Status</th>
                    <th scope="col" class="px-4 py-3 font-medium">Diubah</th>
                    <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                {#each pages as row (row.id)}
                    <tr>
                        <td class="px-4 py-3 font-medium text-neutral-900">
                            {row.title}
                            {#if row.required}<span class="ml-1 rounded bg-neutral-100 px-1.5 py-0.5 text-xs font-normal text-neutral-700">Wajib</span>{/if}
                        </td>
                        <td class="px-4 py-3 text-neutral-700">/info/{row.slug}</td>
                        <td class="px-4 py-3">
                            {#if row.is_published}
                                <span class="text-green-800">Tayang</span>
                            {:else if row.placeholders > 0}
                                <span class="text-amber-800">Draf, {row.placeholders} bagian belum diisi</span>
                            {:else}
                                <span class="text-neutral-700">Draf</span>
                            {/if}
                        </td>
                        <td class="px-4 py-3 text-neutral-700">{formatDateTime(row.updated_at)}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <Link href={`/admin/pages/${row.id}/edit`} class="font-medium text-neutral-900 underline-offset-2 hover:underline">
                                Ubah <span class="sr-only">{row.title}</span>
                            </Link>
                            {#if !row.required}
                                <button type="button" onclick={() => remove(row)} class="ml-3 font-medium text-red-700 underline-offset-2 hover:underline">
                                    Hapus <span class="sr-only">{row.title}</span>
                                </button>
                            {/if}
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</AdminLayout>
