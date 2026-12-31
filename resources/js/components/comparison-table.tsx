import { AreaIcon } from '@/components/area-icon';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { type Career, type CodingLevel, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { type ReactNode } from 'react';

export type ComparedCareer = Career & Required<Pick<Career, 'area' | 'steps' | 'job_postings' | 'job_postings_count'>>;

const codingBars: Record<CodingLevel, number> = { none: 0, basic: 1, core: 2 };

function CodingMeter({ level }: { level: CodingLevel }) {
    const { enums } = usePage<SharedData>().props;

    return (
        <>
            <div aria-hidden="true" className="mb-2 flex max-w-32 gap-1">
                {[1, 2].map((bar) => (
                    <span key={bar} className={cn('h-2 flex-1 rounded-full', bar <= codingBars[level] ? 'bg-primary' : 'bg-muted')} />
                ))}
            </div>
            <p className="font-bold">{enums.codingLevels[level]}</p>
        </>
    );
}

function FirstStep({ career }: { career: ComparedCareer }) {
    const step = career.steps[0];
    if (!step) {
        return <p className="text-muted-foreground">Todavía no cargamos la ruta.</p>;
    }

    return (
        <>
            <p className="font-bold">{step.title}</p>
            {step.description && <p className="text-muted-foreground mt-1">{step.description}</p>}
        </>
    );
}

function Postings({ career }: { career: ComparedCareer }) {
    if (career.job_postings_count === 0) {
        return <p className="text-muted-foreground">No encontramos avisos recientes en las bolsas que revisamos.</p>;
    }

    return (
        <>
            <Link href={route('jobs.index', { carrera: career.slug })} className="text-link font-bold underline underline-offset-2">
                {career.job_postings_count === 1 ? 'Ver el aviso' : `Ver los ${career.job_postings_count} avisos`}
                <span className="sr-only"> de {career.name}</span>
            </Link>
            <ul className="mt-2 space-y-2">
                {career.job_postings.map((posting) => (
                    <li key={posting.id}>
                        {/* no "noreferrer": the job boards ask to see the traffic we send them */}
                        <a href={posting.url} target="_blank" rel="noopener" className="text-link break-words underline underline-offset-2">
                            {posting.title}
                        </a>
                        <p className="text-muted-foreground text-xs">
                            {[posting.is_junior && 'Junior', posting.company, `vía ${posting.source_label}`].filter(Boolean).join(' · ')}
                        </p>
                    </li>
                ))}
            </ul>
        </>
    );
}

const rows: { title: string; render: (career: ComparedCareer) => ReactNode }[] = [
    { title: 'Cuánto se programa', render: (career) => <CodingMeter level={career.coding_level} /> },
    {
        title: 'Un día de trabajo',
        render: (career) => (
            <ul className="list-disc space-y-1.5 pl-4">
                {career.daily_tasks.map((task) => (
                    <li key={task}>{task}</li>
                ))}
            </ul>
        ),
    },
    { title: 'Primer paso para aprender', render: (career) => <FirstStep career={career} /> },
    { title: 'Avisos de los últimos 30 días, sin los senior', render: (career) => <Postings career={career} /> },
];

export function ComparisonTable({ careers }: { careers: ComparedCareer[] }) {
    return (
        <div className="bg-card card-raised overflow-x-auto" tabIndex={0} role="region" aria-label="Comparación de carreras">
            <table className={cn('w-full table-fixed text-left text-sm', careers.length > 2 && 'min-w-2xl')}>
                <thead>
                    <tr>
                        {careers.map((career) => (
                            <th key={career.id} scope="col" className="p-4 align-top font-medium md:p-5">
                                <span className="text-brand flex items-center gap-1.5 text-xs font-bold">
                                    <AreaIcon name={career.area.icon} className="size-4 shrink-0" />
                                    {career.area.name}
                                </span>
                                <Link
                                    href={route('careers.show', career.slug)}
                                    className="font-display mt-1 block text-lg leading-tight font-extrabold break-words hover:underline md:text-xl"
                                >
                                    {career.name}
                                </Link>
                                <p className="text-muted-foreground mt-2">{career.summary}</p>
                            </th>
                        ))}
                    </tr>
                </thead>
                {rows.map((row) => (
                    <tbody key={row.title}>
                        <tr>
                            <th scope="rowgroup" colSpan={careers.length} className="bg-secondary px-4 py-2 font-extrabold md:px-5">
                                {row.title}
                            </th>
                        </tr>
                        <tr>
                            {careers.map((career) => (
                                <td key={career.id} className="p-4 align-top md:p-5">
                                    {row.render(career)}
                                </td>
                            ))}
                        </tr>
                    </tbody>
                ))}
                <tfoot>
                    <tr className="border-t-2">
                        {careers.map((career) => (
                            <td key={career.id} className="p-4 md:p-5">
                                <Button asChild variant="outline" size="sm">
                                    <Link href={route('careers.show', career.slug)} aria-label={`Ver la ruta de ${career.name}`}>
                                        Ver la ruta
                                    </Link>
                                </Button>
                            </td>
                        ))}
                    </tr>
                </tfoot>
            </table>
        </div>
    );
}
