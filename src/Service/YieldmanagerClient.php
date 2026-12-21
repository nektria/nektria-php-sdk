<?php

declare(strict_types=1);

namespace Nektria\Service;

use InvalidArgumentException;
use Nektria\Document\Tenant;
use Nektria\Document\User;
use Nektria\Dto\Address;
use Nektria\Dto\Clock;
use Nektria\Dto\LocalClock;
use Nektria\Dto\Pagination;
use Nektria\Dto\TenantMetadata;
use Nektria\Exception\RequestException;
use Nektria\Infrastructure\SharedUserV2Cache;

use function count;

use const PHP_VERSION;

/**
 * YieldManager Admin API and common service endpoints.
 * Dates use the warehouse's local calendar. Local time ranges have no UTC offset.
 * HTTP errors raise RequestException except in getUser().
 *
 * @phpstan-type YMAddress array{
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
 * @phpstan-type YMArea array{
 *     countryCode: string<2, 2>,
 *     createdAt: string,
 *     east: longitude,
 *     id: uuid,
 *     name: non-empty-string,
 *     north: latitude,
 *     polygons: array{latitude, longitude}[][],
 *     south: latitude,
 *     updatedAt: string,
 *     west: longitude,
 * }
 *
 * @phpstan-type YMAreaPage array{
 *     list: list<YMArea>,
 *     info: array{page: positive-int, pageSize: positive-int, totalItems: non-negative-int, totalPages: non-negative-int},
 * }
 *
 * @phpstan-type YMClientIpsAndServerInfo array{ips: list<string>, ip: string|null, server: array<string, mixed>}
 *
 * @phpstan-type YMDatabaseRow array<string, mixed>
 *
 * @phpstan-type YMExpressOrder array{
 *     address: YMAddress,
 *     area: non-empty-string,
 *     createdAt: string,
 *     date: string,
 *     deliveryTime: non-negative-int,
 *     expressPickerId: uuid|null,
 *     expressShiftId: uuid|null,
 *     id: uuid,
 *     lastStatusUpdate: string,
 *     locationId: uuid,
 *     orderNumber: non-empty-string,
 *     parkingTime: non-negative-int,
 *     preparationTime: non-negative-int,
 *     productLines: non-negative-int,
 *     shopperCode: non-empty-string|null,
 *     status: YMExpressOrderStatus,
 *     travelTime: non-negative-int,
 *     updatedAt: string,
 *     warehouseId: uuid|null,
 *     weight: non-negative-int,
 * }
 *
 * @phpstan-type YMExpressOrderStatus 'cancelled'|'created'|'delivered'|'go'|'prepared'
 *
 * @phpstan-type YMFirebaseUserLookup array{tenant: string, user: array{id: string, email: non-empty-string}|string|null}
 *
 * @phpstan-type YMOrder array{
 *     address: YMAddress,
 *     area: non-empty-string,
 *     createdAt: string,
 *     daysOpened: non-negative-int|null,
 *     deliveryTime: non-negative-int,
 *     id: uuid,
 *     incentivized: bool,
 *     locationId: uuid,
 *     orderNumber: non-empty-string,
 *     parkingTime: non-negative-int,
 *     preparationTime: non-negative-int,
 *     productLines: non-negative-int,
 *     reason: non-empty-string,
 *     selectedSlotDelayTime: non-negative-int,
 *     shiftId: uuid|null,
 *     shopperCode: non-empty-string|null,
 *     timeRange: YMTimeRange,
 *     timeWindowId: uuid|null,
 *     timeWindowTimeRange: YMTimeRange|null,
 *     transportDelayTime: non-negative-int,
 *     travelTime: non-negative-int,
 *     updatedAt: string,
 *     warehouseDelayTime: non-negative-int,
 *     warehouseId: uuid|null,
 *     weight: non-negative-int,
 *     windowsOpened: non-negative-int|null,
 * }
 *
 * @phpstan-type YMPing array{response: 'pong'}
 *
 * @phpstan-type YMServerInfo array{server: array<string, mixed>}
 *
 * @phpstan-type YMShift YMShiftSummary&array{
 *     timeWindows: list<YMTimeWindow>,
 *     virtualTimeWindows: list<YMVirtualTimeWindow>,
 * }
 *
 * @phpstan-type YMShiftSummary array{
 *     applySecondaryAreas: bool,
 *     areas: non-empty-string[],
 *     color: non-empty-string|null,
 *     createdAt: string,
 *     cutoff: string,
 *     date: string,
 *     id: uuid,
 *     localCutoff: string,
 *     longDistanceLimit: non-negative-int,
 *     name: non-empty-string,
 *     nonComplementaryOrders: non-negative-int,
 *     orders: non-negative-int,
 *     penalty: non-negative-int|null,
 *     shortDistanceLimit: non-negative-int,
 *     showInMap: bool,
 *     speedInformation: YMSpeedInformation|null,
 *     status: non-empty-string,
 *     tags: non-empty-string[],
 *     updatedAt: string,
 *     usedWeightCapacity: int,
 *     warehouseId: uuid,
 *     weightCapacity: int,
 * }
 *
 * @phpstan-type YMSpeedInformation array{
 *     createdAt: string,
 *     extraLongSpeed: non-negative-int,
 *     id: uuid,
 *     longDistance: non-negative-int,
 *     longSpeed: non-negative-int,
 *     name: non-empty-string,
 *     shortDistance: non-negative-int,
 *     shortSpeed: non-negative-int,
 *     updatedAt: string,
 * }
 *
 * @phpstan-type YMSystemUser array{id: uuid, name: non-empty-string, token: string}
 *
 * @phpstan-type YMTenant array{
 *     alias: non-empty-string,
 *     countryCode?: string<2, 2>,
 *     id: uuid,
 *     metadata: array<string, mixed>,
 *     name: non-empty-string,
 *     timezone: non-empty-string,
 * }
 *
 * @phpstan-type YMTimeRange array{endTime: string, startTime: string}
 *
 * @phpstan-type YMTimeWindow array{
 *     areas: non-empty-string[],
 *     blockDynamicPricing: bool,
 *     children: uuid[],
 *     createdAt: string,
 *     id: uuid,
 *     multiplier: float,
 *     name: non-empty-string,
 *     nextConnectivityTime: int,
 *     orderCount: non-negative-int,
 *     parent: uuid|null,
 *     previousConnectivityTime: int,
 *     price: float,
 *     secondaryAreas: non-empty-string[],
 *     shiftId: uuid,
 *     state: non-empty-string,
 *     status: non-empty-string,
 *     tags: non-empty-string[],
 *     timeCapacity: non-negative-int,
 *     timeOrderRestrictions: list<array{maxCapacity: non-negative-int, threshold: non-negative-int}>,
 *     timeRange: YMTimeRange,
 *     updatedAt: string,
 *     usedTimeCapacity: non-negative-int,
 *     zone: array{
 *         enabled: bool,
 *         createdAt: string,
 *         id: uuid,
 *         name: non-empty-string,
 *         points: array<array{latitude, longitude}>,
 *         tenantId: uuid,
 *         updatedAt: string,
 *         warehouseId: uuid,
 *     }|null,
 * }
 *
 * @phpstan-type YMUser array{
 *     apiKey: string,
 *     dniNie: non-empty-string|null,
 *     email: non-empty-string,
 *     id: uuid,
 *     name: non-empty-string,
 *     role: non-empty-string,
 *     tenant: YMTenant,
 *     warehouses: uuid[],
 * }
 *
 * @phpstan-type YMVersion array{
 *     builtAt?: string,
 *     createdAt?: string,
 *     env?: non-empty-string,
 *     hash: non-empty-string,
 *     migration: non-empty-string|null,
 *     php?: non-empty-string,
 *     project: non-empty-string,
 *     type: non-empty-string,
 *     version: non-empty-string,
 * }
 *
 * @phpstan-type YMVirtualTimeWindow array{
 *     createdAt: string,
 *     date: string,
 *     id: uuid,
 *     name: non-empty-string,
 *     price: float,
 *     shiftId: uuid,
 *     tags: non-empty-string[],
 *     tenantId: uuid,
 *     timeRange: YMTimeRange,
 *     updatedAt: string,
 *     warehouseId: uuid,
 * }
 *
 * @phpstan-type YMWarehouse array{
 *     address: YMAddress,
 *     applyIncentives: bool,
 *     areas: non-empty-string[],
 *     dailyInfo: list<YMWarehouseDailyInfo>,
 *     daysOff: string[],
 *     enabled: bool,
 *     extraWindowsForVip: non-negative-int,
 *     hash: non-empty-string,
 *     id: uuid,
 *     itcEnabled: bool,
 *     lastExpressShiftDate: string|null,
 *     lastShiftDate: string|null,
 *     lastStorePickUpShiftDate: string|null,
 *     mapProvincesList: non-empty-string[],
 *     maxGridDays: non-negative-int|null,
 *     maxOrders: non-negative-int,
 *     maxProductLines: non-negative-int|null,
 *     maxShifts: non-negative-int,
 *     maxStorePickUpGridDays: non-negative-int|null,
 *     maxStorePickUpOrders: non-negative-int,
 *     maxWeight: non-negative-int|null,
 *     name: non-empty-string,
 *     pricePerOrderGoal: float,
 *     showFullRoute: bool,
 *     timezone: non-empty-string,
 *     updatedAt: string,
 *     vipSettings: array{
 *         enabled: bool,
 *         extraOrderRestrictions: non-negative-int,
 *         extraShiftWeight: non-negative-int,
 *         extraTimeWindowCapacity: non-negative-int,
 *         extraTimeWindowLinkedCapacity: non-negative-int,
 *     },
 *     warehouseCode: string,
 * }
 *
 * @phpstan-type YMWarehouseDailyInfo array{
 *     countdownCutoff: string|null,
 *     countdownMaxOrders: non-negative-int|null,
 *     countdownMaxProductLines: non-negative-int|null,
 *     countdownMaxWeight: non-negative-int|null,
 *     date: string,
 *     dayOff: bool|null,
 *     disableMarketingCampaign: bool|null,
 *     lock: bool|null,
 *     maxOrders: non-negative-int|null,
 *     maxProductLines: non-negative-int|null,
 *     maxStorePickUpOrders: non-negative-int|null,
 *     maxTrucks: non-negative-int|null,
 *     maxWeight: non-negative-int|null,
 * }
 *
 * @phpstan-type YMWarehouseGroupBalance array{
 *     totalWarehouses: non-negative-int,
 *     cleanedWarehouses: non-negative-int,
 *     groupSize: non-negative-int,
 *     withNoGroup: non-negative-int,
 *     newDisabled: non-negative-int,
 * }
 *
 * @phpstan-type YMWarehouseResume array{
 *     areas: non-empty-string[],
 *     averageConvertedTransportDelayTime: float,
 *     averageConvertedWarehouseDelayTime: float,
 *     averageNonConvertedTransportDelayTime: float,
 *     averageNonConvertedWarehouseDelayTime: float,
 *     avgNonFirstWindowAddresses: float,
 *     convertedAddresses: non-negative-int,
 *     cost: float,
 *     costPerOrder: int|float,
 *     dataUntil: string|null,
 *     date: string,
 *     firstWindowAddresses: non-negative-int,
 *     gridsWithExpressAvailable: non-negative-int,
 *     gridsWithExpressTotal: non-negative-int,
 *     gridsWithN0Available: non-negative-int,
 *     gridsWithN1Available: non-negative-int,
 *     gridsWithN2Available: non-negative-int,
 *     id: uuid,
 *     lastOrder: string|null,
 *     name: non-empty-string,
 *     nonComplementaryOrders: non-negative-int,
 *     orders: non-negative-int,
 *     ordersMinutes: non-negative-int,
 *     ordersWeight: non-negative-int,
 *     recentOrders: non-negative-int,
 *     saturation: non-negative-int,
 *     shifts: non-negative-int,
 *     shiftsWeight: non-negative-int,
 *     timeWindows: non-negative-int,
 *     timeWindowsMinutes: non-negative-int,
 *     timezone: non-empty-string,
 *     totalAddresses: non-negative-int,
 *     totalGrids: non-negative-int,
 * }
 *
 * @phpstan-type YMWarehouseRule array{
 *     appliedShifts: uuid[],
 *     capacityRatio: float,
 *     capacityDiscount: float,
 *     createdAt: string,
 *     createdShifts: uuid[],
 *     cutoff: string|null,
 *     date: string,
 *     distance: int|null,
 *     ecoDiscount: float,
 *     id: uuid,
 *     maxOrders: non-negative-int|null,
 *     maxProductLines: non-negative-int|null,
 *     maxWeight: non-negative-int|null,
 *     multiplier: float,
 *     noActivityDiscount: float,
 *     orders: non-negative-int,
 *     ordersInvolver: non-negative-int|null,
 *     penalty: non-negative-int,
 *     rule: string,
 *     shifts: uuid[],
 *     timeLeft: non-negative-int,
 *     timeWindowsInvolved: non-negative-int,
 *     totalStock: non-negative-int,
 *     updatedAt: string,
 *     usedStock: non-negative-int,
 *     warehouseId: uuid,
 * }
 */
