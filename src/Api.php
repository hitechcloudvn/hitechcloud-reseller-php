<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller;

use HiTechCloud\Reseller\Exception\ApiException;
use HiTechCloud\SDK\HiTechCloud;
use HiTechCloud\SDK\HiTechCloudException;

/**
 * Thin layer over the official SDK (hitechcloud/sdk). It adds what billing modules need:
 * one error type, detection of HostBill-style {"error": [...]} bodies returned with HTTP 200,
 * and an environment flag. All HTTP work (auth, refresh, retries) stays in the SDK.
 */
class Api
{
    private HiTechCloud $sdk;

    public function __construct(private readonly Config $config, ?HiTechCloud $sdk = null)
    {
        $this->sdk = $sdk ?? ClientFactory::create($config);
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function sdk(): HiTechCloud
    {
        return $this->sdk;
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, mixed> $query
     * @return array<mixed>
     */
    public function call(string $method, string $path, ?array $body = null, array $query = []): array
    {
        try {
            $result = $this->sdk->request($method, '/' . ltrim($path, '/'), $body, $query);
        } catch (HiTechCloudException $e) {
            $data = $e->getData();
            throw new ApiException(self::message($e->getMessage(), is_array($data) ? $data : null), $e->getStatusCode(), is_array($data) ? $data : null, $e);
        }
        if (isset($result['error']) && $result['error'] !== [] && $result['error'] !== '' && empty($result['success'])) {
            throw new ApiException(self::message('API error', $result), 200, $result);
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $query
     * @return array<mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->call('GET', $path, null, $query);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<mixed>
     */
    public function post(string $path, array $body = []): array
    {
        return $this->call('POST', $path, $body);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<mixed>
     */
    public function put(string $path, array $body = []): array
    {
        return $this->call('PUT', $path, $body);
    }

    /** @return array<mixed> */
    public function delete(string $path): array
    {
        return $this->call('DELETE', $path);
    }

    /** Verify credentials: GET /details must answer without error. */
    public function testConnection(): bool
    {
        $this->get('details');

        return true;
    }

    /** @param array<mixed>|null $body */
    private static function message(string $fallback, ?array $body): string
    {
        if ($body === null) {
            return $fallback;
        }
        $parts = [];
        foreach (['error', 'info'] as $key) {
            foreach ((array) ($body[$key] ?? []) as $v) {
                if (is_scalar($v) && (string) $v !== '') {
                    $parts[] = (string) $v;
                }
            }
        }

        return $parts === [] ? $fallback : implode('; ', $parts);
    }
}
