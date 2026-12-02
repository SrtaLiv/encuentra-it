import InputError from '@/components/input-error';
import { ProgressBar } from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import PublicLayout from '@/layouts/public-layout';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { LoaderCircle, Sparkles } from 'lucide-react';
import { type FormEvent } from 'react';

interface Props {
    uuid: string;
    number: number;
    question: { text: string; type: 'choice' | 'open'; options: string[] };
    minQuestions: number;
    maxQuestions: number;
    maxAnswerLength: number;
}

type AnswerForm = {
    number: number;
    option: number | null;
    text: string;
};

// inertia reuses the page component between questions, so the key gives each question a fresh form
export default function ProQuizShow(props: Props) {
    return <QuestionStep key={props.number} {...props} />;
}

function QuestionStep({ uuid, number, question, minQuestions, maxQuestions, maxAnswerLength }: Props) {
    const { flash } = usePage<SharedData>().props;
    const { data, setData, transform, post, processing, errors } = useForm<AnswerForm>({
        number,
        option: null,
        text: '',
    });

    const progress = Math.min(100, Math.round(((number - 1) / maxQuestions) * 100));

    const send = (payload: Partial<AnswerForm>) => {
        transform((current) => ({ ...current, ...payload }));
        post(route('quiz.pro.answer', uuid), { preserveScroll: true });
    };

    const choose = (option: number) => {
        if (processing) {
            return;
        }

        setData('option', option);
        send({ option });
    };

    const submitText = (event: FormEvent) => {
        event.preventDefault();
        send({});
    };

    return (
        <PublicLayout>
            <Head title="Test Pro con IA" />

            <div className="mx-auto max-w-2xl px-4 py-12 md:py-20">
                <div className="mb-8">
                    <div className="text-muted-foreground mb-2 flex justify-between text-sm">
                        <span className="inline-flex items-center gap-1.5">
                            <Sparkles className="size-4" />
                            Pregunta {number}
                        </span>
                        <span>
                            Entre {minQuestions} y {maxQuestions} preguntas
                        </span>
                    </div>
                    <ProgressBar value={progress} label="Progreso del test" />
                </div>

                <h1 className="text-2xl font-bold tracking-tight text-balance md:text-3xl">{question.text}</h1>

                {question.type === 'choice' ? (
                    <div className="mt-8 grid gap-3">
                        {question.options.map((option, index) => (
                            <button
                                key={option}
                                type="button"
                                disabled={processing}
                                onClick={() => choose(index)}
                                className={cn(
                                    'bg-card hover:bg-accent card-raised p-4 text-left font-bold transition-colors disabled:opacity-60',
                                    data.option === index && 'border-sky bg-sky/10 text-link',
                                )}
                            >
                                {option}
                            </button>
                        ))}
                    </div>
                ) : (
                    <form onSubmit={submitText} className="mt-8 grid gap-3">
                        <Textarea
                            value={data.text}
                            onChange={(event) => setData('text', event.target.value)}
                            maxLength={maxAnswerLength}
                            rows={5}
                            disabled={processing}
                            placeholder="Contalo con tus palabras, no hay respuestas correctas."
                            aria-label="Tu respuesta"
                            autoFocus
                        />
                        <div className="text-muted-foreground flex justify-end text-xs">
                            {data.text.length}/{maxAnswerLength}
                        </div>
                        <Button type="submit" className="w-fit" disabled={processing || data.text.trim().length < 2}>
                            Seguir
                        </Button>
                    </form>
                )}

                <InputError message={errors.option ?? errors.text ?? flash.error ?? undefined} className="mt-4" />

                {processing && (
                    <p className="text-muted-foreground mt-8 flex items-center gap-2 text-sm">
                        <LoaderCircle className="size-4 animate-spin" />
                        La IA está analizando tu respuesta…
                    </p>
                )}
            </div>
        </PublicLayout>
    );
}
