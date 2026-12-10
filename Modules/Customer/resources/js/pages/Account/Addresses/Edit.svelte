<script lang="ts">
    import { Link } from '@inertiajs/svelte';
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

<main class="mx-auto grid max-w-2xl gap-6 px-4 py-10">
    <header class="grid gap-1">
        <Link href="/account/addresses" class="text-sm text-neutral-600 underline underline-offset-2">← Alamat saya</Link>
        <h1 class="text-2xl font-semibold text-neutral-900">Ubah alamat</h1>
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
