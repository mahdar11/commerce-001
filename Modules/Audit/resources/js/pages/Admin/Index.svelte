<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatDateTime } from '@/lib/datetime';
    import { auditHref, displayValue, fieldLabel, formatChangeValue, outcomeLabel, outcomeTone } from '../../lib/audit';
    import type { ActivityRow, AuditFilters } from '../../types';

    interface Props {
        filters: AuditFilters;
        logs: { data: ActivityRow[]; total: number; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
        admins: { id: number; name: string }[];
        areas: { value: string; label: string }[];
        errors?: Partial<Record<keyof AuditFilters, string>>;
    }

    let { filters, logs, admins, areas, errors = {} }: Props = $props();

    // svelte-ignore state_referenced_locally
    let form = $state<AuditFilters>({ ...filters });

    function apply(event: SubmitEvent) {
        event.preventDefault();
        router.get(auditHref(form), {}, { preserveState: true });
    }

    function reset() {
        form = { admin: null, area: null, outcome: null, from: null, to: null };
        router.get('/admin/audit');
    }
</script>

<AdminLayout title="Audit log">
    <p class="text-sm text-neutral-600">
        Setiap perubahan di panel admin tercatat di sini: siapa, apa, kapan (WIB), dan dari IP mana. Catatan tidak bisa diubah dan disimpan 1 tahun.
        Password, token, dan kode 2FA tidak pernah dicatat.
    </p>

    <form onsubmit={apply} class="flex flex-wrap items-end gap-3 text-sm" aria-label="Saring audit log">
        <label class="grid gap-1 font-medium text-neutral-900">
            Admin
            <select bind:value={form.admin} class="rounded-md border border-neutral-300 px-3 py-2 font-normal">
                <option value={null}>Semua admin</option>
                {#each admins as admin (admin.id)}<option value={admin.id}>{admin.name}</option>{/each}
            </select>
        </label>
        <label class="grid gap-1 font-medium text-neutral-900">
            Area
            <select bind:value={form.area} class="rounded-md border border-neutral-300 px-3 py-2 font-normal">
                <option value={null}>Semua area</option>
                {#each areas as area (area.value)}<option value={area.value}>{area.label}</option>{/each}
            </select>
        </label>
        <label class="grid gap-1 font-medium text-neutral-900">
            Hasil
            <select bind:value={form.outcome} class="rounded-md border border-neutral-300 px-3 py-2 font-normal">
                <option value={null}>Semua hasil</option>
                {#each Object.entries(outcomeLabel) as [value, label] (value)}<option {value}>{label}</option>{/each}
            </select>
        </label>
        <label class="grid gap-1 font-medium text-neutral-900">
            Dari tanggal
            <input type="date" bind:value={form.from} aria-invalid={errors.from ? 'true' : undefined}
                class="rounded-md border border-neutral-300 px-3 py-2 font-normal" />
        </label>
        <label class="grid gap-1 font-medium text-neutral-900">
            Sampai tanggal
            <input type="date" bind:value={form.to} aria-invalid={errors.to ? 'true' : undefined}
                class="rounded-md border border-neutral-300 px-3 py-2 font-normal" />
        </label>
        <button type="submit" class="rounded-md bg-neutral-900 px-4 py-2 font-medium text-white hover:bg-neutral-800">Terapkan</button>
        <button type="button" onclick={reset} class="rounded-md border border-neutral-300 px-4 py-2 font-medium hover:bg-neutral-100">Hapus filter</button>
    </form>
    {#if errors.from || errors.to}
        <p role="alert" class="text-sm text-red-700">{errors.from ?? errors.to}</p>
    {/if}

    {#if logs.data.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">Belum ada catatan yang cocok.</p>
    {:else}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Waktu</th>
                        <th scope="col" class="px-4 py-3 font-medium">Admin</th>
                        <th scope="col" class="px-4 py-3 font-medium">Aksi</th>
                        <th scope="col" class="px-4 py-3 font-medium">Hasil</th>
                        <th scope="col" class="px-4 py-3 font-medium">Rincian</th>
                    </tr>
                </thead>
                <tbody>
                    {#each logs.data as row (row.id)}
                        {@const input = Object.entries(row.properties.input ?? {})}
                        <tr class="border-b border-neutral-100 align-top last:border-0">
                            <td class="px-4 py-3 whitespace-nowrap text-neutral-800">
                                <time datetime={row.created_at}>{formatDateTime(row.created_at)}</time>
                                {#if row.ip_address}<div class="font-mono text-xs text-neutral-500">{row.ip_address}</div>{/if}
                            </td>
                            <td class="px-4 py-3 text-neutral-900">{row.actor ?? 'Belum masuk'}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-neutral-900">{row.label}</div>
                                <div class="text-neutral-600">
                                    {row.area ?? row.event}
                                    {#if row.subject_id}
                                        ·
                                        {#if row.subject_url}
                                            <Link href={row.subject_url} class="underline underline-offset-2">{row.subject_type} {row.subject_id}</Link>
                                        {:else}
                                            {row.subject_type} {row.subject_id}
                                        {/if}
                                    {/if}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full border px-2 py-0.5 text-xs font-medium {outcomeTone[row.outcome]}">{outcomeLabel[row.outcome]}</span>
                                {#if row.properties.errors?.length}
                                    <div class="mt-1 text-xs text-neutral-600">Field: {row.properties.errors.join(', ')}</div>
                                {/if}
                            </td>
                            <td class="px-4 py-3">
                                {#if row.properties.changes?.length}
                                    <ul class="mb-2 grid gap-1.5" aria-label="Perubahan">
                                        {#each row.properties.changes as change, i (i)}
                                            <li class="text-xs">
                                                <span class="font-medium text-neutral-900">{change.label ?? `${change.subject_type} ${change.subject_id}`}</span>
                                                {#each Object.entries(change.fields) as [field, values] (field)}
                                                    <div class="text-neutral-700">
                                                        {fieldLabel[field] ?? field}:
                                                        <span class="text-neutral-500 line-through">{formatChangeValue(field, values.from)}</span>
                                                        → <span class="font-medium text-neutral-900">{formatChangeValue(field, values.to)}</span>
                                                    </div>
                                                {/each}
                                            </li>
                                        {/each}
                                    </ul>
                                {/if}
                                {#if input.length > 0}
                                    <details>
                                        <summary class="cursor-pointer text-neutral-700">Lihat input ({input.length})</summary>
                                        <dl class="mt-2 grid grid-cols-[max-content_1fr] gap-x-3 gap-y-1 text-xs">
                                            {#each input as [key, value] (key)}
                                                <dt class="font-mono text-neutral-600">{key}</dt>
                                                <dd class="break-all text-neutral-900">{displayValue(value)}</dd>
                                            {/each}
                                        </dl>
                                    </details>
                                {:else}
                                    <span class="text-neutral-500">—</span>
                                {/if}
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <nav aria-label="Halaman" class="flex items-center justify-between text-sm">
            {#if logs.prev_page_url}<Link href={logs.prev_page_url} class="font-medium underline underline-offset-2">← Sebelumnya</Link>{:else}<span></span>{/if}
            <span class="text-neutral-600">{logs.total} catatan · halaman {logs.current_page} dari {logs.last_page}</span>
            {#if logs.next_page_url}<Link href={logs.next_page_url} class="font-medium underline underline-offset-2">Berikutnya →</Link>{:else}<span></span>{/if}
        </nav>
    {/if}
</AdminLayout>
