import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { companies, type Company } from '@/data/companies';
import { ExternalLink } from 'lucide-react';
import { useState } from 'react';

const PREVIEW = 12;

// companies with their own jobs page go first
const sorted = [...companies.filter((company) => company.url), ...companies.filter((company) => !company.url)];

const normalize = (text: string) =>
    text
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase();

const linkedinUrl = (company: Company) => `https://www.linkedin.com/jobs/search/?${new URLSearchParams({ keywords: company.name })}`;

export function CompanyList() {
    const [search, setSearch] = useState('');
    const [showAll, setShowAll] = useState(false);

    const query = normalize(search.trim());
    const matches = sorted.filter((company) => normalize([company.name, ...company.roles].join(' ')).includes(query));
    const visible = showAll || query ? matches : matches.slice(0, PREVIEW);

    return (
        <section className="mt-8" aria-labelledby="empresas">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="empresas" className="text-xl font-extrabold">
                        Empresas
                    </h2>
                    <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                        Empresas con puestos tech, muchas remotas para LATAM. Los puestos son ejemplos que vimos y casi todos piden experiencia: entrá
                        para ver los que están abiertos hoy.
                    </p>
                </div>
                <Input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder="Buscar empresa o puesto…"
                    aria-label="Buscar empresa o puesto"
                    className="w-full sm:max-w-xs"
                    maxLength={100}
                />
            </div>

            <p className="text-muted-foreground mt-4 text-sm" aria-live="polite">
                {matches.length} {matches.length === 1 ? 'empresa' : 'empresas'}
            </p>

            {visible.length > 0 && (
                <ul className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {visible.map((company) => (
                        <li key={company.name}>
                            <a
                                href={company.url ?? linkedinUrl(company)}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="group bg-card hover:border-primary card-raised flex h-full flex-col gap-2 p-4 transition-colors"
                            >
                                <span className="flex items-start justify-between gap-2">
                                    <span className="min-w-0 leading-tight font-bold break-words">{company.name}</span>
                                    <ExternalLink className="text-muted-foreground group-hover:text-brand mt-0.5 size-4 shrink-0" />
                                </span>
                                <span className="text-muted-foreground line-clamp-3 flex-1 text-sm break-words">{company.roles.join(' · ')}</span>
                                <span className="text-link text-sm font-bold">{company.url ? 'Ver puestos abiertos' : 'Buscar en LinkedIn'}</span>
                            </a>
                        </li>
                    ))}
                </ul>
            )}

            {visible.length < matches.length && (
                <Button variant="outline" className="mt-6" onClick={() => setShowAll(true)}>
                    Ver las {matches.length} empresas
                </Button>
            )}
        </section>
    );
}
