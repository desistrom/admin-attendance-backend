<script module lang="ts">
    import { index as attendancePage } from '@/actions/App/Http/Controllers/Admin/AttendanceController';
    import { index as dashboardPage } from '@/actions/App/Http/Controllers/Admin/DashboardController';

    export const layout = {
        breadcrumbs: [
            { title: 'Dashboard Admin', href: dashboardPage() },
            { title: 'Attendance Monitoring', href: attendancePage() },
        ],
    };
</script>

<script lang="ts">
    import { Form, usePoll } from '@inertiajs/svelte';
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
    import { index as attendanceIndexRoute } from '@/actions/App/Http/Controllers/Admin/AttendanceController';

    type Option = { id: number; name: string };
    type AttendanceRow = {
        id: number;
        student_name: string;
        username: string;
        class: string | null;
        major: string | null;
        status: string;
        check_in_time: string | null;
        check_out_time: string | null;
        latitude: number | null;
        longitude: number | null;
        schedule: {
            id: number;
            check_in_time: string;
            check_out_time: string;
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
        filters,
        filterOptions,
        attendances,
        stats,
    }: {
        filters: {
            date: string;
            class: string | null;
            major_id: number | null;
        };
        filterOptions: { classes: string[]; majors: Option[] };
        attendances: Paginator<AttendanceRow>;
        stats: {
            total: number;
            completed: number;
            pending: number;
            late: number;
        };
    } = $props();

    usePoll(20000, { only: ['attendances', 'stats'] });

    const highlightedMap = $derived(attendances.data[0]?.schedule ?? null);
</script>

<AppHead title="Attendance Monitoring" />

<div class="flex flex-col gap-6 p-4">
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-semibold tracking-tight">
            Attendance Monitoring
        </h1>
        <p class="text-sm text-muted-foreground">
            Monitoring kehadiran real-time dengan polling, filter tanggal,
            jurusan, dan kelas.
        </p>
    </div>

    <Card class="border-sidebar-border/70 dark:border-sidebar-border">
        <CardHeader>
            <CardTitle>Filter attendance</CardTitle>
        </CardHeader>
        <CardContent>
            <Form
                {...attendanceIndexRoute.form()}
                class="grid gap-4 lg:grid-cols-4"
            >
                {#snippet children()}
                    <div class="grid gap-2">
                        <Label for="date">Tanggal</Label>
                        <Input
                            id="date"
                            type="date"
                            name="date"
                            value={filters.date}
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="major_id">Jurusan</Label>
                        <select
                            id="major_id"
                            name="major_id"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                        >
                            <option value="">Semua jurusan</option>
                            {#each filterOptions.majors as major (major.id)}
                                <option
                                    value={major.id}
                                    selected={filters.major_id === major.id}
                                    >{major.name}</option
                                >
                            {/each}
                        </select>
                    </div>

                    <div class="grid gap-2">
                        <Label for="class">Kelas</Label>
                        <select
                            id="class"
                            name="class"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                        >
                            <option value="">Semua kelas</option>
                            {#each filterOptions.classes as className (className)}
                                <option
                                    value={className}
                                    selected={filters.class === className}
                                    >{className}</option
                                >
                            {/each}
                        </select>
                    </div>

                    <div class="flex items-end">
                        <Button type="submit" class="w-full"
                            >Apply filter</Button
                        >
                    </div>
                {/snippet}
            </Form>
        </CardContent>
    </Card>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <StatCard
            title="Total Attendance"
            value={stats.total}
            description="Jumlah record attendance pada filter aktif."
            tone="default"
        />
        <StatCard
            title="Completed"
            value={stats.completed}
            description="User yang sudah check-out."
            tone="success"
        />
        <StatCard
            title="Pending Check-out"
            value={stats.pending}
            description="Masih check-in dan belum check-out."
            tone="warning"
        />
        <StatCard
            title="Late"
            value={stats.late}
            description="Masuk melewati jam check-in schedule."
            tone="danger"
        />
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.5fr,0.85fr]">
        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader>
                <CardTitle>Attendance table</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-muted-foreground">
                        <tr class="border-b border-border/70">
                            <th class="px-3 py-3 font-medium">Student</th>
                            <th class="px-3 py-3 font-medium"
                                >Kelas / Jurusan</th
                            >
                            <th class="px-3 py-3 font-medium">Status</th>
                            <th class="px-3 py-3 font-medium">Jadwal</th>
                            <th class="px-3 py-3 font-medium">Check-in</th>
                            <th class="px-3 py-3 font-medium">Check-out</th>
                            <th class="px-3 py-3 font-medium">Koordinat</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#if attendances.data.length}
                            {#each attendances.data as attendance (attendance.id)}
                                <tr class="border-b border-border/60 align-top">
                                    <td class="px-3 py-3">
                                        <div class="font-medium">
                                            {attendance.student_name}
                                        </div>
                                        <div
                                            class="text-xs text-muted-foreground"
                                        >
                                            @{attendance.username}
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-muted-foreground">
                                        <div>{attendance.class ?? '-'}</div>
                                        <div class="text-xs">
                                            {attendance.major ?? '-'}
                                        </div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <Badge
                                            variant={attendance.status ===
                                            'completed'
                                                ? 'default'
                                                : 'secondary'}
                                            >{attendance.status}</Badge
                                        >
                                    </td>
                                    <td class="px-3 py-3 text-muted-foreground"
                                        >{attendance.schedule.check_in_time} - {attendance
                                            .schedule.check_out_time}</td
                                    >
                                    <td class="px-3 py-3 text-muted-foreground"
                                        >{attendance.check_in_time ?? '-'}</td
                                    >
                                    <td class="px-3 py-3 text-muted-foreground"
                                        >{attendance.check_out_time ?? '-'}</td
                                    >
                                    <td
                                        class="px-3 py-3 text-xs text-muted-foreground"
                                    >
                                        {attendance.latitude ?? '-'}, {attendance.longitude ??
                                            '-'}
                                    </td>
                                </tr>
                            {/each}
                        {:else}
                            <tr>
                                <td
                                    colspan="7"
                                    class="px-3 py-8 text-center text-muted-foreground"
                                >
                                    Belum ada attendance pada filter yang
                                    dipilih.
                                </td>
                            </tr>
                        {/if}
                    </tbody>
                </table>

                <Pagination paginator={attendances} />
            </CardContent>
        </Card>

        <MapPreview
            title="Highlighted schedule area"
            latitude={highlightedMap?.latitude}
            longitude={highlightedMap?.longitude}
            radius={highlightedMap?.radius}
        />
    </div>
</div>
