<?php

declare(strict_types=1);

namespace professionalweb\IntegrationHub\SendData\Services;

use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use professionalweb\IntegrationHub\Connections\ConnectionNetwork;
use professionalweb\IntegrationHub\Connections\ExternalConnection;

class ConnectedRequest
{
    public static function url(ExternalConnection $connection, mixed $path): string
    {
        if (! is_string($path) || preg_match('/[\x00-\x20\x7f\\\\#]/', $path)
            || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i', $path)
            || in_array('..', explode('/', rawurldecode(explode('?', $path, 2)[0])), true)) {
            throw new DomainException('Укажите путь относительно базового URL подключения.');
        }

        return $path === '' ? $connection->endpoint : rtrim($connection->endpoint, '/').'/'.ltrim($path, '/');
    }

    public function send(array $options, ?string $owner, array $input): array
    {
        $connection = ExternalConnection::forStep($options['connection_id'], $owner, 'http');
        $url = self::url($connection, $options['path'] ?? '');
        $method = strtoupper($options['method'] ?? '');
        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new DomainException('Выберите метод HTTP-запроса.');
        }

        $client = Http::withoutRedirecting()->timeout(15)->connectTimeout(5)->withHeaders($connection->authHeaders())
            ->setHandler(app(ConnectionNetwork::class)->handler($connection));
        try {
            $response = $client->send($method, $url, [
                ($method === 'GET' ? 'query' : (($options['json'] ?? false) ? 'json' : 'form_params')) => $input,
            ]);
        } catch (ConnectionException) {
            throw new DomainException('Не удалось связаться с сервером подключения.');
        }
        if (! $response->successful()) {
            throw new DomainException("HTTP-запрос завершился с кодом {$response->status()}.", previous: new \Illuminate\Http\Client\RequestException($response));
        }

        return ['response' => $response->json() ?? $response->body()];
    }
}
