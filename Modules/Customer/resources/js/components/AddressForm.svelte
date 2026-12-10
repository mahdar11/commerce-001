<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';
    import LocationPicker, { type LocationOption } from './LocationPicker.svelte';

    export interface AddressFormValues {
        label: string;
        recipient_name: string;
        phone: string;
        address_line: string;
        shipping_location_id: number | null;
        postal_code: string;
        is_default: boolean;
    }

    interface Props {
        initial: AddressFormValues;
        locationLabel: string | null;
        submitLabel: string;
        /** Alamat utama tidak bisa dilepas dari sini; pilih alamat lain sebagai utama. */
        defaultLocked?: boolean;
        onsubmit: (form: ReturnType<typeof useForm<AddressFormValues>>) => void;
    }

    let { initial, locationLabel, submitLabel, defaultLocked = false, onsubmit }: Props = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm<AddressFormValues>({ ...initial });
    // svelte-ignore state_referenced_locally
    let selected = $state(initial.shipping_location_id && locationLabel ? { id: initial.shipping_location_id, label: locationLabel } : null);

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }

    function pickLocation(location: LocationOption) {
        selected = { id: location.id, label: location.label };
        $form.shipping_location_id = location.id;
        if ($form.postal_code === '' && location.postal_code) {
            $form.postal_code = location.postal_code;
        }
    }

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit(form);
    }
</script>

<form class="grid gap-4 rounded-lg border border-neutral-200 bg-white p-6" onsubmit={submit} novalidate>
    {#if ($form.errors as Record<string, string>).address}
        <p role="alert" class="rounded-md bg-red-50 px-3 py-2 text-sm text-red-800">{($form.errors as Record<string, string>).address}</p>
    {/if}

    <FormField id="label" name="label" label="Label alamat" hint="Mis. Rumah, Kantor, Kos" required
        value={$form.label} error={$form.errors.label} oninput={(e) => ($form.label = valueOf(e))} />
    <FormField id="recipient_name" name="recipient_name" label="Nama penerima" autocomplete="name" required
        value={$form.recipient_name} error={$form.errors.recipient_name} oninput={(e) => ($form.recipient_name = valueOf(e))} />
    <FormField id="phone" name="phone" label="Nomor HP penerima" type="tel" autocomplete="tel" required
        hint="Dipakai kurir JNE untuk menghubungi penerima." value={$form.phone} error={$form.errors.phone}
        oninput={(e) => ($form.phone = valueOf(e))} />

    <LocationPicker id="shipping_location" label="Kecamatan" {selected} error={$form.errors.shipping_location_id} onselect={pickLocation} />

    <div class="grid gap-1.5">
        <label for="address_line" class="text-sm font-medium text-neutral-800">Alamat lengkap</label>
        <textarea id="address_line" rows="3" maxlength="255" autocomplete="street-address" bind:value={$form.address_line}
            aria-invalid={$form.errors.address_line ? 'true' : undefined}
            aria-describedby={$form.errors.address_line ? 'address_line-error' : 'address_line-hint'}
            class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900/40 aria-[invalid=true]:border-red-600"></textarea>
        <p id="address_line-hint" class="text-sm text-neutral-500">Nama jalan, nomor rumah, RT/RW, patokan.</p>
        {#if $form.errors.address_line}<p id="address_line-error" role="alert" class="text-sm text-red-700">{$form.errors.address_line}</p>{/if}
    </div>

    <FormField id="postal_code" name="postal_code" label="Kode pos" autocomplete="postal-code" required
        value={$form.postal_code} error={$form.errors.postal_code} oninput={(e) => ($form.postal_code = valueOf(e))} />

    {#if defaultLocked}
        <p class="text-sm text-neutral-700">Ini alamat utama Anda.</p>
    {:else}
        <label class="flex items-center gap-2 text-sm text-neutral-800">
            <input type="checkbox" bind:checked={$form.is_default} class="size-4" />
            Jadikan alamat utama
        </label>
    {/if}

    <button type="submit" disabled={$form.processing}
        class="justify-self-start rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
        {submitLabel}
    </button>
</form>
