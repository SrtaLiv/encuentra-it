import { AdminPage } from '@/components/admin/admin-page';
import { DeleteButton } from '@/components/admin/delete-button';
import { FilterChip } from '@/components/filter-chip';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { type FeedbackStatus, type FeedbackType, type Paginated } from '@/types';
import { Link, router } from '@inertiajs/react';
import { Bug, ExternalLink, Lightbulb, MessageSquareText } from 'lucide-react';

interface FeedbackItem {
    id: number;
    type: FeedbackType;
    status: FeedbackStatus;
    message: string;
    email: string | null;
    page_url: string | null;
    subject_label: string | null;
    created_at: string;
    user: { id: number; name: string; email: string } | null;
}

interface FeedbackIndexProps {
    feedback: Paginated<FeedbackItem>;
    filters: { type?: FeedbackType; status?: FeedbackStatus };
    types: Record<FeedbackType, string>;
    statuses: Record<FeedbackStatus, string>;
}

const TYPE_ICONS = { general: MessageSquareText, bug: Bug, content: Lightbulb };

const formatDate = (date: string) =>
    new Date(date).toLocaleString('es-AR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });

export default function FeedbackIndex({ feedback, filters, types, statuses }: FeedbackIndexProps) {
    const withFilter = (changes: Partial<FeedbackIndexProps['filters']>) => route('admin.feedback.index', { ...filters, ...changes });

    const changeStatus = (item: FeedbackItem, status: FeedbackStatus) => {
        router.patch(route('admin.feedback.update', item.id), { status }, { preserveScroll: true });
    };

    return (
        <AdminPage title="Feedback" href={route('admin.feedback.index')}>
            <div className="space-y-2">
                <div className="flex flex-wrap gap-2" role="group" aria-label="Filtrar por estado">
                    <FilterChip href={withFilter({ status: undefined })} active={!filters.status}>
                        Todos
                    </FilterChip>
                    {(Object.entries(statuses) as [FeedbackStatus, string][]).map(([value, label]) => (
                        <FilterChip key={value} href={withFilter({ status: value })} active={filters.status === value}>
                            {label}
                        </FilterChip>
                    ))}
                </div>
                <div className="flex flex-wrap gap-2" role="group" aria-label="Filtrar por tipo">
                    <FilterChip href={withFilter({ type: undefined })} active={!filters.type}>
                        Todos los tipos
                    </FilterChip>
                    {(Object.entries(types) as [FeedbackType, string][]).map(([value, label]) => (
                        <FilterChip key={value} href={withFilter({ type: value })} active={filters.type === value}>
                            {label}
                        </FilterChip>
                    ))}
                </div>
            </div>

            <p className="text-muted-foreground text-sm">
                {feedback.total} {feedback.total === 1 ? 'mensaje' : 'mensajes'}
            </p>

            {feedback.data.length === 0 ? (
                <div className="bg-card card-raised text-muted-foreground p-10 text-center text-sm">
                    {filters.status || filters.type
                        ? 'Ningún mensaje coincide con los filtros.'
                        : 'Todavía no llegó feedback. Cuando alguien escriba, aparece acá.'}
                </div>
            ) : (
                <ul className="space-y-3">
                    {feedback.data.map((item) => {
                        const Icon = TYPE_ICONS[item.type];
                        const sender = item.user ? `${item.user.name} (${item.user.email})` : (item.email ?? 'Anónimo');

                        return (
                            <li key={item.id} className="bg-card card-raised space-y-3 p-4">
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge variant="outline" className="gap-1.5">
                                        <Icon className="size-3.5" />
                                        {types[item.type]}
                                    </Badge>
                                    <span className="text-muted-foreground text-xs tabular-nums">{formatDate(item.created_at)}</span>
                                    <div className="ml-auto flex items-center gap-1">
                                        <Select value={item.status} onValueChange={(value) => changeStatus(item, value as FeedbackStatus)}>
                                            <SelectTrigger className="h-9 w-36" aria-label="Estado">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {(Object.entries(statuses) as [FeedbackStatus, string][]).map(([value, label]) => (
                                                    <SelectItem key={value} value={value}>
                                                        {label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <DeleteButton url={route('admin.feedback.destroy', item.id)} label="este mensaje" />
                                    </div>
                                </div>

                                <p className="leading-relaxed whitespace-pre-line">{item.message}</p>

                                <dl className="text-muted-foreground flex flex-wrap gap-x-6 gap-y-1 text-xs">
                                    {item.subject_label && (
                                        <div className="flex gap-1">
                                            <dt className="font-extrabold">Sobre:</dt>
                                            <dd>{item.subject_label}</dd>
                                        </div>
                                    )}
                                    <div className="flex gap-1">
                                        <dt className="font-extrabold">De:</dt>
                                        <dd className="break-all">{sender}</dd>
                                    </div>
                                    {item.page_url && (
                                        <div className="flex gap-1">
                                            <dt className="font-extrabold">Página:</dt>
                                            <dd>
                                                <Link
                                                    href={item.page_url}
                                                    className="text-link inline-flex items-center gap-1 underline underline-offset-2"
                                                >
                                                    {item.page_url}
                                                    <ExternalLink className="size-3" />
                                                </Link>
                                            </dd>
                                        </div>
                                    )}
                                </dl>
                            </li>
                        );
                    })}
                </ul>
            )}

            <Pagination paginator={feedback} />
        </AdminPage>
    );
}
