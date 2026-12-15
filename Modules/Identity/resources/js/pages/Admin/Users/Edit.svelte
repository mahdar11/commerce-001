<script lang="ts">
    import { page, router, useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { confirmDialog, type ConfirmOptions } from '@/lib/dialog';
    import AdminUserForm from '../../../components/AdminUserForm.svelte';
    import type { AdminUserFormData, EditableAdminUser, RoleOption } from '../../../types';

    let { user, roles }: { user: EditableAdminUser; roles: RoleOption[] } = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm<AdminUserFormData>({ name: user.name, email: user.email, role: user.role ?? '' });

    let busy = $state(false);
    let error = $derived(($page.props.errors as Record<string, string> | undefined)?.user);

    async function act(action: string, dialog?: ConfirmOptions) {
        if (dialog && !(await confirmDialog(dialog))) {
            return;
        }

        router.post(`/admin/users/${user.id}/${action}`, {}, {
            preserveScroll: true,
            onStart: () => (busy = true),
            onFinish: () => (busy = false),
        });
    }

    const button = 'rounded-md border px-4 py-2 text-sm font-medium disabled:opacity-60';
    const neutral = `${button} border-neutral-300 bg-white text-neutral-800 hover:bg-neutral-100`;
    const danger = `${button} border-red-300 bg-white text-red-700 hover:bg-red-50`;
</script>

<AdminLayout title={`Akun ${user.name}`}>
    <AdminUserForm {form} {roles} lockRole={user.is_self} submitLabel="Simpan perubahan" onsubmit={() => $form.put(`/admin/users/${user.id}`)} />

    <section class="grid max-w-xl gap-4 border-t border-neutral-200 pt-6" aria-labelledby="access-heading">
        <h2 id="access-heading" class="text-lg font-semibold text-neutral-900">Akses masuk</h2>

        {#if error}
            <p role="alert" class="text-sm text-red-700">{error}</p>
        {/if}

        {#if user.is_active}
            <div class="grid justify-items-start gap-2">
                <p class="text-sm text-neutral-700">Lupa kata sandi, atau link sebelumnya kedaluwarsa? Kirim link baru ke {user.email}.</p>
                <button type="button" class={neutral} disabled={busy} onclick={() => act('invite')}>Kirim link kata sandi</button>
            </div>
        {/if}

        {#if user.is_self}
            <p class="text-sm text-neutral-700">Ini akun Anda. Untuk menonaktifkan atau mereset 2FA, minta Super Admin lain.</p>
        {:else}
            {#if user.has_two_factor}
                <div class="grid justify-items-start gap-2">
                    <p class="text-sm text-neutral-700">Ponsel staf hilang atau ganti? Reset 2FA, lalu {user.name} memasangnya lagi saat masuk.</p>
                    <button type="button" class={neutral} disabled={busy}
                        onclick={() => act('reset-two-factor', { title: `Reset 2FA ${user.name}?`, text: `Pastikan permintaan ini memang dari ${user.name}.`, confirmText: 'Reset 2FA', danger: true })}>Reset 2FA</button>
                </div>
            {/if}

            <div class="grid justify-items-start gap-2">
                {#if user.is_active}
                    <p class="text-sm text-neutral-700">Staf berhenti bekerja? Nonaktifkan akunnya. Ia langsung keluar dan tidak bisa masuk lagi.</p>
                    <button type="button" class={danger} disabled={busy}
                        onclick={() => act('deactivate', { title: `Nonaktifkan akun ${user.name}?`, text: 'Ia langsung keluar dan tidak bisa masuk lagi.', confirmText: 'Nonaktifkan akun', danger: true })}>Nonaktifkan akun</button>
                {:else}
                    <p class="text-sm text-neutral-700">Akun ini nonaktif, jadi {user.name} tidak bisa masuk.</p>
                    <button type="button" class={neutral} disabled={busy} onclick={() => act('activate')}>Aktifkan lagi</button>
                {/if}
            </div>
        {/if}
    </section>
</AdminLayout>
