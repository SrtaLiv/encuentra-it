import { ClaudePanel } from '@/components/cv/claude-panel';
import { CvForm } from '@/components/cv/cv-form';
import { CvPreview } from '@/components/cv/cv-preview';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type CvGenerated } from '@/lib/cv-prompt';
import { type BreadcrumbItem, type CvData } from '@/types';
import { Head, router } from '@inertiajs/react';
import { Download, Save } from 'lucide-react';
import { useState } from 'react';

interface CvEditorProps {
    cv: CvData;
    saved: boolean;
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Mi panel', href: '/dashboard' },
    { title: 'Mi CV', href: '/cv' },
];

export default function CvEditor({ cv: initial, saved }: CvEditorProps) {
    const [cv, setCv] = useState<CvData>(initial);
    const [linkedin, setLinkedin] = useState('');
    const [saving, setSaving] = useState(false);
    const [dirty, setDirty] = useState(false);

    const update = (patch: Partial<CvData>) => {
        setCv((prev) => ({ ...prev, ...patch }));
        setDirty(true);
    };

    // claude's answer replaces a field only when it comes back with content, so nothing gets wiped
    const applyGenerated = (g: CvGenerated) => {
        setCv((prev) => ({
            ...prev,
            resumen: g.resumen || prev.resumen,
            objetivo: g.objetivo || prev.objetivo,
            skills: g.skills.length ? g.skills : prev.skills,
            proyectos: g.proyectos.length ? g.proyectos : prev.proyectos,
            experiencia: g.experiencia.length ? g.experiencia : prev.experiencia,
            formacion: g.formacion.length ? g.formacion : prev.formacion,
        }));
        setDirty(true);
    };

    const save = () => {
        setSaving(true);
        router.put(route('cv.update'), { data: cv } as unknown as Parameters<typeof router.put>[1], {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => setDirty(false),
            onFinish: () => setSaving(false),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Mi CV" />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Mi CV</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            Arrancá con lo que ya hiciste en la plataforma. Respondé las preguntas, dejá que Claude lo redacte y descargalo.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button type="button" variant="outline" onClick={() => window.print()}>
                            <Download />
                            Descargar PDF
                        </Button>
                        <Button type="button" onClick={save} disabled={saving}>
                            <Save />
                            {saving ? 'Guardando…' : dirty || !saved ? 'Guardar' : 'Guardado'}
                        </Button>
                    </div>
                </div>

                <div className="grid gap-8 lg:grid-cols-2">
                    <div className="no-print space-y-8">
                        <ClaudePanel cv={cv} linkedin={linkedin} onLinkedinChange={setLinkedin} onApply={applyGenerated} />
                        <CvForm cv={cv} update={update} />
                    </div>
                    <div className="lg:sticky lg:top-6 lg:h-fit">
                        <CvPreview cv={cv} />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
