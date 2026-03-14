<?php

namespace App\Services\Gateways;

use App\Models\Gateway;

class GatewayManager
{
    /** @var array<string, class-string<GatewayInterface>> */
    private array $drivers = [
        'gateway1' => Gateway1Service::class,
        'gateway2' => Gateway2Service::class,
    ];

    /**
     * Attempt to charge through active gateways by priority order.
     * Falls back to next gateway on failure.
     *
     * @param  array  $data
     * @return array{gateway: Gateway, result: array}
     *
     * @throws GatewayException when all gateways fail
     */
    public function charge(array $data): array
    {
        $activeGateways = Gateway::active()->get();

        if ($activeGateways->isEmpty()) {
            throw new GatewayException('No active payment gateways available.');
        }

        $lastException = null;

        foreach ($activeGateways as $gateway) {
            $driver = $this->resolveDriver($gateway->name);

            if ($driver === null) {
                continue;
            }

            try {
                $result = $driver->charge($data);

                return [
                    'gateway' => $gateway,
                    'result'  => $result,
                ];
            } catch (GatewayException $e) {
                $lastException = $e;
                // Try next gateway
            }
        }

        throw $lastException ?? new GatewayException('All gateways failed to process the payment.');
    }

    /**
     * Refund a transaction using the gateway it was processed through.
     *
     * @throws GatewayException
     */
    public function refund(Gateway $gateway, string $externalId): void
    {
        $driver = $this->resolveDriver($gateway->name);

        if ($driver === null) {
            throw new GatewayException("Driver not found for gateway: {$gateway->name}");
        }

        $driver->refund($externalId);
    }

    /**
     * Resolve the gateway driver by name.
     */
    private function resolveDriver(string $gatewayName): ?GatewayInterface
    {
        $driverClass = $this->drivers[$gatewayName] ?? null;

        return $driverClass ? new $driverClass() : null;
    }

    /**
     * Register a new gateway driver (extensibility point).
     *
     * @param  string  $name
     * @param  class-string<GatewayInterface>  $driverClass
     */
    public function registerDriver(string $name, string $driverClass): void
    {
        $this->drivers[$name] = $driverClass;
    }
}
