-- =============================================================================
-- UNELLEZ Portal & Institutional Dependencies REST API
-- Idempotent Initial Seed Data (strictly English & snake_case JSONB keys)
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. Dependencies (Main UNELLEZ portal + core institutional dependencies)
-- -----------------------------------------------------------------------------
INSERT INTO dependencies (
    id,
    slug,
    name,
    acronym,
    description,
    is_main,
    is_active,
    theme,
    contact_info
)
VALUES
(
    '10000000-0000-4000-8000-000000000001',
    'unellez',
    'Universidad Nacional Experimental de los Llanos Occidentales Ezequiel Zamora',
    'UNELLEZ',
    'Portal General Institucional de la Universidad Nacional Experimental de los Llanos Occidentales Ezequiel Zamora.',
    TRUE,
    TRUE,
    '{
        "primary_color": "#0B4F6C",
        "secondary_color": "#145374",
        "accent_color": "#F59E0B",
        "logo_url": "/assets/dependencies/unellez/logo.svg",
        "banner_url": "/assets/dependencies/unellez/banner.webp"
    }'::jsonb,
    '{
        "email": "rectorado@unellez.edu.ve",
        "phone": "+58-273-5331001",
        "address": "Mesa de Cavacas, Guanare, Estado Portuguesa / Barinas, Venezuela",
        "office_hours": "Lunes a Viernes 08:00 - 16:00",
        "website_url": "https://unellez.edu.ve",
        "social_links": {
            "instagram_url": "https://instagram.com/unellezoficial",
            "x_url": "https://x.com/unellezoficial"
        }
    }'::jsonb
),
(
    '10000000-0000-4000-8000-000000000002',
    'prensa',
    'Dirección de Comunicación y Prensa Institucional',
    'PRENSA',
    'Dependencia encargada de la difusión informativa, boletines oficiales y comunicación institucional de la UNELLEZ.',
    FALSE,
    TRUE,
    '{
        "primary_color": "#1E3A8A",
        "secondary_color": "#1D4ED8",
        "accent_color": "#FBBF24",
        "logo_url": "/assets/dependencies/prensa/logo.svg",
        "banner_url": "/assets/dependencies/prensa/banner.webp"
    }'::jsonb,
    '{
        "email": "prensa@unellez.edu.ve",
        "phone": "+58-273-5331045",
        "address": "Edificio Rectorado, Barinas, Estado Barinas",
        "office_hours": "Lunes a Viernes 08:00 - 16:00",
        "website_url": "https://prensa.unellez.edu.ve"
    }'::jsonb
),
(
    '10000000-0000-4000-8000-000000000003',
    'insitez',
    'Instituto de Investigación y Desarrollo Tecnológico Ezequiel Zamora',
    'INSITEZ',
    'Instituto dedicado a la investigación aplicada, innovación tecnológica y desarrollo científico universitario.',
    FALSE,
    TRUE,
    '{
        "primary_color": "#065F46",
        "secondary_color": "#047857",
        "accent_color": "#10B981",
        "logo_url": "/assets/dependencies/insitez/logo.svg",
        "banner_url": "/assets/dependencies/insitez/banner.webp"
    }'::jsonb,
    '{
        "email": "insitez@unellez.edu.ve",
        "phone": "+58-273-5331210",
        "address": "Sede Barinas I, Barinas, Venezuela",
        "office_hours": "Lunes a Viernes 08:00 - 16:00",
        "website_url": "https://insitez.unellez.edu.ve"
    }'::jsonb
),
(
    '10000000-0000-4000-8000-000000000004',
    'darse',
    'Dirección de Admisión, Registro y Seguimiento Estudiantil',
    'DARSE',
    'Dependencia responsable de los procesos de ingreso, control de estudios, constancias y seguimiento estudiantil.',
    FALSE,
    TRUE,
    '{
        "primary_color": "#7C2D12",
        "secondary_color": "#9A3412",
        "accent_color": "#FB923C",
        "logo_url": "/assets/dependencies/darse/logo.svg",
        "banner_url": "/assets/dependencies/darse/banner.webp"
    }'::jsonb,
    '{
        "email": "darse@unellez.edu.ve",
        "phone": "+58-273-5331180",
        "address": "Edificio Administrativo, Barinas, Venezuela",
        "office_hours": "Lunes a Viernes 08:00 - 15:30",
        "website_url": "https://darse.unellez.edu.ve"
    }'::jsonb
),
(
    '10000000-0000-4000-8000-000000000005',
    'dited',
    'Dirección de Innovación y Tecnología en Educación a Distancia',
    'DITED',
    'Dependencia encargada de los entornos virtuales de aprendizaje, aulas digitales y formación mediada por TIC.',
    FALSE,
    TRUE,
    '{
        "primary_color": "#312E81",
        "secondary_color": "#4338CA",
        "accent_color": "#38BDF8",
        "logo_url": "/assets/dependencies/dited/logo.svg",
        "banner_url": "/assets/dependencies/dited/banner.webp"
    }'::jsonb,
    '{
        "email": "dited@unellez.edu.ve",
        "phone": "+58-273-5331305",
        "address": "Campus Barinas II, Barinas, Venezuela",
        "office_hours": "Lunes a Viernes 08:00 - 16:00",
        "website_url": "https://dited.unellez.edu.ve"
    }'::jsonb
),
(
    '10000000-0000-4000-8000-000000000006',
    'disiserbi',
    'Dirección del Sistema de Servicios Bibliotecarios',
    'DISISERBI',
    'Red de bibliotecas universitarias, repositorios académicos digitales y servicios de documentación científica.',
    FALSE,
    TRUE,
    '{
        "primary_color": "#3F6212",
        "secondary_color": "#4D7C0F",
        "accent_color": "#A3E635",
        "logo_url": "/assets/dependencies/disiserbi/logo.svg",
        "banner_url": "/assets/dependencies/disiserbi/banner.webp"
    }'::jsonb,
    '{
        "email": "disiserbi@unellez.edu.ve",
        "phone": "+58-273-5331420",
        "address": "Biblioteca Central Rómulo Gallegos, Barinas, Venezuela",
        "office_hours": "Lunes a Viernes 08:00 - 17:00",
        "website_url": "https://disiserbi.unellez.edu.ve"
    }'::jsonb
)
ON CONFLICT (slug) DO NOTHING;

