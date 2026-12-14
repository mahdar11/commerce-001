<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { confirmDialog, reasonDialog } from '@/lib/dialog';

    type Status = 'pending' | 'approved' | 'rejected' | 'revoked';

    interface Row {
        id: number;
        store_name: string;
        city: string;
        store_url: string | null;
        monthly_estimate: number | null;
        status: Status;
        note: string | null;
        created_at: string;
        reviewed_at: string | null;
        customer: { name: string; email: string; phone: string | null };
    }

    interface Props {
        filters: { status: Status };
        applications: { data: Row[]; total: number; prev_page_url: string | null; next_page_url: string | null };
        errors?: { application?: string; note?: string };
    }

    let { filters, applications, errors = {} }: Props = $props();

    const tabs: { status: Status; label: string }[] = [
        { status: 'pending', label: 'Menunggu' },
        { status: 'approved', label: 'Disetujui' },
        { status: 'rejected', label: 'Ditolak' },
        { status: 'revoked', label: 'Dicabut' },
    ];

    function date(iso: string | null): string {
        return iso ? new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
    }

    async function approve(row: Row) {
        if (await confirmDialog({ title: `Setujui ${row.store_name}?`, text: `Akun ${row.customer.email} langsung mendapat harga reseller.`, confirmText: 'Setujui reseller' })) {
            router.post(`/admin/resellers/${row.id}/approve`, {}, { preserveScroll: true });
        }
    }

    async function withNote(row: Row, action: 'reject' | 'revoke') {
        const note = await reasonDialog(action === 'reject'
            ? { title: `Tolak pengajuan ${row.store_name}?`, label: 'Alasan menolak (dikirim ke pembeli)', confirmText: 'Tolak pengajuan', danger: true }
            : { title: `Cabut status reseller ${row.store_name}?`, label: 'Alasan mencabut (dikirim ke pembeli)', confirmText: 'Cabut status', danger: true });
        if (note !== null) {
            router.post(`/admin/resellers/${row.id}/${action}`, { note }, { preserveScroll: true });
        }
    }
</script>

<AdminLayout title="Reseller">
    <nav aria-label="Status pengajuan" class="flex flex-wrap gap-2">
        {#each tabs as tab (tab.status)}
            <Link href="/admin/resellers?status={tab.status}" aria-current={filters.status === tab.status ? 'page' : undefined}
                class="rounded-md border border-neutral-300 px-3 py-1.5 text-sm font-medium hover:bg-neutral-100 aria-[current=page]:border-neutral-900 aria-[current=page]:bg-neutral-900 aria-[current=page]:text-white">
                {tab.label}
            </Link>
        {/each}
    </nav>

    {#if errors.application || errors.note}
        <p role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{errors.application ?? errors.note}</p>
    {/if}

    {#if applications.data.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">Tidak ada pengajuan.</p>
    {:else}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Toko</th>
                        <th scope="col" class="px-4 py-3 font-medium">Pembeli</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Perkiraan/bulan</th>
                        <th scope="col" class="px-4 py-3 font-medium">{filters.status === 'pending' ? 'Diajukan' : 'Ditinjau'}</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    {#each applications.data as row (row.id)}
                        <tr class="align-top">
                            <td class="px-4 py-3">
                                <div class="font-medium text-neutral-900">{row.store_name}</div>
                                <div class="text-neutral-600">{row.city}</div>
                                {#if row.store_url}
                                    <a href={row.store_url} target="_blank" rel="noopener noreferrer nofollow"
                                        class="break-all text-neutral-900 underline underline-offset-2">{row.store_url}</a>
                                {/if}
                                {#if row.note}<div class="mt-1 text-xs text-neutral-600">Catatan: {row.note}</div>{/if}
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-neutral-900">{row.customer.name}</div>
                                <div class="text-neutral-600">{row.customer.email}</div>
                                <div class="text-neutral-600">{row.customer.phone ?? ''}</div>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-neutral-700">{row.monthly_estimate ?? '—'}</td>
                            <td class="px-4 py-3 text-neutral-700">{date(filters.status === 'pending' ? row.created_at : row.reviewed_at)}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                {#if row.status === 'pending'}
                                    <button type="button" onclick={() => approve(row)}
                                        class="rounded-md bg-green-700 px-3 py-1.5 text-sm font-medium text-white hover:bg-green-800">
                                        Setujui <span class="sr-only">{row.store_name}</span>
                                    </button>
                                    <button type="button" onclick={() => withNote(row, 'reject')}
                                        class="ml-2 rounded-md border border-red-300 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50">
                                        Tolak <span class="sr-only">{row.store_name}</span>
                                    </button>
                                {:else if row.status === 'approved'}
                                    <button type="button" onclick={() => withNote(row, 'revoke')}
                                        class="rounded-md border border-red-300 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50">
                                        Cabut <span class="sr-only">{row.store_name}</span>
                                    </button>
                                {/if}
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {/if}
</AdminLayout>
