<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';

    interface Props {
        id: string;
        name: string;
        label: string;
        type?: 'text' | 'email' | 'password' | 'tel';
        value?: string;
        hint?: string;
        error?: string;
        autocomplete?: HTMLInputAttributes['autocomplete'];
        inputmode?: HTMLInputAttributes['inputmode'];
        required?: boolean;
        readonly?: boolean;
        oninput?: (event: Event) => void;
    }

    let {
        id,
        name,
        label,
        type = 'text',
        value = '',
        hint,
        error,
        autocomplete,
        inputmode,
        required = false,
        readonly = false,
        oninput,
    }: Props = $props();

    let describedBy = $derived(
        [hint ? `${id}-hint` : null, error ? `${id}-error` : null].filter(Boolean).join(' ') || undefined,
    );
</script>

<div class="grid gap-1.5">
    <label for={id} class="text-sm font-medium text-neutral-800">{label}</label>
    <input
        {id}
        {name}
        {type}
        {value}
        {oninput}
        {autocomplete}
        {inputmode}
        {required}
        {readonly}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={describedBy}
        class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 read-only:bg-neutral-100 read-only:text-neutral-600 focus:border-neutral-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900/40 aria-[invalid=true]:border-red-600"
    />
    {#if hint}
        <p id="{id}-hint" class="text-sm text-neutral-500">{hint}</p>
    {/if}
    {#if error}
        <p id="{id}-error" role="alert" class="text-sm text-red-700">{error}</p>
    {/if}
</div>
