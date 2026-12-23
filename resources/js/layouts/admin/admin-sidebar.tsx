import { Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ChartColumn,
    Mail,
    ScanSearch,
    ToggleRight,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { campaigns, features, scraping, stats } from '@/routes/admin';
import type { NavItem } from '@/types';

const adminNavItems: NavItem[] = [
    { title: 'Statistiques', href: stats(), icon: ChartColumn },
    { title: 'Scraping e-mails', href: scraping(), icon: ScanSearch },
    { title: 'Campagnes e-mail', href: campaigns(), icon: Mail },
    { title: 'Fonctionnalités', href: features(), icon: ToggleRight },
];

export function AdminSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={stats()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <p className="px-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase group-data-[collapsible=icon]:hidden">
                    Administration
                </p>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={adminNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            asChild
                            tooltip={{ children: 'Mon espace hôte' }}
                        >
                            <Link href={dashboard()}>
                                <ArrowLeft />
                                <span>Mon espace hôte</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
