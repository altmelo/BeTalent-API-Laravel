<?php

use App\Models\Gateway;
use App\Services\Gateways\GatewayException;
use App\Services\Gateways\GatewayInterface;
use App\Services\Gateways\GatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('GatewayManager', function () {

    it('charges through the first active gateway by priority', function () {
        $gateway = Gateway::factory()->create(['name' => 'gateway1', 'is_active' => true, 'priority' => 1]);
        Gateway::factory()->create(['name' => 'gateway2', 'is_active' => true, 'priority' => 2]);

        $mockDriver = Mockery::mock(GatewayInterface::class);
        $mockDriver->shouldReceive('charge')->once()->andReturn([
            'external_id'       => 'ext-001',
            'status'            => 'paid',
            'card_last_numbers' => '6063',
        ]);

        $manager = new class($mockDriver) extends GatewayManager {
            public function __construct(private GatewayInterface $driver) {}
            protected function resolveDriver(string $name): ?GatewayInterface {
                return $this->driver;
            }
        };

        $result = $manager->charge([
            'amount' => 1000, 'name' => 'Test', 'email' => 'test@test.com',
            'cardNumber' => '5569000000006063', 'cvv' => '010',
        ]);

        expect($result['gateway']->id)->toBe($gateway->id);
    });

    it('falls back to second gateway when first fails', function () {
        Gateway::factory()->create(['name' => 'gateway1', 'is_active' => true, 'priority' => 1]);
        $gateway2 = Gateway::factory()->create(['name' => 'gateway2', 'is_active' => true, 'priority' => 2]);

        $callCount = 0;
        $mockDriver = Mockery::mock(GatewayInterface::class);
        $mockDriver->shouldReceive('charge')->twice()->andReturnUsing(function () use (&$callCount) {
            $callCount++;
            if ($callCount === 1) {
                throw new GatewayException('Gateway 1 failed');
            }
            return ['external_id' => 'ext-002', 'status' => 'paid', 'card_last_numbers' => '6063'];
        });

        $manager = new class($mockDriver) extends GatewayManager {
            public function __construct(private GatewayInterface $driver) {}
            protected function resolveDriver(string $name): ?GatewayInterface {
                return $this->driver;
            }
        };

        $result = $manager->charge([
            'amount' => 1000, 'name' => 'Test', 'email' => 'test@test.com',
            'cardNumber' => '5569000000006063', 'cvv' => '010',
        ]);

        expect($result['gateway']->id)->toBe($gateway2->id);
    });

    it('throws exception when all gateways fail', function () {
        Gateway::factory()->create(['name' => 'gateway1', 'is_active' => true, 'priority' => 1]);

        $mockDriver = Mockery::mock(GatewayInterface::class);
        $mockDriver->shouldReceive('charge')->once()->andThrow(new GatewayException('Failed'));

        $manager = new class($mockDriver) extends GatewayManager {
            public function __construct(private GatewayInterface $driver) {}
            protected function resolveDriver(string $name): ?GatewayInterface {
                return $this->driver;
            }
        };

        expect(fn () => $manager->charge([
            'amount' => 1000, 'name' => 'Test', 'email' => 'test@test.com',
            'cardNumber' => '5569000000006063', 'cvv' => '010',
        ]))->toThrow(GatewayException::class);
    });

    it('throws exception when no gateways are active', function () {
        Gateway::factory()->create(['name' => 'gateway1', 'is_active' => false, 'priority' => 1]);

        $manager = new GatewayManager();

        expect(fn () => $manager->charge([
            'amount' => 1000, 'name' => 'Test', 'email' => 'test@test.com',
            'cardNumber' => '5569000000006063', 'cvv' => '010',
        ]))->toThrow(GatewayException::class, 'No active payment gateways available.');
    });
});
