<?php

namespace App\Services\Gateways;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class Gateway2Service implements GatewayInterface
{
    private Client $client;
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('gateways.gateway2.base_url'), '/');
        $this->client = new Client(['base_uri' => $this->baseUrl, 'timeout' => 10]);
    }

    public function charge(array $data): array
    {
        try {
            $response = $this->client->post('/transacoes', [
                'json' => [
                    'valor'        => $data['amount'],
                    'nome'         => $data['name'],
                    'email'        => $data['email'],
                    'numeroCartao' => $data['cardNumber'],
                    'cvv'          => $data['cvv'],
                ],
                'headers' => $this->buildHeaders(),
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            return [
                'external_id'       => $body['id'],
                'status'            => 'paid',
                'card_last_numbers' => substr($data['cardNumber'], -4),
            ];
        } catch (RequestException $e) {
            $message = $e->hasResponse()
                ? json_decode($e->getResponse()->getBody()->getContents(), true)['message'] ?? 'Gateway 2 error'
                : 'Gateway 2 unavailable';

            throw new GatewayException($message);
        }
    }

    public function refund(string $externalId): void
    {
        try {
            $this->client->post('/transacoes/reembolso', [
                'json'    => ['id' => $externalId],
                'headers' => $this->buildHeaders(),
            ]);
        } catch (RequestException $e) {
            $message = $e->hasResponse()
                ? json_decode($e->getResponse()->getBody()->getContents(), true)['message'] ?? 'Refund error on Gateway 2'
                : 'Gateway 2 unavailable';

            throw new GatewayException($message);
        }
    }

    private function buildHeaders(): array
    {
        return ['Accept' => 'application/json'];
    }
}
