<?php

declare(strict_types=1);

use App\Auth\Application\UseCases\AuthenticateUser;
use App\Auth\Application\UseCases\GetAuthenticatedProfile;
use App\Auth\Interfaces\Controllers\AuthController;
use App\Categories\Application\UseCases\CreateCategory;
use App\Categories\Application\UseCases\DeleteCategory;
use App\Categories\Application\UseCases\ListCategories;
use App\Categories\Application\UseCases\UpdateCategory;
use App\Categories\Infrastructure\Repositories\PostgresCategoryRepository;
use App\Categories\Interfaces\Controllers\CategoryController;
use App\Dependencies\Application\UseCases\CreateDependency;
use App\Dependencies\Application\UseCases\DeleteDependency;
use App\Dependencies\Application\UseCases\GetDependencyBySlug;
use App\Dependencies\Application\UseCases\ListDependencies;
use App\Dependencies\Application\UseCases\UpdateDependency;
use App\Dependencies\Infrastructure\Repositories\PostgresDependencyRepository;
use App\Dependencies\Interfaces\Controllers\DependencyController;
use App\Downloads\Application\UseCases\CreateDownload;
use App\Downloads\Application\UseCases\DeleteDownload;
use App\Downloads\Application\UseCases\ListDownloads;
use App\Downloads\Application\UseCases\UpdateDownload;
use App\Downloads\Infrastructure\Repositories\PostgresDownloadRepository;
use App\Downloads\Interfaces\Controllers\DownloadController;
use App\News\Application\UseCases\CreateNews;
use App\News\Application\UseCases\DeleteNews;
use App\News\Application\UseCases\GetNewsBySlug;
use App\News\Application\UseCases\ListNews;
use App\News\Application\UseCases\UpdateNews;
use App\News\Infrastructure\Repositories\PostgresNewsRepository;
use App\News\Interfaces\Controllers\NewsController;
use App\Sections\Application\UseCases\CreateSection;
use App\Sections\Application\UseCases\DeleteSection;
use App\Sections\Application\UseCases\GetDependencySections;
use App\Sections\Application\UseCases\UpdateSection;
use App\Sections\Infrastructure\Repositories\PostgresSectionRepository;
use App\Sections\Interfaces\Controllers\SectionController;
use App\Shared\Infrastructure\Config\EnvLoader;
use App\Shared\Infrastructure\Persistence\PostgresConnection;
use App\Shared\Infrastructure\Security\Argon2IdPasswordHasher;
use App\Shared\Infrastructure\Security\HmacJwtTokenService;
use App\Shared\Infrastructure\Security\SodiumCryptoService;
use App\Shared\Interfaces\Controllers\CryptoController;
use App\Shared\Interfaces\Controllers\HealthController;
use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\AuthMiddleware;
use App\Shared\Interfaces\Middlewares\CorsMiddleware;
use App\Shared\Interfaces\Middlewares\E2eePayloadMiddleware;
use App\Shared\Interfaces\Middlewares\ExceptionHandlerMiddleware;
use App\Shared\Interfaces\Middlewares\RoleMiddleware;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use App\TeamMembers\Application\UseCases\CreateTeamMember;
use App\TeamMembers\Application\UseCases\DeleteTeamMember;
use App\TeamMembers\Application\UseCases\ListTeamMembers;
use App\TeamMembers\Application\UseCases\UpdateTeamMember;
use App\TeamMembers\Infrastructure\Repositories\PostgresTeamMemberRepository;
use App\TeamMembers\Interfaces\Controllers\TeamMemberController;
use App\Users\Application\UseCases\CreateUser;
use App\Users\Application\UseCases\DeleteUser;
use App\Users\Application\UseCases\GetUserById;
use App\Users\Application\UseCases\ListUsers;
use App\Users\Application\UseCases\UpdateUser;
use App\Users\Infrastructure\Repositories\PostgresUserRepository;
use App\Users\Interfaces\Controllers\UserController;

$rootDir = dirname(__DIR__);
$autoloadPath = $rootDir . '/vendor/autoload.php';

if (!is_file($autoloadPath)) {
    throw new RuntimeException('Composer autoloader not found. Run "composer dump-autoload" inside the PHP container.');
}

require_once $autoloadPath;

EnvLoader::load($rootDir . '/.env');

date_default_timezone_set(EnvLoader::get('APP_TIMEZONE', 'America/Caracas') ?? 'America/Caracas');

$appName = EnvLoader::get('APP_NAME', 'unellez_portal_api') ?? 'unellez_portal_api';
$appEnv = EnvLoader::get('APP_ENV', 'local') ?? 'local';
$appDebug = EnvLoader::getBool('APP_DEBUG', false);

// Shared Infrastructure & Security
$postgresConnection = new PostgresConnection(
    host: EnvLoader::get('DB_HOST', 'db') ?? 'db',
    port: EnvLoader::getInt('DB_PORT', 5432),
    database: EnvLoader::get('DB_DATABASE', 'unellez_portal') ?? 'unellez_portal',
    username: EnvLoader::get('DB_USERNAME', 'unellez_api') ?? 'unellez_api',
    password: EnvLoader::get('DB_PASSWORD', '') ?? '',
);

$cryptoService = new SodiumCryptoService(
    enabled: EnvLoader::getBool('E2EE_ENABLED', true),
    required: EnvLoader::getBool('E2EE_REQUIRED', false),
    serverPublicKeyBase64: EnvLoader::get('E2EE_PUBLIC_KEY', '') ?? '',
    serverSecretKeyBase64: EnvLoader::get('E2EE_SECRET_KEY', '') ?? '',
);

$passwordHasher = new Argon2IdPasswordHasher();

