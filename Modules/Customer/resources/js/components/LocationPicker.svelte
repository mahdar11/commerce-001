<script lang="ts">
    /**
     * Pilih kecamatan dari /api/v1/locations (combobox ARIA). Kode tujuan JNE hanya dari pilihan ini,
     * tidak pernah dari teks bebas (FSD §6).
     */
    export interface LocationOption {
        id: number;
        label: string;
        postal_code: string | null;
    }

    interface Props {
        id: string;
        label: string;
        selected: { id: number; label: string } | null;
        error?: string;
        onselect: (location: LocationOption) => void;
        debounceMs?: number;
    }

    let { id, label, selected, error, onselect, debounceMs = 250 }: Props = $props();

    let query = $state('');
    let options = $state<LocationOption[]>([]);
    let open = $state(false);
    let active = $state(-1);
    let status = $state('');
    let timer: ReturnType<typeof setTimeout> | undefined;
    let request: AbortController | undefined;

    const listId = $derived(`${id}-options`);

    function search(text: string) {
        clearTimeout(timer);
        query = text;
        if (text.trim().length < 3) {
            options = [];
            open = false;
            status = text.trim() === '' ? '' : 'Ketik minimal 3 huruf.';
            return;
        }
        timer = setTimeout(() => load(text.trim()), debounceMs);
    }

    async function load(text: string) {
        request?.abort();
        request = new AbortController();
        status = 'Mencari…';
        try {
            const response = await fetch(`/api/v1/locations?q=${encodeURIComponent(text)}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: request.signal,
            });
            if (!response.ok) {
                throw new Error(String(response.status));
            }
            options = ((await response.json()) as { data: LocationOption[] }).data;
            open = true;
            active = options.length > 0 ? 0 : -1;
            status = options.length === 0 ? 'Kecamatan tidak ditemukan. Coba nama kota atau kecamatan lain.' : `${options.length} hasil.`;
        } catch (e) {
            if ((e as Error).name !== 'AbortError') {
                status = 'Pencarian gagal. Coba lagi.';
                open = false;
            }
        }
    }

    function choose(option: LocationOption) {
        onselect(option);
        query = '';
        options = [];
        open = false;
        status = `${option.label} dipilih.`;
    }

    function onkeydown(event: KeyboardEvent) {
        if (!open || options.length === 0) {
            return;
        }
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            active = (active + 1) % options.length;
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            active = (active - 1 + options.length) % options.length;
        } else if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            choose(options[active]);
        } else if (event.key === 'Escape') {
            open = false;
        }
    }
</script>

<div class="grid gap-1.5">
    <label for={id} class="text-sm font-medium text-on-surface">{label}</label>
    {#if selected}
        <p class="text-sm text-on-surface" id="{id}-selected">Terpilih: <strong>{selected.label}</strong></p>
    {/if}
    <div class="relative">
        <input
            {id}
            type="text"
            role="combobox"
            autocomplete="off"
            placeholder={selected ? 'Ganti kecamatan: ketik nama kecamatan atau kota' : 'Ketik nama kecamatan atau kota'}
            value={query}
            oninput={(e) => search((e.currentTarget as HTMLInputElement).value)}
            {onkeydown}
            aria-expanded={open}
            aria-controls={listId}
            aria-autocomplete="list"
            aria-activedescendant={open && active >= 0 ? `${id}-option-${options[active]?.id}` : undefined}
            aria-invalid={error ? 'true' : undefined}
            aria-describedby={[selected ? `${id}-selected` : null, error ? `${id}-error` : null].filter(Boolean).join(' ') || undefined}
            class="w-full rounded-control border border-outline-variant bg-surface-lowest px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 aria-[invalid=true]:border-red-600"
        />
        {#if open && options.length > 0}
            <ul id={listId} role="listbox" aria-label={label}
                class="absolute z-10 mt-1 max-h-64 w-full origin-top animate-pop overflow-auto rounded-control border border-surface-container bg-surface-lowest py-1 text-sm shadow-lg">
                {#each options as option, i (option.id)}
                    <li id="{id}-option-{option.id}" role="option" aria-selected={i === active}
                        class="cursor-pointer px-3 py-2 aria-selected:bg-surface-container"
                        onmousedown={(e) => { e.preventDefault(); choose(option); }}>
                        {option.label}{option.postal_code ? ` · ${option.postal_code}` : ''}
                    </li>
                {/each}
            </ul>
        {/if}
    </div>
    <p class="sr-only" role="status" aria-live="polite">{status}</p>
    {#if error}
        <p id="{id}-error" role="alert" class="text-sm text-red-700">{error}</p>
    {/if}
</div>
