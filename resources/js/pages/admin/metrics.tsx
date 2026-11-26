import { AdminPage } from '@/components/admin/admin-page';
import { FilterChip } from '@/components/filter-chip';
import { BarList } from '@/components/metrics/bar-list';
import { StatTile } from '@/components/metrics/stat-tile';
import { WeeklyColumns } from '@/components/metrics/weekly-columns';
import { type ReactNode } from 'react';

type Range = '7' | '30' | '90' | 'all';

interface MetricsProps {
    range: Range;
    quiz: {
        opened: number;
        started: number;
        finished: number;
        completionRate: number | null;
        funnel: { question: number; text: string; reached: number }[];
    };
    users: {
        registered: number;
        withChallenge: number;
        challengeRate: number | null;
        eligibleForReturn: number;
        returned: number;
        returnRate: number | null;
    };
    weekly: { week: string; tests: number; signups: number }[];
    topCareers: { name: string; total: number }[];
    challengesByCareer: { name: string; total: number }[];
}

const RANGES: { value: Range; label: string }[] = [
    { value: '7', label: 'Últimos 7 días' },
    { value: '30', label: 'Últimos 30 días' },
    { value: '90', label: 'Últimos 90 días' },
    { value: 'all', label: 'Todo' },
];

const percent = (value: number | null) => (value === null ? '–' : `${value}%`);
const formatWeek = (week: string) => new Date(`${week}T00:00:00`).toLocaleDateString('es-AR', { day: '2-digit', month: '2-digit' });

function Panel({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
    return (
        <section className="bg-card card-raised p-5">
            <h2 className="font-extrabold">{title}</h2>
            {description && <p className="text-muted-foreground mt-0.5 text-sm">{description}</p>}
            <div className="mt-4">{children}</div>
        </section>
    );
}

export default function Metrics({ range, quiz, users, weekly, topCareers, challengesByCareer }: MetricsProps) {
    const funnel = quiz.funnel.map((step) => ({
        label: `${step.question}. ${step.text}`,
        value: step.reached,
        display: quiz.started > 0 ? `${step.reached} (${Math.round((step.reached / quiz.started) * 100)}%)` : '0',
    }));

    return (
        <AdminPage title="Métricas" href={route('admin.metrics')}>
            <div className="flex flex-wrap gap-2" role="group" aria-label="Período">
                {RANGES.map((option) => (
                    <FilterChip key={option.value} href={route('admin.metrics', { range: option.value })} active={range === option.value}>
                        {option.label}
                    </FilterChip>
                ))}
            </div>

            <div>
                <h2 className="mb-3 text-lg font-extrabold">Test vocacional</h2>
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <StatTile label="Abrieron el test" value={quiz.opened} />
                    <StatTile label="Empezaron" value={quiz.started} detail="Respondieron al menos 1 pregunta" />
                    <StatTile label="Terminaron" value={quiz.finished} />
                    <StatTile label="Tasa de finalización" value={percent(quiz.completionRate)} detail="Terminaron sobre empezaron" />
                </div>
            </div>

            <Panel title="¿Hasta dónde llegan?" description="Cuántas personas respondieron cada pregunta, sobre las que empezaron el test.">
                <BarList items={funnel} max={quiz.started} empty="Todavía nadie empezó el test en este período." />
            </Panel>

            <div>
                <h2 className="mb-3 text-lg font-extrabold">Usuarios</h2>
                <div className="grid gap-3 sm:grid-cols-3">
                    <StatTile label="Registros" value={users.registered} />
                    <StatTile
                        label="Completaron un desafío"
                        value={percent(users.challengeRate)}
                        detail={`${users.withChallenge} de ${users.registered} registrados`}
                    />
                    <StatTile
                        label="Volvieron después de 7 días"
                        value={percent(users.returnRate)}
                        detail={
                            users.eligibleForReturn > 0
                                ? `${users.returned} de ${users.eligibleForReturn} con más de 7 días de cuenta`
                                : 'Todavía no hay cuentas con más de 7 días'
                        }
                    />
                </div>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <Panel title="Tests terminados por semana" description="Últimas 12 semanas">
                    <WeeklyColumns points={weekly.map((point) => ({ week: point.week, value: point.tests }))} unit="tests" />
                </Panel>
                <Panel title="Registros por semana" description="Últimas 12 semanas">
                    <WeeklyColumns points={weekly.map((point) => ({ week: point.week, value: point.signups }))} unit="registros" />
                </Panel>
            </div>

            <details className="bg-card card-raised text-sm">
                <summary className="cursor-pointer px-5 py-3 font-bold">Ver las semanas como tabla</summary>
                <div className="overflow-x-auto border-t-2">
                    <table className="w-full">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-5 py-2">Semana del</th>
                                <th className="px-5 py-2 text-right">Tests terminados</th>
                                <th className="px-5 py-2 text-right">Registros</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y tabular-nums">
                            {weekly.map((point) => (
                                <tr key={point.week}>
                                    <td className="px-5 py-2">{formatWeek(point.week)}</td>
                                    <td className="px-5 py-2 text-right">{point.tests}</td>
                                    <td className="px-5 py-2 text-right">{point.signups}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </details>

            <div className="grid gap-4 lg:grid-cols-2">
                <Panel title="Carreras más recomendadas" description="Primera recomendación de cada test terminado.">
                    <BarList
                        items={topCareers.map((item) => ({ label: item.name, value: item.total }))}
                        empty="Sin tests terminados en este período."
                    />
                </Panel>
                <Panel title="Desafíos completados por carrera" description="Muestra qué contenido se usa más.">
                    <BarList
                        items={challengesByCareer.map((item) => ({ label: item.name, value: item.total }))}
                        empty="Sin desafíos completados en este período."
                    />
                </Panel>
            </div>

            <p className="text-muted-foreground text-xs">
                El embudo del test y el retorno de usuarios se miden desde que se activó este panel; los datos anteriores no los tienen.
            </p>
        </AdminPage>
    );
}
