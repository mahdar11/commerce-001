<script lang="ts">
    import { Link } from '@inertiajs/svelte';

    /** Sama dengan Tag::PER_PRODUCT di server. */
    const LIMIT = 10;

    interface Props {
        tags: { id: number; name: string }[];
        selected: number[];
        onchange: (selected: number[]) => void;
        error?: string;
    }

    let { tags, selected, onchange, error }: Props = $props();

    let full = $derived(selected.length >= LIMIT);

    function toggle(id: number, checked: boolean) {
        onchange(checked ? [...selected, id] : selected.filter((chosen) => chosen !== id));
    }
</script>

<fieldset class="grid gap-2" aria-describedby={error ? 'tag-ids-error' : tags.length > 0 ? 'tag-ids-hint' : undefined}>
    <legend class="text-sm font-medium text-neutral-900">Tag</legend>
    {#if tags.length === 0}
        <p class="text-sm text-neutral-600">Belum ada tag. Buat dulu di <Link href="/admin/tags" class="underline underline-offset-2">menu Tag</Link>.</p>
    {:else}
        <div class="flex flex-wrap gap-2">
            {#each tags as tag (tag.id)}
                {@const checked = selected.includes(tag.id)}
                <label class="flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm has-[:disabled]:opacity-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-neutral-900 has-[:focus-visible]:ring-offset-1 {checked ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-neutral-300 text-neutral-800'}">
                    <input type="checkbox" class="sr-only" {checked} disabled={!checked && full}
                        onchange={(event) => toggle(tag.id, (event.currentTarget as HTMLInputElement).checked)} />
                    <span>{tag.name}</span>
                </label>
            {/each}
        </div>
        <p id="tag-ids-hint" class="text-xs text-neutral-500">{selected.length} dari {LIMIT} tag dipilih. Kelola tag di <Link href="/admin/tags" class="underline underline-offset-2">menu Tag</Link>.</p>
    {/if}
    {#if error}
        <p id="tag-ids-error" class="text-sm text-red-700">{error}</p>
    {/if}
</fieldset>
