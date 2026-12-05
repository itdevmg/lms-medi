import { Link, usePage } from "@inertiajs/react";
import { GraduationCap } from "lucide-react";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/core/components/ui/sidebar";
import { useNavigation } from "@/core/hooks/use-navigation";
import type { User } from "@/types";
import { SidebarMain } from "./sidebar-main";
import { SidebarUser } from "./sidebar-user";

export function AppSidebar() {
    const { auth } = usePage<{ auth?: { user?: User } }>().props;
    const groups = useNavigation();

    return (
        <Sidebar collapsible="icon">
            {/* 
              KUNCI ANTI PANTULAN:
              Gunakan px-2 tetap (8px). Saat tertutup (48px), 8px kiri + 32px logo + 8px kanan = 48px (Tepat di tengah tanpa justify-center!).
              Saat dibuka, posisi kiri logo tetap di 8px sehingga TIDAK AKAN TERPANTUL sama sekali.
            */}
            <SidebarHeader className="h-16 shrink-0 justify-center px-2 py-0">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            render={<Link href="/dashboard" />}
                            tooltip="LMS"
                            className="flex w-full items-center gap-3 overflow-hidden p-0! hover:bg-transparent active:bg-transparent group-data-[collapsible=icon]:size-8! group-data-[collapsible=icon]:p-0!"
                        >
                            <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                                <GraduationCap className="size-4" />
                            </div>
                            <div className="grid flex-1 text-left leading-tight overflow-hidden whitespace-nowrap transition-opacity duration-200 ease-linear group-data-[collapsible=icon]:opacity-0 group-data-[collapsible=icon]:pointer-events-none">
                                <span className="truncate text-sm font-semibold tracking-tight text-sidebar-foreground">
                                    LMS
                                </span>
                                <span className="truncate text-xs font-normal text-muted-foreground">
                                    Learning Management System
                                </span>
                            </div>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            {/* Padding di sini px-2 py-3, di dalam SidebarMain nanti p-0 agar TIDAK DOUBLE PADDING */}
            <SidebarContent className="gap-4 px-2 py-3 transition-[gap] duration-200 ease-linear group-data-[collapsible=icon]:gap-1">
                {groups.map((group) => (
                    <SidebarMain
                        key={group.group}
                        label={group.group}
                        items={group.items}
                    />
                ))}
            </SidebarContent>

            {/* Gunakan p-2 tetap agar selaras 8px dari kiri saat tertutup */}
            <SidebarFooter className="border-t border-slate-200/80 p-2">
                {auth?.user && <SidebarUser user={auth.user} />}
            </SidebarFooter>
        </Sidebar>
    );
}

export default AppSidebar;
