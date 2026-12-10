<script lang="ts">
    import AdminLayout from '@/components/admin/AdminLayout.svelte';

    interface Props {
        admin: {
            name: string;
            email: string;
            roles: string[];
        };
    }

    let { admin }: Props = $props();
</script>

<AdminLayout title="Dasbor admin">
    <section class="grid gap-1 rounded-lg border border-neutral-200 bg-white p-6">
        <p class="text-sm text-neutral-600">{admin.name} · {admin.email}</p>
        <p class="text-sm text-neutral-600">Peran: {admin.roles.join(', ') || '—'}</p>
    </section>
</AdminLayout>
