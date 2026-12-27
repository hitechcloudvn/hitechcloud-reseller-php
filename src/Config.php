<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller;

use HiTechCloud\Reseller\Exception\ResellerException;

/**
 * Connection settings for one reseller account on my.hitechcloud.vn.
 *
 * Authentication: a personal access token (hbuat_...) is recommended. Email + password
 * (with an optional refresh token) is supported for accounts that cannot use tokens;
 * accounts protected by 2FA must use a token.
 */
final class Config
{
    public const PRODUCTION_URL = 'https://api.hitechcloud.vn/api';
    public const OTE_URL = 'https://ote.hitechcloud.vn/api';

    /** Payment method id of "pay from account balance" on my.hitechcloud.vn. */
    public const PAY_METHOD_BALANCE = 161;

    public function __construct(
        public readonly string $environment = 'production',
        public readonly ?string $token = null,
        public readonly ?string $username = null,
        public readonly ?string $password = null,
        public readonly ?string $refreshToken = null,
        public readonly ?int $payMethod = self::PAY_METHOD_BALANCE,
        public readonly bool $payWithCredit = true,
        public readonly float $timeout = 30.0,
        public readonly int $maxRetries = 2,
        public readonly string $userAgent = 'hitechcloud-reseller-php',
        public readonly ?string $baseUrl = null,
    ) {
        if (!in_array($environment, ['production', 'ote'], true)) {
            throw new ResellerException('Environment must be "production" or "ote".');
        }
        if (($token === null || $token === '') && ($username === null || $username === '')) {
            throw new ResellerException('Set an API token (hbuat_...) or a username and password.');
        }
    }

    /**
     * Build from a loose key/value array as stored by billing platforms.
     *
     * Recognised keys: environment|ote (bool), token, username, password, refresh_token,
     * pay_method, pay_with_credit, timeout, user_agent, base_url.
     *
     * @param array<string, mixed> $values
     */
    public static function fromArray(array $values): self
    {
        $env = (string) ($values['environment'] ?? '');
        if ($env === '') {
            $env = self::truthy($values['ote'] ?? false) ? 'ote' : 'production';
        }
        $payMethod = array_key_exists('pay_method', $values) ? $values['pay_method'] : self::PAY_METHOD_BALANCE;

        return new self(
            environment: $env,
            token: self::str($values['token'] ?? null),
            username: self::str($values['username'] ?? null),
            password: self::str($values['password'] ?? null),
            refreshToken: self::str($values['refresh_token'] ?? null),
            payMethod: ($payMethod === '' || $payMethod === null || $payMethod === false) ? null : (int) $payMethod,
            payWithCredit: self::truthy($values['pay_with_credit'] ?? true),
            timeout: (float) ($values['timeout'] ?? 30),
            userAgent: (string) ($values['user_agent'] ?? 'hitechcloud-reseller-php'),
            baseUrl: self::str($values['base_url'] ?? null),
        );
    }

    public function resolvedBaseUrl(): string
    {
        if ($this->baseUrl !== null && $this->baseUrl !== '') {
            return rtrim($this->baseUrl, '/');
        }

        return $this->environment === 'ote' ? self::OTE_URL : self::PRODUCTION_URL;
    }

    public function isOte(): bool
    {
        return $this->environment === 'ote';
    }

    private static function str(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $s = trim((string) $v);

        return $s === '' ? null : $s;
    }

    private static function truthy(mixed $v): bool
    {
        if (is_bool($v)) {
            return $v;
        }

        return in_array(strtolower(trim((string) $v)), ['1', 'true', 'yes', 'on'], true);
    }
}
