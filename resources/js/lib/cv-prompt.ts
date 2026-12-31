import { type CvData } from '@/types';

export type CvGenerated = Pick<CvData, 'resumen' | 'objetivo' | 'skills' | 'proyectos' | 'experiencia' | 'formacion'>;

// builds a self-contained prompt the person pastes into claude (free). no api cost on our side
export function buildClaudePrompt(cv: CvData, linkedin: string): string {
    const datos = {
        objetivo: cv.objetivo,
        skills: cv.skills,
        proyectos: cv.proyectos.map((p) => ({ title: p.title, notas: p.description, tech: p.tech, url: p.url })),
        experiencia: cv.experiencia,
        formacion: cv.formacion,
    };

    const linkedinBlock = linkedin.trim()
        ? `\n\nAdemás pegué mi perfil de LinkedIn. Extraé de acá experiencia, formación y skills, sin inventar:\n"""\n${linkedin.trim()}\n"""`
        : '';

    return `Sos un redactor profesional de CVs para personas que buscan su primer trabajo en tecnología.
Escribís en español neutro-profesional, claro y conciso, con verbos de acción.

Reglas:
- No inventes datos, tecnologías, métricas ni logros que no estén acá.
- Si falta información, trabajá con lo que hay; no rellenes con suposiciones.
- Nada de superlativos vacíos ("apasionado", "experto") ni clichés.

Estos son mis datos:
${JSON.stringify(datos, null, 2)}${linkedinBlock}

Tarea:
1. Escribí un "resumen" profesional de 2 o 3 oraciones.
2. Reescribí cada "notas" de proyecto como una "description" profesional de 1 o 2 oraciones.
3. Mejorá las descripciones de experiencia.
4. Ordená y completá "skills" con lo que aparezca en mis datos y en LinkedIn.

Devolvé SOLO un bloque de código JSON con esta forma exacta, sin texto antes ni después:
\`\`\`json
{
  "resumen": "",
  "objetivo": "",
  "skills": [],
  "proyectos": [{ "title": "", "description": "", "tech": "", "url": "" }],
  "experiencia": [{ "role": "", "org": "", "period": "", "description": "" }],
  "formacion": [{ "title": "", "org": "", "period": "" }]
}
\`\`\``;
}

// parses what claude returns, tolerating a markdown fence and extra text around the json
export function parseClaudeReply(raw: string): CvGenerated {
    const fenced = raw.match(/```(?:json)?\s*([\s\S]*?)```/i);
    const text = (fenced ? fenced[1] : raw).trim();

    let data: unknown;
    try {
        data = JSON.parse(text);
    } catch {
        throw new Error('No pude leer la respuesta. Pegá el bloque JSON que devolvió Claude.');
    }

    if (!data || typeof data !== 'object') {
        throw new Error('La respuesta no tiene el formato esperado.');
    }

    const obj = data as Record<string, unknown>;
    const str = (v: unknown) => (typeof v === 'string' ? v : '');
    const arr = (v: unknown) => (Array.isArray(v) ? v : []);
    const row = (v: unknown) => (v && typeof v === 'object' ? (v as Record<string, unknown>) : {});

    return {
        resumen: str(obj.resumen),
        objetivo: str(obj.objetivo),
        skills: arr(obj.skills).map(str).filter(Boolean),
        proyectos: arr(obj.proyectos).map((p) => {
            const o = row(p);
            return { title: str(o.title), description: str(o.description), tech: str(o.tech), url: str(o.url) };
        }),
        experiencia: arr(obj.experiencia).map((e) => {
            const o = row(e);
            return { role: str(o.role), org: str(o.org), period: str(o.period), description: str(o.description) };
        }),
        formacion: arr(obj.formacion).map((f) => {
            const o = row(f);
            return { title: str(o.title), org: str(o.org), period: str(o.period) };
        }),
    };
}
