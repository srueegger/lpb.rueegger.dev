<?php

declare(strict_types=1);

namespace App;

use App\Auth\Auth;
use App\Auth\DiscordClient;
use App\Auth\MembershipChecker;
use App\Auth\TokenCipher;
use App\Controller\AdminController;
use App\Controller\AllianceController;
use App\Controller\AnomalyController;
use App\Controller\FarmController;
use App\Controller\AuthController;
use App\Controller\HomeController;
use App\Controller\MapController;
use App\Controller\ProfileController;
use App\Controller\ToolController;
use App\Controller\PlanetController;
use App\Controller\PlayerController;
use App\Controller\ReportController;
use App\Controller\SystemController;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Report\SpyReportParser;
use App\Report\SystemViewParser;
use App\Repository\AllianceRepository;
use App\Repository\AnomalyRepository;
use App\Repository\AuditLog;
use App\Repository\FarmRepository;
use App\Repository\MapRepository;
use App\Repository\ResearchRepository;
use App\Game\UnitCatalog;
use App\Repository\PlanetRepository;
use App\Repository\PlayerRepository;
use App\Repository\RateLimiter;
use App\Repository\ReportRepository;
use App\Repository\StatsRepository;
use App\Repository\SystemScanRepository;
use App\Repository\UserRepository;
use App\Service\DiscordWebhook;
use App\Support\Changelog;
use App\Service\FreighterCalculator;
use App\Service\PlanetIntel;
use App\Service\ReportImporter;
use App\Service\SystemImporter;

/**
 * Wires services, routes and the request lifecycle.
 */
final class App
{
    public readonly Database $db;
    public readonly View $view;
    public readonly Auth $auth;
    public readonly UserRepository $users;
    public readonly PlayerRepository $players;
    public readonly PlanetRepository $planets;
    public readonly AllianceRepository $alliances;
    public readonly ReportRepository $reports;
    public readonly AuditLog $audit;
    public readonly AnomalyRepository $anomalies;
    public readonly MapRepository $map;
    public readonly ResearchRepository $research;
    public readonly UnitCatalog $units;
    public readonly DiscordWebhook $webhook;
    public readonly RateLimiter $rateLimiter;
    public readonly ReportImporter $importer;
    public readonly PlanetIntel $intel;
    public readonly SpyReportParser $parser;
    public readonly SystemViewParser $systemParser;
    public readonly SystemScanRepository $scans;
    public readonly FarmRepository $farm;
    public readonly SystemImporter $systemImporter;
    public readonly StatsRepository $stats;
    public readonly FreighterCalculator $freighters;

    public function __construct(public readonly Config $config, string $rootDir)
    {
        $this->db = Database::fromConfig($config);
        $this->view = new View($rootDir . '/templates');
        $this->users = new UserRepository($this->db);
        $this->players = new PlayerRepository($this->db);
        $this->planets = new PlanetRepository($this->db);
        $this->alliances = new AllianceRepository($this->db);
        $this->reports = new ReportRepository($this->db);
        $this->audit = new AuditLog($this->db);
        $this->anomalies = new AnomalyRepository($this->db);
        $this->map = new MapRepository($this->db);
        $this->research = new ResearchRepository($this->db);
        $this->units = new UnitCatalog();
        $this->webhook = new DiscordWebhook($config);
        $this->rateLimiter = new RateLimiter($this->db);
        $this->parser = new SpyReportParser();
        $this->systemParser = new SystemViewParser();
        $this->scans = new SystemScanRepository($this->db);
        $this->farm = new FarmRepository($this->db);
        $this->stats = new StatsRepository($this->db);
        $this->intel = new PlanetIntel($this->reports);
        $this->freighters = FreighterCalculator::fromConfig($config);
        $this->view->share('freighters', $this->freighters);
        $this->view->share('currentUser', null);
        $this->view->share('myPlayerName', null);
        $this->view->share('currentPath', '/');
        $this->view->share('myResearch', null);
        $this->view->share('lootPercent', $this->freighters->lootPercent);
        $this->view->share('changelog', Changelog::fromFile($rootDir . '/CHANGELOG.md'));
        $revision = is_file($rootDir . '/REVISION') ? trim((string) file_get_contents($rootDir . '/REVISION')) : null;
        $this->view->share('revision', $revision);
        $this->importer = new ReportImporter(
            $this->db, $config, $this->players, $this->planets, $this->alliances, $this->reports, $this->audit
        );
        $this->systemImporter = new SystemImporter(
            $this->db, $config, $this->players, $this->planets, $this->alliances, $this->reports,
            $this->anomalies, $this->scans, $this->audit
        );
        $discord = new DiscordClient($config);
        $membership = new MembershipChecker($config, $discord, $this->users, new TokenCipher($config->require('APP_KEY')));
        $this->auth = new Auth($config, $discord, $this->users, $membership, $this->audit);

        Session::start(str_starts_with($config->get('APP_URL'), 'https://'), $rootDir . '/storage/sessions');
    }

