import { AdminPage } from '@/components/admin/admin-page';
import { AdminTable } from '@/components/admin/admin-table';
import { DeleteButton } from '@/components/admin/delete-button';
import { CodingBadge } from '@/components/coding-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useTableSort } from '@/hooks/use-table-sort';
import { type Career, type CodingLevel, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ExternalLink, Pencil, Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';

type CareerRow = Pick<Career, 'id' | 'name' | 'slug' | 'coding_level' | 'is_published' | 'area'> & {
    steps_count: number;
    challenges_count: number;
    resources_count: number;
};

const ALL = 'all';

// coding levels sort by how much programming they need, not alphabetically
const CODING_ORDER: Record<CodingLevel, number> = { none: 0, basic: 1, core: 2 };

const SORTERS = {
    name: (row: CareerRow) => row.name,
    area: (row: CareerRow) => row.area?.name,
    coding: (row: CareerRow) => CODING_ORDER[row.coding_level],
    steps: (row: CareerRow) => row.steps_count,
    challenges: (row: CareerRow) => row.challenges_count,
    resources: (row: CareerRow) => row.resources_count,
    status: (row: CareerRow) => (row.is_published ? 0 : 1),
};

export default function CareersIndex({ careers }: { careers: CareerRow[] }) {
    const { enums } = usePage<SharedData>().props;
    const [search, setSearch] = useState('');
    const [area, setArea] = useState(ALL);
    const [coding, setCoding] = useState(ALL);
    const [status, setStatus] = useState(ALL);

    const areas = useMemo(
        () =>
            [...new Map(careers.filter((career) => career.area).map((career) => [String(career.area!.id), career.area!.name])).entries()].sort(
                (a, b) => a[1].localeCompare(b[1], 'es'),
            ),
        [careers],
    );

    const filtered = useMemo(() => {
        const term = search.trim().toLocaleLowerCase('es');

        return careers.filter(
            (career) =>
                (!term || career.name.toLocaleLowerCase('es').includes(term)) &&
                (area === ALL || String(career.area?.id) === area) &&
                (coding === ALL || career.coding_level === coding) &&
                (status === ALL || (status === 'published') === career.is_published),
        );
    }, [careers, search, area, coding, status]);

    const { sorted, header } = useTableSort(filtered, SORTERS, 'name');
    const hasFilters = search !== '' || area !== ALL || coding !== ALL || status !== ALL;

    const clearFilters = () => {
        setSearch('');
        setArea(ALL);
        setCoding(ALL);
        setStatus(ALL);
    };

    return (
        <AdminPage
            title="Carreras"
            href={route('admin.careers.index')}
            actions={
                <Button asChild>
                    <Link href={route('admin.careers.create')}>
                        <Plus />
                        Nueva carrera
                    </Link>
                </Button>
            }
        >
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div className="relative">
                    <Search className="text-muted-foreground absolute top-1/2 left-3 size-4 -translate-y-1/2" />
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Buscar carrera…"
                        aria-label="Buscar carrera"
                        className="pl-9"
                        maxLength={100}
                    />
                </div>
                <Select value={area} onValueChange={setArea}>
                    <SelectTrigger aria-label="Filtrar por área">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>Todas las áreas</SelectItem>
                        {areas.map(([id, name]) => (
                            <SelectItem key={id} value={id}>
                                {name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Select value={coding} onValueChange={setCoding}>
                    <SelectTrigger aria-label="Filtrar por programación">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>Toda la programación</SelectItem>
                        {(Object.entries(enums.codingLevels) as [CodingLevel, string][]).map(([value, label]) => (
                            <SelectItem key={value} value={value}>
                                {label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Select value={status} onValueChange={setStatus}>
                    <SelectTrigger aria-label="Filtrar por estado">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={ALL}>Publicadas y borradores</SelectItem>
                        <SelectItem value="published">Solo publicadas</SelectItem>
                        <SelectItem value="draft">Solo borradores</SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div className="text-muted-foreground -mt-2 flex items-center gap-3 text-sm" aria-live="polite">
                <span>{filtered.length === careers.length ? `${careers.length} carreras` : `${filtered.length} de ${careers.length} carreras`}</span>
                {hasFilters && (
                    <Button variant="link" size="sm" className="h-auto p-0" onClick={clearFilters}>
                        Limpiar filtros
                    </Button>
                )}
            </div>

            <AdminTable
                headers={[
                    header('name', 'Carrera'),
                    header('area', 'Área'),
                    header('coding', 'Programación'),
                    header('steps', 'Pasos'),
                    header('challenges', 'Desafíos'),
                    header('resources', 'Recursos'),
                    header('status', 'Estado'),
                    '',
                ]}
                empty={sorted.length === 0}
                emptyMessage={careers.length === 0 ? 'No hay carreras cargadas todavía.' : 'Ninguna carrera coincide con los filtros.'}
            >
                {sorted.map((career) => (
                    <tr key={career.id}>
                        <td className="min-w-48 font-bold">{career.name}</td>
                        <td className="text-muted-foreground">{career.area?.name}</td>
                        <td>
                            <CodingBadge level={career.coding_level} />
                        </td>
                        <td className="tabular-nums">{career.steps_count}</td>
                        <td className="tabular-nums">{career.challenges_count}</td>
                        <td className="tabular-nums">{career.resources_count}</td>
                        <td>{career.is_published ? <Badge variant="secondary">Publicada</Badge> : <Badge variant="outline">Borrador</Badge>}</td>
                        <td className="text-right whitespace-nowrap">
                            {career.is_published && (
                                <Button asChild variant="ghost" size="icon" aria-label={`Ver ${career.name}`}>
                                    <a href={route('careers.show', career.slug)} target="_blank" rel="noopener noreferrer">
                                        <ExternalLink />
                                    </a>
                                </Button>
                            )}
                            <Button asChild variant="ghost" size="icon" aria-label={`Editar ${career.name}`}>
                                <Link href={route('admin.careers.edit', career.slug)}>
                                    <Pencil />
                                </Link>
                            </Button>
                            <DeleteButton url={route('admin.careers.destroy', career.slug)} label={career.name} />
                        </td>
                    </tr>
                ))}
            </AdminTable>
        </AdminPage>
    );
}
