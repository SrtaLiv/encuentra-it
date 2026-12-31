import { FormField } from '@/components/admin/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { type CvData, type CvEducation, type CvExperience, type CvProject } from '@/types';
import { Plus, Trash2 } from 'lucide-react';
import { useId, useState } from 'react';

interface CvFormProps {
    cv: CvData;
    update: (patch: Partial<CvData>) => void;
}

const emptyProject: CvProject = { title: '', description: '', url: '', tech: '' };
const emptyExperience: CvExperience = { role: '', org: '', period: '', description: '' };
const emptyEducation: CvEducation = { title: '', org: '', period: '' };

function SectionHeader({ title, onAdd }: { title: string; onAdd: () => void }) {
    return (
        <div className="flex items-center justify-between">
            <h2 className="text-lg font-extrabold">{title}</h2>
            <Button type="button" variant="outline" size="sm" onClick={onAdd}>
                <Plus />
                Agregar
            </Button>
        </div>
    );
}

export function CvForm({ cv, update }: CvFormProps) {
    const id = useId();
    const [skillsText, setSkillsText] = useState(cv.skills.join(', '));

    const setContact = (field: keyof CvData['contact'], value: string) => update({ contact: { ...cv.contact, [field]: value } });

    const setList = <T,>(key: 'proyectos' | 'experiencia' | 'formacion', items: T[]) => update({ [key]: items } as unknown as Partial<CvData>);

    return (
        <div className="space-y-8">
            <section className="space-y-4">
                <h2 className="text-lg font-extrabold">Datos de contacto</h2>
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label="Nombre" htmlFor={`${id}-name`}>
                        <Input id={`${id}-name`} value={cv.contact.name} onChange={(e) => setContact('name', e.target.value)} />
                    </FormField>
                    <FormField label="Email" htmlFor={`${id}-email`}>
                        <Input id={`${id}-email`} value={cv.contact.email} onChange={(e) => setContact('email', e.target.value)} />
                    </FormField>
                    <FormField label="Teléfono" htmlFor={`${id}-phone`}>
                        <Input id={`${id}-phone`} value={cv.contact.phone} onChange={(e) => setContact('phone', e.target.value)} />
                    </FormField>
                    <FormField label="Ubicación" htmlFor={`${id}-location`}>
                        <Input id={`${id}-location`} value={cv.contact.location} onChange={(e) => setContact('location', e.target.value)} />
                    </FormField>
                    <FormField label="LinkedIn" htmlFor={`${id}-linkedin`}>
                        <Input id={`${id}-linkedin`} value={cv.contact.linkedin} onChange={(e) => setContact('linkedin', e.target.value)} />
                    </FormField>
                    <FormField label="GitHub" htmlFor={`${id}-github`}>
                        <Input id={`${id}-github`} value={cv.contact.github} onChange={(e) => setContact('github', e.target.value)} />
                    </FormField>
                </div>
            </section>

            <section className="space-y-4">
                <FormField label="¿Qué puesto buscás?" htmlFor={`${id}-objetivo`} hint="En una línea. Ej: Desarrollador Frontend junior.">
                    <Input id={`${id}-objetivo`} value={cv.objetivo} onChange={(e) => update({ objetivo: e.target.value })} />
                </FormField>

                <FormField label="¿Cómo te presentarías en pocas líneas?" htmlFor={`${id}-resumen`} hint="Tu resumen. Si no sabés qué poner, dejalo y que lo escriba Claude.">
                    <Textarea
                        id={`${id}-resumen`}
                        rows={4}
                        value={cv.resumen}
                        onChange={(e) => update({ resumen: e.target.value })}
                        placeholder="2 o 3 líneas sobre quién sos y qué buscás."
                    />
                </FormField>

                <FormField label="¿Qué herramientas y tecnologías manejás?" htmlFor={`${id}-skills`} hint="Separadas por comas.">
                    <Input
                        id={`${id}-skills`}
                        value={skillsText}
                        onChange={(e) => {
                            setSkillsText(e.target.value);
                            update({ skills: e.target.value.split(',').map((s) => s.trim()).filter(Boolean) });
                        }}
                    />
                </FormField>
            </section>

            <section className="space-y-4">
                <SectionHeader title="Proyectos" onAdd={() => setList('proyectos', [...cv.proyectos, { ...emptyProject }])} />
                {cv.proyectos.map((project, index) => {
                    const setField = (field: keyof CvProject, value: string) => {
                        const next = [...cv.proyectos];
                        next[index] = { ...next[index], [field]: value };
                        setList('proyectos', next);
                    };

                    return (
                        <div key={index} className="bg-card card-raised space-y-3 p-4">
                            <div className="flex items-start gap-2">
                                <Input value={project.title} onChange={(e) => setField('title', e.target.value)} placeholder="Título del proyecto" />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Quitar proyecto"
                                    onClick={() => setList('proyectos', cv.proyectos.filter((_, i) => i !== index))}
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                            <Textarea
                                rows={3}
                                value={project.description}
                                onChange={(e) => setField('description', e.target.value)}
                                placeholder="Contá qué hiciste con tus palabras. Claude lo deja profesional."
                            />
                            <div className="grid gap-3 sm:grid-cols-2">
                                <Input value={project.tech} onChange={(e) => setField('tech', e.target.value)} placeholder="Tecnologías" />
                                <Input value={project.url} onChange={(e) => setField('url', e.target.value)} placeholder="Link (demo o repo)" />
                            </div>
                        </div>
                    );
                })}
            </section>

            <section className="space-y-4">
                <SectionHeader title="Experiencia" onAdd={() => setList('experiencia', [...cv.experiencia, { ...emptyExperience }])} />
                {cv.experiencia.map((item, index) => {
                    const setField = (field: keyof CvExperience, value: string) => {
                        const next = [...cv.experiencia];
                        next[index] = { ...next[index], [field]: value };
                        setList('experiencia', next);
                    };

                    return (
                        <div key={index} className="bg-card card-raised space-y-3 p-4">
                            <div className="flex items-start gap-2">
                                <Input value={item.role} onChange={(e) => setField('role', e.target.value)} placeholder="Puesto" />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Quitar experiencia"
                                    onClick={() => setList('experiencia', cv.experiencia.filter((_, i) => i !== index))}
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <Input value={item.org} onChange={(e) => setField('org', e.target.value)} placeholder="Empresa" />
                                <Input value={item.period} onChange={(e) => setField('period', e.target.value)} placeholder="Período (ej: 2023 – 2024)" />
                            </div>
                            <Textarea
                                rows={3}
                                value={item.description}
                                onChange={(e) => setField('description', e.target.value)}
                                placeholder="Qué hacías y qué lograste."
                            />
                        </div>
                    );
                })}
            </section>

            <section className="space-y-4">
                <SectionHeader title="Formación" onAdd={() => setList('formacion', [...cv.formacion, { ...emptyEducation }])} />
                {cv.formacion.map((item, index) => {
                    const setField = (field: keyof CvEducation, value: string) => {
                        const next = [...cv.formacion];
                        next[index] = { ...next[index], [field]: value };
                        setList('formacion', next);
                    };

                    return (
                        <div key={index} className="bg-card card-raised space-y-3 p-4">
                            <div className="flex items-start gap-2">
                                <Input value={item.title} onChange={(e) => setField('title', e.target.value)} placeholder="Título o curso" />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Quitar formación"
                                    onClick={() => setList('formacion', cv.formacion.filter((_, i) => i !== index))}
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <Input value={item.org} onChange={(e) => setField('org', e.target.value)} placeholder="Institución" />
                                <Input value={item.period} onChange={(e) => setField('period', e.target.value)} placeholder="Período" />
                            </div>
                        </div>
                    );
                })}
            </section>
        </div>
    );
}
