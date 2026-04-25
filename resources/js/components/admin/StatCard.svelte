<script lang="ts">
    import type { Component, SvelteComponent } from 'svelte';
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from '@/components/ui/card';

    type IconComponent =
        | Component<{ class?: string }>
        | (new (...args: any[]) => SvelteComponent<{ class?: string }>);

    let {
        title,
        value,
        description,
        icon,
        tone = 'default',
    }: {
        title: string;
        value: string | number;
        description: string;
        icon?: IconComponent;
        tone?: 'default' | 'success' | 'warning' | 'danger';
    } = $props();

    const toneClasses = {
        default: 'from-slate-950/5 to-transparent dark:from-white/5',
        success: 'from-emerald-500/15 to-transparent',
        warning: 'from-amber-500/15 to-transparent',
        danger: 'from-rose-500/15 to-transparent',
    };
</script>

<Card
    class="relative overflow-hidden border-sidebar-border/70 dark:border-sidebar-border"
>
    <div
        class={`absolute inset-x-0 top-0 h-24 bg-gradient-to-b ${toneClasses[tone]}`}
    ></div>

    <CardHeader
        class="relative flex flex-row items-start justify-between space-y-0"
    >
        <div class="space-y-1">
            <CardTitle class="text-sm font-medium text-muted-foreground"
                >{title}</CardTitle
            >
            <div class="text-3xl font-semibold tracking-tight">{value}</div>
        </div>

        {#if icon}
            <div
                class="rounded-full border border-border/70 bg-background/90 p-2 shadow-sm"
            >
                <icon class="size-4"></icon>
            </div>
        {/if}
    </CardHeader>

    <CardContent class="relative pt-0 text-sm text-muted-foreground">
        {description}
    </CardContent>
</Card>
