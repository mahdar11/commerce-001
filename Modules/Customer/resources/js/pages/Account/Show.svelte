<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';

    interface Props {
        customer: { name: string; email: string; phone: string | null; group: 'retail' | 'reseller'; email_verified: boolean };
    }

    let { customer }: Props = $props();
    let flash = $derived(($page.props as { flash?: { success?: string | null } }).flash?.success ?? null);
</script>

<svelte:head>
    <title>Akun saya</title>
</svelte:head>

<main class="mx-auto grid max-w-2xl gap-6 px-4 py-10">
    <header class="flex items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold text-neutral-900">Akun saya</h1>
        <button type="button" onclick={() => router.post('/logout')}
            class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium hover:bg-neutral-100">
            Keluar
        </button>
    </header>

    {#if flash}
        <p role="status" class="rounded-md bg-green-50 px-3 py-2 text-sm text-green-800">{flash}</p>
    {/if}

    {#if !customer.email_verified}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p>Email belum diverifikasi. Cek kotak masuk Anda untuk link verifikasi.</p>
            <button type="button" onclick={() => router.post('/email/verification-notification')}
                class="rounded-md border border-amber-300 bg-white px-3 py-1.5 font-medium hover:bg-amber-100">
                Kirim ulang link
            </button>
        </div>
    {/if}

    <dl class="grid gap-3 rounded-lg border border-neutral-200 bg-white p-6 text-sm sm:grid-cols-[10rem_1fr]">
        <dt class="text-neutral-600">Nama</dt>
        <dd class="text-neutral-900">{customer.name}</dd>
        <dt class="text-neutral-600">Email</dt>
        <dd class="text-neutral-900">{customer.email}</dd>
        <dt class="text-neutral-600">Status email</dt>
        <dd class="text-neutral-900">{customer.email_verified ? 'Terverifikasi' : 'Belum diverifikasi'}</dd>
        <dt class="text-neutral-600">Nomor HP</dt>
        <dd class="text-neutral-900">{customer.phone ?? '—'}</dd>
        <dt class="text-neutral-600">Jenis akun</dt>
        <dd class="text-neutral-900">{customer.group === 'reseller' ? 'Reseller' : 'Retail'}</dd>
    </dl>

    <Link href="/account/profile" class="text-sm font-medium text-neutral-900 underline underline-offset-2">Ubah profil dan kata sandi</Link>
    <Link href="/account/orders" class="text-sm font-medium text-neutral-900 underline underline-offset-2">Pesanan saya</Link>
    <Link href="/account/addresses" class="text-sm font-medium text-neutral-900 underline underline-offset-2">Alamat saya</Link>
    <Link href="/account/wishlist" class="text-sm font-medium text-neutral-900 underline underline-offset-2">Wishlist</Link>
    <Link href="/account/reseller" class="text-sm font-medium text-neutral-900 underline underline-offset-2">
        {customer.group === 'reseller' ? 'Status reseller' : 'Ajukan jadi reseller'}
    </Link>
    <Link href="/account/delete" class="mt-4 justify-self-start text-sm text-neutral-600 underline underline-offset-2">Hapus akun</Link>
</main>
