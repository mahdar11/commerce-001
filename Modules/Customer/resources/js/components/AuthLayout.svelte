<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import CreditCard from '@lucide/svelte/icons/credit-card';
    import Heart from '@lucide/svelte/icons/heart';
    import Package from '@lucide/svelte/icons/package';
    import Shirt from '@lucide/svelte/icons/shirt';
    import ShoppingBag from '@lucide/svelte/icons/shopping-bag';
    import Tag from '@lucide/svelte/icons/tag';
    import Truck from '@lucide/svelte/icons/truck';
    import type { Snippet } from 'svelte';

    interface Props {
        title: string;
        /** Kalimat di bawah judul; boleh berisi tautan. */
        intro?: Snippet;
        children: Snippet;
    }

    let { title, intro, children }: Props = $props();

    const steps = [
        { Icon: Shirt, title: 'Pilih ukuran dan warna', text: 'Stok tiap pilihan terlihat sebelum Anda membayar.' },
        { Icon: CreditCard, title: 'Bayar online lewat Xendit', text: 'Pesanan diproses setelah pembayaran terkonfirmasi.' },
        { Icon: Truck, title: 'Dikirim dengan JNE', text: 'Nomor resi dan lacak paket ada di akun Anda.' },
    ];

    // Ikon belanja sebagai motif latar; yang di tengah hanya muncul bila ada ruang kosong di layar lebar.
    const motif = [
        { Icon: ShoppingBag, class: '-top-10 -right-12 size-56 rotate-12 lg:size-80' },
        { Icon: Tag, class: 'top-24 -left-10 size-32 -rotate-12 lg:top-32 lg:left-[38%] lg:size-28' },
        { Icon: Package, class: '-bottom-12 -left-12 size-52 -rotate-12 lg:size-72' },
        { Icon: Heart, class: 'right-6 bottom-6 size-20 rotate-12 lg:right-10 lg:bottom-14 lg:size-28' },
        { Icon: Shirt, class: 'bottom-10 left-[40%] hidden size-32 rotate-6 lg:block' },
    ];
</script>

<div class="store relative isolate grid min-h-screen overflow-hidden bg-linear-to-br from-primary-container to-primary">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 text-on-primary-container/10">
        {#each motif as item, index (index)}
            <item.Icon class="absolute [&_*]:[vector-effect:non-scaling-stroke] {item.class}" strokeWidth={2} />
        {/each}
    </div>

    <div class="mx-auto grid w-full max-w-6xl content-center gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[1fr_27rem] lg:items-center lg:gap-16 lg:py-16">
        <div class="grid justify-items-center gap-10 lg:justify-items-start">
            <Link href="/" class="rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                <img src="/images/brand/velvet-muse-light.webp" alt="Velvet Muse" width="670" height="96" class="h-9 w-auto lg:h-10" />
            </Link>
            <div class="hidden gap-8 lg:grid">
                <p class="max-w-md text-display text-balance text-on-primary">Busana untuk sehari-hari, ibadah, dan bepergian</p>
                <ul class="grid gap-5">
                    {#each steps as step (step.title)}
                        <li class="flex items-center gap-4">
                            <span aria-hidden="true" class="grid size-12 shrink-0 place-items-center rounded-control border border-white/15 bg-white/10 text-on-primary">
                                <step.Icon class="size-5.5" strokeWidth={1.75} />
                            </span>
                            <span class="grid gap-0.5">
                                <span class="font-semibold text-on-primary">{step.title}</span>
                                <span class="text-sm text-on-primary-container/85">{step.text}</span>
                            </span>
                        </li>
                    {/each}
                </ul>
            </div>
        </div>

        <main class="mx-auto grid w-full max-w-md gap-6 rounded-panel bg-surface-lowest p-6 shadow-lift sm:p-8">
            <header class="grid gap-2">
                <h1 class="text-headline-mobile text-on-surface sm:text-headline">{title}</h1>
                {#if intro}<div class="text-sm text-pretty text-on-surface-variant">{@render intro()}</div>{/if}
            </header>
            {@render children()}
        </main>
    </div>
</div>
