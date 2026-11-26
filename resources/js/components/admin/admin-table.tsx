import { type SortDirection } from '@/hooks/use-table-sort';
import { cn } from '@/lib/utils';
import { ArrowDown, ArrowUp, ChevronsUpDown } from 'lucide-react';
import { type ReactNode } from 'react';

export type TableHeader = string | { label: string; direction: SortDirection | null; onSort: () => void };

interface AdminTableProps {
    headers: TableHeader[];
    empty?: boolean;
    emptyMessage?: string;
    children: ReactNode;
}

function HeaderCell({ header }: { header: TableHeader }) {
    if (typeof header === 'string') {
        return <th className="px-4 py-3 font-bold whitespace-nowrap">{header}</th>;
    }

    const Icon = header.direction === 'asc' ? ArrowUp : header.direction === 'desc' ? ArrowDown : ChevronsUpDown;
    const ariaSort = header.direction === 'asc' ? 'ascending' : header.direction === 'desc' ? 'descending' : 'none';

    return (
        <th aria-sort={ariaSort} className="px-2 py-1.5 font-bold whitespace-nowrap">
            <button
                type="button"
                onClick={header.onSort}
                className={cn(
                    'hover:bg-accent inline-flex items-center gap-1 rounded-lg px-2 py-1.5 transition-colors',
                    header.direction && 'text-foreground',
                )}
            >
                {header.label}
                <Icon className={cn('size-3.5', header.direction ? 'text-brand' : 'text-muted-foreground')} aria-hidden="true" />
            </button>
        </th>
    );
}

export function AdminTable({ headers, empty, emptyMessage = 'No hay nada cargado todavía.', children }: AdminTableProps) {
    return (
        <div className="bg-card card-raised overflow-x-auto">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left">
                    <tr>
                        {headers.map((header, index) => (
                            <HeaderCell key={index} header={header} />
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y [&_td]:px-4 [&_td]:py-3">
                    {empty ? (
                        <tr>
                            <td colSpan={headers.length} className="text-muted-foreground text-center">
                                {emptyMessage}
                            </td>
                        </tr>
                    ) : (
                        children
                    )}
                </tbody>
            </table>
        </div>
    );
}
