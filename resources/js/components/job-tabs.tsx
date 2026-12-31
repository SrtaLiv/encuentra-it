import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';

export type JobTab = 'avisos' | 'empresas' | 'plataformas';

const tabs: { value: JobTab; label: string; hint: string }[] = [
    { value: 'avisos', label: 'Avisos', hint: 'Puestos abiertos para postularte' },
    { value: 'empresas', label: 'Empresas', hint: 'Entrá directo a sus búsquedas' },
    { value: 'plataformas', label: 'Plataformas', hint: 'Creá tu perfil y activá alertas' },
];

interface JobTabsProps {
    active: JobTab;
    href: (tab: JobTab) => string;
    counts: Record<JobTab, number>;
}

export function JobTabs({ active, href, counts }: JobTabsProps) {
    return (
        <nav aria-label="Formas de buscar trabajo" className="mt-8 grid grid-cols-3 gap-2 sm:gap-3">
            {tabs.map(({ value, label, hint }) => {
                const isActive = value === active;

                return (
                    <Link
                        key={value}
                        href={href(value)}
                        preserveScroll
                        aria-current={isActive ? 'page' : undefined}
                        className={cn(
                            'focus-visible:ring-ring rounded-xl border-2 p-3 transition-colors focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-hidden sm:p-4',
                            isActive ? 'bg-primary text-primary-foreground border-primary' : 'bg-card hover:border-primary',
                        )}
                    >
                        <span className="flex flex-col sm:flex-row sm:items-baseline sm:justify-between sm:gap-2">
                            <span className="text-sm font-extrabold sm:text-lg">{label}</span>
                            <span className="text-sm font-bold tabular-nums sm:text-lg">{counts[value]}</span>
                        </span>
                        <span className={cn('mt-1 hidden text-sm sm:block', !isActive && 'text-muted-foreground')}>{hint}</span>
                    </Link>
                );
            })}
        </nav>
    );
}
