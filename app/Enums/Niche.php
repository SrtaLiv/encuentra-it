<?php

namespace App\Enums;

enum Niche: string
{
    use HasOptions;

    case Fintech = 'fintech';
    case Healthtech = 'healthtech';
    case Gaming = 'gaming';
    case Ecommerce = 'ecommerce';
    case Edtech = 'edtech';
    case Govtech = 'govtech';
    case Agrotech = 'agrotech';
    case Media = 'media';
    case Logistics = 'logistics';
    case Climatetech = 'climatetech';
    case SocialImpact = 'social_impact';
    case Agencies = 'agencies';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Fintech => 'Fintech',
            self::Healthtech => 'Salud',
            self::Gaming => 'Videojuegos',
            self::Ecommerce => 'E-commerce',
            self::Edtech => 'Educación',
            self::Govtech => 'Sector público',
            self::Agrotech => 'Agro',
            self::Media => 'Medios y entretenimiento',
            self::Logistics => 'Logística y movilidad',
            self::Climatetech => 'Energía y clima',
            self::SocialImpact => 'Impacto social y ONGs',
            self::Agencies => 'Agencias y consultoras',
            self::General => 'Sin nicho definido',
        };
    }

    // what the ai reads to decide which niche fits the person
    public function description(): string
    {
        return match ($this) {
            self::Fintech => 'bancos digitales, pagos, billeteras, inversiones, cripto. Números, precisión, seguridad y regulación.',
            self::Healthtech => 'hospitales, turnos, historia clínica, telemedicina, biotecnología. Impacto directo en la salud de las personas.',
            self::Gaming => 'estudios de videojuegos, motores gráficos, juegos móviles, esports. Creatividad, interacción y rendimiento.',
            self::Ecommerce => 'tiendas online, marketplaces, catálogos, checkout, marketing de conversión. Ventas y comportamiento de compra.',
            self::Edtech => 'plataformas de cursos, campus virtuales, apps para aprender. Enseñar y explicar.',
            self::Govtech => 'trámites digitales, datos abiertos, sistemas del Estado. Servicio público y escala nacional.',
            self::Agrotech => 'campo, cosechas, sensores, clima, trazabilidad de alimentos. Mundo rural y datos del territorio.',
            self::Media => 'streaming, música, noticias, redes, contenido audiovisual. Cultura, audiencias y creatividad.',
            self::Logistics => 'envíos, delivery, transporte, rutas, flotas, apps de movilidad. Optimizar operaciones del mundo físico.',
            self::Climatetech => 'energías renovables, eficiencia, medición de emisiones. Medio ambiente y sustentabilidad.',
            self::SocialImpact => 'ONGs, fundaciones, proyectos comunitarios, accesibilidad. Ayudar a otros por sobre el negocio.',
            self::Agencies => 'software a medida para muchos clientes distintos, proyectos cortos y variados. Variedad y trato con clientes.',
            self::General => 'no hay señales claras de una industria preferida todavía.',
        };
    }
}