-- -----------------------------------------------------------------------------
-- 2. Sections (Sample internal sections for unellez and prensa)
-- -----------------------------------------------------------------------------
INSERT INTO sections (
    id,
    dependency_id,
    slug,
    title,
    subtitle,
    content,
    metadata,
    sort_order,
    is_visible
)
VALUES
(
    '20000000-0000-4000-8000-000000000001',
    '10000000-0000-4000-8000-000000000001',
    'mission-and-vision',
    'Misión y Visión',
    'Identidad institucional de la UNELLEZ',
    'Formar profesionales integrales comprometidos con el desarrollo sustentable de los llanos occidentales y del país mediante docencia, investigación y vinculación sociocomunitaria.',
    '{"layout": "two_column", "show_icon": true}'::jsonb,
    1,
    TRUE
),
(
    '20000000-0000-4000-8000-000000000002',
    '10000000-0000-4000-8000-000000000001',
    'vice-rectorates',
    'Vicerrectorados de Área',
    'Presencia académica regional',
    'La UNELLEZ articula su gestión académica a través de sus vicerrectorados en Barinas (VPDS), Portuguesa (VPA), Cojedes (VIPI) y Apure (VPDR).',
    '{"layout": "grid", "campus_count": 4}'::jsonb,
    2,
    TRUE
),
(
    '20000000-0000-4000-8000-000000000003',
    '10000000-0000-4000-8000-000000000002',
    'editorial-policy',
    'Política Editorial y Prensa',
    'Lineamientos de comunicación oficial',
    'Difusión veraz, oportuna y transparente de las actividades académicas, científicas, culturales y administrativas de la comunidad unellista.',
    '{"layout": "article"}'::jsonb,
    1,
    TRUE
)
ON CONFLICT (dependency_id, slug) DO NOTHING;

-- -----------------------------------------------------------------------------
-- 3. Team Members (Sample authorities / team members)
-- -----------------------------------------------------------------------------
INSERT INTO team_members (
    id,
    dependency_id,
    full_name,
    position,
    bio,
    photo_url,
    is_founder,
    sort_order,
    is_active
)
VALUES
(
    '30000000-0000-4000-8000-000000000001',
    '10000000-0000-4000-8000-000000000001',
    'Dr. Felipe Pozo',
    'Rector Fundador (Referencia Histórica)',
    'Figura histórica vinculada al proyecto fundacional de la UNELLEZ en los llanos occidentales.',
    '/assets/team/founder-reference.webp',
    TRUE,
    1,
    TRUE
),
(
    '30000000-0000-4000-8000-000000000002',
    '10000000-0000-4000-8000-000000000002',
    'Lic. María Fernanda Rojas',
    'Directora de Comunicación y Prensa',
    'Coordinadora general de comunicación institucional y relaciones informativas universitarias.',
    '/assets/team/prensa-director.webp',
    FALSE,
    1,
    TRUE
)
ON CONFLICT (id) DO NOTHING;

