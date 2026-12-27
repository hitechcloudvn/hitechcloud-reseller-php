<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Tests;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\ClientFactory;
use HiTechCloud\Reseller\Config;

/** Builds an Api backed by a Guzzle MockHandler and records every request. */
final class MockApi
{
    /** @var list<array{request: \Psr\Http\Message\RequestInterface}> */
    public array $history = [];
    public Api $api;

    /** @param list<array{0: int, 1: array<mixed>}> $responses */
    public function __construct(array $responses, array $config = [])
    {
        $mock = new MockHandler(array_map(
            static fn (array $r): Response => new Response($r[0], ['Content-Type' => 'application/json'], (string) json_encode($r[1])),
            $responses
        ));
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));
        $cfg = Config::fromArray($config + ['token' => 'hbuat_test', 'environment' => 'ote']);
        $this->api = new Api($cfg, ClientFactory::create($cfg, ['handler' => $stack, 'sleep' => static function (): void {
        }]));
    }

    /** @return list<string> "METHOD /path" of each request */
    public function calls(): array
    {
        return array_map(static function (array $h): string {
            $uri = $h['request']->getUri();

            return $h['request']->getMethod() . ' ' . preg_replace('#^/api#', '', $uri->getPath());
        }, $this->history);
    }

    /** @return array<mixed> */
    public function body(int $index): array
    {
        return (array) json_decode((string) $this->history[$index]['request']->getBody(), true);
    }
}
