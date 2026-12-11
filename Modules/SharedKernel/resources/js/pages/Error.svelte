<script lang="ts">
    import StoreLayout from '@/components/store/StoreLayout.svelte';

    interface Props {
        status: number;
        title: string;
        message: string;
        /** Tanpa menu toko: panel admin, atau saat datanya mungkin tidak bisa dibaca. */
        bare: boolean;
        links: { label: string; href: string }[];
    }

    let { status, title, message, bare, links }: Props = $props();
</script>

<svelte:head>
    <title>{title}</title>
</svelte:head>

{#snippet content()}
    <div class="mx-auto grid max-w-md justify-items-center gap-2 py-16 text-center">
        <p class="text-sm text-neutral-500">Kode {status}</p>
        <h1 class="text-2xl font-semibold text-neutral-900">{title}</h1>
        <p class="text-neutral-600">{message}</p>
        <!-- Tautan biasa, bukan Link: memuat ulang penuh agar token dan skrip di halaman ini ikut baru. -->
        <div class="mt-4 flex flex-wrap justify-center gap-3">
            {#each links as link, index (link.label)}
                <a href={link.href} class="rounded-md border px-4 py-2.5 text-sm font-medium {index === 0 ? 'border-neutral-900 bg-neutral-900 text-white hover:bg-neutral-800' : 'border-neutral-300 bg-white text-neutral-800 hover:bg-neutral-100'}">
                    {link.label}
                </a>
            {/each}
        </div>
    </div>
{/snippet}

{#if bare}
    <main class="grid min-h-screen content-center px-4">{@render content()}</main>
{:else}
    <StoreLayout>
        <main>{@render content()}</main>
    </StoreLayout>
{/if}
