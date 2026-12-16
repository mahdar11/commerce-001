<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Heart from '@lucide/svelte/icons/heart';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Package from '@lucide/svelte/icons/package';
    import Store from '@lucide/svelte/icons/store';
    import UserRound from '@lucide/svelte/icons/user-round';
    import StoreLayout from '@/components/store/StoreLayout.svelte';

    interface Props {
        customer: { name: string; email: string; phone: string | null; group: 'retail' | 'reseller'; email_verified: boolean };
    }

    let { customer }: Props = $props();
    let flash = $derived(($page.props as { flash?: { success?: string | null } }).flash?.success ?? null);

    let menu = $derived([
        { href: '/account/orders', label: 'Pesanan saya', Icon: Package },
        { href: '/account/wishlist', label: 'Wishlist', Icon: Heart },
        { href: '/account/addresses', label: 'Alamat saya', Icon: MapPin },
        { href: '/account/profile', label: 'Ubah profil dan kata sandi', Icon: UserRound },
        { href: '/account/reseller', label: customer.group === 'reseller' ? 'Status reseller' : 'Ajukan jadi reseller', Icon: Store },
    ]);
</script>

<svelte:head>
    <title>Akun saya</title>
</svelte:head>

<StoreLayout>
    <main class="mx-auto grid w-full max-w-2xl gap-6">
        <header class="flex items-center justify-between gap-4">
            <h1 class="text-headline-mobile text-on-surface sm:text-headline">Akun saya</h1>
            <button type="button" onclick={() => router.post('/logout')} class="btn-secondary">
                Keluar
            </button>
        </header>

        {#if flash}
            <p role="status" class="rounded-control bg-success-soft px-4 py-3 text-sm text-success">{flash}</p>
        {/if}

        {#if !customer.email_verified}
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p>Email belum diverifikasi. Cek kotak masuk Anda untuk link verifikasi.</p>
                <button type="button" onclick={() => router.post('/email/verification-notification')}
                    class="rounded-control border border-amber-300 bg-surface-lowest px-3 py-1.5 font-medium hover:bg-amber-100">
                    Kirim ulang link
                </button>
            </div>
        {/if}

        <dl class="grid gap-3 store-card text-sm sm:grid-cols-[10rem_1fr]">
            <dt class="text-on-surface-variant">Nama</dt>
            <dd class="text-on-surface">{customer.name}</dd>
            <dt class="text-on-surface-variant">Email</dt>
            <dd class="text-on-surface">{customer.email}</dd>
            <dt class="text-on-surface-variant">Status email</dt>
            <dd class="text-on-surface">{customer.email_verified ? 'Terverifikasi' : 'Belum diverifikasi'}</dd>
            <dt class="text-on-surface-variant">Nomor HP</dt>
            <dd class="text-on-surface">{customer.phone ?? '—'}</dd>
            <dt class="text-on-surface-variant">Jenis akun</dt>
            <dd class="text-on-surface">{customer.group === 'reseller' ? 'Reseller' : 'Retail'}</dd>
        </dl>

        <nav aria-label="Menu akun saya">
            <ul class="grid overflow-hidden rounded-card bg-surface-lowest shadow-rest">
                {#each menu as item (item.href)}
                    <li class="border-t border-surface-container first:border-t-0">
                        <Link href={item.href} class="flex items-center gap-4 px-5 py-4 text-sm font-medium text-on-surface hover:bg-primary-soft hover:text-primary focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary sm:px-6">
                            <item.Icon class="size-5 text-primary" strokeWidth={1.75} aria-hidden="true" />
                            <span class="flex-1">{item.label}</span>
                            <ChevronRight class="size-4 text-on-surface-variant" strokeWidth={1.75} aria-hidden="true" />
                        </Link>
                    </li>
                {/each}
            </ul>
        </nav>
        <Link href="/account/delete" class="mt-4 justify-self-start text-sm text-on-surface-variant underline underline-offset-2">Hapus akun</Link>
</main>
</StoreLayout>
