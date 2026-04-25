<script module lang="ts">
    import { index as dashboardPage } from '@/actions/App/Http/Controllers/Admin/DashboardController';
    import { index as schedulePage } from '@/actions/App/Http/Controllers/Admin/ScheduleController';

    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard Admin', href: dashboardPage() },
            { title: 'Schedule Management', href: schedulePage() },
        ],
    };
</script>

<script lang="ts">
    import { Form, Link, router } from '@inertiajs/svelte';
    import Pencil from 'lucide-svelte/icons/pencil';
    import Plus from 'lucide-svelte/icons/plus';
    import Trash2 from 'lucide-svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import MapPreview from '@/components/admin/MapPreview.svelte';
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
        index as scheduleIndexRoute,
        store,
        update,
    } from '@/actions/App/Http/Controllers/Admin/ScheduleController';

    type UserOption = { id: number; label: string; description: string };
    type ScheduleRow = {
        id: number;
        user_id: number;
        user_name: string;
        username: string;
        user_type: string;
        class: string | null;
        major: string | null;
        check_in_time: string;
        check_out_time: string;
        start_date: string;
        end_date: string;
        status: string;
        location: {
            latitude: number | null;
            longitude: number | null;
            radius: number | null;
        };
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
        schedules,
        editingSchedule,
        userOptions,
        stats,
    }: {
        schedules: Paginator<ScheduleRow>;
        editingSchedule: ScheduleRow | null;
        userOptions: UserOption[];
        stats: {
            total: number;
            active: number;
            students: number;
            majors: number;
        };
    } = $props();

    const activeSchedule = $derived(
        editingSchedule ?? schedules.data[0] ?? null,
    );

    const removeSchedule = (scheduleId: number) => {
        if (!confirm('Delete this schedule?')) {
            return;
        }

        router.delete(destroy({ schedule: scheduleId }), {
            preserveScroll: true,
        });
    };
</script>

<AppHead title="Schedule Management" />

