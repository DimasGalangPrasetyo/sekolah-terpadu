<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\CoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\SchoolFixtures;
use Tests\TestCase;

/**
 * Audit hak akses (B-05). Memeriksa SELURUH rute /api/v1 secara otomatis, sehingga rute baru yang lupa diberi
 * penjagaan akan langsung membuat tes ini gagal:
 *  1. semua rute (kecuali login) wajib autentikasi dan menjawab 401 bila belum login;
 *  2. semua rute terautentikasi wajib punya middleware `can:` atau terdaftar di daftar kecuali beserta alasannya;
 *  3. rute ber-`can:` menjawab 403 untuk peran tanpa izin tersebut (pengikatan model dimatikan agar izin yang diuji)
 *     dan tidak 401/403 untuk peran yang berizin.
 */
class RouteAuthorizationAuditTest extends TestCase
{
    use RefreshDatabase, SchoolFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreSeeder::class);   // peran dan izin dibuat oleh seeder
    }

    /** Satu-satunya rute yang boleh dibuka tanpa login. */
    private const PUBLIC_ROUTES = ['POST api/v1/auth/login'];

    /** Rute terautentikasi tanpa `can:`; setiap entri wajib beralasan. */
    private const AUTH_ONLY = [
        'POST api/v1/auth/logout' => 'tindakan atas akun sendiri',
        'GET api/v1/auth/me' => 'tindakan atas akun sendiri',
        'PUT api/v1/auth/password' => 'tindakan atas akun sendiri',
        'GET api/v1/dashboard' => 'isi disaring menurut izin di DashboardController',
        'GET api/v1/school-profile' => 'profil sekolah boleh dibaca semua pengguna yang masuk',
    ];

    /** Rute rapor memeriksa izin per rapor/rombel di controller dan policy; dijaga ReportCardTest. */
    private const CONTROLLER_AUTHORIZED_PREFIX = 'api/v1/report-cards';

    /** @return list<array{key: string, method: string, uri: string, permission: ?string, auth: bool}> */
    private function v1Routes(): array
    {
        $routes = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/v1/')) {
                continue;
            }

            $middleware = array_values(array_filter($route->gatherMiddleware(), 'is_string'));
            $permission = null;
            foreach ($middleware as $m) {
                if (str_starts_with($m, 'can:')) {
                    $permission = explode(',', substr($m, 4))[0];
                    break;
                }
            }
            $auth = array_filter($middleware, fn (string $m) => str_starts_with($m, 'auth')) !== [];

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $routes[] = ['key' => "$method $uri", 'method' => $method, 'uri' => $uri, 'permission' => $permission, 'auth' => $auth];
            }
        }

        return $routes;
    }

    private function concrete(string $uri): string
    {
        return '/'.preg_replace('/\{[^}]+\}/', '999999', $uri);
    }

    public function test_semua_rute_kecuali_login_wajib_autentikasi(): void
    {
        $routes = $this->v1Routes();
        $this->assertNotEmpty($routes);

        $tanpaAuth = array_column(array_filter($routes, fn (array $r) => ! $r['auth']), 'key');
        sort($tanpaAuth);

        $this->assertSame(self::PUBLIC_ROUTES, $tanpaAuth, 'Rute tanpa autentikasi harus hanya login.');
    }

    public function test_setiap_rute_terautentikasi_punya_izin_atau_alasan_terdaftar(): void
    {
        $tanpaIzin = [];
        foreach ($this->v1Routes() as $r) {
            if (! $r['auth'] || $r['permission'] !== null) {
                continue;
            }
            if (array_key_exists($r['key'], self::AUTH_ONLY) || str_starts_with($r['uri'], self::CONTROLLER_AUTHORIZED_PREFIX)) {
                continue;
            }
            $tanpaIzin[] = $r['key'];
        }

        $this->assertSame([], $tanpaIzin, "Rute berikut tidak punya middleware can: dan tidak terdaftar sebagai pengecualian:\n".implode("\n", $tanpaIzin));
    }

    public function test_daftar_pengecualian_tidak_basi(): void
    {
        $keys = array_column($this->v1Routes(), 'key');

        foreach (array_merge(self::PUBLIC_ROUTES, array_keys(self::AUTH_ONLY)) as $key) {
            $this->assertContains($key, $keys, "Pengecualian '$key' tidak lagi ada sebagai rute; hapus dari daftar.");
        }
    }

    public function test_semua_rute_menolak_pengguna_yang_belum_login(): void
    {
        $gagal = [];
        foreach ($this->v1Routes() as $r) {
            if (in_array($r['key'], self::PUBLIC_ROUTES, true)) {
                continue;
            }
            $status = $this->json($r['method'], $this->concrete($r['uri']), [])->getStatusCode();
            if ($status !== 401) {
                $gagal[] = "{$r['key']} -> $status";
            }
        }

        $this->assertSame([], $gagal, "Rute berikut tidak menjawab 401 untuk pengguna belum login:\n".implode("\n", $gagal));
    }

    /** @return array<string, User> */
    private function peranUji(): array
    {
        return [
            'superadmin' => $this->actAs('superadmin'),
            'admin_tu_keuangan' => $this->actAs('admin_tu_keuangan'),
            'guru' => $this->actAs('guru'),
        ];
    }

    /**
     * Laravel memproses pengikatan model (SubstituteBindings) SEBELUM pemeriksaan izin (can:), sehingga id yang tidak
     * ada menjawab 404 sebelum izin diperiksa. Agar izinnya sendiri yang diuji, pengikatan model dimatikan sementara:
     * peran tanpa izin harus selalu 403, termasuk pada rute ber-parameter.
     */
    public function test_peran_tanpa_izin_selalu_ditolak_403_pada_setiap_rute_berizin(): void
    {
        $this->withoutMiddleware([ThrottleRequests::class, SubstituteBindings::class]);

        $salah = [];
        $diperiksa = 0;
        foreach ($this->v1Routes() as $r) {
            if ($r['permission'] === null) {
                continue;
            }
            foreach ($this->peranUji() as $nama => $user) {
                if ($user->can($r['permission'])) {
                    continue;
                }
                $diperiksa++;
                $status = $this->actingAs($user)->json($r['method'], $this->concrete($r['uri']), [])->getStatusCode();
                if ($status !== 403) {
                    $salah[] = "$nama TIDAK berizin {$r['permission']} tetapi {$r['key']} -> $status (seharusnya 403)";
                }
            }
        }

        $this->assertGreaterThan(0, $diperiksa);
        $this->assertSame([], $salah, "Pelanggaran hak akses:\n".implode("\n", $salah));
    }

    /** Peran yang berizin tidak boleh ditolak (401/403) atau dibatasi laju (429) pada rute yang menjadi haknya. */
    public function test_peran_berizin_tidak_ditolak_pada_rute_yang_menjadi_haknya(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $salah = [];
        $diperiksa = 0;
        foreach ($this->v1Routes() as $r) {
            if ($r['permission'] === null) {
                continue;
            }
            foreach ($this->peranUji() as $nama => $user) {
                if (! $user->can($r['permission'])) {
                    continue;
                }
                $diperiksa++;
                $status = $this->actingAs($user)->json($r['method'], $this->concrete($r['uri']), [])->getStatusCode();
                if (in_array($status, [401, 403, 429], true)) {
                    $salah[] = "$nama berizin {$r['permission']} tetapi {$r['key']} -> $status";
                }
            }
        }

        $this->assertGreaterThan(0, $diperiksa);
        $this->assertSame([], $salah, "Peran berizin tertolak:\n".implode("\n", $salah));
    }

    public function test_guru_hanya_boleh_memakai_izin_yang_memang_dimilikinya(): void
    {
        $guru = $this->actAs('guru');

        $izinGuru = [];
        foreach ($this->v1Routes() as $r) {
            if ($r['permission'] !== null && $guru->can($r['permission'])) {
                $izinGuru[$r['permission']] = true;
            }
        }
        $izin = array_keys($izinGuru);
        sort($izin);

        // Guru tidak boleh menyentuh keuangan, laporan, akun, audit, template, staf, maupun inventaris.
        $this->assertSame([], preg_grep('/^(finance|reports|users|audit|templates|staff|inventory|reportcards\.(manage|unlock))/', $izin));
    }
}
