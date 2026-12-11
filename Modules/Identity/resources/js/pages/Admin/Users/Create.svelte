<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import AdminUserForm from '../../../components/AdminUserForm.svelte';
    import type { AdminUserFormData, RoleOption } from '../../../types';

    let { roles }: { roles: RoleOption[] } = $props();

    const form = useForm<AdminUserFormData>({ name: '', email: '', role: '' });
</script>

<AdminLayout title="Tambah akun admin">
    <p class="max-w-xl text-sm text-neutral-700">
        Staf menerima email berisi link untuk membuat kata sandinya sendiri. Link berlaku 24 jam.
    </p>
    <AdminUserForm {form} {roles} submitLabel="Simpan dan kirim link" onsubmit={() => $form.post('/admin/users')} />
</AdminLayout>
