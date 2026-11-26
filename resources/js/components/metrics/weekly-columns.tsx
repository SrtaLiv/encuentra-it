import { cn } from '@/lib/utils';
import { useState } from 'react';

export interface WeeklyPoint {
    week: string;
    value: number;
}

const formatWeek = (week: string) => new Date(`${week}T00:00:00`).toLocaleDateString('es-AR', { day: '2-digit', month: '2-digit' });

const CHART_HEIGHT = 140;

// single-series columns per week; labels only on the peak and the latest week, the rest live in the tooltip and table
export function WeeklyColumns({ points, unit }: { points: WeeklyPoint[]; unit: string }) {
    const [active, setActive] = useState<number | null>(null);
    const max = Math.max(...points.map((point) => point.value), 0);
    const peak = points.findIndex((point) => point.value === max);
    const last = points.length - 1;

    if (max === 0) {
        return <p className="text-muted-foreground py-10 text-center text-sm">Todavía no hay datos en estas semanas.</p>;
    }

    return (
        <div>
            <div className="relative flex items-end gap-0.5 border-b" style={{ height: CHART_HEIGHT }} onMouseLeave={() => setActive(null)}>
                {points.map((point, index) => {
                    const height = (point.value / max) * (CHART_HEIGHT - 24);
                    const labeled = index === peak || index === last;
                    const label = `Semana del ${formatWeek(point.week)}: ${point.value} ${unit}`;

                    return (
                        <div
                            key={point.week}
                            role="img"
                            tabIndex={0}
                            aria-label={label}
                            className="relative flex h-full flex-1 flex-col items-center justify-end outline-none"
                            onMouseEnter={() => setActive(index)}
                            onFocus={() => setActive(index)}
                            onBlur={() => setActive(null)}
                        >
                            {labeled && point.value > 0 && <span className="mb-1 text-xs font-bold tabular-nums">{point.value}</span>}
                            <div
                                className={cn('bg-data w-full max-w-6 rounded-t-[4px]', active !== null && active !== index && 'opacity-50')}
                                style={{ height: point.value > 0 ? Math.max(height, 2) : 0 }}
                            />
                            {active === index && (
                                <div className="bg-popover text-popover-foreground absolute bottom-full z-10 mb-2 rounded-lg border-2 px-2 py-1 text-xs font-bold whitespace-nowrap shadow-md">
                                    {label}
                                </div>
                            )}
                        </div>
                    );
                })}
            </div>
            <div className="text-muted-foreground mt-1 flex gap-0.5 text-[11px] tabular-nums">
                {points.map((point, index) => (
                    <span key={point.week} className="flex-1 text-center">
                        {index % 3 === 0 || index === last ? formatWeek(point.week) : ''}
                    </span>
                ))}
            </div>
        </div>
    );
}
