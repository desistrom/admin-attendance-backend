<script module lang="ts">
    import { index as dashboardPage } from '@/actions/App/Http/Controllers/Admin/DashboardController';
    import { index as studentsIndexPage } from '@/actions/App/Http/Controllers/Admin/StudentController';

    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard Admin', href: dashboardPage() },
            { title: 'Student Management', href: studentsIndexPage() },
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
        index as studentsPageRoute,
        store,
        update,
    } from '@/actions/App/Http/Controllers/Admin/StudentController';

    type Option = { id: number; label?: string; name?: string };
    type StudentRow = {
        id: number;
        user_id: number;
        user_name: string;
        username: string;
        name: string;
        class: string;
        semester: number;
        gender: string;
        major_id: number;
        major: string | null;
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
        students,
        editingStudent,
        userOptions,
        majorOptions,
        stats,
    }: {
        students: Paginator<StudentRow>;
        editingStudent: StudentRow | null;
        userOptions: Option[];
        majorOptions: { id: number; name: string }[];
        stats: { total: number; male: number; female: number; majors: number };
    } = $props();

    const removeStudent = (studentId: number) => {
        if (!confirm('Delete this student profile?')) {
            return;
        }

        router.delete(destroy({ student: studentId }), {
            preserveScroll: true,
        });
    };
</script>

<AppHead title="Student Management" />

<div class="flex flex-col gap-6 p-4">
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-semibold tracking-tight">
            Student Management
        </h1>
        <p class="text-sm text-muted-foreground">
            Kelola data siswa, kelas, semester, gender, dan jurusan.
        </p>
    </div>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <StatCard
            title="Total Students"
            value={stats.total}
            description="Seluruh profil siswa yang aktif di sistem."
        />
        <StatCard
            title="Male"
            value={stats.male}
            description="Siswa dengan gender male."
            tone="default"
        />
        <StatCard
            title="Female"
            value={stats.female}
            description="Siswa dengan gender female."
            tone="success"
        />
        <StatCard
            title="Majors"
            value={stats.majors}
            description="Jumlah jurusan yang bisa dipilih siswa."
            tone="warning"
        />
    </div>
    <div class="grid gap-6 xl:grid-cols-[0.95fr,1.45fr]">
        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader
                class="flex flex-row items-center justify-between gap-3"
            >
                <CardTitle
                    >{editingStudent
                        ? 'Edit student'
                        : 'Create student'}</CardTitle
                >
                {#if editingStudent}
                    <Button variant="outline" size="sm" asChild>
                        {#snippet children(props)}
                            <Link href={studentsPageRoute()} class={props.class}
                                >Mode create</Link
                            >
                        {/snippet}
                    </Button>
                {/if}
            </CardHeader>
            <CardContent>
                <Form
                    {...editingStudent
                        ? update.form({ student: editingStudent.id })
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
                                <option value="">Pilih user siswa</option>
                                {#each userOptions as option (option.id)}
                                    <option
                                        value={option.id}
                                        selected={editingStudent?.user_id ===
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
                            <Label for="name">Student name</Label>
                            <Input
                                id="name"
                                name="name"
                                value={editingStudent?.name ?? ''}
                            />
                            {#if errors.name}<p
                                    class="text-sm text-destructive"
                                >
                                    {errors.name}
                                </p>{/if}
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="class">Class</Label>
                                <Input
                                    id="class"
                                    name="class"
                                    value={editingStudent?.class ?? ''}
                                />
                                {#if errors.class}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.class}
                                    </p>{/if}
                            </div>
                            <div class="grid gap-2">
                                <Label for="semester">Semester</Label>
                                <Input
                                    id="semester"
                                    name="semester"
                                    type="number"
                                    value={editingStudent?.semester ?? 1}
                                />
                                {#if errors.semester}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.semester}
                                    </p>{/if}
                            </div>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="gender">Gender</Label>
                                <select
                                    id="gender"
                                    name="gender"
                                    class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs"
                                >
                                    <option
                                        value="male"
                                        selected={!editingStudent ||
                                            editingStudent.gender === 'male'}
                                        >male</option
                                    >
                                    <option
                                        value="female"
                                        selected={editingStudent?.gender ===
                                            'female'}>female</option
                                    >
                                </select>
                            </div>
                            <div class="grid gap-2">
                                <Label for="major_id">Major</Label>
                                <select
                                    id="major_id"
                                    name="major_id"
                                    class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs"
                                >
                                    <option value="">Pilih jurusan</option>
                                    {#each majorOptions as major (major.id)}
                                        <option
                                            value={major.id}
                                            selected={editingStudent?.major_id ===
                                                major.id}>{major.name}</option
                                        >
                                    {/each}
                                </select>
                                {#if errors.major_id}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.major_id}
                                    </p>{/if}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Button type="submit" disabled={processing}
                                >{editingStudent
                                    ? 'Update student'
                                    : 'Create student'}</Button
                            >
                            {#if editingStudent}
                                <Button type="button" variant="outline" asChild>
                                    {#snippet children(props)}
                                        <Link
                                            href={studentsPageRoute()}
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
            <CardHeader><CardTitle>Student list</CardTitle></CardHeader>
            <CardContent class="space-y-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-muted-foreground">
                        <tr class="border-b border-border/70">
                            <th class="px-3 py-3 font-medium">Student</th>
                            <th class="px-3 py-3 font-medium">Account</th>
                            <th class="px-3 py-3 font-medium">Class</th>
                            <th class="px-3 py-3 font-medium">Major</th>
                            <th class="px-3 py-3 font-medium text-right"
                                >Action</th
                            >
                        </tr>
                    </thead>
                    <tbody>
                        {#each students.data as student (student.id)}
                            <tr class="border-b border-border/60 align-top">
                                <td class="px-3 py-3">
                                    <div class="font-medium">
                                        {student.name}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        semester {student.semester} / {student.gender}
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{student.user_name} (@{student.username})</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{student.class}</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{student.major ?? '-'}</td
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
                                                    href={studentsPageRoute({
                                                        query: {
                                                            edit: student.id,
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
                                                removeStudent(student.id)}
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
                <Pagination paginator={students} />
            </CardContent>
        </Card>
    </div>
</div>
