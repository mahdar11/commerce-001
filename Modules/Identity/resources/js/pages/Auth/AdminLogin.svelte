<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';
    import type { AdminSharedProps } from '@/types/admin';

    let notice = $derived(($page.props as unknown as AdminSharedProps).flash?.success ?? null);

    const form = useForm({ email: '', password: '' });

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post('/admin/login', {
            onFinish: () => $form.reset('password'),
        });
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<svelte:head>
    <title>Masuk Admin</title>
</svelte:head>

<main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center gap-6 px-4 py-10">
    <header class="grid gap-1">
        <h1 class="text-2xl font-semibold text-neutral-900">Masuk ke panel admin</h1>
        <p class="text-sm text-neutral-600">Gunakan akun admin Anda. Kode 2FA diminta setelah kata sandi.</p>
    </header>

    {#if notice}
        <p role="status" class="rounded-md border border-neutral-300 bg-neutral-50 px-4 py-3 text-sm text-neutral-800">{notice}</p>
    {/if}

    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField
            id="email"
            name="email"
            label="Email"
            type="email"
            autocomplete="username"
            required
            value={$form.email}
            error={$form.errors.email}
            oninput={(event) => ($form.email = valueOf(event))}
        />

        <FormField
            id="password"
            name="password"
            label="Kata sandi"
            type="password"
            autocomplete="current-password"
            required
            value={$form.password}
            error={$form.errors.password}
            oninput={(event) => ($form.password = valueOf(event))}
        />

        <button
            type="submit"
            disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60"
        >
            {$form.processing ? 'Memproses…' : 'Masuk'}
        </button>
    </form>
</main>
