export interface BarListItem {
    label: string;
    value: number;
    // optional text shown instead of the raw value, e.g. "12 (60%)"
    display?: string;
}

interface BarListProps {
    items: BarListItem[];
    empty: string;
    // when set, bars are scaled against this instead of the largest value (e.g. a funnel's first step)
    max?: number;
}

// horizontal single-series bars: one hue, value at the tip in text color, scaled from zero
export function BarList({ items, empty, max }: BarListProps) {
    if (items.length === 0 || items.every((item) => item.value === 0)) {
        return <p className="text-muted-foreground py-6 text-center text-sm">{empty}</p>;
    }

    const scale = max ?? Math.max(...items.map((item) => item.value));

    return (
        <ul className="space-y-3">
            {items.map((item) => {
                const width = scale > 0 ? (item.value / scale) * 100 : 0;
                const shown = item.display ?? item.value.toLocaleString('es-AR');

                return (
                    <li key={item.label} className="group" title={`${item.label}: ${shown}`}>
                        <div className="mb-1 flex items-baseline justify-between gap-3 text-sm">
                            <span className="min-w-0 truncate">{item.label}</span>
                            <span className="text-muted-foreground shrink-0 font-bold tabular-nums">{shown}</span>
                        </div>
                        <div className="bg-muted/60 h-3 rounded-r-[4px]">
                            <div
                                className="bg-data h-full rounded-r-[4px] transition-[width] group-hover:opacity-80"
                                style={{ width: `${Math.max(width, item.value > 0 ? 1 : 0)}%` }}
                            />
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
