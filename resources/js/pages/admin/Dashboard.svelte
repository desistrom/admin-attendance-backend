<script module lang="ts">
    import { index as dashboardRoute } from '@/actions/App/Http/Controllers/Admin/DashboardController';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Dashboard Admin',
                href: dashboardPage(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, Link, usePoll } from '@inertiajs/svelte';
    import Activity from 'lucide-svelte/icons/activity';
    import BookUser from 'lucide-svelte/icons/book-user';
    import CalendarRange from 'lucide-svelte/icons/calendar-range';
    import ChartNoAxesColumn from 'lucide-svelte/icons/chart-no-axes-column';
    import CircleAlert from 'lucide-svelte/icons/circle-alert';
    import Users from 'lucide-svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import MapPreview from '@/components/admin/MapPreview.svelte';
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
    import { index as attendanceIndex } from '@/actions/App/Http/Controllers/Admin/AttendanceController';
    import { index as dashboardPage } from '@/actions/App/Http/Controllers/Admin/DashboardController';
    import { index as scheduleIndex } from '@/actions/App/Http/Controllers/Admin/ScheduleController';

    type Option = { id: number; name: string };
    type AttendanceRow = {
        id: number;
        student_name: string;
        class: string | null;
        major: string | null;
        status: string;
        check_in_time: string | null;
        check_out_time: string | null;
        schedule: {
            latitude: number | null;
            longitude: number | null;
            radius: number | null;
        };
    };

    let {
        filters,
        filterOptions,
        stats,
        recentAttendances,
        scheduleMap,
    }: {
        filters: {
            date: string;
            class: string | null;
            major_id: number | null;
        };
        filterOptions: { classes: string[]; majors: Option[] };
        stats: {
            present: number;
            late: number;
            absent: number;
            active_schedules: number;
        };
        recentAttendances: AttendanceRow[];
        scheduleMap: {
            latitude: number | null;
            longitude: number | null;
            radius: number | null;
        } | null;
    } = $props();

    usePoll(30000, { only: ['stats', 'recentAttendances', 'scheduleMap'] });

    const moduleCards = [
        {
            title: 'Schedule Management',
            description:
                'Atur jadwal, waktu check-in, lokasi, dan radius absensi.',
            href: scheduleIndex(),
            icon: CalendarRange,
        },
        {
            title: 'Attendance Monitoring',
            description:
                'Pantau kehadiran real-time, status check-out, dan keterlambatan.',
            href: attendanceIndex(),
            icon: Activity,
        },
        {
            title: 'Master Data',
            description:
                'Struktur siap untuk modul user, jurusan, siswa, dan guru.',
            href: scheduleIndex(),
            icon: BookUser,
        },
    ];

    const statusTone = (status: string) => {
        if (status === 'completed') {
            return 'default';
        }

        return 'secondary';
    };
</script>

<AppHead title="Dashboard Admin" />

