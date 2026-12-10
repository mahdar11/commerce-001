<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';

    interface Props {
        id: string;
        name: string;
        label: string;
        type?: 'text' | 'email' | 'password';
        value?: string;
        error?: string;
        autocomplete?: HTMLInputAttributes['autocomplete'];
        required?: boolean;
        oninput?: (event: Event) => void;
    }

    let {
        id,
        name,
        label,
        type = 'text',
        value = '',
        error,
        autocomplete,
        required = false,
        oninput,
    }: Props = $props();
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
        {required}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={error ? `${id}-error` : undefined}
        class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900/40 aria-[invalid=true]:border-red-600"
    />
    {#if error}
        <p id="{id}-error" role="alert" class="text-sm text-red-700">{error}</p>
    {/if}
</div>
