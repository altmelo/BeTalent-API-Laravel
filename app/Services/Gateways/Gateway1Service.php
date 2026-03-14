<?php

namespace App\Services\Gateways;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class Gateway1Service implements GatewayInterface
{
    private Client $client;
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('gateways.gateway1.base_url'), '/');
        $this->client = new Client(['base_uri' => $this->baseUrl, 'timeout' => 10]);
    }

    public function charge(array $data): array
    {
        try {
            $response = $this->client->post('/transactions', [
                'json' => [
                    'amount'     => $data['amount'],
                    'name'       => $data['name'],
                    'email'      => $data['email'],
                    'cardNumber' => $data['cardNumber'],
                    'cvv'        => $data['cvv'],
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
                ? json_decode($e->getResponse()->getBody()->getContents(), true)['message'] ?? 'Gateway 1 error'
                : 'Gateway 1 unavailable';

            throw new GatewayException($message);
        }
    }

    public function refund(string $externalId): void
    {
        try {
            $this->client->post("/transactions/{$externalId}/charge_back", [
                'headers' => $this->buildHeaders(),
            ]);
        } catch (RequestException $e) {
            $message = $e->hasResponse()
                ? json_decode($e->getResponse()->getBody()->getContents(), true)['message'] ?? 'Refund error on Gateway 1'
                : 'Gateway 1 unavailable';

            throw new GatewayException($message);
        }
    }

    private function buildHeaders(): array
    {
        return ['Accept' => 'application/json'];
    }
}
