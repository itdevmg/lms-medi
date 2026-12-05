import { Link, usePage } from "@inertiajs/react";
import { cn } from "cn";
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/core/components/ui/sidebar";
import type { NavItem } from "@/core/hooks/use-navigation";

type Props = {
    label: string;
    items: NavItem[];
};

const isActive = (url: string, current: string): boolean => {
    const strip = (value: string) =>
        value
            .split("?")[0]
            .split("#")[0]
            .replace(/^\/|\/$/g, "");
    const item = strip(url);
    const here = strip(current);

    return here === item || (item !== "" && here.startsWith(`${item}/`));
};

export const SidebarMain = ({ label, items }: Props) => {
    const { url } = usePage();

    return (
        // WAJIB p-0! karena px-2 sudah diberikan oleh SidebarContent di AppSidebar.tsx
        <SidebarGroup className="p-0!">
            <SidebarGroupLabel className="h-7 px-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase overflow-hidden whitespace-nowrap transition-[height,opacity,margin] duration-200 ease-linear group-data-[collapsible=icon]:h-0! group-data-[collapsible=icon]:mt-0! group-data-[collapsible=icon]:opacity-0 group-data-[collapsible=icon]:pointer-events-none">
                {label}
            </SidebarGroupLabel>
            <SidebarGroupContent>
                <SidebarMenu className="gap-1">
                    {items.map((item) => {
                        const active = isActive(item.url, url);

                        return (
                            <SidebarMenuItem key={item.key}>
                                <SidebarMenuButton
                                    render={<Link href={item.url} />}
                                    isActive={active}
                                    tooltip={item.title}
                                    className={cn(
                                        // p-2! (8px) memastikan: 8px kiri + 16px icon + 8px kanan = 32px (size-8!).
                                        // Ditambah 8px dari SidebarContent = tepat di tengah sidebar 48px!
                                        "group/item flex w-full items-center gap-3 overflow-hidden p-2! text-sm transition-[width,height,padding,background-color,color,border-radius] duration-300 ease-in-out group-data-[collapsible=icon]:size-8! group-data-[collapsible=icon]:p-2!",
                                        active
                                            ? "!bg-corporate-700 !text-white rounded-md font-semibold hover:!bg-corporate-800"
                                            : "!bg-transparent text-slate-600 hover:!bg-slate-100 hover:text-slate-900 rounded-md font-medium",
                                    )}
                                    onClick={(e) => {
                                        if (active) {
                                            e.preventDefault();
                                        }
                                    }}
                                >
                                    <item.icon
                                        className={cn(
                                            "size-4 shrink-0 transition-colors",
                                            active
                                                ? "text-white"
                                                : "text-slate-400 group-hover/item:text-slate-700",
                                        )}
                                    />
                                    <span
                                        className={cn(
                                            "truncate text-sm transition-opacity duration-200 ease-linear group-data-[collapsible=icon]:opacity-0",
                                            active
                                                ? "text-white font-semibold"
                                                : "text-slate-700 group-hover/item:text-slate-900",
                                        )}
                                    >
                                        {item.title}
                                    </span>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        );
                    })}
                </SidebarMenu>
            </SidebarGroupContent>
        </SidebarGroup>
    );
};
