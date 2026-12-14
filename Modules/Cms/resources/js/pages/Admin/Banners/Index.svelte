<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatDateTime } from '@/lib/datetime';
    import { confirmDialog } from '@/lib/dialog';
    import type { AdminBannerRow } from '../../../types';

    let { banners }: { banners: AdminBannerRow[] } = $props();

    function schedule(banner: AdminBannerRow): string {
        if (!banner.starts_at && !banner.ends_at) {
            return 'Tanpa batas waktu';
        }

        return [
            banner.starts_at ? `Mulai ${formatDateTime(banner.starts_at)}` : null,
            banner.ends_at ? `Selesai ${formatDateTime(banner.ends_at)}` : null,
        ].filter(Boolean).join(' · ');
    }

    async function remove(banner: AdminBannerRow) {
        if (!(await confirmDialog({ title: `Hapus banner ${banner.title}?`, confirmText: 'Hapus banner', danger: true }))) {
            return;
        }

        router.delete(`/admin/banners/${banner.id}`, { preserveScroll: true });
    }
</script>

<AdminLayout title="Banner">
    {#snippet actions()}
        <Link href="/admin/banners/create" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">Tambah banner</Link>
    {/snippet}

    {#if banners.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">
            Belum ada banner. Selama kosong, beranda menampilkan teks sambutan.
        </p>
    {:else}
        <p class="mb-3 text-sm text-neutral-600">Beranda menampilkan paling banyak 3 banner yang sedang tayang, mulai dari urutan terkecil.</p>
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Banner</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3 font-medium">Jadwal</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Urutan</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    {#each banners as banner (banner.id)}
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img src={banner.image_url} alt="" loading="lazy" class="aspect-[5/2] w-28 shrink-0 rounded border border-neutral-200 object-cover" />
                                    <div>
                                        <p class="font-medium text-neutral-900">{banner.title}</p>
                                        {#if banner.link_url}<p class="text-neutral-600">{banner.link_url}</p>{/if}
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 {banner.status === 'live' ? 'font-medium text-green-800' : 'text-neutral-700'}">{banner.status_label}</td>
                            <td class="px-4 py-3 text-neutral-700">{schedule(banner)}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-neutral-700">{banner.sort_order}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link href={`/admin/banners/${banner.id}/edit`} class="font-medium text-neutral-900 underline-offset-2 hover:underline">
                                    Ubah <span class="sr-only">{banner.title}</span>
                                </Link>
                                <button type="button" onclick={() => remove(banner)} class="ml-3 font-medium text-red-700 underline-offset-2 hover:underline">
                                    Hapus <span class="sr-only">{banner.title}</span>
                                </button>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {/if}
</AdminLayout>
