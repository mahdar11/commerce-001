<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatDateTime } from '@/lib/datetime';
    import type { AdminStatus, AdminUserRow } from '../../../types';

    let { users }: { users: AdminUserRow[] } = $props();

    const tone: Record<AdminStatus, string> = {
        active: 'font-medium text-green-800',
        invited: 'text-amber-800',
        no_two_factor: 'text-amber-800',
        inactive: 'text-neutral-500',
    };
</script>

<AdminLayout title="Pengguna">
    {#snippet actions()}
        <Link href="/admin/users/create" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">Tambah akun admin</Link>
    {/snippet}

    <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Nama</th>
                    <th scope="col" class="px-4 py-3 font-medium">Peran</th>
                    <th scope="col" class="px-4 py-3 font-medium">Status</th>
                    <th scope="col" class="px-4 py-3 font-medium">Terakhir masuk</th>
                    <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                {#each users as user (user.id)}
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium text-neutral-900">{user.name}{user.is_self ? ' (Anda)' : ''}</p>
                            <p class="text-neutral-600">{user.email}</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-neutral-900">{user.role_label ?? 'Tanpa peran'}</td>
                        <td class="px-4 py-3 whitespace-nowrap {tone[user.status]}">{user.status_label}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-neutral-700">{user.last_login_at ? formatDateTime(user.last_login_at) : '—'}</td>
                        <td class="px-4 py-3 text-right">
                            <Link href={`/admin/users/${user.id}/edit`} class="font-medium text-neutral-900 underline-offset-2 hover:underline">
                                Ubah <span class="sr-only">{user.name}</span>
                            </Link>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</AdminLayout>
