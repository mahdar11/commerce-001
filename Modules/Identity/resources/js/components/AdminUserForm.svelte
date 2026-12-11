<script lang="ts">
    import type { InertiaForm } from '@inertiajs/svelte';
    import type { Writable } from 'svelte/store';
    import FormField from '@/components/FormField.svelte';
    import type { AdminUserFormData, RoleOption } from '../types';

    interface Props {
        form: Writable<InertiaForm<AdminUserFormData>>;
        roles: RoleOption[];
        submitLabel: string;
        onsubmit: () => void;
        /** Akun sendiri: perannya hanya bisa diubah Super Admin lain. */
        lockRole?: boolean;
    }

    let { form, roles, submitLabel, onsubmit, lockRole = false }: Props = $props();

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit();
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<form class="grid max-w-xl gap-4" onsubmit={submit} novalidate>
    <FormField id="name" name="name" label="Nama" autocomplete="off" required value={$form.name} error={$form.errors.name}
        oninput={(event) => ($form.name = valueOf(event))} />
    <FormField id="email" name="email" label="Email" type="email" autocomplete="off" required value={$form.email} error={$form.errors.email}
        hint="Dipakai untuk masuk ke panel admin." oninput={(event) => ($form.email = valueOf(event))} />

    <fieldset class="grid gap-2" disabled={lockRole} aria-describedby={$form.errors.role ? 'role-error' : lockRole ? 'role-hint' : undefined}>
        <legend class="mb-1.5 text-sm font-medium text-neutral-800">Peran</legend>
        {#each roles as role (role.value)}
            <label class="flex cursor-pointer gap-3 rounded-md border border-neutral-300 bg-white px-3 py-2.5 text-sm has-checked:border-neutral-900 has-disabled:cursor-not-allowed has-disabled:opacity-60">
                <input type="radio" name="role" value={role.value} bind:group={$form.role} class="mt-0.5" />
                <span class="grid">
                    <span class="font-medium text-neutral-900">{role.label}</span>
                    <span class="text-neutral-600">{role.summary}</span>
                </span>
            </label>
        {/each}
    </fieldset>
    {#if lockRole}
        <p id="role-hint" class="text-sm text-neutral-600">Peran akun Anda sendiri hanya bisa diubah Super Admin lain.</p>
    {/if}
    {#if $form.errors.role}
        <p id="role-error" role="alert" class="text-sm text-red-700">{$form.errors.role}</p>
    {/if}

    <button type="submit" disabled={$form.processing}
        class="justify-self-start rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
        {$form.processing ? 'Menyimpan…' : submitLabel}
    </button>
</form>
