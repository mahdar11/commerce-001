<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';
    import GoogleSignIn from '../../components/GoogleSignIn.svelte';
    import AuthLayout from '../../components/AuthLayout.svelte';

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

<AuthLayout title="Masuk">
    {#snippet intro()}Belum punya akun? <Link href="/register" class="font-semibold text-primary underline underline-offset-2">Daftar</Link>{/snippet}

    {#if flash}
        <p role="status" class="rounded-control bg-success-soft px-4 py-3 text-sm text-success">{flash}</p>
    {/if}

    {#if google_login}
        <GoogleSignIn label="Masuk dengan Google" error={googleError} />
    {/if}

    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField id="email" name="email" label="Email" type="email" autocomplete="username" required
            value={$form.email} error={$form.errors.email} oninput={(event) => ($form.email = valueOf(event))} />
        <FormField id="password" name="password" label="Kata sandi" type="password" autocomplete="current-password" required
            value={$form.password} error={$form.errors.password} oninput={(event) => ($form.password = valueOf(event))} />

        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <label class="flex items-center gap-2 text-sm text-on-surface">
                <input type="checkbox" bind:checked={$form.remember} class="size-4" />
                Ingat saya di perangkat ini
            </label>
            <Link href="/forgot-password" class="text-sm font-semibold text-primary underline underline-offset-2">Lupa kata sandi?</Link>
        </div>

        <button type="submit" disabled={$form.processing} class="btn-primary w-full">
            {$form.processing ? 'Memproses…' : 'Masuk'}
        </button>
    </form>
</AuthLayout>
