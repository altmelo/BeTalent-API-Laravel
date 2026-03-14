<?php

use App\Models\Gateway;
use App\Models\User;

describe('Gateway Management', function () {

    beforeEach(function () {
        $this->user    = User::factory()->create();
        $this->gateway = Gateway::factory()->create(['is_active' => true, 'priority' => 1]);
    });

    it('allows authenticated user to list gateways', function () {
        $response = $this->actingAs($this->user)
            ->getJson('/api/gateways');

        $response->assertStatus(200)
            ->assertJsonStructure([['id', 'name', 'is_active', 'priority']]);
    });

    it('denies unauthenticated access to gateways', function () {
        $response = $this->getJson('/api/gateways');

        $response->assertStatus(401);
    });

    it('allows authenticated user to toggle gateway status', function () {
        $response = $this->actingAs($this->user)
            ->patchJson("/api/gateways/{$this->gateway->id}/toggle");

        $response->assertStatus(200);
        expect($this->gateway->fresh()->is_active)->toBeFalse();
    });

    it('allows authenticated user to update gateway priority', function () {
        $response = $this->actingAs($this->user)
            ->patchJson("/api/gateways/{$this->gateway->id}/priority", ['priority' => 5]);

        $response->assertStatus(200);
        expect($this->gateway->fresh()->priority)->toBe(5);
    });

    it('validates priority is a positive integer', function () {
        $response = $this->actingAs($this->user)
            ->patchJson("/api/gateways/{$this->gateway->id}/priority", ['priority' => -1]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    });
});
