<script lang="ts">
    import type { SelectOption } from '@/types/admin';

    interface Props {
        id: string;
        name: string;
        label: string;
        options: SelectOption[];
        value?: number | string | null;
        placeholder?: string;
        hint?: string;
        error?: string;
        onchange?: (value: string) => void;
    }

    let { id, name, label, options, value = null, placeholder, hint, error, onchange }: Props = $props();

    let describedBy = $derived(
        [hint ? `${id}-hint` : null, error ? `${id}-error` : null].filter(Boolean).join(' ') || undefined,
    );
</script>

<div class="grid gap-1.5">
    <label for={id} class="text-sm font-medium text-neutral-800">{label}</label>
    <select
        {id}
        {name}
        value={value === null ? '' : String(value)}
        onchange={(event) => onchange?.((event.currentTarget as HTMLSelectElement).value)}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={describedBy}
        class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900/40 aria-[invalid=true]:border-red-600"
    >
        {#if placeholder}
            <option value="">{placeholder}</option>
        {/if}
        {#each options as option (option.value)}
            <option value={String(option.value)}>{option.label}</option>
        {/each}
    </select>
    {#if hint}
        <p id="{id}-hint" class="text-sm text-neutral-500">{hint}</p>
    {/if}
    {#if error}
        <p id="{id}-error" role="alert" class="text-sm text-red-700">{error}</p>
    {/if}
</div>