<div class="flex flex-col gap-6 p-4">
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-semibold tracking-tight">
            Dashboard Admin Absensi
        </h1>
        <p class="text-sm text-muted-foreground">
            Rekomendasi stack untuk project ini adalah tetap memakai Inertia +
            Svelte karena sudah terintegrasi dengan Laravel, Wayfinder, dan
            Fortify.
        </p>
    </div>

    <Card class="border-sidebar-border/70 dark:border-sidebar-border">
        <CardHeader>
            <CardTitle>Filter monitoring</CardTitle>
        </CardHeader>
        <CardContent>
            <Form {...dashboardRoute.form()} class="grid gap-4 lg:grid-cols-4">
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

                    <div class="flex items-end gap-2">
                        <Button type="submit" class="flex-1">Terapkan</Button>
                        <Button type="button" variant="outline" asChild>
                            {#snippet children(props)}
                                <Link
                                    href={dashboardRoute()}
                                    class={props.class}>Reset</Link
                                >
                            {/snippet}
                        </Button>
                    </div>
                {/snippet}
            </Form>
        </CardContent>
    </Card>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <StatCard
            title="Total Hadir"
            value={stats.present}
            description="Jumlah user yang berhasil check-in pada tanggal terpilih."
            icon={Users}
            tone="success"
        />
        <StatCard
            title="Terlambat"
            value={stats.late}
            description="Check-in melewati jam masuk yang dijadwalkan."
            icon={CircleAlert}
            tone="warning"
        />
        <StatCard
            title="Tidak Hadir"
            value={stats.absent}
            description="Schedule aktif tanpa attendance pada tanggal terpilih."
            icon={ChartNoAxesColumn}
            tone="danger"
        />
        <StatCard
            title="Schedule Aktif"
            value={stats.active_schedules}
            description="Total schedule aktif sesuai filter dashboard."
            icon={CalendarRange}
            tone="default"
        />
    </div>

    <div class="grid gap-4 xl:grid-cols-[1.4fr,0.8fr]">
        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader>
                <CardTitle>Quick modules</CardTitle>
            </CardHeader>
            <CardContent class="grid gap-4 md:grid-cols-3">
                {#each moduleCards as module (module.title)}
                    <Link
                        href={module.href}
                        class="rounded-2xl border border-border/70 bg-muted/20 p-5 transition hover:border-primary/40 hover:bg-primary/5"
                    >
                        <div
                            class="mb-4 flex size-11 items-center justify-center rounded-full bg-primary/10 text-primary"
                        >
                            <module.icon class="size-5" />
                        </div>
                        <h3 class="font-medium">{module.title}</h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            {module.description}
                        </p>
                    </Link>
                {/each}
            </CardContent>
        </Card>

        <MapPreview
            title="Schedule map preview"
            latitude={scheduleMap?.latitude}
            longitude={scheduleMap?.longitude}
            radius={scheduleMap?.radius}
        />
    </div>

    <Card class="border-sidebar-border/70 dark:border-sidebar-border">
        <CardHeader class="flex flex-row items-center justify-between gap-3">
            <div>
                <CardTitle>Attendance terbaru</CardTitle>
                <p class="text-sm text-muted-foreground">
                    Auto refresh tiap 30 detik untuk monitoring cepat.
                </p>
            </div>
            <Button variant="outline" asChild>
                {#snippet children(props)}
                    <Link href={attendanceIndex()} class={props.class}
                        >Lihat semua</Link
                    >
                {/snippet}
            </Button>
        </CardHeader>
        <CardContent class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-left text-muted-foreground">
                    <tr class="border-b border-border/70">
                        <th class="px-3 py-3 font-medium">Nama</th>
                        <th class="px-3 py-3 font-medium">Kelas</th>
                        <th class="px-3 py-3 font-medium">Jurusan</th>
                        <th class="px-3 py-3 font-medium">Status</th>
                        <th class="px-3 py-3 font-medium">Check-in</th>
                        <th class="px-3 py-3 font-medium">Check-out</th>
                    </tr>
                </thead>
                <tbody>
                    {#if recentAttendances.length}
                        {#each recentAttendances as attendance (attendance.id)}
                            <tr class="border-b border-border/60">
                                <td class="px-3 py-3 font-medium"
                                    >{attendance.student_name}</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{attendance.class ?? '-'}</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{attendance.major ?? '-'}</td
                                >
                                <td class="px-3 py-3">
                                    <Badge
                                        variant={statusTone(attendance.status)}
                                        >{attendance.status}</Badge
                                    >
                                </td>
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{attendance.check_in_time ?? '-'}</td
                                >
                                <td class="px-3 py-3 text-muted-foreground"
                                    >{attendance.check_out_time ?? '-'}</td
                                >
                            </tr>
                        {/each}
                    {:else}
                        <tr>
                            <td
                                colspan="6"
                                class="px-3 py-8 text-center text-muted-foreground"
                            >
                                Belum ada data attendance untuk filter yang
                                dipilih.
                            </td>
                        </tr>
                    {/if}
                </tbody>
            </table>
        </CardContent>
    </Card>
</div>
