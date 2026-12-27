<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller;

use HiTechCloud\SDK\HiTechCloud;

/** Builds an SDK client from a Config. */
final class ClientFactory
{
    public const VERSION = '0.1.0';

    /** @param array<string, mixed> $sdkOptions extra SDK options (e.g. a Guzzle handler for tests) */
    public static function create(Config $config, array $sdkOptions = []): HiTechCloud
    {
        $options = $sdkOptions + ['userAgent' => $config->userAgent . '/' . self::VERSION];
        if ($config->refreshToken !== null) {
            $options['refreshToken'] = $config->refreshToken;
        }

        return new HiTechCloud(
            baseUrl: $config->resolvedBaseUrl(),
            username: $config->token === null ? $config->username : null,
            password: $config->token === null ? $config->password : null,
            token: $config->token,
            timeout: $config->timeout,
            maxRetries: $config->maxRetries,
            options: $options,
        );
    }
}
