<?php

namespace EtsvThor\BifrostBridge\Tests\Feature;

use EtsvThor\BifrostBridge\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class LoginRedirectTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('bifrost.service.client_id', 'client-id');
        $app['config']->set('bifrost.service.client_secret', 'client-secret');
        $app['config']->set('bifrost.service.redirect', 'http://localhost/login/callback');
    }

    protected function intendedParameter(string $location): ?string
    {
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        return $query['intended'] ?? null;
    }

    #[Test]
    public function it_passes_a_valid_intended_value_to_bifrost(): void
    {
        $response = $this->get('/login?intended=register')->assertRedirect();

        $this->assertSame('register', $this->intendedParameter($response->headers->get('Location')));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidIntendedQueries(): array
    {
        return [
            'injection probe' => ['intended='.urlencode("register'INcwME<'\">LxSZFo")],
            'unknown value' => ['intended=foo'],
            'array' => ['intended[]=register'],
        ];
    }

    #[Test]
    #[DataProvider('invalidIntendedQueries')]
    public function it_falls_back_to_the_default_for_an_invalid_intended_value(string $query): void
    {
        $response = $this->get('/login?'.$query)->assertRedirect();

        $this->assertSame('login', $this->intendedParameter($response->headers->get('Location')));
    }
}
