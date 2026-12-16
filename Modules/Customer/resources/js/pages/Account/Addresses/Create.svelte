<script lang="ts">
    import BackLink from '@/components/store/BackLink.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import AddressForm from '../../../components/AddressForm.svelte';
</script>

<svelte:head>
    <title>Tambah alamat</title>
</svelte:head>

<StoreLayout>
    <main class="mx-auto grid w-full max-w-2xl gap-6">
        <header class="grid gap-1">
            <BackLink href="/account/addresses" label="Alamat saya" />
            <h1 class="text-headline-mobile text-on-surface sm:text-headline">Tambah alamat</h1>
        </header>

        <AddressForm
            initial={{ label: 'Rumah', recipient_name: '', phone: '', address_line: '', shipping_location_id: null, postal_code: '', is_default: false }}
            locationLabel={null}
            submitLabel="Simpan alamat"
            onsubmit={(form) => form.post('/account/addresses')}
        />
</main>
</StoreLayout>
