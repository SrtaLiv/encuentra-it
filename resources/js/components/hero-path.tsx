import { cn } from '@/lib/utils';
import { Check, Clock, Sparkles } from 'lucide-react';

const steps = [
    { title: 'Qué hace una persona de QA', state: 'done' },
    { title: 'Tu primer caso de prueba', state: 'done' },
    { title: 'Reportá un bug real', state: 'current' },
    { title: 'Armá tu CV', state: 'next' },
] as const;

// decorative hero art: a sample learning path drawn with the same pieces the product uses
export function HeroPath() {
    return (
        <div aria-hidden="true" className="relative mx-auto w-full max-w-sm select-none">
            <div className="bg-primary absolute inset-0 translate-x-3 translate-y-4 -rotate-3 rounded-3xl" />

            <div className="bg-card card-raised relative rotate-2 p-5">
                <p className="text-muted-foreground text-xs font-bold tracking-wide uppercase">Tu ruta</p>
                <p className="font-display mt-1 text-xl font-extrabold">QA Tester</p>

                <div className="bg-muted mt-3 h-2.5 overflow-hidden rounded-full">
                    <div className="bg-primary h-full w-1/2 rounded-full" />
                </div>
                <p className="text-muted-foreground mt-1.5 text-xs font-bold">2 de 4 pasos</p>

                <ol className="mt-4 space-y-2">
                    {steps.map((step, index) => (
                        <li
                            key={step.title}
                            className={cn(
                                'flex items-center gap-3 rounded-xl border-2 border-transparent px-3 py-2.5 text-sm font-bold',
                                step.state === 'current' && 'bg-highlight text-highlight-foreground border-primary',
                                step.state === 'next' && 'text-muted-foreground',
                            )}
                        >
                            <span
                                className={cn(
                                    'flex size-7 shrink-0 items-center justify-center rounded-full border-2 text-xs',
                                    step.state === 'done' && 'bg-primary text-primary-foreground border-primary',
                                    step.state === 'current' && 'bg-card border-primary text-foreground',
                                    step.state === 'next' && 'border-border',
                                )}
                            >
                                {step.state === 'done' ? <Check className="size-4" strokeWidth={3} /> : index + 1}
                            </span>
                            <span className={cn(step.state === 'done' && 'line-through decoration-2 opacity-60')}>{step.title}</span>
                        </li>
                    ))}
                </ol>
            </div>

            <span className="bg-highlight text-highlight-foreground border-primary absolute -top-4 -left-3 flex -rotate-6 items-center gap-1.5 rounded-full border-2 px-3 py-1.5 text-xs font-extrabold md:-left-8">
                <Sparkles className="size-3.5" />
                Sin programar
            </span>

            <span className="bg-card text-foreground absolute -right-2 -bottom-5 flex rotate-3 items-center gap-1.5 rounded-full border-2 px-3 py-1.5 text-xs font-extrabold md:-right-6">
                <Clock className="size-3.5" />
                Test de 3 minutos
            </span>
        </div>
    );
}
