import { type CvData } from '@/types';

function Section({ title, children }: { title: string; children: React.ReactNode }) {
    return (
        <section className="mt-5">
            <h2 className="border-b border-neutral-300 pb-1 text-sm font-bold tracking-wide text-neutral-900 uppercase">{title}</h2>
            <div className="mt-2 space-y-3">{children}</div>
        </section>
    );
}

// the printable cv. neutral colours on white so it looks the same on screen and on paper
export function CvPreview({ cv }: { cv: CvData }) {
    const { contact } = cv;
    const contactLine = [contact.email, contact.phone, contact.location, contact.linkedin, contact.github].filter(Boolean);

    const proyectos = cv.proyectos.filter((p) => p.title.trim() || p.description.trim());
    const experiencia = cv.experiencia.filter((e) => e.role.trim() || e.org.trim());
    const formacion = cv.formacion.filter((f) => f.title.trim() || f.org.trim());
    const skills = cv.skills.filter(Boolean);

    return (
        <div id="cv-document" className="mx-auto max-w-[800px] bg-white p-10 text-[13px] leading-relaxed text-neutral-800 shadow-sm">
            <header>
                <h1 className="text-2xl font-bold text-neutral-900">{contact.name || 'Tu nombre'}</h1>
                {cv.objetivo && <p className="mt-0.5 text-base text-neutral-700">{cv.objetivo}</p>}
                {contactLine.length > 0 && <p className="mt-2 text-xs text-neutral-600">{contactLine.join('  ·  ')}</p>}
            </header>

            {cv.resumen && (
                <Section title="Resumen">
                    <p className="whitespace-pre-line">{cv.resumen}</p>
                </Section>
            )}

            {experiencia.length > 0 && (
                <Section title="Experiencia">
                    {experiencia.map((item, i) => (
                        <div key={i}>
                            <div className="flex justify-between gap-4">
                                <p className="font-semibold text-neutral-900">
                                    {item.role}
                                    {item.org && ` · ${item.org}`}
                                </p>
                                {item.period && <p className="shrink-0 text-xs text-neutral-500">{item.period}</p>}
                            </div>
                            {item.description && <p className="mt-0.5 whitespace-pre-line">{item.description}</p>}
                        </div>
                    ))}
                </Section>
            )}

            {proyectos.length > 0 && (
                <Section title="Proyectos">
                    {proyectos.map((item, i) => (
                        <div key={i}>
                            <div className="flex justify-between gap-4">
                                <p className="font-semibold text-neutral-900">{item.title}</p>
                                {item.url && <span className="shrink-0 text-xs text-neutral-500">{item.url}</span>}
                            </div>
                            {item.description && <p className="mt-0.5 whitespace-pre-line">{item.description}</p>}
                            {item.tech && <p className="mt-0.5 text-xs text-neutral-500">{item.tech}</p>}
                        </div>
                    ))}
                </Section>
            )}

            {formacion.length > 0 && (
                <Section title="Formación">
                    {formacion.map((item, i) => (
                        <div key={i} className="flex justify-between gap-4">
                            <p className="font-semibold text-neutral-900">
                                {item.title}
                                {item.org && ` · ${item.org}`}
                            </p>
                            {item.period && <p className="shrink-0 text-xs text-neutral-500">{item.period}</p>}
                        </div>
                    ))}
                </Section>
            )}

            {skills.length > 0 && (
                <Section title="Habilidades">
                    <p>{skills.join('  ·  ')}</p>
                </Section>
            )}
        </div>
    );
}