readonly class YieldmanagerClient extends AbstractService
{
    public function __construct(
        protected SharedUserV2Cache $sharedUserCache,
        protected string $yieldmanagerHost,
    ) {
        parent::__construct();
    }

    /**
     * @param non-empty-string|null $area
     * @param non-empty-string|null $shopperCode
     * @param non-negative-int|null $weight
     * @param non-negative-int|null $productLines
     * @param non-empty-string|null $orderNumber
     * @return YMShift
     */
    public function calculateExpectedShift(
        Address $address,
        ?string $area = null,
        ?string $shopperCode = null,
        ?int $weight = null,
        ?int $productLines = null,
        ?LocalClock $startTime = null,
        ?LocalClock $endTime = null,
        ?string $orderNumber = null,
    ): array {
        return $this->requestClient()->post(
            "{$this->yieldmanagerHost}/api/admin/expected-shift",
            data: [
                'address' => $address->data(null),
                'area' => $area,
                'orderNumber' => $orderNumber,
                'productLines' => $productLines,
                'shopperCode' => $shopperCode,
                'timeRange' => self::timeRange($startTime, $endTime),
                'weight' => $weight,
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param non-empty-string $area
     * @deprecated use executeRemoveAreaFromExpressShifts() instead
     */
    public function deleteAreaFromExpressShifts(
        LocalClock $date,
        string $area,
    ): void {
        $this->executeRemoveAreaFromExpressShifts($date, $area);
    }

    /**
     * @param non-empty-string $area
     * @deprecated use executeRemoveAreaFromTimeWindowsByDate() instead
     */
    public function deleteAreaFromShifts(
        LocalClock $date,
        string $area,
    ): void {
        $this->executeRemoveAreaFromTimeWindowsByDate($date, $area);
    }

    /**
     * @param non-empty-string $orderNumber
     */
    public function deleteOrder(string $orderNumber): void
    {
        $orderNumber = rawurlencode($orderNumber);

        $this->requestClient()->delete(
            "{$this->yieldmanagerHost}/api/admin/orders/{$orderNumber}",
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $userId
     */
    public function deleteUser(string $userId): void
    {
        $this->requestClient()->delete(
            "{$this->yieldmanagerHost}/api/admin/users/{$userId}",
            headers: $this->getHeaders(),
        );
    }

    /**
     * Schedules time window assignment for pending orders.
     */
    public function executeAssignTimeWindowsToPendingOrders(): void
    {
        $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/orders/sync-pending-orders",
            headers: $this->getHeaders(),
        );
    }

    /**
     * Fills missing local creation dates for orders in the inclusive date range.
     */
    public function executeBackfillOrderLocalCreationDates(LocalClock $from, LocalClock $to): void
    {
        $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/fixes/fix-bad-orders",
            data: [
                'from' => $from->dateString(),
                'to' => $to->dateString(),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Opens or closes the shifts for all warehouses on the given local date.
     */
    public function executeOpenOrCloseShiftsForAllWarehouses(LocalClock $date, bool $open): void
    {
        $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/warehouses/open-close-shifts",
            data: [
                'date' => $date->dateString(),
                'open' => $open,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $warehouseId
     */
    public function executeOpenOrCloseWarehouseShifts(string $warehouseId, LocalClock $date, bool $open): void
    {
        $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/{$date->dateString()}/open-close-shifts",
            data: [
                'open' => $open,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Rebalances enabled warehouses across 20 groups and unassigns disabled warehouses.
     *
     * @return YMWarehouseGroupBalance
     */
    public function executeRebalanceWarehouseGroups(): array
    {
        return $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/warehouses/balance",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param non-empty-string $area
     */
    public function executeRemoveAreaFromExpressShifts(
        LocalClock $date,
        string $area,
    ): void {
        $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/areas/delete-areas-to-express-shifts",
            data: [
                'area' => $area,
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string $area
     */
    public function executeRemoveAreaFromTimeWindowsByDate(
        LocalClock $date,
        string $area,
    ): void {
        $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/areas/delete-areas-to-shifts",
            data: [
                'area' => $area,
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string[] $orderNumbers
     * @return list<YMOrder>
     */
    public function executeRetrieveOrdersByOrderNumbers(array $orderNumbers): array
    {
        return $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/orders/retrieve-from-order-numbers",
            data: [
                'orderNumbers' => array_values($orderNumbers),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param non-empty-string[] $orderNumbers
     * @return list<YMShift>
     */
    public function executeRetrieveShiftsByOrderNumbers(array $orderNumbers): array
    {
        return $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/shifts/retrieve-from-order-numbers",
            data: [
                'orderNumbers' => array_values($orderNumbers),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Sets the time window price for the given local date across the current tenant's warehouses.
     */
    public function executeSetTimeWindowPriceForAllWarehouses(LocalClock $date, float $price): void
    {
        $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/shifts/set-prices",
            data: [
                'date' => $date->dateString(),
                'price' => $price,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $warehouseId
     */
    public function executeSetWarehouseTimeWindowPrice(string $warehouseId, LocalClock $date, float $price): void
    {
        $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/set-prices",
            data: [
                'date' => $date->dateString(),
                'price' => $price,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @return YMAreaPage
     */
    public function getAllAreas(Pagination $pagination): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/areas",
            data: [
                'page' => $pagination->page,
                'maxResults' => $pagination->maxResults,
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Returns a page of up to 20 raw database rows.
     *
     * @param positive-int $page
     * @return list<YMDatabaseRow>
     */
    public function getAllDatabaseTenants(int $page = 1): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/tools/tenants",
            data: [
                'page' => $page,
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Returns a page of up to 20 raw database rows.
     *
     * @param positive-int $page
     * @return list<YMDatabaseRow>
     */
    public function getAllDatabaseUsers(int $page = 1): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/users",
            data: [
                'page' => $page,
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Returns a page of up to 20 raw database rows.
     *
     * @param positive-int $page
     * @return list<YMDatabaseRow>
     */
    public function getAllDatabaseUsersFromTools(int $page = 1): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/tools/users",
            data: [
                'page' => $page,
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Returns a page of up to 20 raw database rows.
     *
     * @param positive-int $page
     * @return list<YMDatabaseRow>
     */
    public function getAllDatabaseWarehouses(int $page = 1): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/tools/warehouses",
            data: [
                'page' => $page,
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @return list<YMWarehouse>
     */
    public function getAllWarehouses(): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @return YMClientIpsAndServerInfo
     */
    public function getClientIpsAndServerInfo(): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/tenants/ip",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param non-empty-string|null $area
     * @param non-empty-string|null $shopperCode
     * @param non-negative-int|null $weight
     * @param non-negative-int|null $productLines
     * @param bool|null $returnal retained for callers of the old signature, ignored by Admin
     * @param string[]|null $tags retained for callers of the old signature, ignored by Admin
     * @return YMShift
     * @throws InvalidArgumentException if the address is missing
     * @deprecated use calculateExpectedShift() instead
     */
    public function getExpectedShift(
        ?Address $address = null,
        ?string $area = null,
        ?string $shopperCode = null,
        ?int $weight = null,
        ?int $productLines = null,
        ?LocalClock $startTime = null,
        ?LocalClock $endTime = null,
        ?bool $returnal = null,
        ?array $tags = null,
    ): array {
        return $this->calculateExpectedShift(
            $address ?? throw new InvalidArgumentException('An address is required to calculate the expected shift.'),
            $area,
            $shopperCode,
            $weight,
            $productLines,
            $startTime,
            $endTime,
        );
    }

    /**
     * @param uuid $warehouseId
     * @return list<YMExpressOrder>
     */
    public function getExpressOrdersByWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/express-orders",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return list<YMExpressOrder>
     * @deprecated use getExpressOrdersByWarehouseAndDate() instead
     */
    public function getExpressOrdersFromWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        return $this->getExpressOrdersByWarehouseAndDate($warehouseId, $date);
    }

    /**
     * @return YMOrder
     */
    public function getLastOrder(): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/orders/last",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Returns at most one raw order row, ordered by local creation time.
     *
     * @return list<YMDatabaseRow>
     */
    public function getLatestOrderMissingLocalCreationDate(): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/fixes/bad-orders",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @return list<YMLostOrder>
     * @deprecated only available on older YieldManager deployments
     */
    public function getLostOrders(): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/lost-orders",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param non-empty-string $orderNumber
     * @return YMOrder
     */
    public function getOrder(string $orderNumber): array
    {
        $orderNumber = rawurlencode($orderNumber);

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/orders/{$orderNumber}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Uses the orders collection with a warehouse query parameter.
     *
     * @param uuid $warehouseId
     * @return list<YMOrder>
     */
    public function getOrders(string $warehouseId, LocalClock $date): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/orders",
            data: [
                'warehouseId' => $warehouseId,
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return list<YMOrder>
     */
    public function getOrdersByWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/orders",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return list<YMOrder>
     * @deprecated use getOrdersByWarehouseAndDate() instead
     */
    public function getOrdersFromWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        return $this->getOrdersByWarehouseAndDate($warehouseId, $date);
    }

    /**
     * Returns YieldManager build and migration details. Some deployments use createdAt instead of builtAt.
     *
     * @param bool $php include the server's PHP version
     * @return ($php is true ? YMVersion&array{env: string, php: string, ...} : YMVersion&array{env: string, ...})
     */
    public function getProjectVersion(bool $php = false): array
    {
        if ($this->contextService()->isTest()) {
            $version = [
                'builtAt' => Clock::now()->dateTimeString('Europe/Madrid'),
                'env' => ContextService::TEST,
                'hash' => '',
                'migration' => null,
                'project' => 'yieldmanager',
                'type' => 'Development',
                'version' => '',
            ];
            if ($php) {
                $version['php'] = PHP_VERSION;
            }

            return $version;
        }

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/version",
            data: $php ? ['php' => true] : [],
        )->json();
    }

    /**
     * @param positive-int $interval lookback in hours
     * @return list<YMOrder>
     */
    public function getRecentOrders(int $interval): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/orders/recent",
            data: [
                'interval' => $interval,
            ],
            headers: $this->getHeaders(),
        )->json()['list'];
    }

    /**
     * @return YMServerInfo
     */
    public function getServerInfo(): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/tools/server",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $shiftId
     * @return YMShift
     */
    public function getShift(string $shiftId): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/shifts/{$shiftId}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param non-empty-string $orderNumber
     * @return YMShift
     */
    public function getShiftFromOrder(string $orderNumber): array
    {
        $orderNumber = rawurlencode($orderNumber);

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/orders/{$orderNumber}/shift",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Returns shift summaries without time windows.
     *
     * @param non-empty-string $area
     * @return list<YMShiftSummary>
     */
    public function getShiftsByDateAndArea(LocalClock $date, string $area): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/shifts/shifts-by-date-and-area",
            data: [
                'date' => $date->dateString(),
                'area' => rawurlencode($area),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * The controller requires both warehouseId and date even when IDs take precedence.
     * Pass null to search by warehouse and date. An empty ID list matches no shifts.
     *
     * @param uuid $warehouseId
     * @param uuid[]|null $ids
     * @return list<YMShift>
     */
    public function getShiftsByIdsOrWarehouseAndDate(string $warehouseId, LocalClock $date, ?array $ids = null): array
    {
        if ($ids !== null && count($ids) === 0) {
            return [];
        }

        $data = [
            'warehouseId' => $warehouseId,
            'date' => $date->dateString(),
        ];
        if ($ids !== null) {
            $data['ids'] = implode(',', $ids);
        }

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/shifts",
            data: $data,
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return list<YMShift>
     */
    public function getShiftsByWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/shifts",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param non-empty-string $area
     * @return list<YMShiftSummary>
     * @deprecated use getShiftsByDateAndArea() instead
     */
    public function getShiftsFromDateAndArea(LocalClock $date, string $area): array
    {
        return $this->getShiftsByDateAndArea($date, $area);
    }

    /**
     * @param uuid $warehouseId
     * @return list<YMShift>
     * @deprecated use getShiftsByWarehouseAndDate() instead
     */
    public function getShiftsFromWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        return $this->getShiftsByWarehouseAndDate($warehouseId, $date);
    }

    /**
     * @param uuid $tenantId
     * @return YMTenant
     */
    public function getTenant(string $tenantId): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/tenants/{$tenantId}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Looks up a user by ID, external ID or email. Returns null on HTTP errors and in the test environment.
     *
     * @param non-empty-string|null $ref
     * @param uuid|null $userId legacy named argument for $ref
     * @throws InvalidArgumentException if no reference is supplied
     */
    public function getUser(?string $ref = null, ?string $userId = null): ?User
    {
        if ($this->contextService()->isTest()) {
            return null;
        }

        $ref ??= $userId ?? throw new InvalidArgumentException('A user reference is required.');
        $ref = rawurlencode($ref);

        try {
            $data = $this->requestClient()->get(
                "{$this->yieldmanagerHost}/api/admin/users/{$ref}",
                headers: $this->getHeaders(),
            )->json();
        } catch (RequestException) {
            return null;
        }

        return self::userFromData($data);
    }

    /**
     * Reads the user from the database and refreshes the shared cache.
     *
     * @param uuid $userId
     * @throws RequestException if the lookup fails
     */
    public function getUserAndRefreshCache(string $userId): User
    {
        $data = $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/users/{$userId}/no-cache",
            headers: $this->getHeaders(),
        )->json();

        return self::userFromData($data);
    }

    /**
     * The user field contains a matching user, null, or the provider's error message.
     *
     * @param non-empty-string $uid
     * @return YMFirebaseUserLookup
     */
    public function getUserByFirebaseId(string $uid): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/tools/firebase",
            data: [
                'uid' => rawurlencode($uid),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return YMWarehouse
     */
    public function getWarehouse(string $warehouseId): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return YMWarehouseResume
     */
    public function getWarehouseDailySummary(string $warehouseId, LocalClock $date): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/resume",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $warehouseId
     * @return YMWarehouseResume
     * @deprecated use getWarehouseDailySummary() instead
     */
    public function getWarehouseResume(string $warehouseId, LocalClock $date): array
    {
        return $this->getWarehouseDailySummary($warehouseId, $date);
    }

    /**
     * Uses the back-office API.
     *
     * @param uuid $warehouseId
     * @return list<YMWarehouseRule>
     */
    public function getWarehouseRules(string $warehouseId, LocalClock $date): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/bo/warehouses/{$warehouseId}/rules",
            data: [
                'startDate' => $date->dateString(),
                'endDate' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @return list<YMWarehouse>
     * @deprecated use getAllWarehouses() instead
     */
    public function getWarehouses(): array
    {
        return $this->getAllWarehouses();
    }

    /**
     * @param uuid $warehouseId
     * @deprecated use executeOpenOrCloseWarehouseShifts() instead
     */
    public function openClosesAllShifts(string $warehouseId, LocalClock $date, bool $open): void
    {
        $this->executeOpenOrCloseWarehouseShifts($warehouseId, $date, $open);
    }

    /**
     * @deprecated use executeOpenOrCloseShiftsForAllWarehouses() instead
     */
    public function openClosesAllWarehouses(LocalClock $date, bool $open): void
    {
        $this->executeOpenOrCloseShiftsForAllWarehouses($date, $open);
    }

    /**
     * @return YMPing
     */
    public function ping(): array
    {
        if ($this->contextService()->isTest()) {
            return ['response' => 'pong'];
        }

        return $this->requestClient()->get("{$this->yieldmanagerHost}/ping")->json();
    }

    /**
     * @deprecated only available on older YieldManager deployments
     */
    public function resetPaco(User $user): void
    {
        $this->requestClient()->patch(
            "{$this->yieldmanagerHost}/api/admin/paco/reset",
            data: [
                'userId' => $user->id,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Saves the warehouse fields supported by the Admin API.
     *
     * @param uuid $warehouseId
     * @param non-empty-string $name
     * @param non-empty-string $timezone
     */
    public function saveAdminWarehouse(string $warehouseId, string $name, Address $address, string $timezone): void
    {
        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}",
            data: [
                'name' => $name,
                'address' => $address->data(null),
                'timezone' => $timezone,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $warehouseId
     * @deprecated use executeSetWarehouseTimeWindowPrice() instead
     */
    public function saveAllShiftsPrice(string $warehouseId, LocalClock $date, float $price): void
    {
        $this->executeSetWarehouseTimeWindowPrice($warehouseId, $date, $price);
    }

    /**
     * @deprecated use executeSetTimeWindowPriceForAllWarehouses() instead
     */
    public function saveAllWarehousesShiftsPrice(LocalClock $date, float $price): void
    {
        $this->executeSetTimeWindowPriceForAllWarehouses($date, $price);
    }

    /**
     * Merges the supplied keys into the current tenant's metadata and refreshes the shared cache.
     *
     * @param array<string, mixed>|TenantMetadata $metadata
     */
    public function saveCurrentTenantMetadata(array | TenantMetadata $metadata): void
    {
        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/tenants",
            data: [
                'metadata' => $metadata instanceof TenantMetadata ? $metadata->data(null) : $metadata,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * The weight is required. Its position follows the optional shopper code for compatibility.
     *
     * @param non-empty-string $orderNumber
     * @param non-empty-string|null $shopperCode
     * @param non-negative-int|null $weight
     * @param non-negative-int|null $productLines
     * @param non-empty-string|null $area defaults to the postal code
     * @throws InvalidArgumentException if weight is missing
     */
    public function saveExpressOrder(
        string $orderNumber,
        Address $address,
        ?string $shopperCode = null,
        ?int $weight = null,
        ?int $productLines = null,
        ?string $area = null,
    ): void {
        $orderNumber = rawurlencode($orderNumber);

        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/express-orders/{$orderNumber}",
            data: [
                'address' => $address->data(null),
                'area' => $area,
                'productLines' => $productLines,
                'shopperCode' => $shopperCode,
                'weight' => $weight,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string $orderNumber
     * @param YMExpressOrderStatus $status
     */
    public function saveExpressOrderStatus(string $orderNumber, string $status): void
    {
        $orderNumber = rawurlencode($orderNumber);

        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/express-orders/{$orderNumber}/status",
            data: [
                'status' => $status,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Creating an order requires an address, weight and both local times.
     * The area defaults to the postal code. Partial updates can change either time independently.
     *
     * @param non-empty-string $orderNumber
     * @param uuid|null $shiftId
     * @param non-empty-string|null $area
     * @param non-empty-string|null $shopperCode
     * @param non-negative-int|null $weight
     * @param non-negative-int|null $productLines
     * @param string[]|null $tags
     * @param non-negative-int|null $warehouseDelayTime
     * @param non-negative-int|null $transportDelayTime
     * @param non-negative-int|null $firstSlotDelayTime
     * @param non-negative-int|null $windowsOpened
     * @param non-negative-int|null $daysOpened
     */
    public function saveOrder(
        string $orderNumber,
        ?string $shiftId = null,
        ?Address $address = null,
        ?string $area = null,
        ?string $shopperCode = null,
        ?int $weight = null,
        ?int $productLines = null,
        ?LocalClock $startTime = null,
        ?LocalClock $endTime = null,
        ?bool $returnal = null,
        ?array $tags = null,
        ?int $warehouseDelayTime = null,
        ?int $transportDelayTime = null,
        ?int $firstSlotDelayTime = null,
        ?int $windowsOpened = null,
        ?int $daysOpened = null,
    ): void {
        $orderNumber = rawurlencode($orderNumber);

        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/orders/{$orderNumber}",
            data: [
                'address' => $address?->data(null),
                'area' => $area,
                'productLines' => $productLines,
                'returnal' => $returnal,
                'shopperCode' => $shopperCode,
                'timeRange' => self::timeRange($startTime, $endTime),
                'weight' => $weight,
                'warehouseDelayTime' => $warehouseDelayTime,
                'transportDelayTime' => $transportDelayTime,
                'firstSlotDelayTime' => $firstSlotDelayTime,
                'windowsOpened' => $windowsOpened,
                'daysOpened' => $daysOpened,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string $name
     * @return YMSystemUser
     */
    public function saveSystemUser(string $name): array
    {
        return $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/users/system",
            data: [
                'name' => $name,
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Merges the supplied keys into the tenant's metadata and refreshes the shared cache.
     *
     * @param uuid $tenantId
     * @param array<string, mixed>|TenantMetadata $metadata
     */
    public function saveTenantMetadata(string $tenantId, array | TenantMetadata $metadata): void
    {
        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/tenants/{$tenantId}",
            data: [
                'metadata' => $metadata instanceof TenantMetadata ? $metadata->data(null) : $metadata,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string $email
     * @param string<6, max>|null $password
     * @param non-empty-string|null $name
     * @param non-empty-string|null $role
     * @param uuid[]|null $warehouses
     * @param bool $forceSync send the X-Sync header
     */
    public function saveUser(
        string $email,
        ?string $password = null,
        ?string $name = null,
        ?string $role = null,
        ?array $warehouses = null,
        bool $forceSync = false,
    ): void {
        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/users",
            data: [
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'password' => $password,
                'warehouses' => $warehouses === null ? null : array_values($warehouses),
            ],
            headers: $this->getHeaders($forceSync),
        );
    }

    /**
     * Uses the back-office API.
     *
     * @param uuid $warehouseId
     * @param non-negative-int|null $maxOrders
     */
    public function saveWarehouseDailyInfo(string $warehouseId, LocalClock $date, ?bool $dayOff, ?int $maxOrders): void
    {
        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/bo/warehouses/{$warehouseId}/daily-infos/{$date->dateString()}",
            data: [
                'dayOff' => $dayOff,
                'maxOrders' => $maxOrders,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $warehouseId
     */
    public function saveWarehouseDailyInfoDayOff(
        string $warehouseId,
        LocalClock $date,
        bool $dayOff,
    ): void {
        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/{$date->dateString()}/day-off",
            data: [
                'dayOff' => $dayOff,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $warehouseId
     * @param non-negative-int|null $maxOrders
     */
    public function saveWarehouseDailyInfoMaxOrders(
        string $warehouseId,
        LocalClock $date,
        ?int $maxOrders,
    ): void {
        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/{$date->dateString()}/max-orders",
            data: [
                'maxOrders' => $maxOrders,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $warehouseId
     * @param non-negative-int|null $maxProductLines
     */
    public function saveWarehouseDailyInfoMaxProductLines(
        string $warehouseId,
        LocalClock $date,
        ?int $maxProductLines,
    ): void {
        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/{$date->dateString()}/max-product-lines",
            data: [
                'maxProductLines' => $maxProductLines,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param uuid $warehouseId
     * @param non-negative-int|null $maxWeight
     */
    public function saveWarehouseDailyInfoMaxWeight(
        string $warehouseId,
        LocalClock $date,
        ?int $maxWeight,
    ): void {
        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/{$date->dateString()}/max-product-weight",
            data: [
                'maxWeight' => $maxWeight,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @param non-empty-string $filename local path to the CSV file
     */
    public function uploadDailyOrderLimitsCsv(string $filename): void
    {
        $this->requestClient()->files(
            "{$this->yieldmanagerHost}/api/admin/tools/upload-capacities",
            filenames: ['file' => $filename],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Short form of getProjectVersion(). Older clients may omit the environment.
     *
     * @return YMVersion
     */
    public function version(): array
    {
        return $this->getProjectVersion();
    }

    /**
     * @return array<string, string>
     */
    protected function getHeaders(bool $forceSync = false): array
    {
        $tenantId = $this->contextService()->getExtra('tenantId') ?? 'none';
        $apiKey =
            $this->sharedUserCache->read("SYSTEM_{$tenantId}")->apiKey ??
            $this->sharedUserCache->read("ADMIN_{$tenantId}")->apiKey ??
            'none';

        if ($forceSync) {
            return [
                'Accept' => 'application/json',
                'Content-type' => 'application/json',
                'X-Api-Id' => $apiKey,
                'X-Nektria-App' => 'yieldmanager',
                'X-Trace' => $this->contextService()->traceId(),
                'X-Origin' => $this->contextService()->project(),
                'X-Sync' => '1',
            ];
        }

        return [
            'Accept' => 'application/json',
            'Content-type' => 'application/json',
            'X-Api-Id' => $apiKey,
            'X-Nektria-App' => 'yieldmanager',
            'X-Trace' => $this->contextService()->traceId(),
            'X-Origin' => $this->contextService()->project(),
        ];
    }

    /**
     * @return array{startTime: string|null, endTime: string|null}|null
     */
    private static function timeRange(?LocalClock $startTime, ?LocalClock $endTime): ?array
    {
        if ($startTime === null && $endTime === null) {
            return null;
        }

        return [
            'startTime' => $startTime?->dateTimeString(),
            'endTime' => $endTime?->dateTimeString(),
        ];
    }

    /**
     * @param YMUser $data
     */
    private static function userFromData(array $data): User
    {
        return new User(
            id: $data['id'],
            email: $data['email'],
            name: $data['name'],
            warehouses: $data['warehouses'],
            apiKey: $data['apiKey'],
            role: $data['role'],
            tenantId: $data['tenant']['id'],
            tenant: new Tenant(
                id: $data['tenant']['id'],
                name: $data['tenant']['name'],
                metadata: new TenantMetadata($data['tenant']['metadata']),
                aiAssistantId: null,
                timezone: $data['tenant']['timezone'],
                alias: $data['tenant']['alias'],
                countryCode: $data['tenant']['countryCode'] ?? 'ES',
            ),
            dniNie: $data['dniNie'],
            aiThreadId: null,
        );
    }
}