-- -----------------------------------------------------------------------------
-- 4. Categories
-- -----------------------------------------------------------------------------
INSERT INTO categories (id, name, slug)
VALUES
    ('40000000-0000-4000-8000-000000000001', 'Institucional', 'institutional'),
    ('40000000-0000-4000-8000-000000000002', 'Académico', 'academic'),
    ('40000000-0000-4000-8000-000000000003', 'Alertas y Avisos', 'alerts')
ON CONFLICT (slug) DO NOTHING;

-- -----------------------------------------------------------------------------
-- 5. News & Institutional Alerts
-- -----------------------------------------------------------------------------
INSERT INTO news (
    id,
    dependency_id,
    category_id,
    title,
    slug,
    summary,
    content,
    image_url,
    is_alert,
    is_featured,
    is_published,
    published_at
)
VALUES
(
    '50000000-0000-4000-8000-000000000001',
    '10000000-0000-4000-8000-000000000001',
    '40000000-0000-4000-8000-000000000001',
    'Inicio del Calendario Académico Regular UNELLEZ',
    'inicio-calendario-academico-regular-unellez',
    'La universidad informa a la comunidad estudiantil y docente el cronograma oficial de actividades.',
    'Las autoridades universitarias comunican el inicio oficial de las actividades académicas y administrativas en todos los vicerrectorados de área.',
    '/assets/news/calendario-academico.webp',
    FALSE,
    TRUE,
    TRUE,
    NOW() - INTERVAL '2 days'
),
(
    '50000000-0000-4000-8000-000000000002',
    NULL,
    '40000000-0000-4000-8000-000000000003',
    'Aviso de Mantenimiento Programado de Servicios Digitales',
    'aviso-mantenimiento-servicios-digitales',
    'Ventana de mantenimiento preventivo en la infraestructura tecnológica institucional.',
    'Se realizará mantenimiento preventivo de servidores este domingo entre las 02:00 y 05:00 VET. Todos los servicios serán restablecidos al finalizar la ventana.',
    NULL,
    TRUE,
    FALSE,
    TRUE,
    NOW() - INTERVAL '1 day'
)
ON CONFLICT (slug) DO NOTHING;

-- -----------------------------------------------------------------------------
-- 6. Downloads
-- -----------------------------------------------------------------------------
INSERT INTO downloads (
    id,
    dependency_id,
    title,
    description,
    file_url,
    file_format,
    file_size_bytes,
    sort_order,
    is_active
)
VALUES
(
    '60000000-0000-4000-8000-000000000001',
    '10000000-0000-4000-8000-000000000001',
    'Reglamento General de Evaluación Estudiantil',
    'Normativa vigente aplicable a los programas de pregrado de la UNELLEZ.',
    'https://cdn.unellez.edu.ve/docs/reglamento-evaluacion-estudiantil.pdf',
    'pdf',
    1458200,
    1,
    TRUE
),
(
    '60000000-0000-4000-8000-000000000002',
    '10000000-0000-4000-8000-000000000002',
    'Manual de Identidad Gráfica Institucional',
    'Guía oficial de uso de logotipos, tipografía y paleta cromática para dependencias.',
    'https://cdn.unellez.edu.ve/docs/prensa-manual-identidad.pdf',
    'pdf',
    3840120,
    1,
    TRUE
)
ON CONFLICT (id) DO NOTHING;

-- -----------------------------------------------------------------------------
-- 7. Users (Local development seed account - replace hash before production)
--    Dev seed password for testing in Milestone 2: UnellezDev#2026!
-- -----------------------------------------------------------------------------
INSERT INTO users (
    id,
    dependency_id,
    full_name,
    email,
    password_hash,
    role,
    is_active
)
VALUES
(
    '70000000-0000-4000-8000-000000000001',
    NULL,
    'Administrador General Portal UNELLEZ',
    'admin@unellez.edu.ve',
    '$argon2id$v=19$m=65536,t=4,p=1$SjdaQjJtNjFTMG9RMURNOA$anIS4/lxDTE33ZhUuyio3aRIg0R9zffHcTIK2zR02k8',
    'super_admin',
    TRUE
)
ON CONFLICT (email) DO NOTHING;
