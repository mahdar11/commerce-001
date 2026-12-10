<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AddressForm from '../../../components/AddressForm.svelte';
</script>

<svelte:head>
    <title>Tambah alamat</title>
</svelte:head>

<main class="mx-auto grid max-w-2xl gap-6 px-4 py-10">
    <header class="grid gap-1">
        <Link href="/account/addresses" class="text-sm text-neutral-600 underline underline-offset-2">← Alamat saya</Link>
        <h1 class="text-2xl font-semibold text-neutral-900">Tambah alamat</h1>
    </header>

    <AddressForm
        initial={{ label: 'Rumah', recipient_name: '', phone: '', address_line: '', shipping_location_id: null, postal_code: '', is_default: false }}
        locationLabel={null}
        submitLabel="Simpan alamat"
        onsubmit={(form) => form.post('/account/addresses')}
    />
</main>
