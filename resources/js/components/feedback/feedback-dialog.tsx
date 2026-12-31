import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { type FeedbackType, type SharedData } from '@/types';
import { useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, LoaderCircle, Send } from 'lucide-react';
import { type FormEvent, type ReactNode, useId, useState } from 'react';

export interface FeedbackSubject {
    type: 'career' | 'challenge' | 'resources';
    id?: number;
    label: string;
}

interface FeedbackDialogProps {
    trigger: ReactNode;
    defaultType?: FeedbackType;
    subject?: FeedbackSubject;
}

const MIN_LENGTH = 10;

export function FeedbackDialog({ trigger, defaultType = 'general', subject }: FeedbackDialogProps) {
    const { auth, enums } = usePage<SharedData>().props;
    const [open, setOpen] = useState(false);
    const [sent, setSent] = useState(false);
    const id = useId();

    const { data, setData, post, transform, processing, errors, reset, clearErrors } = useForm({
        type: defaultType as FeedbackType,
        message: '',
        email: '',
        website: '',
        page_url: '',
        subject_type: subject?.type ?? '',
        subject_id: subject?.id ?? '',
        subject_label: subject?.label ?? '',
    });

    const changeOpen = (next: boolean) => {
        setOpen(next);

        if (!next) {
            // start fresh next time, but keep what the person typed if they just closed by accident
            if (sent) {
                reset('message');
            }
            setSent(false);
            clearErrors();
        }
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        transform((form) => ({ ...form, page_url: window.location.pathname + window.location.search }));

        post(route('feedback.store'), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => setSent(true),
        });
    };

    const remaining = Math.max(0, MIN_LENGTH - data.message.trim().length);

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="sm:max-w-lg">
                {sent ? (
                    <div className="flex flex-col items-center gap-3 py-6 text-center">
                        <CheckCircle2 className="text-brand size-12" />
                        <DialogTitle className="text-xl font-extrabold">¡Gracias por escribir!</DialogTitle>
                        <DialogDescription>Leemos todo lo que llega. Así es como Arrancá mejora para toda la comunidad.</DialogDescription>
                        <Button onClick={() => changeOpen(false)} className="mt-2">
                            Cerrar
                        </Button>
                    </div>
                ) : (
                    <form onSubmit={submit} className="space-y-5">
                        <DialogHeader>
                            <DialogTitle className="text-xl font-extrabold">Contanos qué pensás</DialogTitle>
                            <DialogDescription>
                                {subject ? `Sobre: ${subject.label}` : 'Ideas, errores o algo que cambiarías. Todo suma.'}
                            </DialogDescription>
                        </DialogHeader>

                        <fieldset className="space-y-2">
                            <legend className="mb-2 text-sm font-bold">¿Qué querés contarnos?</legend>
                            {(Object.entries(enums.feedbackTypes) as [FeedbackType, string][]).map(([value, label]) => (
                                <label
                                    key={value}
                                    className={cn(
                                        'has-[:focus-visible]:ring-ring flex cursor-pointer items-center gap-3 rounded-xl border-2 px-3 py-2.5 text-sm transition-colors has-[:focus-visible]:ring-2',
                                        data.type === value ? 'border-primary bg-primary/10' : 'hover:bg-accent',
                                    )}
                                >
                                    <input
                                        type="radio"
                                        name={`${id}-type`}
                                        value={value}
                                        checked={data.type === value}
                                        onChange={() => setData('type', value)}
                                        className="accent-primary size-4"
                                    />
                                    {label}
                                </label>
                            ))}
                            <InputError message={errors.type} />
                        </fieldset>

                        <div className="grid gap-2">
                            <Label htmlFor={`${id}-message`}>Tu mensaje</Label>
                            <Textarea
                                id={`${id}-message`}
                                value={data.message}
                                onChange={(e) => setData('message', e.target.value)}
                                placeholder={
                                    data.type === 'bug'
                                        ? 'Qué estabas haciendo y qué pasó'
                                        : data.type === 'content'
                                          ? 'Qué cambiarías o agregarías, y por qué'
                                          : 'Lo que quieras decirnos'
                                }
                                rows={4}
                                maxLength={2000}
                                required
                                className="field-sizing-content"
                            />
                            {remaining > 0 && (
                                <p className="text-muted-foreground text-xs">
                                    Mínimo {MIN_LENGTH} caracteres (faltan {remaining}).
                                </p>
                            )}
                            <InputError message={errors.message} />
                        </div>

                        {!auth.user && (
                            <div className="grid gap-2">
                                <Label htmlFor={`${id}-email`}>Tu email (opcional)</Label>
                                <Input
                                    id={`${id}-email`}
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    placeholder="Solo si querés que te respondamos"
                                    maxLength={255}
                                />
                                <InputError message={errors.email} />
                            </div>
                        )}

                        {/* honeypot: hidden from people and screen readers, bots fill it in */}
                        <div aria-hidden="true" className="absolute -left-[9999px] h-0 overflow-hidden">
                            <label>
                                No completar
                                <input
                                    type="text"
                                    tabIndex={-1}
                                    autoComplete="off"
                                    value={data.website}
                                    onChange={(e) => setData('website', e.target.value)}
                                />
                            </label>
                        </div>

                        <InputError message={errors.page_url ?? errors.subject_type ?? errors.website} />

                        <div className="flex flex-wrap justify-end gap-2">
                            <Button type="button" variant="ghost" onClick={() => changeOpen(false)} disabled={processing}>
                                Cancelar
                            </Button>
                            <Button disabled={processing}>
                                {processing ? <LoaderCircle className="animate-spin" /> : <Send />}
                                Enviar
                            </Button>
                        </div>
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}
