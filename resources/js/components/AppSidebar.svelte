<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import Activity from 'lucide-svelte/icons/activity';
    import BadgeCheck from 'lucide-svelte/icons/badge-check';
    import CalendarRange from 'lucide-svelte/icons/calendar-range';
    import { Link } from '@inertiajs/svelte';
    import BookOpen from 'lucide-svelte/icons/book-open';
    import BriefcaseBusiness from 'lucide-svelte/icons/briefcase-business';
    import FolderGit2 from 'lucide-svelte/icons/folder-git-2';
    import LayoutGrid from 'lucide-svelte/icons/layout-grid';
    import School from 'lucide-svelte/icons/school';
    import UsersRound from 'lucide-svelte/icons/users-round';
    import type { Snippet } from 'svelte';
    import AppLogo from '@/components/AppLogo.svelte';
    import NavFooter from '@/components/NavFooter.svelte';
    import NavMain from '@/components/NavMain.svelte';
    import NavUser from '@/components/NavUser.svelte';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { toUrl } from '@/lib/utils';
    import { index as attendanceIndex } from '@/actions/App/Http/Controllers/Admin/AttendanceController';
    import { index as dashboard } from '@/actions/App/Http/Controllers/Admin/DashboardController';
    import { index as majorIndex } from '@/actions/App/Http/Controllers/Admin/MajorController';
    import { index as scheduleIndex } from '@/actions/App/Http/Controllers/Admin/ScheduleController';
    import { index as studentIndex } from '@/actions/App/Http/Controllers/Admin/StudentController';
    import { index as teacherIndex } from '@/actions/App/Http/Controllers/Admin/TeacherController';
    import { index as userIndex } from '@/actions/App/Http/Controllers/Admin/UserController';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const user = $derived(
        page.props.auth.user as Record<string, unknown> | null,
    );

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        {
            title: 'Schedules',
            href: scheduleIndex(),
            icon: CalendarRange,
        },
        {
            title: 'Users',
            href: userIndex(),
            icon: UsersRound,
        },
        {
            title: 'Majors',
            href: majorIndex(),
            icon: School,
        },
        {
            title: 'Students',
            href: studentIndex(),
            icon: BadgeCheck,
        },
        {
            title: 'Teachers',
            href: teacherIndex(),
            icon: BriefcaseBusiness,
        },
        {
            title: 'Attendance',
            href: attendanceIndex(),
            icon: Activity,
        },
    ];

    const footerNavItems: NavItem[] = [
        {
            title: 'Repository',
            href: 'https://github.com/laravel/svelte-starter-kit',
            icon: FolderGit2,
        },
        {
            title: 'Documentation',
            href: 'https://laravel.com/docs/starter-kits#svelte',
            icon: BookOpen,
        },
    ];
</script>

<Sidebar collapsible="icon" variant="inset">
    <SidebarHeader>
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" asChild>
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={toUrl(dashboard())}
                            class={props.class}
                        >
                            <AppLogo />
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
        {#if user?.user_type === 'admin' || user?.is_superadmin}
            <NavMain items={mainNavItems} />
        {/if}
    </SidebarContent>

    <SidebarFooter>
        <NavFooter items={footerNavItems} />
        <NavUser />
    </SidebarFooter>
</Sidebar>
{@render children?.()}
