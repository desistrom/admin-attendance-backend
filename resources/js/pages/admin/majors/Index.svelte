<script module lang="ts">
    import { index as dashboardPage } from '@/actions/App/Http/Controllers/Admin/DashboardController';
    import { index as majorsIndexPage } from '@/actions/App/Http/Controllers/Admin/MajorController';

    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard Admin', href: dashboardPage() },
            { title: 'Major Management', href: majorsIndexPage() },
        ],
    };
</script>

<script lang="ts">
    import { Form, Link, router } from '@inertiajs/svelte';
    import Pencil from 'lucide-svelte/icons/pencil';
    import Trash2 from 'lucide-svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import Pagination from '@/components/admin/Pagination.svelte';
    import StatCard from '@/components/admin/StatCard.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Card,
        CardContent,
        CardHeader,
        CardTitle,
    } from '@/components/ui/card';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import {
        destroy,
        index as majorsPageRoute,
        store,
        update,
    } from '@/actions/App/Http/Controllers/Admin/MajorController';

    type MajorRow = { id: number; name: string; students_count: number };
    type Paginator<T> = {
        data: T[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
        from: number | null;
        to: number | null;
        total: number;
    };

    let {
        majors,
        editingMajor,
        stats,
    }: {
        majors: Paginator<MajorRow>;
        editingMajor: { id: number; name: string } | null;
        stats: { total: number; students: number };
    } = $props();

    const removeMajor = (majorId: number) => {
        if (!confirm('Delete this major?')) {
            return;
        }

        router.delete(destroy({ major: majorId }), { preserveScroll: true });
    };
</script>

<AppHead title="Major Management" />

<div class="flex flex-col gap-6 p-4">
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-semibold tracking-tight">Major Management</h1>
        <p class="text-sm text-muted-foreground">
            Kelola jurusan sekolah yang dipakai untuk siswa dan laporan absensi.
        </p>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <StatCard
            title="Total Majors"
            value={stats.total}
            description="Jumlah jurusan aktif di sistem."
        />
        <StatCard
            title="Students Assigned"
            value={stats.students}
            description="Total siswa yang sudah terhubung ke jurusan."
            tone="success"
        />
    </div>

    <div class="grid gap-6 xl:grid-cols-[0.8fr,1.5fr]">
        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader
                class="flex flex-row items-center justify-between gap-3"
            >
                <CardTitle
                    >{editingMajor ? 'Edit major' : 'Create major'}</CardTitle
                >
                {#if editingMajor}
                    <Button variant="outline" size="sm" asChild>
                        {#snippet children(props)}
                            <Link href={majorsPageRoute()} class={props.class}
                                >Mode create</Link
                            >
                        {/snippet}
                    </Button>
                {/if}
            </CardHeader>
            <CardContent>
                <Form
                    {...editingMajor
                        ? update.form({ major: editingMajor.id })
                        : store.form()}
                    class="grid gap-4"
                >
                    {#snippet children({ errors, processing })}
                        <div class="grid gap-2">
                            <Label for="name">Major name</Label>
                            <Input
                                id="name"
                                name="name"
                                value={editingMajor?.name ?? ''}
                            />
                            {#if errors.name}<p
                                    class="text-sm text-destructive"
                                >
                                    {errors.name}
                                </p>{/if}
                        </div>
                        <div class="flex items-center gap-2">
                            <Button type="submit" disabled={processing}
                                >{editingMajor
                                    ? 'Update major'
                                    : 'Create major'}</Button
                            >
                            {#if editingMajor}
                                <Button type="button" variant="outline" asChild>
                                    {#snippet children(props)}
                                        <Link
                                            href={majorsPageRoute()}
                                            class={props.class}>Cancel</Link
                                        >
                                    {/snippet}
                                </Button>
                            {/if}
                        </div>
                    {/snippet}
                </Form>
            </CardContent>
        </Card>

        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader><CardTitle>Major list</CardTitle></CardHeader>
            <CardContent class="space-y-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-muted-foreground">
                        <tr class="border-b border-border/70">
                            <th class="px-3 py-3 font-medium">Name</th>
                            <th class="px-3 py-3 font-medium">Students</th>
                            <th class="px-3 py-3 font-medium text-right"
                                >Action</th
                            >
                        </tr>
                    </thead>
                    <tbody>
                        {#each majors.data as major (major.id)}
                            <tr class="border-b border-border/60">
                                <td class="px-3 py-3 font-medium"
                                    >{major.name}</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{major.students_count}</td
                                >
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            {#snippet children(props)}
                                                <Link
                                                    href={majorsPageRoute({
                                                        query: {
                                                            edit: major.id,
                                                        },
                                                    })}
                                                    class={props.class}
                                                    preserveScroll
                                                >
                                                    <Pencil class="size-4" /> Edit
                                                </Link>
                                            {/snippet}
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onclick={() =>
                                                removeMajor(major.id)}
                                        >
                                            <Trash2
                                                class="size-4 text-destructive"
                                            /> Delete
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
                <Pagination paginator={majors} />
            </CardContent>
        </Card>
    </div>
</div>
