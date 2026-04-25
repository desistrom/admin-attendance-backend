<script lang="ts">
    import MapPinned from 'lucide-svelte/icons/map-pinned';
    import Radar from 'lucide-svelte/icons/radar';
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from '@/components/ui/card';

    let {
        title = 'Schedule location',
        latitude,
        longitude,
        radius,
    }: {
        title?: string;
        latitude?: number | null;
        longitude?: number | null;
        radius?: number | null;
    } = $props();

    const hasCoordinates = $derived(
        latitude !== undefined &&
            latitude !== null &&
            longitude !== undefined &&
            longitude !== null,
    );
    const mapSrc = $derived(
        hasCoordinates
            ? `https://www.google.com/maps?q=${latitude},${longitude}&z=17&output=embed`
            : null,
    );
</script>

<Card
    class="overflow-hidden border-sidebar-border/70 dark:border-sidebar-border"
>
    <CardHeader class="space-y-1">
        <CardTitle>{title}</CardTitle>
        <p class="text-sm text-muted-foreground">
            Visualisasi titik lokasi absensi dan radius yang diizinkan.
        </p>
    </CardHeader>

    <CardContent class="space-y-4">
        {#if hasCoordinates && mapSrc}
            <div
                class="overflow-hidden rounded-xl border border-border bg-muted/30"
            >
                <iframe
                    src={mapSrc}
                    {title}
                    class="h-64 w-full"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                ></iframe>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-border/70 bg-muted/20 p-4">
                    <div
                        class="mb-2 flex items-center gap-2 text-sm font-medium"
                    >
                        <MapPinned class="size-4 text-sky-500" /> Latitude
                    </div>
                    <div class="text-sm text-muted-foreground">{latitude}</div>
                </div>

                <div class="rounded-xl border border-border/70 bg-muted/20 p-4">
                    <div
                        class="mb-2 flex items-center gap-2 text-sm font-medium"
                    >
                        <MapPinned class="size-4 text-sky-500" /> Longitude
                    </div>
                    <div class="text-sm text-muted-foreground">{longitude}</div>
                </div>

                <div class="rounded-xl border border-border/70 bg-muted/20 p-4">
                    <div
                        class="mb-2 flex items-center gap-2 text-sm font-medium"
                    >
                        <Radar class="size-4 text-emerald-500" /> Radius
                    </div>
                    <div class="text-sm text-muted-foreground">
                        {radius ?? 0} meter
                    </div>
                </div>
            </div>
        {:else}
            <div
                class="rounded-xl border border-dashed border-border p-6 text-sm text-muted-foreground"
            >
                Belum ada koordinat yang bisa divisualisasikan.
            </div>
        {/if}
    </CardContent>
</Card>
