import { Badge } from '@/components/ui/badge';
import { type JobPosting } from '@/types';
import { ExternalLink } from 'lucide-react';

const formatDate = (date: string) => new Date(date).toLocaleDateString('es-AR', { day: 'numeric', month: 'short' });

export function JobPostingList({ postings }: { postings: JobPosting[] }) {
    return (
        <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {postings.map((posting) => (
                <li key={posting.id}>
                    {/* no "noreferrer": the job boards ask to see the traffic we send them */}
                    <a
                        href={posting.url}
                        target="_blank"
                        rel="noopener"
                        className="group bg-card hover:border-primary/60 card-raised flex h-full flex-col gap-2 p-4 transition-colors"
                    >
                        <div className="flex items-start justify-between gap-2">
                            <span className="leading-tight font-bold">{posting.title}</span>
                            <ExternalLink className="text-muted-foreground group-hover:text-brand mt-0.5 size-4 shrink-0" />
                        </div>
                        <p className="text-muted-foreground flex-1 text-sm">{[posting.company, posting.location].filter(Boolean).join(' · ')}</p>
                        <div className="flex flex-wrap gap-1.5 pt-1">
                            {posting.is_junior && <Badge>Junior</Badge>}
                            {posting.is_remote && <Badge variant="secondary">Remoto</Badge>}
                            <Badge variant="outline">{formatDate(posting.published_at)}</Badge>
                            <Badge variant="outline">vía {posting.source_label}</Badge>
                        </div>
                    </a>
                </li>
            ))}
        </ul>
    );
}
