import { cn } from '@/lib/utils';
import { ChevronDown, type LucideIcon } from 'lucide-react';
import { type ReactNode } from 'react';

interface DisclosureProps {
    title: string;
    icon: LucideIcon;
    children: ReactNode;
    className?: string;
}

// one collapsible pattern for every expandable block inside a challenge card
export function Disclosure({ title, icon: Icon, children, className }: DisclosureProps) {
    return (
        <details className="group bg-card mt-3 rounded-xl border-2 text-sm">
            <summary className="flex cursor-pointer list-none items-center gap-2 px-3 py-2.5 font-extrabold [&::-webkit-details-marker]:hidden">
                <Icon className="text-brand size-4 shrink-0" />
                {title}
                <ChevronDown className="text-muted-foreground ml-auto size-4 shrink-0 transition-transform group-open:rotate-180" />
            </summary>
            <div className={cn('border-t-2 px-3 py-4', className)}>{children}</div>
        </details>
    );
}
