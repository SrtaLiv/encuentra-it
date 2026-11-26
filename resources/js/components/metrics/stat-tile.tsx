interface StatTileProps {
    label: string;
    value: string | number;
    detail?: string;
}

export function StatTile({ label, value, detail }: StatTileProps) {
    return (
        <div className="bg-card card-raised p-4">
            <p className="text-muted-foreground text-sm font-bold">{label}</p>
            <p className="mt-1 text-3xl font-extrabold tabular-nums">{value}</p>
            {detail && <p className="text-muted-foreground mt-1 text-xs">{detail}</p>}
        </div>
    );
}
