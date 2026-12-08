<?php

namespace Tests\Feature\System;

use App\Models\MrLampiran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_trust_proxies_honors_forwarded_https_scheme_and_client_ip(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-For'   => '203.0.113.45',
            'X-Forwarded-Host'  => 'sitera.example.me',
        ])->get('/login');

        $response->assertOk();

        /** @var Request $request */
        $request = app('request');
        $this->assertTrue($request->isSecure());
        $this->assertSame('203.0.113.45', $request->ip());
    }

    public function test_mr_lampiran_url_accessor_uses_local_public_disk_by_default(): void
    {
        Storage::fake('public');

        $lampiran = new MrLampiran([
            'path_file' => 'lampiran/bukti-demo.pdf',
        ]);

        $this->assertSame(
            Storage::disk('public')->url('lampiran/bukti-demo.pdf'),
            $lampiran->url
        );
    }

    public function test_mr_lampiran_url_accessor_uses_configured_s3_public_url_when_enabled(): void
    {
        Storage::forgetDisk('public');
        Config::set('filesystems.disks.public', [
            'driver'                       => 's3',
            'key'                          => 'test-key',
            'secret'                       => 'test-secret',
            'region'                       => 'us-west-004',
            'bucket'                       => 'sitera-lampiran',
            'url'                          => 'https://f005.backblazeb2.com/file/sitera-lampiran',
            'endpoint'                     => 'https://s3.us-west-004.backblazeb2.com',
            'use_path_style_endpoint'      => true,
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
        ]);

        $lampiran = new MrLampiran([
            'path_file' => 'lampiran/bukti-expo.pdf',
        ]);

        $this->assertSame(
            'https://f005.backblazeb2.com/file/sitera-lampiran/lampiran/bukti-expo.pdf',
            $lampiran->url
        );

        Storage::forgetDisk('public');
    }

    public function test_expo_seeding_config_defaults_are_safe(): void
    {
        $this->assertFalse((bool) config('app.seed_demo_data'));
        $this->assertSame('password', config('app.demo_user_password'));
    }

    public function test_railway_config_is_valid_and_targets_dockerfile_and_healthcheck(): void
    {
        $path = base_path('railway.json');
        $this->assertFileExists($path);

        $config = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($config);

        $this->assertSame('DOCKERFILE', $config['build']['builder'] ?? null);
        $this->assertSame('Dockerfile', $config['build']['dockerfilePath'] ?? null);
        $this->assertSame('/up', $config['deploy']['healthcheckPath'] ?? null);
    }

    public function test_seeders_do_not_depend_on_dev_only_factories_or_faker(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(database_path('seeders'))
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = (string) file_get_contents($file->getPathname());
            $this->assertStringNotContainsString(
                '::factory(',
                $content,
                "{$file->getFilename()} must not depend on model factories in --no-dev production."
            );
            $this->assertStringNotContainsString(
                'fake(',
                $content,
                "{$file->getFilename()} must not depend on Faker helper in --no-dev production."
            );
        }
    }

    public function test_entrypoint_supports_fresh_migrate_force_seed_and_boolean_normalization(): void
    {
        $path = base_path('docker/entrypoint.sh');
        $this->assertFileExists($path);

        $script = (string) file_get_contents($path);
        $this->assertStringContainsString('norm_bool()', $script);
        $this->assertStringContainsString('FRESH_MIGRATE', $script);
        $this->assertStringContainsString('FORCE_SEED', $script);
        $this->assertStringContainsString('migrate:fresh --force', $script);
        $this->assertStringContainsString('Database summary:', $script);
        $this->assertStringNotContainsString("\r", $script);
    }
}
