import { CompanyList } from '@/components/company-list';
import { FilterChip } from '@/components/filter-chip';
import { JobBoardList } from '@/components/job-board-list';
import { JobPostingList } from '@/components/job-posting-list';
import { JobTabs, type JobTab } from '@/components/job-tabs';
import { Pagination } from '@/components/pagination';
import { SearchInput } from '@/components/search-input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { companies } from '@/data/companies';
import PublicLayout from '@/layouts/public-layout';
import { type Career, type JobPosting, type Paginated, type Resource } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

interface Filters {
    carrera?: string;
    plataforma?: string;
    junior?: string | boolean;
    q?: string;
}

export type CareerOption = Pick<Career, 'id' | 'name' | 'slug' | 'job_titles'> & Required<Pick<Career, 'job_postings_count'>>;

interface JobsIndexProps {
    tab: JobTab;
    postings: Paginated<JobPosting>;
    postingsCount: number;
    boards: Resource[];
    careers: CareerOption[];
    sources: Record<string, string>;
    filters: Filters;
}

const ALL = 'all';

const titles: Record<JobTab, string> = {
    avisos: 'Empleos',
    empresas: 'Empresas que contratan',
    plataformas: 'Plataformas de empleo',
};

export default function JobsIndex({ tab, postings, postingsCount, boards, careers, sources, filters }: JobsIndexProps) {
    const url = route('jobs.index');
    const withFilter = (changes: Filters) => route('jobs.index', { ...filters, ...changes });
    const tabUrl = (value: JobTab) => route('jobs.index', { carrera: filters.carrera, tab: value === 'avisos' ? undefined : value });
    const isJunior = filters.junior === true || filters.junior === '1';
    const career = careers.find((option) => option.slug === filters.carrera);

    return (
        <PublicLayout>
            <Head title={titles[tab]} />

            <div className="mx-auto max-w-6xl px-4 py-12">
                <h1 className="text-3xl font-bold tracking-tight">Empleos en tecnología</h1>
                <p className="text-muted-foreground mt-2 max-w-2xl">
                    Tres formas de buscar: avisos que ya juntamos, empresas que contratan y plataformas para crear tu perfil.
                </p>

                <JobTabs active={tab} href={tabUrl} counts={{ avisos: postingsCount, empresas: companies.length, plataformas: boards.length }} />

                {tab === 'avisos' && (
                    <section className="mt-8" aria-labelledby="avisos">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <h2 id="avisos" className="text-xl font-extrabold">
                                    Avisos {career && `de ${career.name}`}
                                </h2>
                                <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                                    De {Object.values(sources).join(', ')}. Primero los junior y trainee, y sin los que piden nivel senior.
                                </p>
                            </div>
                            <SearchInput url={url} params={{ ...filters, q: undefined }} initial={filters.q} placeholder="Buscar puesto o empresa…" />
                        </div>

                        <div className="mt-4 flex flex-wrap items-center gap-2">
                            <div className="w-full sm:w-72">
                                <Select
                                    value={career?.slug ?? ALL}
                                    onValueChange={(value) =>
                                        router.get(
                                            withFilter({ carrera: value === ALL ? undefined : value }),
                                            {},
                                            { preserveState: true, preserveScroll: true },
                                        )
                                    }
                                >
                                    <SelectTrigger aria-label="Carrera">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={ALL}>Todas las carreras</SelectItem>
                                        {careers.map((option) => (
                                            <SelectItem key={option.id} value={option.slug}>
                                                {option.name} ({option.job_postings_count})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <FilterChip href={withFilter({ junior: isJunior ? undefined : '1' })} active={isJunior}>
                                Solo junior y trainee
                            </FilterChip>
                        </div>

                        <div className="mt-3 flex flex-wrap gap-2">
                            <FilterChip href={withFilter({ plataforma: undefined })} active={!filters.plataforma}>
                                Todas las plataformas
                            </FilterChip>
                            {Object.entries(sources).map(([value, label]) => (
                                <FilterChip key={value} href={withFilter({ plataforma: value })} active={filters.plataforma === value}>
                                    {label}
                                </FilterChip>
                            ))}
                        </div>

                        <p className="text-muted-foreground mt-6 mb-4 text-sm">
                            {postings.total} {postings.total === 1 ? 'aviso' : 'avisos'}
                        </p>

                        {postings.data.length === 0 ? (
                            <div className="bg-card card-raised p-6">
                                <p className="font-bold">No encontramos avisos con esos filtros</p>
                                <p className="text-muted-foreground mt-1 text-sm">
                                    Probá en{' '}
                                    <Link href={tabUrl('empresas')} className="text-link font-bold underline underline-offset-2">
                                        empresas
                                    </Link>
                                    , en{' '}
                                    <Link href={tabUrl('plataformas')} className="text-link font-bold underline underline-offset-2">
                                        plataformas
                                    </Link>{' '}
                                    o{' '}
                                    <Link href={url} className="text-link font-bold underline underline-offset-2">
                                        limpiá los filtros
                                    </Link>
                                    .
                                </p>
                            </div>
                        ) : (
                            <JobPostingList postings={postings.data} />
                        )}

                        <div className="mt-8">
                            <Pagination paginator={postings} />
                        </div>
                    </section>
                )}

                {tab === 'empresas' && <CompanyList />}
                {tab === 'plataformas' && <JobBoardList boards={boards} career={career} />}
            </div>
        </PublicLayout>
    );
}
