<?php

declare(strict_types=1);

namespace Nektria\Service;

use InvalidArgumentException;
use Nektria\Dto\Address;
use Nektria\Dto\Clock;
use Nektria\Dto\LocalClock;
use Nektria\Dto\Metadata;
use Nektria\Exception\RequestException;
use Nektria\Infrastructure\SharedUserV2Cache;
use Nektria\Util\Validate;
use Nektria\Util\ValidateEach;
use Nektria\Util\ValidateOpt;

use function array_map;

use const PHP_VERSION;

/**
 * RouteManager Admin API and common service endpoints. Collection endpoints return a JSON list.
 * LocalClock sends a local date or date and time without an offset. Clock sends an ISO 8601 timestamp with an offset.
 * Invalid order numbers and IDs raise InvalidArgumentException. HTTP errors raise RequestException.
 *
 * @phpstan-type RMAddress array{
 *     addressLine1: non-empty-string,
 *     addressLine2: string,
 *     city: string,
 *     countryCode: string<2, 2>,
 *     elevator: bool,
 *     latitude: latitude,
 *     longitude: longitude,
 *     postalCode: non-empty-string,
 * }
 *
 * @phpstan-type RMBox array{
 *     code: string,
 *     quantity: non-negative-int,
 * }
 *
 * @phpstan-type RMBoxInput array{code?: string|null, quantity?: non-negative-int|null}
 *
 * @phpstan-type RMDriver array{
 *     createdAt: string,
 *     id: uuid,
 *     identificationDocument: non-empty-string,
 *     lastCoordinates: list<array{latitude, longitude}>,
 *     latitude: latitude,
 *     longitude: longitude,
 *     metadata: array<string, mixed>,
 *     name: non-empty-string,
 *     phoneNumber: non-empty-string,
 *     positionUpdatedAt: string,
 *     providerId: uuid,
 *     updatedAt: string,
 *     warehouses: uuid[],
 * }
 *
 * @phpstan-type RMOrder array{
 *     address: RMAddress,
 *     area: non-empty-string,
 *     boxes: list<RMBox>,
 *     cost: non-negative-float,
 *     createdAt: string,
 *     deliveryComment: string,
 *     deliveryPictures: string[],
 *     driverCheatedWithDelivery: bool|null,
 *     deliveryCheatedReasons: string[],
 *     finishedAt: string|null,
 *     id: uuid,
 *     isReturnal: bool,
 *     lastDriverCoordinates: list<array{latitude, longitude}>,
 *     localFinishedAt: string|null,
 *     localProxyAssignedAt: string|null,
 *     localStatusUpdatedAt: string,
 *     metadata: RMOrderMetadata,
 *     note: string,
 *     orderNumber: non-empty-string,
 *     paid: non-negative-float,
 *     pickingShiftId: uuid|null,
 *     pickingShiftName: non-empty-string|null,
 *     productLines: non-negative-int,
 *     products: list<RMProduct>,
 *     proxyAssignedAt: string|null,
 *     routeId: uuid|null,
 *     routeName: non-empty-string|null,
 *     shopper: RMShopper|null,
 *     status: RMOrderStatus,
 *     statusUpdatedAt: string,
 *     stepId: uuid|null,
 *     tags: non-empty-string[],
 *     tenantId: uuid,
 *     timeRange: RMTimeRange,
 *     type: 'ORDER'|'EXPRESS_ORDER',
 *     updatedAt: string,
 *     warehouseId: uuid|null,
 *     weight: non-negative-int,
 * }
 *
 * @phpstan-type RMOrderMetadata array<string, mixed>
 *
 * @phpstan-type RMOrderStatus (
 *     'blocked'|'canceled'|'cancelled'|'created'|'delivered'|'go'|'in'|'incidence'|'outForDelivery'|
 *     'prepared'|'undelivered'|'undelivered_ca'|'undelivered_dd'|'undelivered_rc'
 * )
 *
 * @phpstan-type RMPickingShift array{
 *     closesAt: string,
 *     connectivities: array{pickingShift: non-negative-int, route: non-negative-int, timeWindow: non-negative-int},
 *     costPerOrder: float,
 *     createdAt: string,
 *     date: string,
 *     globalConnectivity: non-negative-int,
 *     id: uuid,
 *     name: non-empty-string,
 *     pickingShiftCode: string,
 *     priority: non-negative-int,
 *     routeConnectivity: non-negative-int,
 *     slotConnectivity: non-negative-int,
 *     status: RMPickingShiftStatus,
 *     tags: non-empty-string[],
 *     timeWindows: list<RMTimeWindow>,
 *     totalBlockedOrders: non-negative-int,
 *     totalCancelledOrders: non-negative-int,
 *     totalCreatedOrders: non-negative-int,
 *     totalDeliveredOrders: non-negative-int,
 *     totalGoOrders: non-negative-int,
 *     totalInOrders: non-negative-int,
 *     totalIncidenceOrders: non-negative-int,
 *     totalOrders: non-negative-int,
 *     totalOutForDeliveryOrders: non-negative-int,
 *     totalPreparedOrders: non-negative-int,
 *     totalRoutes: non-negative-int,
 *     totalTrucks: non-negative-int|null,
 *     totalUndeliveredOrders: non-negative-int,
 *     totalUnnassignedOrders: non-negative-int,
 *     updatedAt: string,
 *     warehouseId: uuid,
 * }
 *
 * @phpstan-type RMPickingShiftPlanning array{
 *     id: uuid,
 *     ordersWithoutRoute: list<RMOrder>,
 *     routes: list<RMRoute>,
 *     transportCostSmartChecks: list<array{type: non-empty-string, message: string}>,
 * }
 *
 * @phpstan-type RMPickingShiftStatus 'open'|'closed'|'sent'|'blocked'
 *
 * @phpstan-type RMPing array{response: 'pong'}
 *
 * @phpstan-type RMProduct array{
 *     code: non-empty-string,
 *     name: non-empty-string,
 *     weight: non-negative-int,
 *     quantity: non-negative-int,
 * }
 *
 * @phpstan-type RMProductInput array{
 *     number?: string|null,
 *     code?: string|null,
 *     name?: string|null,
 *     weight?: non-negative-int|null,
 *     quantity?: non-negative-int|null,
 * }
 *
 * @phpstan-type RMRoute array{
 *     cost: float,
 *     createdAt: string,
 *     driver: RMDriver|null,
 *     driverId: uuid|null,
 *     driverArrivedAtWarehouseAt: string|null,
 *     executionWindow: RMTimeRange,
 *     executionWindowEndTime: string,
 *     executionWindowStartTime: string,
 *     expectedWindowStartTime: string,
 *     expectedWindowEndTime: string,
 *     id: uuid,
 *     lastUpdated: string,
 *     name: non-empty-string,
 *     metadata: array<string, mixed>,
 *     pickingShiftId: uuid,
 *     pickingShiftTags: non-empty-string[],
 *     providerId: uuid|null,
 *     stagingArea: non-empty-string|null,
 *     steps: list<RMStep>,
 *     totalDistance: non-negative-int,
 *     totalTravelTime: non-negative-int,
 *     type: string,
 *     updatedAt: string,
 *     vehicle: RMVehicle|null,
 *     vehicleId: uuid|null,
 *     warehouseId: uuid,
 * }
 *
 * @phpstan-type RMShopper array{
 *     createdAt: string,
 *     delayScore: non-negative-int,
 *     id: uuid,
 *     name: string,
 *     phone: string,
 *     shopperCode: non-empty-string,
 *     tenantId: uuid,
 *     updatedAt: string,
 * }
 *
 * @phpstan-type RMShopperInput array{
 *     name?: non-empty-string|null,
 *     phoneNumber?: non-empty-string|null,
 *     shopperCode?: non-empty-string|null,
 * }
 *
 * @phpstan-type RMStep array{
 *     createdAt: string,
 *     deliveredAt: string|null,
 *     deliveryTime: non-negative-int,
 *     distance: non-negative-int,
 *     estimatedDelivery: string,
 *     id: uuid,
 *     localDeliveredAt: string|null,
 *     localEstimatedDelivery: string,
 *     localOriginalEstimatedDelivery: string,
 *     orders: list<RMOrder>,
 *     originalEstimatedDelivery: string,
 *     parkingTime: non-negative-int,
 *     pickingShiftId: uuid,
 *     position: non-negative-int,
 *     travelTime: non-negative-int,
 *     type: string,
 *     updatedAt: string,
 *     waitingTime: non-negative-int,
 *     warehouseId: uuid,
 * }
 *
 * @phpstan-type RMTimeRange array{endTime: string, startTime: string}
 *
 * @phpstan-type RMTimeWindow array{
 *     areas: non-empty-string[],
 *     createdAt: string,
 *     endTime: string,
 *     id: uuid,
 *     pickingShiftId: uuid,
 *     startTime: string,
 *     updatedAt: string,
 *     warehouseId: uuid,
 * }
 *
 * @phpstan-type RMTravelMode 'walking'|'cycling'|'driving'
 *
 * @phpstan-type RMVehicle array{
 *     code: string,
 *     createdAt: string,
 *     id: uuid,
 *     name: non-empty-string,
 *     providerId: uuid,
 *     type: string,
 *     updatedAt: string,
 *     warehouseId: uuid,
 * }
 *
 * @phpstan-type RMVersion array{
 *     builtAt?: string,
 *     createdAt?: string,
 *     env?: string,
 *     hash: string,
 *     migration: string|null,
 *     php?: string,
 *     project: string,
 *     type: string,
 *     version: string,
 * }
 *
 * @phpstan-type RMWarehouse array{
 *     address: RMAddress,
 *     createdAt: string,
 *     enabled: bool,
 *     expressOrdersNotificationEmails: string[]|null,
 *     id: uuid,
 *     isochroneContourSizes: int[]|null,
 *     lastPickingShift: non-empty-string|null,
 *     metadata: RMWarehouseMetadata,
 *     name: non-empty-string,
 *     pshiftRoutesNotificationEmails: non-empty-string[]|null,
 *     reload: bool,
 *     returnToWarehouse: bool,
 *     routingTips: string|null,
 *     sendToTenantAtPickingShiftClosesAt: bool,
 *     smartCheckTransportCostEnabled: bool,
 *     timezone: non-empty-string,
 *     transportCostGoal: non-negative-float,
 *     transportCostGoalTolerance: non-negative-int,
 *     travelMode: RMTravelMode,
 *     updatedAt: string,
 *     urlCallbacks: string|null,
 *     warehouseCode: string|null,
 * }
 *
 * @phpstan-type RMWarehouseMetadata array{
 *     callbackUrl?: string|null,
 *     estimatedDeliveryRefresh?: int|null,
 *     expressOrdersNotificationEmails?: non-empty-string[]|null,
 *     isochroneContourSizes?: int[],
 *     pshiftRoutesNotificationEmails?: non-empty-string[],
 *     routeRangeCosts?: array<string, float[]>,
 *     routingTips?: string,
 *     ...
 * }
 */
