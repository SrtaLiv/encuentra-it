import { ComparisonTable, type ComparedCareer } from '@/components/comparison-table';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import PublicLayout from '@/layouts/public-layout';
import { type Career } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, X } from 'lucide-react';

interface CompareProps {
    careers: ComparedCareer[];
    options: Pick<Career, 'name' | 'slug'>[];
    maxCareers: number;
}

export default function CareersCompare({ careers, options, maxCareers }: CompareProps) {
    const selected = careers.map((career) => career.slug);

    const compare = (slugs: string[]) =>
        router.get(route('careers.compare'), slugs.length > 0 ? { carreras: slugs.join(',') } : {}, { preserveScroll: true, preserveState: true });

    const choose = (index: number, slug: string) => {
        const slugs = [...selected];
        slugs[index] = slug;
        compare(slugs);
    };

    return (
        <PublicLayout>
            <Head title="Comparar carreras" />

            <div className="mx-auto max-w-6xl px-4 py-12">
                <Link href={route('careers.index')} className="text-muted-foreground hover:text-foreground inline-flex items-center gap-1 text-sm">
                    <ArrowLeft className="size-4" />
                    Todas las carreras
                </Link>

                <h1 className="mt-6 text-3xl font-bold tracking-tight md:text-4xl">¿Dudás entre dos carreras? Comparalas</h1>
                <p className="text-muted-foreground mt-2 max-w-2xl">
                    Elegí dos o tres y mirá qué se hace en el día a día, cuánto se programa y por dónde se empieza.
                </p>

                <div className="mt-8 grid gap-3 sm:grid-cols-3">
                    {Array.from({ length: maxCareers }, (_, index) => (
                        <div key={index} className="flex min-w-0 items-center gap-1">
                            <Select value={selected[index] ?? ''} onValueChange={(slug) => choose(index, slug)} disabled={index > selected.length}>
                                <SelectTrigger aria-label={`Carrera ${index + 1}`} className="bg-card min-w-0">
                                    <SelectValue placeholder={index < 2 ? 'Elegí una carrera' : 'Sumá una tercera'} />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.map((option) => (
                                        <SelectItem
                                            key={option.slug}
                                            value={option.slug}
                                            disabled={selected.includes(option.slug) && option.slug !== selected[index]}
                                        >
                                            {option.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {careers[index] && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="shrink-0"
                                    aria-label={`Quitar ${careers[index].name}`}
                                    onClick={() => compare(selected.filter((slug) => slug !== selected[index]))}
                                >
                                    <X />
                                </Button>
                            )}
                        </div>
                    ))}
                </div>

                <div className="mt-6">
                    {careers.length >= 2 ? (
                        <ComparisonTable careers={careers} />
                    ) : (
                        <div className="bg-card card-raised p-6">
                            <p className="font-bold">
                                {careers.length === 1 ? `Elegí otra carrera para comparar con ${careers[0].name}` : 'Elegí dos carreras para empezar'}
                            </p>
                            <p className="text-muted-foreground mt-1 text-sm">
                                ¿No sabés cuáles?{' '}
                                <Link href={route('quiz.show')} className="text-link font-bold underline underline-offset-2">
                                    Hacé el test
                                </Link>{' '}
                                y compará las que te salgan.
                            </p>
                        </div>
                    )}
                </div>
            </div>
        </PublicLayout>
    );
}