<div class="flex flex-col gap-6 p-4">
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-semibold tracking-tight">
            Schedule Management
        </h1>
        <p class="text-sm text-muted-foreground">
            CRUD jadwal absensi, lokasi, dan radius kehadiran untuk siswa maupun
            guru.
        </p>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <StatCard
            title="Total Schedule"
            value={stats.total}
            description="Seluruh schedule yang tersimpan di sistem."
            tone="default"
        />
        <StatCard
            title="Active Schedule"
            value={stats.active}
            description="Schedule yang masih aktif dan dapat dipakai absensi."
            tone="success"
        />
        <StatCard
            title="Students"
            value={stats.students}
            description="Jumlah siswa yang bisa diberikan schedule."
            tone="warning"
        />
        <StatCard
            title="Majors"
            value={stats.majors}
            description="Total jurusan aktif pada data master."
            tone="default"
        />
    </div>

    <div class="grid gap-6 xl:grid-cols-[0.95fr,1.45fr]">
        <div class="space-y-6">
            <Card class="border-sidebar-border/70 dark:border-sidebar-border">
                <CardHeader
                    class="flex flex-row items-center justify-between gap-3"
                >
                    <div>
                        <CardTitle
                            >{editingSchedule
                                ? 'Edit schedule'
                                : 'Create schedule'}</CardTitle
                        >
                        <p class="text-sm text-muted-foreground">
                            Kelola user, jam absensi, periode, dan titik lokasi.
                        </p>
                    </div>

                    {#if editingSchedule}
                        <Button variant="outline" size="sm" asChild>
                            {#snippet children(props)}
                                <Link
                                    href={scheduleIndexRoute()}
                                    class={props.class}>Mode create</Link
                                >
                            {/snippet}
                        </Button>
                    {/if}
                </CardHeader>

                <CardContent>
                    <Form
                        {...editingSchedule
                            ? update.form({ schedule: editingSchedule.id })
                            : store.form()}
                        class="grid gap-4"
                    >
                        {#snippet children({ errors, processing })}
                            <div class="grid gap-2">
                                <Label for="user_id">User</Label>
                                <select
                                    id="user_id"
                                    name="user_id"
                                    class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs"
                                >
                                    <option value="">Pilih user</option>
                                    {#each userOptions as option (option.id)}
                                        <option
                                            value={option.id}
                                            selected={editingSchedule?.user_id ===
                                                option.id}
                                        >
                                            {option.label} - {option.description}
                                        </option>
                                    {/each}
                                </select>
                                {#if errors.user_id}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.user_id}
                                    </p>{/if}
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="check_in_time">Check-in</Label>
                                    <Input
                                        id="check_in_time"
                                        name="check_in_time"
                                        type="time"
                                        value={editingSchedule?.check_in_time ??
                                            ''}
                                    />
                                    {#if errors.check_in_time}<p
                                            class="text-sm text-destructive"
                                        >
                                            {errors.check_in_time}
                                        </p>{/if}
                                </div>

                                <div class="grid gap-2">
                                    <Label for="check_out_time">Check-out</Label
                                    >
                                    <Input
                                        id="check_out_time"
                                        name="check_out_time"
                                        type="time"
                                        value={editingSchedule?.check_out_time ??
                                            ''}
                                    />
                                    {#if errors.check_out_time}<p
                                            class="text-sm text-destructive"
                                        >
                                            {errors.check_out_time}
                                        </p>{/if}
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="start_date">Start date</Label>
                                    <Input
                                        id="start_date"
                                        name="start_date"
                                        type="date"
                                        value={editingSchedule?.start_date ??
                                            ''}
                                    />
                                    {#if errors.start_date}<p
                                            class="text-sm text-destructive"
                                        >
                                            {errors.start_date}
                                        </p>{/if}
                                </div>

                                <div class="grid gap-2">
                                    <Label for="end_date">End date</Label>
                                    <Input
                                        id="end_date"
                                        name="end_date"
                                        type="date"
                                        value={editingSchedule?.end_date ?? ''}
                                    />
                                    {#if errors.end_date}<p
                                            class="text-sm text-destructive"
                                        >
                                            {errors.end_date}
                                        </p>{/if}
                                </div>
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
                                        selected={editingSchedule?.status !==
                                            'inactive'}>active</option
                                    >
                                    <option
                                        value="inactive"
                                        selected={editingSchedule?.status ===
                                            'inactive'}>inactive</option
                                    >
                                </select>
                                {#if errors.status}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.status}
                                    </p>{/if}
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="latitude">Latitude</Label>
                                    <Input
                                        id="latitude"
                                        name="latitude"
                                        type="number"
                                        step="0.0000001"
                                        value={editingSchedule?.location
                                            .latitude ?? ''}
                                    />
                                    {#if errors.latitude}<p
                                            class="text-sm text-destructive"
                                        >
                                            {errors.latitude}
                                        </p>{/if}
                                </div>

                                <div class="grid gap-2">
                                    <Label for="longitude">Longitude</Label>
                                    <Input
                                        id="longitude"
                                        name="longitude"
                                        type="number"
                                        step="0.0000001"
                                        value={editingSchedule?.location
                                            .longitude ?? ''}
                                    />
                                    {#if errors.longitude}<p
                                            class="text-sm text-destructive"
                                        >
                                            {errors.longitude}
                                        </p>{/if}
                                </div>
                            </div>

                            <div class="grid gap-2">
                                <Label for="radius">Radius (meter)</Label>
                                <Input
                                    id="radius"
                                    name="radius"
                                    type="number"
                                    min="10"
                                    value={editingSchedule?.location.radius ??
                                        100}
                                />
                                {#if errors.radius}<p
                                        class="text-sm text-destructive"
                                    >
                                        {errors.radius}
                                    </p>{/if}
                            </div>

                            <div class="flex items-center gap-2 pt-2">
                                <Button type="submit" disabled={processing}>
                                    <Plus class="size-4" />
                                    {editingSchedule
                                        ? 'Update schedule'
                                        : 'Create schedule'}
                                </Button>

                                {#if editingSchedule}
                                    <Button
                                        type="button"
                                        variant="outline"
                                        asChild
                                    >
                                        {#snippet children(props)}
                                            <Link
                                                href={scheduleIndexRoute()}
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

            <MapPreview
                title="Schedule map"
                latitude={activeSchedule?.location.latitude}
                longitude={activeSchedule?.location.longitude}
                radius={activeSchedule?.location.radius}
            />
        </div>

        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader>
                <CardTitle>Schedule list</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-muted-foreground">
                        <tr class="border-b border-border/70">
                            <th class="px-3 py-3 font-medium">User</th>
                            <th class="px-3 py-3 font-medium">Class / Major</th>
                            <th class="px-3 py-3 font-medium">Time</th>
                            <th class="px-3 py-3 font-medium">Period</th>
                            <th class="px-3 py-3 font-medium">Radius</th>
                            <th class="px-3 py-3 font-medium">Status</th>
                            <th class="px-3 py-3 font-medium text-right"
                                >Action</th
                            >
                        </tr>
                    </thead>
                    <tbody>
                        {#each schedules.data as schedule (schedule.id)}
                            <tr class="border-b border-border/60 align-top">
                                <td class="px-3 py-3">
                                    <div class="font-medium">
                                        {schedule.user_name}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        @{schedule.username} / {schedule.user_type}
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-muted-foreground">
                                    <div>{schedule.class ?? '-'}</div>
                                    <div class="text-xs">
                                        {schedule.major ?? '-'}
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{schedule.check_in_time} - {schedule.check_out_time}</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{schedule.start_date} s/d {schedule.end_date}</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{schedule.location.radius ?? 0} m</td
                                >
                                <td class="px-3 py-3">
                                    <Badge
                                        variant={schedule.status === 'active'
                                            ? 'default'
                                            : 'secondary'}
                                        >{schedule.status}</Badge
                                    >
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
                                                    href={scheduleIndexRoute({
                                                        query: {
                                                            edit: schedule.id,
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
                                                removeSchedule(schedule.id)}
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

                <Pagination paginator={schedules} />
            </CardContent>
        </Card>
    </div>
</div>
