<script lang="ts">
    import type { InertiaForm } from '@inertiajs/svelte';
    import type { Writable } from 'svelte/store';
    import FormField from '@/components/FormField.svelte';
    import { MAX_COLUMNS, MAX_ROWS, addColumn, addRow, removeColumn, removeRow, type SizeChartTableData } from '../lib/sizeChartTable';
    import type { SizeChartFormData } from '../types';

    interface Props {
        form: Writable<InertiaForm<SizeChartFormData>>;
        submitLabel: string;
        onsubmit: () => void;
    }

    let { form, submitLabel, onsubmit }: Props = $props();

    let errors = $derived($form.errors as Record<string, string | undefined>);
    // Pesan error tabel (bentuk tabel, kolom, sel) dikumpulkan di satu tempat di atas tabel.
    let tableErrors = $derived([
        ...new Set(
            Object.entries(errors)
                .filter(([key, message]) => message && /^(table|columns|rows)/.test(key))
                .map(([, message]) => message as string),
        ),
    ]);

    function apply(change: (table: SizeChartTableData) => SizeChartTableData) {
        const table = change({ columns: $form.columns, rows: $form.rows });
        $form.columns = table.columns;
        $form.rows = table.rows;
    }

    function columnName(index: number): string {
        return $form.columns[index]?.trim() || `Kolom ${index + 1}`;
    }

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit();
    }
</script>

<form class="grid gap-4 rounded-lg border border-neutral-200 bg-white p-6" onsubmit={submit} novalidate>
    <div class="max-w-md">
        <FormField id="name" name="name" label="Nama size chart" required hint="Mis. Gamis dewasa, Sepatu pria."
            value={$form.name} error={errors.name}
            oninput={(event) => ($form.name = (event.currentTarget as HTMLInputElement).value)} />
    </div>

    <fieldset class="grid gap-3">
        <legend class="text-sm font-medium text-neutral-800">Tabel ukuran (cm)</legend>
        <p class="text-sm text-neutral-600">
            Kolom pertama berisi label ukuran sesuai varian (S, M, L, 38, …). Rentang boleh ditulis, mis. 96-100.
        </p>

        {#if tableErrors.length > 0}
            <ul role="alert" class="grid list-disc gap-1 rounded-md border border-red-200 bg-red-50 py-2 pr-3 pl-7 text-sm text-red-800">
                {#each tableErrors as message (message)}
                    <li>{message}</li>
                {/each}
            </ul>
        {/if}

        <div class="overflow-x-auto">
            <table class="text-sm">
                <thead>
                    <tr>
                        {#each $form.columns, c}
                            <th scope="col" class="p-1 align-bottom font-normal">
                                <div class="grid gap-1">
                                    {#if c > 0 && $form.columns.length > 2}
                                        <button type="button" onclick={() => apply((t) => removeColumn(t, c))}
                                            class="justify-self-start text-xs text-red-700 hover:underline">
                                            Hapus kolom <span class="sr-only">{columnName(c)}</span>
                                        </button>
                                    {/if}
                                    <input type="text" maxlength="40" aria-label="Nama kolom {c + 1}" bind:value={$form.columns[c]}
                                        readonly={c === 0} aria-invalid={errors[`columns.${c}`] ? 'true' : undefined}
                                        class="w-32 rounded-md border border-neutral-300 px-2 py-1.5 font-medium read-only:bg-neutral-100 aria-invalid:border-red-600" />
                                </div>
                            </th>
                        {/each}
                        <th scope="col" class="p-1"><span class="sr-only">Aksi baris</span></th>
                    </tr>
                </thead>
                <tbody>
                    {#each $form.rows as row, r (r)}
                        <tr>
                            {#each row, c}
                                <td class="p-1">
                                    <input type="text" maxlength="20" aria-label="{columnName(c)} baris {r + 1}" bind:value={$form.rows[r][c]}
                                        aria-invalid={errors[`rows.${r}.${c}`] ? 'true' : undefined}
                                        class="w-32 rounded-md border border-neutral-300 px-2 py-1.5 tabular-nums aria-invalid:border-red-600 {c === 0 ? 'font-medium' : ''}" />
                                </td>
                            {/each}
                            <td class="p-1">
                                <button type="button" onclick={() => apply((t) => removeRow(t, r))} disabled={$form.rows.length <= 1}
                                    class="text-xs text-red-700 hover:underline disabled:opacity-40">
                                    Hapus <span class="sr-only">baris {r + 1}</span>
                                </button>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <div class="flex gap-2">
            <button type="button" onclick={() => apply(addRow)} disabled={$form.rows.length >= MAX_ROWS}
                class="rounded-md border border-neutral-300 px-3 py-1.5 text-sm font-medium hover:bg-neutral-100 disabled:opacity-50">
                Tambah baris
            </button>
            <button type="button" onclick={() => apply(addColumn)} disabled={$form.columns.length >= MAX_COLUMNS}
                class="rounded-md border border-neutral-300 px-3 py-1.5 text-sm font-medium hover:bg-neutral-100 disabled:opacity-50">
                Tambah kolom
            </button>
        </div>
    </fieldset>

    <div>
        <button type="submit" disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {submitLabel}
        </button>
    </div>
</form>
