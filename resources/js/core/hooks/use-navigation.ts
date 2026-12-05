import { Activity, BookOpen, Boxes, Building2, CalendarRange, ClipboardCheck, Award, ClipboardList, CircleHelp, GraduationCap, ListChecks, NotebookPen, LayoutDashboard, Presentation, School, ShieldCheck, TrendingUp, UserCheck, Users, Layers, Users2 } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useMemo } from 'react';
import { usePage } from '@inertiajs/react';

export type NavItem = {
    key: string;
    title: string;
    url: string;
    icon: LucideIcon;
    group: string;
};

export type NavGroup = {
    group: string;
    items: NavItem[];
};

export type ServerNavEntry = {
    key: string;
    title: string;
    url: string;
    group: string;
};

/** Ikon menu adalah urusan tampilan: dipetakan dari key modul di sini, bukan dari backend. */
export const MODULE_ICONS: Record<string, LucideIcon> = {
    academic: CalendarRange,
    assignment: ClipboardList,
    attempt: ListChecks,
    class: School,
    cohort: Users2,
    course: BookOpen,
    curriculum: Layers,
    dashboard: LayoutDashboard,
    enrollment: UserCheck,
    grading: NotebookPen,
    learner: GraduationCap,
    mygrade: Award,
    myprogress: TrendingUp,
    organization: Building2,
    progress: Activity,
    question: CircleHelp,
    quiz: ListChecks,
    role: ShieldCheck,
    submission: ClipboardCheck,
    teaching: Presentation,
    user: Users,
};

const GROUP_ORDER = ['General', 'Academic', 'Learning', 'Reports', 'System'];

export function useNavigation(): NavGroup[] {
    const { navigation = [] } = usePage<{ navigation?: ServerNavEntry[] }>()
        .props;

    return useMemo(() => {
        const items: NavItem[] = navigation.map((entry) => ({
            key: entry.key,
            title: entry.title,
            url: entry.url,
            icon: MODULE_ICONS[entry.key] ?? Boxes,
            group: entry.group,
        }));

        const allGroups = [
            ...GROUP_ORDER,
            ...items
                .map((item) => item.group)
                .filter((group) => !GROUP_ORDER.includes(group)),
        ];

        return [...new Set(allGroups)]
            .map((group) => ({
                group,
                items: items.filter((item) => item.group === group),
            }))
            .filter((section) => section.items.length > 0);
    }, [navigation]);
}
