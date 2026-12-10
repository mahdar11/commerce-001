<script lang="ts">
    import { router } from '@inertiajs/svelte';

    interface Props {
        admin: {
            name: string;
            email: string;
            roles: string[];
        };
    }

    let { admin }: Props = $props();

    function logout() {
        router.post('/admin/logout');
    }
</script>

<svelte:head>
    <title>Dasbor Admin</title>
</svelte:head>

<main class="mx-auto grid max-w-3xl gap-6 px-4 py-10">
    <header class="flex items-center justify-between gap-4">
        <div class="grid gap-1">
            <h1 class="text-2xl font-semibold text-neutral-900">Dasbor admin</h1>
            <p class="text-sm text-neutral-600">{admin.name} · {admin.email}</p>
            <p class="text-sm text-neutral-600">Peran: {admin.roles.join(', ') || '—'}</p>
        </div>
        <button
            type="button"
            onclick={logout}
            class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-100"
        >
            Keluar
        </button>
    </header>
</main>
