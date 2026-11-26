import { useMemo, useState } from 'react';

export type SortDirection = 'asc' | 'desc';

type SortValue = string | number | null | undefined;

const collator = new Intl.Collator('es', { sensitivity: 'base', numeric: true });

function compare(a: SortValue, b: SortValue) {
    // empty values always go last, whatever the direction
    if (a === null || a === undefined || a === '') return 1;
    if (b === null || b === undefined || b === '') return -1;

    if (typeof a === 'number' && typeof b === 'number') {
        return a - b;
    }

    return collator.compare(String(a), String(b));
}

/**
 * client-side sorting for small admin tables.
 * clicking the active column flips the direction; a new column starts ascending.
 */
export function useTableSort<T, A extends Record<string, (row: T) => SortValue>>(rows: T[], accessors: A, initial: NoInfer<keyof A & string>) {
    type K = keyof A & string;

    const [sort, setSort] = useState<{ key: K; direction: SortDirection }>({ key: initial, direction: 'asc' });

    const sorted = useMemo(() => {
        const accessor = accessors[sort.key];
        const factor = sort.direction === 'asc' ? 1 : -1;

        return [...rows].sort((a, b) => {
            const valueA = accessor(a);
            const valueB = accessor(b);
            const isEmpty = (value: SortValue) => value === null || value === undefined || value === '';

            if (isEmpty(valueA) || isEmpty(valueB)) {
                return compare(valueA, valueB);
            }

            return compare(valueA, valueB) * factor;
        });
    }, [rows, accessors, sort]);

    const toggle = (key: K) => {
        setSort((current) => (current.key === key ? { key, direction: current.direction === 'asc' ? 'desc' : 'asc' } : { key, direction: 'asc' }));
    };

    // builds the header descriptor AdminTable understands
    const header = (key: K, label: string) => ({
        label,
        direction: sort.key === key ? sort.direction : null,
        onSort: () => toggle(key),
    });

    return { sorted, header };
}
