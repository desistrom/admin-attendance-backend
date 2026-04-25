<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ChevronLeft from 'lucide-svelte/icons/chevron-left';
    import ChevronRight from 'lucide-svelte/icons/chevron-right';
    import { Button } from '@/components/ui/button';

    let {
        paginator,
    }: {
        paginator: {
            current_page: number;
            last_page: number;
            prev_page_url: string | null;
            next_page_url: string | null;
            from: number | null;
            to: number | null;
            total: number;
        };
    } = $props();
</script>

<div
    class="flex flex-col gap-3 border-t border-border/70 pt-4 sm:flex-row sm:items-center sm:justify-between"
>
    <p class="text-sm text-muted-foreground">
        Menampilkan {paginator.from ?? 0}-{paginator.to ?? 0} dari {paginator.total}
        data.
    </p>

    <div class="flex items-center gap-2">
        <Button
            variant="outline"
            size="sm"
            disabled={!paginator.prev_page_url}
            asChild
        >
            {#snippet children(props)}
                {#if paginator.prev_page_url}
                    <Link
                        href={paginator.prev_page_url}
                        class={props.class}
                        preserveScroll
                    >
                        <ChevronLeft class="size-4" /> Prev
                    </Link>
                {:else}
                    <button type="button" class={props.class} disabled>
                        <ChevronLeft class="size-4" /> Prev
                    </button>
                {/if}
            {/snippet}
        </Button>

        <div class="px-2 text-sm text-muted-foreground">
            Page {paginator.current_page} / {paginator.last_page}
        </div>

        <Button
            variant="outline"
            size="sm"
            disabled={!paginator.next_page_url}
            asChild
        >
            {#snippet children(props)}
                {#if paginator.next_page_url}
                    <Link
                        href={paginator.next_page_url}
                        class={props.class}
                        preserveScroll
                    >
                        Next <ChevronRight class="size-4" />
                    </Link>
                {:else}
                    <button type="button" class={props.class} disabled>
                        Next <ChevronRight class="size-4" />
                    </button>
                {/if}
            {/snippet}
        </Button>
    </div>
</div>
