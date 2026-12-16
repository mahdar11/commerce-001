<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import FormField from '@/components/FormField.svelte';
    import AuthLayout from '../../components/AuthLayout.svelte';

    interface Props {
        token: string;
        email: string;
    }

    let { token, email }: Props = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post('/reset-password', { onFinish: () => $form.reset('password', 'password_confirmation') });
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<svelte:head>
    <title>Buat kata sandi baru</title>
</svelte:head>

<AuthLayout title="Buat kata sandi baru">
    <form class="grid gap-4" onsubmit={submit} novalidate>
        <FormField id="email" name="email" label="Email" type="email" autocomplete="username" required
            value={$form.email} error={$form.errors.email} oninput={(event) => ($form.email = valueOf(event))} />
        <FormField id="password" name="password" label="Kata sandi baru" type="password" autocomplete="new-password" required
            hint="Minimal 8 karakter, berisi huruf dan angka."
            value={$form.password} error={$form.errors.password} oninput={(event) => ($form.password = valueOf(event))} />
        <FormField id="password_confirmation" name="password_confirmation" label="Ulangi kata sandi baru" type="password"
            autocomplete="new-password" required
            value={$form.password_confirmation} oninput={(event) => ($form.password_confirmation = valueOf(event))} />
        <button type="submit" disabled={$form.processing} class="btn-primary w-full">
            {$form.processing ? 'Menyimpan…' : 'Simpan kata sandi'}
        </button>
    </form>
</AuthLayout>
