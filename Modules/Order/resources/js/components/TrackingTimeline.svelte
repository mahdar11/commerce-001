<script lang="ts">
    import { formatDateTime } from '@/lib/datetime';
    import type { TrackingRow } from '../types';

    interface Props {
        /** Riwayat dari kurir, terbaru di atas (urutan dari server). */
        tracking: TrackingRow[];
        labelledby: string;
    }

    let { tracking, labelledby }: Props = $props();
</script>

<ol class="grid gap-3 border-l border-neutral-200 pl-4" aria-labelledby={labelledby}>
    {#each tracking as row, index (`${row.occurred_at}|${row.description}`)}
        <li class="relative">
            <span aria-hidden="true"
                class="absolute top-1.5 -left-[1.3rem] size-2.5 rounded-full {index === 0 ? 'bg-green-600' : 'bg-neutral-300'}"></span>
            <p class={index === 0 ? 'font-medium text-neutral-900' : 'text-neutral-700'}>{row.description}</p>
            <p class="text-xs text-neutral-600">
                <time datetime={row.occurred_at}>{formatDateTime(row.occurred_at)}</time>{row.location ? ` · ${row.location}` : ''}
            </p>
        </li>
    {/each}
</ol>
