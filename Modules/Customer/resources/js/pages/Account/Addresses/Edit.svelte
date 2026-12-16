<script lang="ts">
    import BackLink from '@/components/store/BackLink.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import AddressForm from '../../../components/AddressForm.svelte';

    interface Props {
        address: {
            id: number;
            label: string;
            recipient_name: string;
            phone: string;
            address_line: string;
            shipping_location_id: number;
            location: string;
            postal_code: string;
            is_default: boolean;
        };
    }

    let { address }: Props = $props();
</script>

<svelte:head>
    <title>Ubah alamat</title>
</svelte:head>

<StoreLayout>
    <main class="mx-auto grid w-full max-w-2xl gap-6">
        <header class="grid gap-1">
            <BackLink href="/account/addresses" label="Alamat saya" />
            <h1 class="text-headline-mobile text-on-surface sm:text-headline">Ubah alamat</h1>
        </header>

        <AddressForm
            initial={{
                label: address.label,
                recipient_name: address.recipient_name,
                phone: address.phone,
                address_line: address.address_line,
                shipping_location_id: address.shipping_location_id,
                postal_code: address.postal_code,
                is_default: address.is_default,
            }}
            locationLabel={address.location}
            submitLabel="Simpan perubahan"
            defaultLocked={address.is_default}
            onsubmit={(form) => form.put(`/account/addresses/${address.id}`)}
        />
</main>
</StoreLayout>