$tokenService = new HmacJwtTokenService(
    secret: EnvLoader::get('AUTH_TOKEN_SECRET', '') ?? '',
    ttlSeconds: EnvLoader::getInt('AUTH_TOKEN_TTL_SECONDS', 3600),
    issuer: $appName,
);

$presenter = new JsonPresenter();

// Repositories
$dependencyRepository = new PostgresDependencyRepository($postgresConnection);
$sectionRepository = new PostgresSectionRepository($postgresConnection);
$teamMemberRepository = new PostgresTeamMemberRepository($postgresConnection);
$downloadRepository = new PostgresDownloadRepository($postgresConnection);
$categoryRepository = new PostgresCategoryRepository($postgresConnection);
$newsRepository = new PostgresNewsRepository($postgresConnection);
$userRepository = new PostgresUserRepository($postgresConnection);

// Module: Auth
$authController = new AuthController(
    authenticateUser: new AuthenticateUser($userRepository, $passwordHasher, $tokenService),
    getAuthenticatedProfile: new GetAuthenticatedProfile($userRepository),
    presenter: $presenter,
);

// Module: Users
$userController = new UserController(
    listUsers: new ListUsers($userRepository),
    getUserById: new GetUserById($userRepository),
    createUser: new CreateUser($userRepository, $dependencyRepository, $passwordHasher),
    updateUser: new UpdateUser($userRepository, $dependencyRepository, $passwordHasher),
    deleteUser: new DeleteUser($userRepository),
    presenter: $presenter,
);

// Module: Dependencies
$dependencyController = new DependencyController(
    listDependencies: new ListDependencies($dependencyRepository),
    getDependencyBySlug: new GetDependencyBySlug($dependencyRepository),
    createDependency: new CreateDependency($dependencyRepository),
    updateDependency: new UpdateDependency($dependencyRepository),
    deleteDependency: new DeleteDependency($dependencyRepository),
    presenter: $presenter,
);

// Module: Sections
$sectionController = new SectionController(
    getDependencySections: new GetDependencySections($dependencyRepository, $sectionRepository),
    createSection: new CreateSection($dependencyRepository, $sectionRepository),
    updateSection: new UpdateSection($dependencyRepository, $sectionRepository),
    deleteSection: new DeleteSection($dependencyRepository, $sectionRepository),
    presenter: $presenter,
);

// Module: TeamMembers
$teamMemberController = new TeamMemberController(
    listTeamMembers: new ListTeamMembers($dependencyRepository, $teamMemberRepository),
    createTeamMember: new CreateTeamMember($dependencyRepository, $teamMemberRepository),
    updateTeamMember: new UpdateTeamMember($dependencyRepository, $teamMemberRepository),
    deleteTeamMember: new DeleteTeamMember($dependencyRepository, $teamMemberRepository),
    presenter: $presenter,
);

// Module: Downloads
$downloadController = new DownloadController(
    listDownloads: new ListDownloads($dependencyRepository, $downloadRepository),
    createDownload: new CreateDownload($dependencyRepository, $downloadRepository),
    updateDownload: new UpdateDownload($dependencyRepository, $downloadRepository),
    deleteDownload: new DeleteDownload($dependencyRepository, $downloadRepository),
    presenter: $presenter,
);

// Module: Categories
$categoryController = new CategoryController(
    listCategories: new ListCategories($categoryRepository),
    createCategory: new CreateCategory($categoryRepository),
    updateCategory: new UpdateCategory($categoryRepository),
    deleteCategory: new DeleteCategory($categoryRepository),
    presenter: $presenter,
);

// Module: News
$newsController = new NewsController(
    listNews: new ListNews($newsRepository),
    getNewsBySlug: new GetNewsBySlug($newsRepository),
    createNews: new CreateNews($newsRepository, $categoryRepository, $dependencyRepository),
    updateNews: new UpdateNews($newsRepository, $categoryRepository, $dependencyRepository),
    deleteNews: new DeleteNews($newsRepository),
    presenter: $presenter,
);

// Shared Controllers
$healthController = new HealthController(
    connection: $postgresConnection,
    cryptoService: $cryptoService,
    presenter: $presenter,
    appName: $appName,
    appEnvironment: $appEnv,
);
$cryptoController = new CryptoController($cryptoService, $presenter);

// Route Middlewares
$authMiddleware = new AuthMiddleware($tokenService, $userRepository);
$superAdminMiddleware = new RoleMiddleware(['super_admin']);
$adminRolesMiddleware = new RoleMiddleware(['super_admin', 'dependency_admin']);

// Router & Global Middleware Pipeline
$router = new Router($presenter);
$router->addMiddleware(new CorsMiddleware(EnvLoader::get('CORS_ALLOWED_ORIGINS', '*') ?? '*'));
$router->addMiddleware(new E2eePayloadMiddleware($cryptoService, $presenter));
$router->addMiddleware(new ExceptionHandlerMiddleware($presenter, $appDebug));

$registerRoutes = require $rootDir . '/routes/api.php';
$registerRoutes(
    $router,
    [
        'health' => $healthController,
        'crypto' => $cryptoController,
        'auth' => $authController,
        'users' => $userController,
        'dependencies' => $dependencyController,
        'sections' => $sectionController,
        'team_members' => $teamMemberController,
        'downloads' => $downloadController,
        'categories' => $categoryController,
        'news' => $newsController,
    ],
    [
        'auth' => $authMiddleware,
        'super_admin' => $superAdminMiddleware,
        'admin_roles' => $adminRolesMiddleware,
    ],
);

return [
    'router' => $router,
    'presenter' => $presenter,
    'debug' => $appDebug,
];
