import { Link, usePage } from '@inertiajs/react';
import { CreditCard, House } from 'lucide-react';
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
import { show as billing } from '@/routes/billing';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Mes logements',
        href: dashboard(),
        icon: House,
    },
];

const billingNavItem: NavItem = {
    title: 'Abonnement',
    href: billing(),
    icon: CreditCard,
};

export function AppSidebar() {
    const { billingEnabled } = usePage().props;
    const navItems = billingEnabled
        ? [...mainNavItems, billingNavItem]
        : mainNavItems;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
