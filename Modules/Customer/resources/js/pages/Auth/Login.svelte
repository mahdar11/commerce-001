<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';
    import GoogleSignIn from '../../components/GoogleSignIn.svelte';

    let { google_login = false }: { google_login?: boolean } = $props();

    const form = useForm({ email: '', password: '', remember: false });
    let googleError = $derived(($page.props as { errors?: Record<string, string> }).errors?.google ?? null);
    let flash = $derived(($page.props as { flash?: { success?: string | null } }).flash?.success ?? null);

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post('/login', { onFinish: () => $form.reset('password') });
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<svelte:head>
    <title>Masuk</title>
</svelte:head>

<main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center gap-6 px-4 py-10">
    <header class="grid gap-1">
        <h1 class="text-2xl font-semibold text-neutral-900">Masuk</h1>
        <p class="text-sm text-neutral-600">
            Belum punya akun? <Link href="/register" class="font-medium text-neutral-900 underline underline-offset-2">Daftar</Link>
        </p>
    </header>

    {#if flash}
        <p role="status" class="rounded-md bg-green-50 px-3 py-2 text-sm text-green-800">{flash}</p>
    {/if}

    {#if google_login}
        <GoogleSignIn label="Masuk dengan Google" error={googleError} />
    {/if}

    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField id="email" name="email" label="Email" type="email" autocomplete="username" required
            value={$form.email} error={$form.errors.email} oninput={(event) => ($form.email = valueOf(event))} />
        <FormField id="password" name="password" label="Kata sandi" type="password" autocomplete="current-password" required
            value={$form.password} error={$form.errors.password} oninput={(event) => ($form.password = valueOf(event))} />

        <div class="flex items-center justify-between gap-2">
            <label class="flex items-center gap-2 text-sm text-neutral-800">
                <input type="checkbox" bind:checked={$form.remember} />
                Ingat saya di perangkat ini
            </label>
            <Link href="/forgot-password" class="text-sm font-medium text-neutral-900 underline underline-offset-2">Lupa kata sandi?</Link>
        </div>

        <button type="submit" disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {$form.processing ? 'Memproses…' : 'Masuk'}
        </button>
    </form>
</main>
