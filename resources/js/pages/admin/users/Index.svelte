<script module lang="ts">
    import { index as dashboardPage } from '@/actions/App/Http/Controllers/Admin/DashboardController';
    import { index as usersIndexPage } from '@/actions/App/Http/Controllers/Admin/UserController';

    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard Admin', href: dashboardPage() },
            { title: 'User Management', href: usersIndexPage() },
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
    import { Badge } from '@/components/ui/badge';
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
        index as usersPageRoute,
        store,
        update,
    } from '@/actions/App/Http/Controllers/Admin/UserController';

    type UserRow = {
        id: number;
        code: string;
        name: string;
        email: string;
        username: string;
        status: string;
        user_type: string;
        is_superadmin: boolean;
        student: { class: string | null; major: string | null } | null;
        teacher: { subject: string | null; class: string | null } | null;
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
        users,
        editingUser,
        stats,
    }: {
        users: Paginator<UserRow>;
        editingUser: UserRow | null;
        stats: {
            total: number;
            admins: number;
            students: number;
            teachers: number;
        };
    } = $props();

    const removeUser = (userId: number) => {
        if (!confirm('Delete this user?')) {
            return;
        }

        router.delete(destroy({ user: userId }), { preserveScroll: true });
    };
</script>

<AppHead title="User Management" />

