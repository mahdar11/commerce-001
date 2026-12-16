<script lang="ts">
    import { Link } from '@inertiajs/svelte';

    let { blockers }: { blockers: string[] } = $props();
</script>

<div class="grid gap-2 rounded-card border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
    <p class="font-medium">Akun belum bisa dihapus.</p>
    {#each blockers as reason (reason)}
        <p>{reason}</p>
    {/each}
    <Link href="/account/orders" class="justify-self-start font-medium underline underline-offset-2">Lihat pesanan saya</Link>
</div>
