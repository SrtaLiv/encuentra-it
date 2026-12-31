import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { buildClaudePrompt, type CvGenerated, parseClaudeReply } from '@/lib/cv-prompt';
import { type CvData } from '@/types';
import { Check, ClipboardCopy, Linkedin, Wand2 } from 'lucide-react';
import { useState } from 'react';

interface ClaudePanelProps {
    cv: CvData;
    linkedin: string;
    onLinkedinChange: (value: string) => void;
    onApply: (generated: CvGenerated) => void;
}

// no api cost: copy a prompt, run it in claude free, paste the answer back
export function ClaudePanel({ cv, linkedin, onLinkedinChange, onApply }: ClaudePanelProps) {
    const [copied, setCopied] = useState(false);
    const [reply, setReply] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [applied, setApplied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(buildClaudePrompt(cv, linkedin));
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            setError('No pude copiar. Seleccioná y copiá a mano.');
        }
    };

    const apply = () => {
        setError(null);
        setApplied(false);
        try {
            onApply(parseClaudeReply(reply));
            setApplied(true);
            setReply('');
        } catch (e) {
            setError(e instanceof Error ? e.message : 'No se pudo aplicar.');
        }
    };

    return (
        <div className="bg-card card-raised space-y-5 p-5">
            <div>
                <h2 className="flex items-center gap-2 text-lg font-extrabold">
                    <Wand2 className="text-brand size-5" />
                    Escribilo con Claude, gratis
                </h2>
                <p className="text-muted-foreground mt-1 text-sm">
                    Copiás el prompt con tus datos, lo pegás en claude.ai (plan gratis) y traés la respuesta acá. Sin costo.
                </p>
            </div>

            <div className="space-y-2">
                <label className="flex items-center gap-1.5 text-sm font-bold">
                    <Linkedin className="size-4" />
                    Pegá tu LinkedIn (opcional)
                </label>
                <Textarea
                    rows={4}
                    value={linkedin}
                    onChange={(e) => onLinkedinChange(e.target.value)}
                    placeholder="Copiá el texto de tu perfil de LinkedIn. Claude lo usa para completar experiencia y formación."
                />
            </div>

            <ol className="text-muted-foreground list-decimal space-y-1 pl-5 text-sm">
                <li>Copiá el prompt.</li>
                <li>Pegalo en claude.ai y enviá.</li>
                <li>Copiá la respuesta (el bloque JSON) y pegala abajo.</li>
            </ol>

            <Button type="button" onClick={copy} className="w-full">
                {copied ? <Check /> : <ClipboardCopy />}
                {copied ? 'Prompt copiado' : 'Copiar prompt para Claude'}
            </Button>

            <div className="space-y-2">
                <label className="text-sm font-bold">Pegá la respuesta de Claude</label>
                <Textarea
                    rows={5}
                    value={reply}
                    onChange={(e) => setReply(e.target.value)}
                    placeholder="Pegá acá lo que devolvió Claude, con el bloque json incluido."
                />
                {error && <p className="text-destructive text-xs">{error}</p>}
                {applied && <p className="text-xs font-bold text-emerald-600 dark:text-emerald-400">Aplicado al CV. Revisá y guardá.</p>}
                <Button type="button" variant="outline" onClick={apply} disabled={reply.trim().length < 2} className="w-full">
                    Aplicar al CV
                </Button>
            </div>
        </div>
    );
}
