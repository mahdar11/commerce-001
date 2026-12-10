<script lang="ts">
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import AttributeValueForm from '../../../components/AttributeValueForm.svelte';
    import AttributeValueRow from '../../../components/AttributeValueRow.svelte';
    import type { AdminAttribute } from '../../../types';

    interface Props {
        attributes: AdminAttribute[];
        errors?: { attribute_value?: string };
    }

    let { attributes, errors = {} }: Props = $props();
</script>

<AdminLayout title="Atribut varian">
    <p class="text-sm text-neutral-600">
        Ukuran dan warna yang bisa dipilih di generator varian. Kode masuk ke SKU (mis. GMS-0001-HTM-L), jadi hanya label,
        warna, dan urutan yang bisa diubah. Nilai yang sudah dipakai varian tidak bisa dihapus.
    </p>

    {#if errors.attribute_value}
        <p role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{errors.attribute_value}</p>
    {/if}

    {#if attributes.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">
            Belum ada atribut. Jalankan seeder atribut katalog.
        </p>
    {/if}

    {#each attributes as attribute (attribute.id)}
        <section aria-labelledby="attribute-{attribute.code}" class="grid gap-4 rounded-lg border border-neutral-200 bg-white p-6">
            <h2 id="attribute-{attribute.code}" class="text-base font-semibold text-neutral-900">
                {attribute.name} <span class="font-normal text-neutral-500">({attribute.values.length})</span>
            </h2>

            {#if attribute.values.length > 0}
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 text-neutral-600">
                            <tr>
                                <th scope="col" class="px-4 py-2 font-medium">Kode</th>
                                <th scope="col" class="px-4 py-2 font-medium">Label</th>
                                {#if attribute.type === 'swatch'}<th scope="col" class="px-4 py-2 font-medium">Warna</th>{/if}
                                <th scope="col" class="px-4 py-2 font-medium">Urutan</th>
                                <th scope="col" class="px-4 py-2 text-right font-medium">Varian</th>
                                <th scope="col" class="px-4 py-2"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            {#each attribute.values as value (value.id)}
                                <AttributeValueRow {value} swatch={attribute.type === 'swatch'} />
                            {/each}
                        </tbody>
                    </table>
                </div>
            {/if}

            <div class="border-t border-neutral-200 pt-4">
                <h3 class="mb-2 text-sm font-semibold text-neutral-900">Tambah {attribute.name.toLowerCase()}</h3>
                <AttributeValueForm {attribute} />
            </div>
        </section>
    {/each}
</AdminLayout>
