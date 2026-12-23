<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoTest extends TestCase
{
    protected bool $world = false;

    public function test_semua_halaman_demo_terbuka_tanpa_lazy_loading(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        foreach (['siswa' => '/siswa', 'guru' => '/guru', 'admin' => '/admin'] as $username => $start) {
            $this->flushSession();
            $this->actingAs(\App\Models\User::where('username', $username)->sole());
            $queue = [$start];
            $seen = $kinds = [];
            while ($queue && count($seen) < 120) {
                $url = array_shift($queue);
                $kind = preg_replace('/\d+/', 'N', $url);
                if (isset($seen[$url]) || ($kinds[$kind] ?? 0) >= 2) {
                    continue;
                }
                $seen[$url] = true;
                $kinds[$kind] = ($kinds[$kind] ?? 0) + 1;
                $res = $this->get($url);
                $this->assertContains($res->getStatusCode(), [200, 302], "$username $url: ".$res->getStatusCode().' '.mb_substr(strip_tags((string) $res->baseResponse->getContent()), 0, 300));
                if ($res->baseResponse instanceof \Illuminate\Http\Response) {
                    preg_match_all('#href="(?:http://localhost:8000)?(/[^"\#]*)"#', (string) $res->getContent(), $m);
                    array_push($queue, ...array_map('html_entity_decode', array_filter($m[1], fn ($u) => ! preg_match('#^/(css|js|icons|vendor|manifest)#', $u))));
                }
            }
            $this->assertGreaterThan(15, count($seen));
        }
    }
}