readonly class RoutemanagerClient extends AbstractService
{
    public function __construct(
        protected SharedUserV2Cache $sharedUserCache,
        private string $routemanagerHost,
    ) {
        parent::__construct();
    }

    /**
     * @param uuid $driverId
     */
    public function deleteDriver(string $driverId): void
    {
        self::validateIds($driverId);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->delete(
            "{$this->routemanagerHost}/api/admin/drivers/{$driverId}",
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string $orderNumber
     */
    public function deleteOrder(string $orderNumber): void
    {
        $orderNumber = self::encodeOrderNumber($orderNumber);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->delete(
            "{$this->routemanagerHost}/api/admin/orders/{$orderNumber}",
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $pickingShiftId
     */
    public function deletePickingShift(string $pickingShiftId): void
    {
        self::validateIds($pickingShiftId);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->delete(
            "{$this->routemanagerHost}/api/admin/picking-shifts/{$pickingShiftId}",
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $timeWindowId
     */
    public function deleteTimeWindow(string $timeWindowId): void
    {
        self::validateIds($timeWindowId);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->delete(
            "{$this->routemanagerHost}/api/admin/time-windows/{$timeWindowId}",
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $trafficChiefId
     */
    public function deleteTrafficChief(string $trafficChiefId): void
    {
        self::validateIds($trafficChiefId);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->delete(
            "{$this->routemanagerHost}/api/admin/traffic-chiefs/{$trafficChiefId}",
            headers: $this->getHeaders(),
        );
    }

    /**
     * Calculates bills for warehouses without bills for the given local date.
     */
    public function executeCalculateRouteBillsByDate(LocalClock $date): void
    {
        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->patch(
            "{$this->routemanagerHost}/api/admin/route-bills/calculate",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * If no order numbers match, RouteManager uses the shift's non-cancelled orders.
     *
     * @param uuid $routeId
     * @param uuid $pickingShiftId
     * @param non-empty-string[] $orderNumbers external order numbers without commas
     */
    public function executeGenerateRoutesFromOrderNumbers(
        string $routeId,
        string $pickingShiftId,
        array $orderNumbers = [],
    ): void {
        self::validateIds($routeId, $pickingShiftId);
        self::validateList($orderNumbers);
        foreach ($orderNumbers as $orderNumber) {
            if (str_contains($orderNumber, ',')) {
                throw new InvalidArgumentException('Order numbers in orderList cannot contain commas.');
            }
        }

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->patch(
            "{$this->routemanagerHost}/api/admin/routes/{$routeId}/generate",
            data: [
                'pickingShiftId' => $pickingShiftId,
                'orderList' => implode(',', $orderNumbers),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string $orderNumber
     * @param Clock|null $at defaults to the current time
     * @throws RequestException
     */
    public function executeRecordOrderProxyAssignmentTime(string $orderNumber, ?Clock $at = null): void
    {
        $orderNumber = self::encodeOrderNumber($orderNumber);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->patch(
            "{$this->routemanagerHost}/api/admin/orders/{$orderNumber}/check-proxy-assignation",
            data: [
                'at' => ($at ?? Clock::now())->iso8601String(),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string $orderNumber
     * @param latitude $latitude
     * @param longitude $longitude
     */
    public function executeSaveDriverCoordinatesFromOrder(
        string $orderNumber,
        float $latitude,
        float $longitude,
        Clock $at,
    ): void {
        $orderNumber = self::encodeOrderNumber($orderNumber);
        self::validateCoordinates($latitude, $longitude);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->patch(
            "{$this->routemanagerHost}/api/admin/orders/{$orderNumber}/save-driver-coordinates",
            data: [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'at' => $at->iso8601String(),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Updates every address in RouteManager, across all tenants.
     */
    public function executeSetAllAddressTimezonesToMadrid(): void
    {
        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->patch(
            "{$this->routemanagerHost}/api/admin/tools/fix-timezone",
            headers: $this->getHeaders(),
        );
    }

    /**
     * Triggers a server error to test error reporting.
     *
     * @throws RequestException
     */
    public function executeThrowTestError(): void
    {
        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->patch(
            "{$this->routemanagerHost}/api/admin/tools/throw",
            headers: $this->getHeaders(),
        );
    }

    /**
     * @return list<RMDriver>
     */
    public function getAllDrivers(): array
    {
        if ($this->contextService()->isTest()) {
            return [];
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/drivers",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @return list<RMWarehouse>
     */
    public function getAllWarehouses(): array
    {
        if ($this->contextService()->isTest()) {
            return [];
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/warehouses",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $driverId
     * @return RMDriver
     */
    public function getDriver(string $driverId): array
    {
        self::validateIds($driverId);

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/drivers/{$driverId}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return list<RMDriver>
     */
    public function getDriversByWarehouse(string $warehouseId): array
    {
        self::validateIds($warehouseId);

        if ($this->contextService()->isTest()) {
            return [];
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/warehouses/{$warehouseId}/drivers",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param non-empty-string $orderNumber
     * @return RMOrder
     */
    public function getOrder(string $orderNumber): array
    {
        $orderNumber = self::encodeOrderNumber($orderNumber);

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/orders/{$orderNumber}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $pickingShiftId
     * @return list<RMOrder>
     */
    public function getOrdersByPickingShift(string $pickingShiftId): array
    {
        self::validateIds($pickingShiftId);

        if ($this->contextService()->isTest()) {
            return [];
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/picking-shifts/{$pickingShiftId}/orders",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return list<RMOrder>
     */
    public function getOrdersByWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        self::validateIds($warehouseId);

        if ($this->contextService()->isTest()) {
            return [];
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/warehouses/{$warehouseId}/orders",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $pickingShiftId
     * @return RMPickingShift
     */
    public function getPickingShift(string $pickingShiftId): array
    {
        self::validateIds($pickingShiftId);

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/picking-shifts/{$pickingShiftId}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $pickingShiftId
     * @return RMPickingShiftPlanning
     */
    public function getPickingShiftPlanning(string $pickingShiftId): array
    {
        self::validateIds($pickingShiftId);

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/picking-shifts/{$pickingShiftId}/planning",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return list<RMPickingShift>
     */
    public function getPickingShiftsByWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        self::validateIds($warehouseId);

        if ($this->contextService()->isTest()) {
            return [];
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/warehouses/{$warehouseId}/picking-shifts",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Returns RouteManager build and migration details. Some deployments use createdAt instead of builtAt.
     *
     * @param bool $php include the server's PHP version
     * @return ($php is true ? RMVersion&array{env: string, php: string, ...} : RMVersion&array{env: string, ...})
     */
    public function getProjectVersion(bool $php = false): array
    {
        if ($this->contextService()->isTest()) {
            $version = [
                'builtAt' => Clock::now()->dateTimeString('Europe/Madrid'),
                'env' => ContextService::TEST,
                'hash' => '',
                'migration' => null,
                'project' => 'routemanager',
                'type' => 'Development',
                'version' => '',
            ];
            if ($php) {
                $version['php'] = PHP_VERSION;
            }

            return $version;
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/version",
            data: $php ? ['php' => true] : [],
        )->json();
    }

    /**
     * @param uuid $routeId
     * @return RMRoute
     */
    public function getRoute(string $routeId): array
    {
        self::validateIds($routeId);

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/routes/{$routeId}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $pickingShiftId
     * @return list<RMRoute>
     */
    public function getRoutesByPickingShift(string $pickingShiftId): array
    {
        self::validateIds($pickingShiftId);

        if ($this->contextService()->isTest()) {
            return [];
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/picking-shifts/{$pickingShiftId}/routes",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return list<RMRoute>
     */
    public function getRoutesByWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        self::validateIds($warehouseId);

        if ($this->contextService()->isTest()) {
            return [];
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/warehouses/{$warehouseId}/routes",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $vehicleId
     * @return RMVehicle
     */
    public function getVehicle(string $vehicleId): array
    {
        self::validateIds($vehicleId);

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/vehicles/{$vehicleId}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return list<RMVehicle>
     */
    public function getVehiclesByWarehouse(string $warehouseId): array
    {
        self::validateIds($warehouseId);

        if ($this->contextService()->isTest()) {
            return [];
        }

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/warehouses/{$warehouseId}/vehicles",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return RMWarehouse
     */
    public function getWarehouse(string $warehouseId): array
    {
        self::validateIds($warehouseId);

        return $this->requestClient()->get(
            "{$this->routemanagerHost}/api/admin/warehouses/{$warehouseId}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @return RMPing
     */
    public function ping(): array
    {
        if ($this->contextService()->isTest()) {
            return ['response' => 'pong'];
        }

        return $this->requestClient()->get("{$this->routemanagerHost}/ping")->json();
    }

    /**
     * @param uuid $driverId
     * @param uuid|null $providerId
     * @param non-empty-string|null $name
     * @param non-empty-string|null $identificationDocument
     * @param non-empty-string|null $phoneNumber
     * @param uuid[]|null $warehouses
     */
    public function saveDriver(
        string $driverId,
        ?string $providerId = null,
        ?string $name = null,
        ?string $identificationDocument = null,
        ?string $phoneNumber = null,
        ?array $warehouses = null,
        ?Metadata $metadata = null,
    ): void {
        self::validateIds($driverId, $providerId);
        ValidateEach::uuid4($warehouses ?? []);
        self::validateStrings($name, $phoneNumber, $identificationDocument);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/drivers/{$driverId}",
            data: [
                'identificationDocument' => $identificationDocument,
                'metadata' => $metadata?->data(null),
                'name' => $name,
                'phoneNumber' => $phoneNumber,
                'providerId' => $providerId,
                'warehouses' => self::optionalList($warehouses),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $driverId
     * @param latitude $latitude
     * @param longitude $longitude
     */
    public function saveDriverCoordinates(
        string $driverId,
        float $latitude,
        float $longitude,
        Clock $at,
    ): void {
        self::validateIds($driverId);
        self::validateCoordinates($latitude, $longitude);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/drivers/{$driverId}/coordinates",
            data: [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'at' => $at->iso8601String(),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Creating an order requires an address, area, start time and end time.
     * Use saveOrderStatus() to update the delivery comment.
     * Pass an empty list to clear products or boxes and null to keep the existing list.
     *
     * @param non-empty-string $orderNumber
     * @param uuid|null $warehouseId
     * @param uuid|null $pickingShiftId
     * @param RMShopperInput|null $shopper send phoneNumber for the phone field in the response
     * @param non-empty-string|null $area
     * @param RMOrderStatus|null $status
     * @param non-negative-int|null $weight
     * @param non-negative-int|null $productLines
     * @param non-negative-float|null $cost
     * @param non-negative-float|null $paid
     * @param non-empty-string[]|null $tags
     * @param RMProductInput[]|null $products number takes precedence over the response field code
     * @param RMBoxInput[]|null $boxes
     */
    public function saveOrder(
        string $orderNumber,
        ?string $warehouseId = null,
        ?string $pickingShiftId = null,
        ?array $shopper = null,
        ?Address $address = null,
        ?string $area = null,
        ?LocalClock $startTime = null,
        ?LocalClock $endTime = null,
        ?string $status = null,
        ?int $weight = null,
        ?int $productLines = null,
        ?float $cost = null,
        ?float $paid = null,
        ?bool $returnal = null,
        ?array $tags = null,
        ?array $products = null,
        ?array $boxes = null,
        ?string $note = null,
        ?Metadata $metadata = null,
    ): void {
        $orderNumber = self::encodeOrderNumber($orderNumber);
        self::validateIds($warehouseId, $pickingShiftId);
        self::validateList($tags ?? []);
        self::validateOrderStatus($status);
        if ($startTime !== null && $endTime !== null) {
            Validate::timeRange($startTime, $endTime);
        }
        self::validateStrings(
            $area,
            $address?->addressLine1,
            $address?->postalCode,
            $address?->city,
            $shopper['name'] ?? null,
            $shopper['shopperCode'] ?? null,
            $shopper['phoneNumber'] ?? null,
        );
        foreach ($products ?? [] as $product) {
            self::validateQuantities($product['quantity'] ?? null, $product['weight'] ?? null);
        }
        foreach ($boxes ?? [] as $box) {
            self::validateQuantities($box['quantity'] ?? null);
        }
        self::validateQuantities($weight, $productLines, $cost, $paid);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/orders/{$orderNumber}",
            data: [
                'address' => $address?->data(null),
                'area' => $area,
                'boxes' => self::optionalList($boxes),
                'cost' => $cost,
                'endTime' => $endTime?->dateTimeString(),
                'metadata' => $metadata?->data(null),
                'note' => $note,
                'paid' => $paid,
                'pickingShiftId' => $pickingShiftId,
                'productLines' => $productLines,
                'products' => $products === null ? null : array_map(static fn (array $product): array => [
                    'number' => $product['number'] ?? $product['code'] ?? null,
                    'name' => $product['name'] ?? null,
                    'quantity' => $product['quantity'] ?? null,
                    'weight' => $product['weight'] ?? null,
                ], array_values($products)),
                'returnal' => $returnal,
                'shopper' => $shopper,
                'startTime' => $startTime?->dateTimeString(),
                'status' => $status,
                'tags' => self::optionalList($tags),
                'warehouseId' => $warehouseId,
                'weight' => $weight,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Replaces the order's boxes. Each entry requires both code and quantity.
     *
     * @param non-empty-string $orderNumber
     * @param RMBox[] $boxes
     */
    public function saveOrderBoxes(string $orderNumber, array $boxes): void
    {
        $orderNumber = self::encodeOrderNumber($orderNumber);
        foreach ($boxes as $box) {
            self::validateQuantities($box['quantity']);
        }

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/orders/{$orderNumber}/boxes",
            data: [
                'boxes' => array_values($boxes),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string $orderNumber
     * @param RMOrderStatus $status
     * @param Clock|null $updatedAt defaults to the server's current time
     */
    public function saveOrderStatus(
        string $orderNumber,
        string $status,
        ?Clock $updatedAt = null,
        ?string $deliveryComment = null,
    ): void {
        $orderNumber = self::encodeOrderNumber($orderNumber);
        self::validateOrderStatus($status);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/orders/{$orderNumber}/status",
            data: [
                'status' => $status,
                'deliveryComment' => $deliveryComment,
                'updatedAt' => $updatedAt?->iso8601String(),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Both $date and $closesAt are required. Creating a shift also requires $warehouseId and $name.
     * Use savePickingShiftStatus() for status-only updates.
     *
     * @param uuid $pickingShiftId
     * @param uuid|null $warehouseId
     * @param non-empty-string|null $name
     * @param RMPickingShiftStatus|null $status
     * @param non-empty-string[]|null $tags
     * @param non-negative-int|null $trucksAmount
     * @param non-negative-int|null $priority
     */
    public function savePickingShift(
        string $pickingShiftId,
        LocalClock $date,
        LocalClock $closesAt,
        ?string $warehouseId = null,
        ?string $name = null,
        ?string $pickingShiftCode = null,
        ?string $status = null,
        ?array $tags = null,
        ?int $trucksAmount = null,
        ?int $priority = null,
    ): void {
        self::validateIds($pickingShiftId, $warehouseId);
        self::validateList($tags ?? []);
        ValidateOpt::inStringList($status, ['open', 'closed', 'sent', 'blocked']);
        self::validateStrings($name);
        self::validateQuantities($trucksAmount, $priority);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/picking-shifts/{$pickingShiftId}",
            data: [
                'name' => $name,
                'pickingShiftCode' => $pickingShiftCode,
                'status' => $status,
                'date' => $date->dateString(),
                'closesAt' => $closesAt->dateTimeString(),
                'warehouseId' => $warehouseId,
                'tags' => self::optionalList($tags),
                'trucksAmount' => $trucksAmount,
                'priority' => $priority,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $pickingShiftId
     * @param RMPickingShiftStatus $status
     */
    public function savePickingShiftStatus(string $pickingShiftId, string $status): void
    {
        self::validateIds($pickingShiftId);
        ValidateOpt::inStringList($status, ['open', 'closed', 'sent', 'blocked']);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/picking-shifts/{$pickingShiftId}/status",
            data: [
                'status' => $status,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Creating a route requires $pickingShiftId and $name.
     * Pass null to keep the itinerary or an empty list to remove all stops.
     *
     * @param uuid $routeId
     * @param non-empty-string|null $name
     * @param uuid|null $pickingShiftId
     * @param array{orders: non-empty-string[]}[]|null $itinerary order numbers grouped by stop
     * @param non-empty-string|null $platform returned as stagingArea
     * @param uuid|null $providerId
     * @param uuid|null $driverId
     * @param uuid|null $vehicleId
     */
    public function saveRoute(
        string $routeId,
        ?string $name = null,
        ?string $pickingShiftId = null,
        ?array $itinerary = null,
        ?string $platform = null,
        ?Metadata $metadata = null,
        ?string $providerId = null,
        ?string $driverId = null,
        ?string $vehicleId = null,
    ): void {
        self::validateIds($routeId, $pickingShiftId, $providerId, $driverId, $vehicleId);
        foreach ($itinerary ?? [] as $step) {
            self::validateList($step['orders']);
        }
        self::validateStrings($name, $platform);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/routes/{$routeId}",
            data: [
                'name' => $name,
                'pickingShiftId' => $pickingShiftId,
                'providerId' => $providerId,
                'driverId' => $driverId,
                'vehicleId' => $vehicleId,
                'itinerary' => $itinerary === null ? null : array_map(
                    static fn (array $step): array => ['orders' => array_values($step['orders'])],
                    array_values($itinerary),
                ),
                'platform' => $platform,
                'metadata' => $metadata?->data(null),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $routeId
     * @param uuid $driverId
     */
    public function saveRouteDriver(string $routeId, string $driverId): void
    {
        self::validateIds($routeId, $driverId);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/routes/{$routeId}/driver",
            data: [
                'driverId' => $driverId,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $routeId
     * @param non-empty-string $name
     */
    public function saveRouteName(string $routeId, string $name): void
    {
        self::validateIds($routeId);
        self::validateStrings($name);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/routes/{$routeId}/name",
            data: [
                'name' => $name,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Both local times must fall on the same day as the picking shift.
     *
     * @param uuid $timeWindowId
     * @param uuid $pickingShiftId
     * @param non-empty-string[] $areas
     */
    public function saveTimeWindow(
        string $timeWindowId,
        string $pickingShiftId,
        LocalClock $startTime,
        LocalClock $endTime,
        array $areas,
    ): void {
        self::validateIds($timeWindowId, $pickingShiftId);
        self::validateList($areas);
        Validate::timeRange($startTime, $endTime);
        Validate::sameDay($startTime, $endTime);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/time-windows/{$timeWindowId}",
            data: [
                'startTime' => $startTime->dateTimeString(),
                'endTime' => $endTime->dateTimeString(),
                'areas' => array_values($areas),
                'pickingShiftId' => $pickingShiftId,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Creating a traffic chief requires $warehouses and $name.
     *
     * @param uuid $trafficChiefId
     * @param uuid[]|null $warehouses
     * @param non-empty-string|null $name
     * @param uuid|null $providerId
     */
    public function saveTrafficChief(
        string $trafficChiefId,
        ?array $warehouses = null,
        ?string $name = null,
        ?string $providerId = null,
    ): void {
        self::validateIds($trafficChiefId, $providerId);
        ValidateEach::uuid4($warehouses ?? []);
        self::validateStrings($name);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/traffic-chiefs/{$trafficChiefId}",
            data: [
                'providerId' => $providerId,
                'warehouses' => self::optionalList($warehouses),
                'name' => $name,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Creating a warehouse requires $name, $address and $timezone.
     *
     * @param uuid $warehouseId
     * @param non-empty-string|null $name
     * @param non-negative-float|null $transportCostGoal
     * @param non-negative-int|null $transportCostGoalTolerance
     * @param RMTravelMode|null $travelMode
     * @param non-empty-string|null $timezone
     */
    public function saveWarehouse(
        string $warehouseId,
        ?string $name = null,
        ?string $warehouseCode = null,
        ?Address $address = null,
        ?string $timezone = null,
        ?Metadata $metadata = null,
        ?bool $reload = null,
        ?bool $returnToWarehouse = null,
        ?bool $sendRoutesToTenantAtPickingShiftClosesAt = null,
        ?bool $smartCheckTransportCostEnabled = null,
        ?float $transportCostGoal = null,
        ?int $transportCostGoalTolerance = null,
        ?string $travelMode = null,
    ): void {
        self::validateIds($warehouseId);
        ValidateOpt::timezone($timezone);
        ValidateOpt::inStringList($travelMode, ['walking', 'cycling', 'driving']);
        self::validateStrings($name);
        self::validateQuantities($transportCostGoal, $transportCostGoalTolerance);

        if ($this->contextService()->isTest()) {
            return;
        }

        $this->requestClient()->put(
            "{$this->routemanagerHost}/api/admin/warehouses/{$warehouseId}",
            data: [
                'name' => $name,
                'warehouseCode' => $warehouseCode,
                'address' => $address?->data(null),
                'timezone' => $timezone,
                'metadata' => $metadata?->data(null),
                'reload' => $reload,
                'returnToWarehouse' => $returnToWarehouse,
                'sendRoutesToTenantAtPickingShiftClosesAt' => $sendRoutesToTenantAtPickingShiftClosesAt,
                'smartCheckTransportCostEnabled' => $smartCheckTransportCostEnabled,
                'transportCostGoal' => $transportCostGoal,
                'transportCostGoalTolerance' => $transportCostGoalTolerance,
                'travelMode' => $travelMode,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Short form of getProjectVersion(). Older clients may omit the environment.
     *
     * @return RMVersion
     */
    public function version(): array
    {
        return $this->getProjectVersion();
    }

    /**
     * @return array<string, string>
     */
    protected function getHeaders(): array
    {
        $tenantId = $this->contextService()->getExtra('tenantId') ?? 'none';
        $apiKey =
            $this->sharedUserCache->read("SYSTEM_{$tenantId}")->apiKey ??
            $this->sharedUserCache->read("ADMIN_{$tenantId}")->apiKey ??
            'none';

        return [
            'Accept' => 'application/json',
            'Content-type' => 'application/json',
            'X-Api-Id' => $apiKey,
            'X-Nektria-App' => 'routemanager',
            'X-Trace' => $this->contextService()->traceId(),
            'X-Origin' => $this->contextService()->project(),
        ];
    }

    /** @return non-empty-string */
    private static function encodeOrderNumber(string $orderNumber): string
    {
        Validate::notEmpty($orderNumber);

        return rawurlencode($orderNumber);
    }

    /**
     * Admin reads consecutive indexes. Null leaves the field unchanged and [] clears it.
     *
     * @template T
     * @param T[]|null $values
     * @return list<T>|null
     */
    private static function optionalList(?array $values): ?array
    {
        return $values === null ? null : array_values($values);
    }

    private static function validateCoordinates(float $latitude, float $longitude): void
    {
        Validate::latitude($latitude);
        Validate::longitude($longitude);
    }

    private static function validateIds(?string ...$ids): void
    {
        foreach ($ids as $id) {
            ValidateOpt::uuid4($id);
        }
    }

    /** @param string[] $values */
    private static function validateList(array $values): void
    {
        ValidateEach::notEmpty($values);
    }

    private static function validateOrderStatus(?string $status): void
    {
        ValidateOpt::inStringList($status, [
            'blocked', 'canceled', 'cancelled', 'created', 'delivered', 'go', 'in', 'incidence', 'outForDelivery',
            'prepared', 'undelivered', 'undelivered_ca', 'undelivered_dd', 'undelivered_rc',
        ]);
    }

    private static function validateQuantities(int | float | null ...$values): void
    {
        foreach ($values as $value) {
            if ($value !== null && !is_finite($value)) {
                throw new InvalidArgumentException('Expected a finite number.');
            }
            ValidateOpt::naturalNumber($value);
        }
    }

    private static function validateStrings(?string ...$values): void
    {
        foreach ($values as $value) {
            ValidateOpt::notEmpty($value);
        }
    }
}