    private function routes(): Router
    {
        $r = new Router();
        $auth = new AuthController($this);
        $home = new HomeController($this);
        $reports = new ReportController($this);
        $players = new PlayerController($this);
        $planets = new PlanetController($this);
        $alliances = new AllianceController($this);
        $admin = new AdminController($this);
        $anomalies = new AnomalyController($this);
        $map = new MapController($this);
        $profile = new ProfileController($this);
        $tools = new ToolController($this);
        $systems = new SystemController($this);
        $farm = new FarmController($this);

        $r->get('/login', $auth->loginPage(...), public: true);
        $r->get('/auth/discord', $auth->redirectToDiscord(...), public: true);
        $r->get('/auth/discord/callback', $auth->callback(...), public: true);
        $r->post('/auth/dev', $auth->devLogin(...), public: true);
        $r->post('/logout', $auth->logout(...));

        $r->get('/', $home->index(...));
        $r->get('/search', $home->search(...));
        $r->get('/search/suggest', $home->suggest(...));

        $r->get('/reports', $reports->index(...));
        $r->get('/reports/new', $reports->create(...));
        $r->get('/reports/incomplete', $reports->incomplete(...));
        $r->post('/reports/preview', $reports->preview(...));
        $r->post('/reports/save', $reports->save(...));
        $r->get('/systems', $systems->index(...));
        $r->get('/inactive', $farm->index(...));
        $r->post('/systems/save', $systems->save(...));
        $r->post('/systems/mark-empty', $systems->markEmpty(...));
        $r->post('/systems/mark-empty-many', $systems->markEmptyMany(...));
        $r->get('/reports/{id}', $reports->show(...));
        $r->post('/reports/{id}/delete', $reports->delete(...));

        $r->get('/players/{id}', $players->show(...));
        $r->post('/players/{id}', $players->update(...));
        $r->post('/players/{id}/delete', $players->delete(...));

        $r->get('/planets/{id}', $planets->show(...));
        $r->post('/planets/{id}', $planets->update(...));
        $r->post('/planets/{id}/delete', $planets->delete(...));

        $r->get('/alliances', $alliances->index(...));
        $r->get('/alliances/{id}', $alliances->show(...));
        $r->post('/alliances/{id}', $alliances->update(...));

        $r->get('/map', $map->show(...));
        $r->get('/map/system', $map->system(...));
        $r->get('/map/planner', $map->planner(...));
        $r->get('/me', $profile->show(...));
        $r->post('/me', $profile->update(...));
        $r->get('/tools/ships', $tools->ships(...));
        $r->get('/anomalies', $anomalies->index(...));
        $r->post('/anomalies', $anomalies->store(...));
        $r->post('/anomalies/{id}/delete', $anomalies->delete(...));

        $r->get('/admin/users', $admin->users(...));
        $r->post('/admin/users/{id}/ban', $admin->ban(...));
        $r->get('/admin/audit', $admin->audit(...));

        return $r;
    }

    public function handle(Request $request): Response
    {
        try {
            $route = $this->routes()->match($request->method, $request->path);
            if ($request->isPost()) {
                Csrf::verify($request->input('_csrf'));
            }
            $user = $this->auth->user();
            $this->view->share('currentUser', $user);
            $this->view->share('myPlayerName', $user['player_name'] ?? null);
            $this->view->share('currentPath', $request->path);
            $myResearch = $user === null ? null : $this->research->forUser((int) $user['id']);
            $this->view->share('myResearch', $myResearch);
            $this->view->share('lootPercent', $myResearch['loot_percent'] ?? $this->freighters->lootPercent);
            if (!$route['public'] && $user === null) {
                if ($request->method === 'GET' && $request->path !== '/') {
                    Session::set('after_login', $request->path);
                }
                return $this->withSecurityHeaders(Response::redirect('/login'));
            }
            $response = ($route['handler'])($request, ...$route['params']);
        } catch (HttpException $e) {
            $response = $this->view->render('error', [
                'title' => 'Fehler',
                'status' => $e->status,
                'message' => $e->getMessage(),
            ], $e->status);
        } catch (\Throwable $e) {
            error_log((string) $e);
            $response = $this->view->render('error', [
                'title' => 'Fehler',
                'status' => 500,
                'message' => $this->config->isLocal() ? $e->getMessage() : 'Ein interner Fehler ist aufgetreten.',
            ], 500);
        }
        return $this->withSecurityHeaders($response);
    }

    private function withSecurityHeaders(Response $response): Response
    {
        return new Response($response->body, $response->status, $response->headers + [
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Cache-Control' => 'no-store, private',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' https://cdn.discordapp.com; "
                . "style-src 'self'; script-src 'self'; form-action 'self' https://discord.com; frame-ancestors 'none'; base-uri 'none'",
        ]);
    }

    /** Ensures the logged-in user is an admin. */
    public function requireAdmin(): int
    {
        if (!$this->auth->isAdmin()) {
            throw HttpException::forbidden('Diese Funktion ist nur für Admins.');
        }
        return (int) $this->auth->id();
    }

    public function userId(): int
    {
        $id = $this->auth->id();
        if ($id === null) {
            throw HttpException::forbidden();
        }
        return $id;
    }
}
