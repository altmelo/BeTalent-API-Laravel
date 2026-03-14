<?php

use App\Models\Client;
use App\Models\Gateway;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Gateways\GatewayException;
use App\Services\Gateways\GatewayManager;

describe('Purchase', function () {

    beforeEach(function () {
        $this->gateway = Gateway::factory()->create(['name' => 'gateway1', 'is_active' => true, 'priority' => 1]);

        $this->validPayload = [
            'name'        => 'John Doe',
            'email'       => 'john@example.com',
            'amount'      => 10000,
            'card_number' => '5569000000006063',
            'cvv'         => '010',
        ];
    });

    it('processes a purchase successfully through first gateway', function () {
        $this->mock(GatewayManager::class)
            ->shouldReceive('charge')
            ->once()
            ->andReturn([
                'gateway' => $this->gateway,
                'result'  => [
                    'external_id'       => 'ext-123',
                    'status'            => 'paid',
                    'card_last_numbers' => '6063',
                ],
            ]);

        $response = $this->postJson('/api/purchase', $this->validPayload);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Payment processed successfully.')
            ->assertJsonPath('transaction.status', 'paid')
            ->assertJsonPath('transaction.amount', 10000);
    });

    it('creates client record on first purchase', function () {
        $this->mock(GatewayManager::class)
            ->shouldReceive('charge')
            ->andReturn([
                'gateway' => $this->gateway,
                'result'  => ['external_id' => 'ext-456', 'status' => 'paid', 'card_last_numbers' => '6063'],
            ]);

        $this->postJson('/api/purchase', $this->validPayload);

        expect(Client::where('email', 'john@example.com')->exists())->toBeTrue();
    });

    it('reuses existing client on subsequent purchases', function () {
        Client::factory()->create(['email' => 'john@example.com', 'name' => 'John Doe']);

        $this->mock(GatewayManager::class)
            ->shouldReceive('charge')
            ->andReturn([
                'gateway' => $this->gateway,
                'result'  => ['external_id' => 'ext-789', 'status' => 'paid', 'card_last_numbers' => '6063'],
            ]);

        $this->postJson('/api/purchase', $this->validPayload);

        expect(Client::where('email', 'john@example.com')->count())->toBe(1);
    });

    it('returns error when all gateways fail', function () {
        $this->mock(GatewayManager::class)
            ->shouldReceive('charge')
            ->once()
            ->andThrow(new GatewayException('All gateways failed to process the payment.'));

        $response = $this->postJson('/api/purchase', $this->validPayload);

        $response->assertStatus(422)
            ->assertJson(['message' => 'All gateways failed to process the payment.']);
    });

    it('validates required purchase fields', function () {
        $response = $this->postJson('/api/purchase', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'amount', 'card_number', 'cvv']);
    });

    it('validates card number is 16 digits', function () {
        $response = $this->postJson('/api/purchase', array_merge($this->validPayload, ['card_number' => '1234']));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['card_number']);
    });
});

describe('Refund', function () {

    beforeEach(function () {
        $gateway          = Gateway::factory()->create(['name' => 'gateway1']);
        $client           = Client::factory()->create();
        $this->transaction = Transaction::factory()->create([
            'gateway_id'  => $gateway->id,
            'client_id'   => $client->id,
            'status'      => 'paid',
            'external_id' => 'ext-ref-001',
        ]);
        $this->user = User::factory()->create();
    });

    it('allows authenticated user to refund a paid transaction', function () {
        $this->mock(GatewayManager::class)
            ->shouldReceive('refund')
            ->once();

        $response = $this->actingAs($this->user)
            ->postJson("/api/transactions/{$this->transaction->id}/refund");

        $response->assertStatus(200)
            ->assertJsonPath('transaction.status', 'refunded');
    });

    it('rejects refund without authentication', function () {
        $response = $this->postJson("/api/transactions/{$this->transaction->id}/refund");

        $response->assertStatus(401);
    });

    it('rejects refund of already refunded transaction', function () {
        $this->transaction->update(['status' => 'refunded']);

        $response = $this->actingAs($this->user)
            ->postJson("/api/transactions/{$this->transaction->id}/refund");

        $response->assertStatus(422)
            ->assertJson(['message' => 'Transaction already refunded.']);
    });
});
