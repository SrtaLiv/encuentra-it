<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * adds the names each job is published under, so the daily sync finds more postings.
 * careers are found by name and the titles they already have stay first.
 */
return new class extends Migration
{
    private const MAX_TITLES = 20;

    private const TITLES = [
        'Administrador de Bases de Datos (DBA)' => ['Database Administrator', 'Administrador de Bases de Datos', 'Administrador de Base de Datos', 'Database Engineer', 'SQL Developer', 'Desarrollador SQL'],
        'Administrador de Redes' => ['Network Administrator', 'Administrador de Redes', 'Network Engineer', 'Ingeniero de Redes', 'Técnico en Redes', 'Técnico de Redes', 'Analista de Redes'],
        'AI / ML Engineer' => ['ML Engineer', 'AI Developer', 'Desarrollador IA', 'Desarrollador de IA', 'Ingeniero de IA', 'Ingeniero IA', 'Ingeniero en Inteligencia Artificial', 'Applied AI', 'Generative AI'],
        'Analista BI' => ['BI Analyst', 'Analista BI', 'Analista de BI', 'Business Intelligence', 'BI Developer', 'Desarrollador BI', 'Power BI', 'Analytics Engineer', 'Analítica y BI'],
        'Analista Forense Digital' => ['Digital Forensics', 'Forensic Analyst', 'Analista Forense', 'Informática Forense', 'Incident Response', 'Respuesta a Incidentes', 'DFIR Analyst'],
        'Analista Funcional' => ['Functional Analyst', 'Analista de Procesos', 'Business Systems Analyst', 'Systems Analyst', 'Analista TI', 'Analista de Requerimientos'],
        'Analista GRC' => ['GRC Analyst', 'Risk Analyst', 'IT Auditor', 'Auditor TI', 'Auditor de Sistemas', 'Analista de Riesgo Tecnológico', 'Riesgo Tecnológico', 'Compliance Specialist', 'Seguridad de la Información'],
        'Analista SOC (Blue Team)' => ['Security Analyst', 'Cybersecurity Analyst', 'Security Operations', 'Analista de Seguridad', 'Analista Ciberseguridad', 'Practicante de Ciberseguridad', 'Especialista en Ciberseguridad'],
        'Arquitecto de Soluciones' => ['Solutions Architect', 'Solution Architect', 'Arquitecto de Soluciones', 'Arquitecto de Software', 'Software Architect', 'Cloud Architect', 'Arquitecto Cloud', 'Solutions Engineer'],
        'Backend Developer' => ['Backend Engineer', 'Software Developer', 'Desarrollador de Software', 'Ingeniero de Software', 'Java Developer', 'Desarrollador Java', 'Python Developer', 'Desarrollador Python', 'PHP Developer', 'Desarrollador PHP', 'Desarrollador .NET', '.NET Developer', 'Node.js Developer'],
        'Blockchain Developer' => ['Blockchain Developer', 'Blockchain Engineer', 'Desarrollador Blockchain', 'Smart Contract', 'Solidity Developer', 'Web3 Developer', 'Web3 Engineer'],
        'Cloud Engineer' => ['Ingeniero de Nube', 'Azure Engineer', 'GCP Engineer', 'Cloud Developer', 'Cloud Support', 'Infrastructure Engineer', 'Ingeniero de Infraestructura'],
        'Consultor ERP / CRM' => ['Consultor ERP', 'ERP Consultant', 'Consultor CRM', 'CRM Specialist', 'Consultor SAP', 'SAP Consultant', 'Analista SAP', 'Consultor Odoo', 'Odoo Developer', 'Salesforce Administrator', 'Salesforce Developer', 'Consultor Salesforce', 'Consultor Funcional'],
        'Creador de contenido tech' => ['Content Specialist', 'Content Strategist', 'Redactor de Contenidos', 'Generador de Contenido', 'Developer Relations', 'Video Editor', 'Editor de Video'],
        'Customer Success' => ['Customer Success', 'Customer Experience', 'Customer Support', 'Customer Service', 'Client Success', 'Onboarding Specialist', 'Onboarding & Implementation', 'Implementation Specialist', 'Experiencia de Clientes', 'Atención al Cliente'],
        'Data Analyst' => ['Analista de Data', 'Analytics Analyst', 'Business Analytics', 'Product Analyst', 'Analista de Información', 'Analista de Reportería'],
        'Data Engineer' => ['Data Engineer', 'Ingeniero de Datos', 'Ingeniero de Data', 'Analytics Engineer', 'ETL Developer', 'Desarrollador ETL', 'Big Data Engineer', 'Data Platform Engineer'],
        'Data Scientist' => ['Data Science', 'Ciencia de Datos', 'Machine Learning Scientist', 'Applied Scientist', 'Research Scientist'],
        'Desarrollador AR/VR' => ['AR/VR', 'VR Developer', 'XR Developer', 'XR Engineer', 'Augmented Reality', 'Virtual Reality', 'Realidad Virtual', 'Realidad Aumentada', 'Unity Developer', 'Desarrollador Unity'],
        'Desarrollador Embedded / IoT' => ['Embedded Developer', 'Embedded Engineer', 'Embedded Software', 'Embedded Systems', 'Firmware Engineer', 'Firmware Developer', 'Desarrollador Embebido', 'Sistemas Embebidos', 'IoT Engineer', 'IoT Developer', 'Desarrollador IoT'],
        'DevOps Engineer' => ['DevOps Developer', 'Analista DevOps', 'Especialista DevOps', 'DevSecOps Engineer', 'Site Reliability Engineer', 'Release Engineer'],
        'Especialista en automatización / low-code' => ['Automation Specialist', 'Automation Developer', 'Especialista en Automatización', 'Desarrollador RPA', 'RPA Developer', 'Low-Code', 'No-Code', 'Power Platform', 'Power Automate', 'n8n', 'Automatización IA', 'Automatización de Procesos'],
        'Especialista SEO' => ['SEO Specialist', 'Analista SEO', 'SEO Strategist', 'SEO Executive', 'Search Engine Optimization', 'SEO/SEM'],
        'Frontend Developer' => ['Frontend Engineer', 'Front End Software Engineer', 'Desarrollador React', 'React Engineer', 'Angular Developer', 'Desarrollador Angular', 'Vue Developer', 'JavaScript Developer', 'Desarrollador JavaScript', 'Desarrollador Web', 'Maquetador Web', 'UI Developer'],
        'Fullstack Developer' => ['Full Stack Developer', 'Full Stack Engineer', 'Full Stack Software Engineer', 'Desarrollador Full Stack', 'Developer Full Stack', 'Software Engineer Full Stack', 'Ingeniero de Software Full Stack', 'Programador Full Stack', 'Software Developer', 'Desarrollador de Software'],
        'Game Designer' => ['Game Designer', 'Diseñador de Videojuegos', 'Diseñador de Juegos', 'Level Designer', 'Narrative Designer', 'Game Design'],
        'Game Developer' => ['Game Developer', 'Game Programmer', 'Game Engineer', 'Gameplay Programmer', 'Gameplay Engineer', 'Desarrollador de Videojuegos', 'Programador de Videojuegos', 'Unity Developer', 'Desarrollador Unity', 'Unreal Developer', 'Unreal Engine'],
        'Ingeniero en Robótica' => ['Robotics Engineer', 'Robotics Software', 'Ingeniero en Robótica', 'Ingeniero de Robótica', 'Software y Robótica', 'Mechatronics Engineer', 'Ingeniero Mecatrónico', 'Automation & Controls', 'Controls Engineer', 'PLC Programmer'],
        'IT Recruiter' => ['IT Recruiter', 'Tech Recruiter', 'Technical Recruiter', 'Recruiter', 'Talent Acquisition', 'Talent Sourcer', 'Analista de Selección', 'Reclutador', 'Adquisición de Talento', 'Atracción de Talento'],
        'Marketing Digital / Growth' => ['Digital Marketing', 'Marketing Digital', 'Growth Marketing', 'Growth Manager', 'Growth Ops', 'Paid Media', 'Media Buyer', 'Performance Marketing', 'Email Marketing', 'Marketing Specialist', 'Marketing Analyst', 'Analista de Marketing'],
        'Mobile Developer' => ['Mobile Engineer', 'Desarrollador Mobile', 'Desarrollador Móvil', 'Desarrollador Android', 'Desarrollador iOS', 'Desarrollador Flutter', 'Desarrollador React Native', 'Android Engineer', 'iOS Engineer', 'React Native Engineer', 'Kotlin Developer', 'Swift Developer'],
        'Pentester (Red Team)' => ['Penetration Tester', 'Penetration Testing', 'Offensive Security', 'Seguridad Ofensiva', 'Vulnerability Analyst', 'Hacker Ético', 'Hacking Ético'],
        'Product Manager' => ['Product Analyst', 'Product Associate', 'Product Specialist', 'Gerente de Producto', 'Jefe de Producto'],
        'Product Owner' => ['Product Owner', 'Dueño de Producto', 'Technical Product Owner', 'Analista de Producto'],
        'Project Manager IT' => ['Project Coordinator', 'Jefe de Proyecto', 'Gestor de Proyectos', 'Líder de Proyecto', 'Analista de Proyectos', 'Ingeniero de Proyecto', 'Program Manager', 'PMO Analyst', 'Analista PMO'],
        'QA Automation Engineer' => ['QA Automation', 'Automation QA', 'QA Automatizador', 'Test Automation', 'Automatizador de Pruebas', 'Software Engineer in Test', 'Quality Assurance Engineer'],
        'QA Manual Tester' => ['Analista QA', 'QA Manual', 'Manual QA', 'Quality Analyst', 'Quality Assurance', 'Software Tester', 'Tester de Software', 'Tester Funcional', 'Analista de Pruebas', 'Analista de Testing'],
        'Scrum Master / Agile Coach' => ['Scrum', 'Agile Project Manager', 'Coach Ágil', 'Agilista'],
        'Security Engineer / AppSec' => ['Security Engineer', 'Application Security', 'AppSec', 'Product Security', 'Cloud Security', 'Ingeniero de Seguridad', 'Ingeniero de Ciberseguridad', 'Cybersecurity Engineer', 'DevSecOps', 'Security Software Engineer'],
        'Site Reliability Engineer (SRE)' => ['Site Reliability', 'Reliability Engineer', 'Platform Engineer', 'Production Engineer', 'Observability Engineer', 'Ingeniero de Confiabilidad', 'Operador de Monitoreo'],
        'Soporte IT / Sysadmin' => ['IT Support', 'Technical Support', 'Soporte TI', 'Soporte Técnico', 'Analista de Soporte', 'Analista Soporte', 'Mesa de Ayuda', 'Service Desk', 'Support Specialist', 'Support Engineer', 'System Administrator', 'Systems Administrator', 'IT Technician'],
        'Technical Writer' => ['Technical Content Writer', 'Documentation Writer', 'Documentador Técnico', 'Analista de Documentación', 'API Writer'],
        'Técnico en Hardware' => ['Hardware Technician', 'Técnico en Hardware', 'Técnico Hardware', 'Técnico en Computación', 'Técnico en Electrónica', 'Field Technician', 'Técnico de Campo', 'Técnico en Terreno', 'Hardware Engineer', 'Data Center Technician', 'Desktop Support'],
        'UX Researcher' => ['UX Researcher', 'User Researcher', 'UX Research', 'User Research', 'Investigador UX', 'Investigación de Usuarios', 'Design Researcher', 'Service Designer'],
        'UX/UI Designer' => ['UX Designer', 'UI Designer', 'UI/UX Designer', 'Diseñador UX/UI', 'Diseñador UI/UX', 'Diseñador de Producto', 'Diseñador Web', 'Web Designer', 'Interaction Designer'],
        'Ventas tech (SDR / Account Executive)' => ['Sales Development Representative', 'Business Development Representative', 'Business Development Rep', 'Account Executive', 'Account Manager', 'Sales Representative', 'Sales Executive', 'Inside Sales', 'Sales Engineer', 'Ejecutivo de Ventas', 'Ejecutivo Comercial', 'Ejecutivo de Cuentas'],
    ];

    public function up(): void
    {
        foreach (self::TITLES as $name => $titles) {
            foreach (DB::table('careers')->where('name', $name)->get(['id', 'job_titles']) as $career) {
                $merged = collect(json_decode($career->job_titles ?? '[]', true))
                    ->merge($titles)
                    ->unique(fn (string $title) => mb_strtolower($title))
                    ->take(self::MAX_TITLES)
                    ->values();

                DB::table('careers')->where('id', $career->id)->update(['job_titles' => $merged->toJson(JSON_UNESCAPED_UNICODE)]);
            }
        }
    }

    // the titles can be edited in the admin after this runs, so there is no safe way back
    public function down(): void {}
};
