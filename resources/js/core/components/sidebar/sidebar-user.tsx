import { useState } from "react";
import { Link, router } from "@inertiajs/react";
import { LogOut } from "lucide-react";
import { ConfirmDialog } from "@/core/components/confirm-dialog";
import {
    SidebarMenu,
    SidebarMenuItem,
    useSidebar,
} from "@/core/components/ui/sidebar";
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from "@/core/components/ui/tooltip";
import type { User } from "@/types";

export const SidebarUser = ({ user }: { user: User }) => {
    const { state, isMobile } = useSidebar();
    const isCollapsed = state === "collapsed" && !isMobile;
    const [showLogoutDialog, setShowLogoutDialog] = useState(false);
    const [loggingOut, setLoggingOut] = useState(false);

    const handleLogout = () => {
        setLoggingOut(true);
        router.post(
            "/logout",
            {},
            {
                onFinish: () => {
                    setLoggingOut(false);
                    setShowLogoutDialog(false);
                },
            }
        );
    };

    return (
        <>
            <SidebarMenu>
                <SidebarMenuItem>
                    <Tooltip>
                        <TooltipTrigger
                            render={
                                <div className="flex w-full items-center justify-between overflow-hidden p-0! group-data-[collapsible=icon]:size-8! group-data-[collapsible=icon]:p-0!">
                                    <div className="flex min-w-0 items-center gap-3">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (isCollapsed) {
                                                    setShowLogoutDialog(true);
                                                }
                                            }}
                                            className="flex size-8 shrink-0 items-center justify-center cursor-pointer p-0! bg-transparent hover:opacity-80 transition-opacity"
                                        >
                                            <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary text-xs font-semibold text-primary-foreground">
                                                {(user?.name ?? "U")
                                                    .trim()
                                                    .charAt(0)
                                                    .toUpperCase()}
                                            </span>
                                        </button>
                                        <Link
                                            href="/profile"
                                            title="Data diri saya"
                                            className="grid min-w-0 flex-1 text-left text-xs leading-tight overflow-hidden whitespace-nowrap transition-opacity duration-200 ease-linear hover:opacity-80 group-data-[collapsible=icon]:opacity-0 group-data-[collapsible=icon]:pointer-events-none"
                                        >
                                            <span className="truncate font-semibold text-slate-800">
                                                {user?.name ?? "User"}
                                            </span>
                                            <span className="truncate text-slate-500">
                                                {user?.email ?? ""}
                                            </span>
                                        </Link>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setShowLogoutDialog(true)}
                                        title="Logout"
                                        className="shrink-0 rounded-lg p-1.5 text-slate-400 transition-opacity duration-200 ease-linear hover:bg-red-50 hover:text-red-600 group-data-[collapsible=icon]:opacity-0 group-data-[collapsible=icon]:pointer-events-none cursor-pointer"
                                    >
                                        <LogOut className="size-4 shrink-0" />
                                    </button>
                                </div>
                            }
                        />
                        <TooltipContent
                            side="right"
                            align="center"
                            hidden={!isCollapsed}
                        >
                            <div className="text-left text-xs">
                                <p className="font-semibold">
                                    {user?.name ?? "User"}
                                </p>
                                <p className="opacity-75">{user?.email ?? ""}</p>
                                <p className="mt-1 font-medium text-red-300">
                                    Click to log out
                                </p>
                            </div>
                        </TooltipContent>
                    </Tooltip>
                </SidebarMenuItem>
            </SidebarMenu>

            <ConfirmDialog
                open={showLogoutDialog}
                onOpenChange={setShowLogoutDialog}
                onConfirm={handleLogout}
                destructive
                layout="centered"
                title="Are you sure?"
                subtitle="You will need to sign in again to access the dashboard."
                confirmLabel="Log out"
                cancelLabel="Cancel"
                processing={loggingOut}
            />
        </>
    );
};
