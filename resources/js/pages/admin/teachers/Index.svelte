<script module lang="ts">
    import { index as dashboardPage } from '@/actions/App/Http/Controllers/Admin/DashboardController';
    import { index as teachersIndexPage } from '@/actions/App/Http/Controllers/Admin/TeacherController';

    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard Admin', href: dashboardPage() },
            { title: 'Teacher Management', href: teachersIndexPage() },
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
        index as teachersPageRoute,
        store,
        update,
    } from '@/actions/App/Http/Controllers/Admin/TeacherController';

    type Option = { id: number; label: string };
    type TeacherRow = {
        id: number;
        user_id: number;
        user_name: string;
        username: string;
        name: string;
        subject: string;
        class: string | null;
    };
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
        teachers,
        editingTeacher,
        userOptions,
        stats,
    }: {
        teachers: Paginator<TeacherRow>;
        editingTeacher: TeacherRow | null;
        userOptions: Option[];
        stats: { total: number; with_homeroom: number };
    } = $props();

    const removeTeacher = (teacherId: number) => {
        if (!confirm('Delete this teacher profile?')) {
            return;
        }

        router.delete(destroy({ teacher: teacherId }), {
            preserveScroll: true,
        });
    };
</script>

<AppHead title="Teacher Management" />

<div class="flex flex-col gap-6 p-4">
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-semibold tracking-tight">
            Teacher Management
        </h1>
        <p class="text-sm text-muted-foreground">
            Kelola guru, mata pelajaran, dan kelas binaan.
        </p>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <StatCard
            title="Total Teachers"
            value={stats.total}
            description="Profil guru yang tersimpan di sistem."
        />
        <StatCard
            title="Homeroom Assigned"
            value={stats.with_homeroom}
            description="Guru dengan class assignment aktif."
            tone="success"
        />
    </div>
    <div class="grid gap-6 xl:grid-cols-[0.95fr,1.45fr]">
        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader
                class="flex flex-row items-center justify-between gap-3"
            >
                <CardTitle
                    >{editingTeacher
                        ? 'Edit teacher'
                        : 'Create teacher'}</CardTitle
                >
                {#if editingTeacher}
                    <Button variant="outline" size="sm" asChild>
                        {#snippet children(props)}
                            <Link href={teachersPageRoute()} class={props.class}
                                >Mode create</Link
                            >
                        {/snippet}
                    </Button>
                {/if}
            </CardHeader>
            <CardContent>
                <Form
                    {...editingTeacher
                        ? update.form({ teacher: editingTeacher.id })
                        : store.form()}
                    class="grid gap-4"
                >
                    {#snippet children({ errors, processing })}
                        <div class="grid gap-2">
                            <Label for="user_id">User account</Label>
                            <select
                                id="user_id"
                                name="user_id"
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs"
                            >
                                <option value="">Pilih user guru</option>
                                {#each userOptions as option (option.id)}
                                    <option
                                        value={option.id}
                                        selected={editingTeacher?.user_id ===
                                            option.id}>{option.label}</option
                                    >
                                {/each}
                            </select>
                            {#if errors.user_id}<p
                                    class="text-sm text-destructive"
                                >
                                    {errors.user_id}
                                </p>{/if}
                        </div>
                        <div class="grid gap-2">
                            <Label for="name">Teacher name</Label>
                            <Input
                                id="name"
                                name="name"
                                value={editingTeacher?.name ?? ''}
                            />
                            {#if errors.name}<p
                                    class="text-sm text-destructive"
                                >
                                    {errors.name}
                                </p>{/if}
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="subject">Subject</Label>
                                <Input
                                    id="subject"
                                    name="subject"
                                    value={editingTeacher?.subject ?? ''}
                                />
                                {#if errors.subject}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.subject}
                                    </p>{/if}
                            </div>
                            <div class="grid gap-2">
                                <Label for="class">Class</Label>
                                <Input
                                    id="class"
                                    name="class"
                                    value={editingTeacher?.class ?? ''}
                                />
                                {#if errors.class}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.class}
                                    </p>{/if}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Button type="submit" disabled={processing}
                                >{editingTeacher
                                    ? 'Update teacher'
                                    : 'Create teacher'}</Button
                            >
                            {#if editingTeacher}
                                <Button type="button" variant="outline" asChild>
                                    {#snippet children(props)}
                                        <Link
                                            href={teachersPageRoute()}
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
            <CardHeader><CardTitle>Teacher list</CardTitle></CardHeader>
            <CardContent class="space-y-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-muted-foreground">
                        <tr class="border-b border-border/70">
                            <th class="px-3 py-3 font-medium">Teacher</th>
                            <th class="px-3 py-3 font-medium">Account</th>
                            <th class="px-3 py-3 font-medium">Subject</th>
                            <th class="px-3 py-3 font-medium">Class</th>
                            <th class="px-3 py-3 font-medium text-right"
                                >Action</th
                            >
                        </tr>
                    </thead>
                    <tbody>
                        {#each teachers.data as teacher (teacher.id)}
                            <tr class="border-b border-border/60 align-top">
                                <td class="px-3 py-3 font-medium"
                                    >{teacher.name}</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{teacher.user_name} (@{teacher.username})</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{teacher.subject}</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{teacher.class ?? '-'}</td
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
                                                    href={teachersPageRoute({
                                                        query: {
                                                            edit: teacher.id,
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
                                                removeTeacher(teacher.id)}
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
                <Pagination paginator={teachers} />
            </CardContent>
        </Card>
    </div>
</div>
