<?php

namespace Tests\Feature\Feeder;

use App\Exceptions\FeederException;
use App\Services\Feeder\FeederErrorTranslator;
use App\Services\Feeder\NeoFeederClient;
use App\Settings\IntegrationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NeoFeederClientTest extends TestCase
{
    use RefreshDatabase;

    private function configureFeederSettings(bool $sandboxMode = true, string $baseUrl = 'http://feeder.test:3003'): void
    {
        $settings = app(IntegrationSettings::class);
        $settings->feeder_sandbox_mode = $sandboxMode;
        $settings->feeder_base_url = $baseUrl;
        $settings->feeder_username = 'feeder_operator';
        $settings->feeder_password = 'secret-feeder-password';
        $settings->feeder_batch_chunk_size = 50;
        $settings->save();
    }

    public function test_endpoint_resolution_switches_between_sandbox2_and_live2(): void
    {
        $this->configureFeederSettings(true, 'http://feeder.test:3003');
        $client = app(NeoFeederClient::class);
        $this->assertSame('http://feeder.test:3003/ws/sandbox2.php', $client->resolveEndpointUrl());

        $this->configureFeederSettings(false, 'http://feeder.test:3003/ws/sandbox2.php');
        $clientLive = app(NeoFeederClient::class);
        $this->assertSame('http://feeder.test:3003/ws/live2.php', $clientLive->resolveEndpointUrl());
    }

    public function test_token_is_cached_across_requests_and_auto_refreshed_on_expiry(): void
    {
        Cache::flush();
        $this->configureFeederSettings(true, 'http://feeder.test:3003/ws/sandbox2.php');

        $tokenCalls = 0;
        $listCalls = 0;

        Http::fake(function (Request $request) use (&$tokenCalls, &$listCalls) {
            $body = $request->data();
            $act = $body['act'] ?? '';

            if ($act === 'GetToken') {
                $tokenCalls++;

                return Http::response([
                    'error_code' => '0',
                    'error_desc' => '',
                    'data' => ['token' => 'token-v'.$tokenCalls],
                ]);
            }

            if ($act === 'ListFungsi') {
                $listCalls++;

                // Simulate expired token on the second ListFungsi call.
                if ($listCalls === 2 && ($body['token'] ?? '') === 'token-v1') {
                    return Http::response([
                        'error_code' => '100',
                        'error_desc' => 'Token expired',
                        'data' => [],
                    ]);
                }

                return Http::response([
                    'error_code' => '0',
                    'error_desc' => '',
                    'data' => ['GetWilayah', 'InsertBiodataMahasiswa'],
                ]);
            }

            if ($act === 'GetDictionary') {
                return Http::response([
                    'error_code' => '0',
                    'error_desc' => '',
                    'data' => [
                        'nama_mahasiswa' => ['type' => 'string', 'required' => true],
                    ],
                ]);
            }

            return Http::response(['error_code' => '0', 'error_desc' => '', 'data' => []]);
        });

        $client = app(NeoFeederClient::class);

        // First call acquires token-v1 and caches it.
        $firstList = $client->listFungsi();
        $this->assertCount(2, $firstList['data']);
        $this->assertSame(1, $tokenCalls);

        // GetDictionary reuses cached token-v1 without calling GetToken again.
        $dictionary = $client->getDictionary('InsertBiodataMahasiswa');
        $this->assertArrayHasKey('nama_mahasiswa', $dictionary['data']);
        $this->assertSame(1, $tokenCalls);

        // Second ListFungsi encounters error_code 100, refreshes token to token-v2, and succeeds transparently.
        $secondList = $client->listFunctions();
        $this->assertCount(2, $secondList['data']);
        $this->assertSame(2, $tokenCalls);
        $this->assertSame(3, $listCalls);
    }

    public function test_missing_credentials_throw_translated_feeder_exception(): void
    {
        Cache::flush();
        $settings = app(IntegrationSettings::class);
        $settings->feeder_base_url = 'http://feeder.test:3003/ws/sandbox2.php';
        $settings->feeder_username = null;
        $settings->feeder_password = null;
        $settings->save();

        $this->expectException(FeederException::class);

        app(NeoFeederClient::class)->getToken(true);
    }

    public function test_error_translator_maps_common_feeder_codes_bilingually(): void
    {
        $translator = app(FeederErrorTranslator::class);

        $enResult = $translator->translate('211', 'NIM sudah ada pada program studi ini', 'en');
        $idResult = $translator->translate('211', 'NIM sudah ada pada program studi ini', 'id');

        $this->assertSame('feeder_errors.codes.duplicate_nim', $enResult['translation_key']);
        $this->assertStringContainsString('Pull & Match UUIDs', $enResult['message']);
        $this->assertStringContainsString('Tarik & Cocokkan UUID', $idResult['message']);

        $lecturerError = $translator->translate('250', 'Penugasan dosen tidak ditemukan', 'id');
        $this->assertSame('feeder_errors.codes.lecturer_assignment_not_found', $lecturerError['translation_key']);
        $this->assertStringContainsString('penugasan aktif', $lecturerError['message']);
    }
}
