import { type CareerOption } from '@/pages/jobs';
import { type Resource } from '@/types';
import { ExternalLink } from 'lucide-react';

// linkedin does not let other sites read its postings, so open its own search with the career already typed (f_E: internship and entry level)
function boardUrl(board: Resource, career?: CareerOption) {
    if (!career || !board.url.includes('linkedin.com')) {
        return board.url;
    }

    return `https://www.linkedin.com/jobs/search/?${new URLSearchParams({ keywords: career.job_titles[0] ?? career.name, f_E: '1,2' })}`;
}

export function JobBoardList({ boards, career }: { boards: Resource[]; career?: CareerOption }) {
    return (
        <section className="mt-8" aria-labelledby="plataformas">
            <h2 id="plataformas" className="text-xl font-extrabold">
                Plataformas
            </h2>
            <p className="text-muted-foreground mt-1 text-sm">Creá tu perfil y activá alertas. Se abren en otra pestaña.</p>
            <ul className="bg-card card-raised mt-4 divide-y-2">
                {boards.map((board) => (
                    <li key={board.id}>
                        <a
                            href={boardUrl(board, career)}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="group flex items-center justify-between gap-4 px-5 py-4"
                        >
                            <span>
                                <span className="font-bold group-hover:underline">
                                    {boardUrl(board, career) === board.url ? board.title : `Buscar ${career?.name} en ${board.title}`}
                                </span>
                                {board.description && <span className="text-muted-foreground mt-0.5 block text-sm">{board.description}</span>}
                            </span>
                            <ExternalLink className="text-muted-foreground group-hover:text-brand size-4 shrink-0" />
                        </a>
                    </li>
                ))}
            </ul>
        </section>
    );
}
