<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import BackLink from '@/components/store/BackLink.svelte';
    import FormField from '@/components/FormField.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';

    interface Props {
        is_reseller: boolean;
        email_verified: boolean;
        can_apply: boolean;
        reapply_from: string | null;
        application: { status: 'pending' | 'approved' | 'rejected' | 'revoked'; store_name: string; note: string | null; created_at: string } | null;
        errors?: { application?: string };
    }

    let { is_reseller, email_verified, can_apply, reapply_from, application, errors = {} }: Props = $props();
    let flash = $derived(($page.props as { flash?: { success?: string | null } }).flash?.success ?? null);

    const form = useForm({ store_name: '', city: '', store_url: '', monthly_estimate: '' });

    const statusText: Record<string, string> = {
        pending: 'Sedang ditinjau',
        approved: 'Disetujui',
        rejected: 'Belum disetujui',
        revoked: 'Dicabut',
    };

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post('/account/reseller');
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<svelte:head>
    <title>Jadi reseller</title>
</svelte:head>

<StoreLayout>
    <main class="mx-auto grid w-full max-w-2xl gap-6">
        <header class="grid gap-1">
            <BackLink href="/account" label="Akun saya" />
            <h1 class="text-headline-mobile text-on-surface sm:text-headline">Jadi reseller</h1>
            <p class="text-sm text-on-surface-variant">
                Reseller mendapat harga grosir bertingkat. Jumlah dihitung per produk, boleh campur ukuran dan warna.
            </p>
        </header>

        {#if flash}
            <p role="status" class="rounded-control bg-success-soft px-4 py-3 text-sm text-success">{flash}</p>
        {/if}
        {#if errors.application}
            <p role="alert" class="rounded-control bg-red-50 px-4 py-3 text-sm text-red-800">{errors.application}</p>
        {/if}

        {#if is_reseller}
            <p class="rounded-card border border-success/20 bg-success-soft p-4 text-sm text-success">
                Akun Anda sudah reseller. Harga reseller tampil saat Anda masuk.
            </p>
        {:else if application}
            <section class="grid gap-1 store-card text-sm">
                <p><span class="text-on-surface-variant">Pengajuan terakhir:</span> {application.store_name}</p>
                <p><span class="text-on-surface-variant">Status:</span> <strong>{statusText[application.status]}</strong></p>
                {#if application.note}<p><span class="text-on-surface-variant">Catatan:</span> {application.note}</p>{/if}
                {#if reapply_from}<p class="text-on-surface-variant">Anda bisa mengajukan lagi mulai {reapply_from}.</p>{/if}
            </section>
        {/if}

        {#if can_apply}
            {#if !email_verified}
                <p class="rounded-control border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    Verifikasi email Anda dulu sebelum mengajukan. <Link href="/account" class="font-medium underline">Kirim ulang link verifikasi</Link>
                </p>
            {:else}
                <form class="grid gap-4 store-card" onsubmit={submit} novalidate>
                    <FormField id="store_name" name="store_name" label="Nama toko" required
                        value={$form.store_name} error={$form.errors.store_name} oninput={(e) => ($form.store_name = valueOf(e))} />
                    <FormField id="city" name="city" label="Kota" required
                        value={$form.city} error={$form.errors.city} oninput={(e) => ($form.city = valueOf(e))} />
                    <FormField id="store_url" name="store_url" label="Link toko online atau media sosial (opsional)"
                        hint="Mis. https://instagram.com/namatoko" value={$form.store_url} error={$form.errors.store_url}
                        oninput={(e) => ($form.store_url = valueOf(e))} />
                    <div class="grid gap-1.5">
                        <label for="monthly_estimate" class="text-sm font-medium text-on-surface">Perkiraan pembelian per bulan (pcs, opsional)</label>
                        <input id="monthly_estimate" type="number" min="1" step="1" inputmode="numeric" bind:value={$form.monthly_estimate}
                            aria-invalid={$form.errors.monthly_estimate ? 'true' : undefined}
                            class="w-40 rounded-control border border-outline-variant px-3 py-2 text-sm aria-invalid:border-red-600" />
                        {#if $form.errors.monthly_estimate}<p role="alert" class="text-sm text-red-700">{$form.errors.monthly_estimate}</p>{/if}
                    </div>
                    <button type="submit" disabled={$form.processing}
                        class="justify-self-start btn-primary">
                        Kirim pengajuan
                    </button>
                </form>
            {/if}
        {/if}
</main>
</StoreLayout>
