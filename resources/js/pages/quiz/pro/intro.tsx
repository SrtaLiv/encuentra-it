import InputError from '@/components/input-error';
import { Notice } from '@/components/notice';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/public-layout';
import { type SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle, Sparkles } from 'lucide-react';
import { type FormEvent } from 'react';

interface Props {
    hasQuickResult: boolean;
    openSession: string | null;
    limitReached: boolean;
    maxQuestions: number;
}

export default function ProQuizIntro({ hasQuickResult, openSession, limitReached, maxQuestions }: Props) {
    const { auth, flash } = usePage<SharedData>().props;
    const { data, setData, post, processing } = useForm({ use_quick_result: hasQuickResult });

    const start = (event: FormEvent) => {
        event.preventDefault();
        post(route('quiz.pro.start'));
    };

    return (
        <PublicLayout>
            <Head title="Test Pro con IA" />

            <div className="mx-auto max-w-2xl px-4 py-12 md:py-20">
                <span className="text-link inline-flex items-center gap-2 text-sm font-bold">
                    <Sparkles className="size-4" />
                    Test Pro con IA
                </span>
                <h1 className="mt-2 text-3xl font-bold tracking-tight md:text-4xl">Una entrevista que se adapta a vos</h1>
                <p className="text-muted-foreground mt-3">
                    En vez de preguntas fijas, la IA va armando cada pregunta según lo que respondés. Algunas son de opciones y otras las contestás
                    con tus palabras. Al final te recomienda una carrera, la industria donde más podrías disfrutarla (por ejemplo backend en fintech)
                    y por qué.
                </p>
                <p className="text-muted-foreground mt-3 text-sm">
                    Son hasta {maxQuestions} preguntas, unos 10 a 15 minutos. Tus respuestas se procesan con Claude, la IA de Anthropic.
                </p>

                {!auth.user ? (
                    <div className="bg-primary/5 border-primary/30 card-raised mt-8 p-6">
                        <h2 className="font-extrabold">Necesitás una cuenta para hacerlo</h2>
                        <p className="text-muted-foreground mt-1 text-sm">Es gratis y así tu resultado queda guardado en tu panel.</p>
                        <div className="mt-4 flex gap-2">
                            <Button asChild>
                                <Link href={route('register')}>Crear cuenta gratis</Link>
                            </Button>
                            <Button asChild variant="ghost">
                                <Link href={route('login')}>Ya tengo cuenta</Link>
                            </Button>
                        </div>
                    </div>
                ) : (
                    <form onSubmit={start} className="mt-8 grid gap-6">
                        {openSession && (
                            <Notice>
                                Tenés un test Pro sin terminar.{' '}
                                <Link href={route('quiz.pro.show', openSession)} className="text-link font-bold underline underline-offset-2">
                                    Continuarlo
                                </Link>
                            </Notice>
                        )}

                        {hasQuickResult && (
                            <div className="flex items-start gap-3">
                                <Checkbox
                                    id="use_quick_result"
                                    checked={data.use_quick_result}
                                    onCheckedChange={(checked) => setData('use_quick_result', checked === true)}
                                />
                                <Label htmlFor="use_quick_result" className="leading-snug">
                                    Usar el resultado de mi test rápido como punto de partida
                                    <span className="text-muted-foreground block text-sm font-normal">
                                        La IA arranca sabiendo qué carreras te salieron y profundiza desde ahí.
                                    </span>
                                </Label>
                            </div>
                        )}

                        {limitReached ? (
                            <Notice>Ya hiciste los tests Pro disponibles por hoy. Volvé mañana para hacer otro.</Notice>
                        ) : (
                            <Button type="submit" size="lg" className="w-fit" disabled={processing}>
                                {processing && <LoaderCircle className="size-4 animate-spin" />}
                                {processing ? 'Preparando la primera pregunta…' : openSession ? 'Empezar uno nuevo' : 'Empezar el test Pro'}
                            </Button>
                        )}

                        <InputError message={flash.error ?? undefined} />
                    </form>
                )}
            </div>
        </PublicLayout>
    );
}