<div class="flex flex-col gap-6 p-4">
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-semibold tracking-tight">User Management</h1>
        <p class="text-sm text-muted-foreground">
            Kelola akun admin, siswa, dan guru yang akan memakai sistem absensi.
        </p>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <StatCard
            title="Total Users"
            value={stats.total}
            description="Semua akun yang tersimpan di sistem."
        />
        <StatCard
            title="Admins"
            value={stats.admins}
            description="Akun admin untuk dashboard web."
            tone="default"
        />
        <StatCard
            title="Students"
            value={stats.students}
            description="Akun siswa untuk absensi mobile/API."
            tone="success"
        />
        <StatCard
            title="Teachers"
            value={stats.teachers}
            description="Akun guru untuk monitoring dan jadwal."
            tone="warning"
        />
    </div>

    <div class="grid gap-6 xl:grid-cols-[0.9fr,1.5fr]">
        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader
                class="flex flex-row items-center justify-between gap-3"
            >
                <div>
                    <CardTitle
                        >{editingUser ? 'Edit user' : 'Create user'}</CardTitle
                    >
                </div>
                {#if editingUser}
                    <Button variant="outline" size="sm" asChild>
                        {#snippet children(props)}
                            <Link href={usersPageRoute()} class={props.class}
                                >Mode create</Link
                            >
                        {/snippet}
                    </Button>
                {/if}
            </CardHeader>
            <CardContent>
                <Form
                    {...editingUser
                        ? update.form({ user: editingUser.id })
                        : store.form()}
                    class="grid gap-4"
                >
                    {#snippet children({ errors, processing })}
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="code">Code</Label>
                                <Input
                                    id="code"
                                    name="code"
                                    value={editingUser?.code ?? ''}
                                />
                                {#if errors.code}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.code}
                                    </p>{/if}
                            </div>
                            <div class="grid gap-2">
                                <Label for="username">Username</Label>
                                <Input
                                    id="username"
                                    name="username"
                                    value={editingUser?.username ?? ''}
                                />
                                {#if errors.username}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.username}
                                    </p>{/if}
                            </div>
                        </div>
                        <div class="grid gap-2">
                            <Label for="name">Name</Label>
                            <Input
                                id="name"
                                name="name"
                                value={editingUser?.name ?? ''}
                            />
                            {#if errors.name}<p
                                    class="text-sm text-destructive"
                                >
                                    {errors.name}
                                </p>{/if}
                        </div>
                        <div class="grid gap-2">
                            <Label for="email">Email</Label>
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                value={editingUser?.email ?? ''}
                            />
                            {#if errors.email}<p
                                    class="text-sm text-destructive"
                                >
                                    {errors.email}
                                </p>{/if}
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="user_type">Role</Label>
                                <select
                                    id="user_type"
                                    name="user_type"
                                    class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs"
                                >
                                    <option
                                        value="admin"
                                        selected={editingUser?.user_type ===
                                            'admin'}>admin</option
                                    >
                                    <option
                                        value="student"
                                        selected={!editingUser ||
                                            editingUser.user_type === 'student'}
                                        >student</option
                                    >
                                    <option
                                        value="teacher"
                                        selected={editingUser?.user_type ===
                                            'teacher'}>teacher</option
                                    >
                                </select>
                                {#if errors.user_type}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.user_type}
                                    </p>{/if}
                            </div>
                            <div class="grid gap-2">
                                <Label for="status">Status</Label>
                                <select
                                    id="status"
                                    name="status"
                                    class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs"
                                >
                                    <option
                                        value="active"
                                        selected={!editingUser ||
                                            editingUser.status === 'active'}
                                        >active</option
                                    >
                                    <option
                                        value="inactive"
                                        selected={editingUser?.status ===
                                            'inactive'}>inactive</option
                                    >
                                </select>
                                {#if errors.status}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.status}
                                    </p>{/if}
                            </div>
                        </div>
                        <div class="grid gap-2">
                            <Label for="password"
                                >Password {editingUser
                                    ? '(leave blank to keep current password)'
                                    : ''}</Label
                            >
                            <Input
                                id="password"
                                name="password"
                                type="password"
                            />
                            {#if errors.password}<p
                                    class="text-sm text-destructive"
                                >
                                    {errors.password}
                                </p>{/if}
                        </div>
                        <Label class="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                name="is_superadmin"
                                value="1"
                                checked={editingUser?.is_superadmin ?? false}
                            />
                            Set as superadmin
                        </Label>
                        <div class="flex items-center gap-2">
                            <Button type="submit" disabled={processing}
                                >{editingUser
                                    ? 'Update user'
                                    : 'Create user'}</Button
                            >
                            {#if editingUser}
                                <Button type="button" variant="outline" asChild>
                                    {#snippet children(props)}
                                        <Link
                                            href={usersPageRoute()}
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
            <CardHeader><CardTitle>User list</CardTitle></CardHeader>
            <CardContent class="space-y-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-muted-foreground">
                        <tr class="border-b border-border/70">
                            <th class="px-3 py-3 font-medium">Identity</th>
                            <th class="px-3 py-3 font-medium">Role</th>
                            <th class="px-3 py-3 font-medium">Status</th>
                            <th class="px-3 py-3 font-medium">Profile</th>
                            <th class="px-3 py-3 font-medium text-right"
                                >Action</th
                            >
                        </tr>
                    </thead>
                    <tbody>
                        {#each users.data as user (user.id)}
                            <tr class="border-b border-border/60 align-top">
                                <td class="px-3 py-3">
                                    <div class="font-medium">{user.name}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {user.code} / @{user.username} / {user.email}
                                    </div>
                                </td>
                                <td class="px-3 py-3"
                                    ><Badge>{user.user_type}</Badge></td
                                >
                                <td class="px-3 py-3"
                                    ><Badge
                                        variant={user.status === 'active'
                                            ? 'default'
                                            : 'secondary'}>{user.status}</Badge
                                    ></td
                                >
                                <td class="px-3 py-3 text-muted-foreground">
                                    {#if user.student}
                                        {user.student.class} / {user.student
                                            .major ?? '-'}
                                    {:else if user.teacher}
                                        {user.teacher.subject ?? '-'} / {user
                                            .teacher.class ?? '-'}
                                    {:else}
                                        -
                                    {/if}
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            {#snippet children(props)}
                                                <Link
                                                    href={usersPageRoute({
                                                        query: {
                                                            edit: user.id,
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
                                            onclick={() => removeUser(user.id)}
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
                <Pagination paginator={users} />
            </CardContent>
        </Card>
    </div>
</div>
