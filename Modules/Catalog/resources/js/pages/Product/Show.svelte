<script lang="ts">
    let { product }: { product: { name: string; slug: string } } = $props();
</script>

<main class="mx-auto max-w-3xl p-6">
    <h1 class="text-2xl font-semibold">{product.name}</h1>
</main>
