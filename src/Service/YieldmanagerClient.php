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
use Nektria\Util\Validate;
use Nektria\Util\ValidateEach;
use Nektria\Util\ValidateOpt;

use function count;

use const PHP_VERSION;

/**
 * YieldManager Admin, warehouse back-office and common service endpoints.
 * Dates use the warehouse's local calendar. Local time ranges have no UTC offset.
 * Invalid IDs, empty order numbers and out-of-range quantities raise InvalidArgumentException.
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
 *     createdAt: non-empty-string,
 *     east: longitude,
 *     id: uuid,
 *     name: non-empty-string,
 *     north: latitude,
 *     polygons: array{latitude, longitude}[][],
 *     south: latitude,
 *     updatedAt: non-empty-string,
 *     west: longitude,
 * }
 *
 * @phpstan-type YMAreaPage array{
 *     list: list<YMArea>,
 *     info: array{page: positive-int, pageSize: positive-int, totalItems: non-negative-int, totalPages: non-negative-int},
 * }
 *
 * @phpstan-type YMClientIpsAndServerInfo array{ips: list<non-empty-string>, ip: non-empty-string|null, server: array<string, mixed>}
 *
 * @phpstan-type YMDatabaseOrder array{
 *     area: non-empty-string,
 *     capacities_bag: non-empty-string,
 *     consecutive_days_closed: positive-int,
 *     consecutive_windows_closed: positive-int,
 *     created_at: non-empty-string,
 *     created_by_tenant: bool,
 *     date: non-empty-string,
 *     days_opened: non-negative-int|null,
 *     delivery_time: non-negative-int,
 *     end_time: non-empty-string,
 *     fsa_time: non-negative-int,
 *     fws_time: non-negative-int,
 *     id: uuid,
 *     incentivized: bool,
 *     local_created_at: non-empty-string,
 *     local_created_date: null,
 *     location_id: uuid,
 *     misplaced: bool,
 *     order_number: non-empty-string,
 *     owner: string,
 *     parking_time: non-negative-int,
 *     preparation_time: non-negative-int,
 *     product_lines: non-negative-int,
 *     reason: non-empty-string,
 *     returnal: bool,
 *     shift_id: uuid|null,
 *     shopper_code: non-empty-string|null,
 *     st_time: non-negative-int,
 *     start_time: non-empty-string,
 *     status: 'canceled'|'created',
 *     tenant_id: uuid,
 *     time_window_end_time: non-empty-string|null,
 *     time_window_id: uuid|null,
 *     time_window_start_time: non-empty-string|null,
 *     time_window_was_closed: bool,
 *     travel_time: non-negative-int,
 *     updated_at: non-empty-string,
 *     warehouse_id: uuid|null,
 *     weight: non-negative-int,
 *     windows_opened: non-negative-int|null,
 * }
 *
 * @phpstan-type YMDatabaseTenant array{
 *     ai_assistant_id: non-empty-string|null,
 *     alias: non-empty-string,
 *     country_code: string<2, 2>,
 *     created_at: non-empty-string,
 *     id: uuid,
 *     metadata: non-empty-string,
 *     timezone: non-empty-string,
 *     trading_name: non-empty-string,
 *     updated_at: non-empty-string,
 * }
 *
 * @phpstan-type YMDatabaseUser array{
 *     ai_thread_id: non-empty-string|null,
 *     created_at: non-empty-string,
 *     dni_nie: non-empty-string|null,
 *     external_id: non-empty-string,
 *     id: uuid,
 *     name: non-empty-string|null,
 *     phone_number: non-empty-string|null,
 *     role: YMRole,
 *     tenant_id: uuid,
 *     token: non-empty-string,
 *     updated_at: non-empty-string,
 *     warehouses: non-empty-string,
 * }
 *
 * @phpstan-type YMDatabaseWarehouse array{
 *     address: non-empty-string,
 *     apply_incentives: bool,
 *     areas: non-empty-string,
 *     check_connectivity: bool,
 *     created_at: non-empty-string,
 *     daily_infos: non-empty-string,
 *     enabled: bool,
 *     hash: non-empty-string,
 *     id: uuid,
 *     internal_group: non-negative-int,
 *     last_express_shift_date: non-empty-string|null,
 *     last_shift_date: non-empty-string|null,
 *     last_store_pick_up_shift_date: non-empty-string|null,
 *     max_grid_days: non-negative-int|null,
 *     max_orders: non-negative-int,
 *     max_product_lines: non-negative-int,
 *     max_shifts: non-negative-int,
 *     max_store_pick_up_grid_days: non-negative-int|null,
 *     max_store_pick_up_orders: non-negative-int,
 *     max_weight: non-negative-int,
 *     metadata: non-empty-string,
 *     name: non-empty-string,
 *     price_per_order_goal: finite-float|numeric-string,
 *     provinces: non-empty-string,
 *     shopper_incentives: non-empty-string,
 *     show_full_route: bool,
 *     tenant_id: uuid,
 *     timezone: non-empty-string,
 *     updated_at: non-empty-string,
 *     vip_extra_open_windows: non-negative-int,
 *     warehouse_code: string,
 * }
 *
 * @phpstan-type YMExpressOrder array{
 *     address: YMAddress,
 *     area: non-empty-string,
 *     createdAt: non-empty-string,
 *     date: non-empty-string,
 *     deliveryTime: non-negative-int,
 *     expressPickerId: uuid|null,
 *     expressShiftId: uuid|null,
 *     id: uuid,
 *     lastStatusUpdate: non-empty-string,
 *     locationId: uuid,
 *     orderNumber: non-empty-string,
 *     parkingTime: non-negative-int,
 *     preparationTime: non-negative-int,
 *     productLines: non-negative-int,
 *     shopperCode: non-empty-string|null,
 *     status: YMExpressOrderStatus,
 *     travelTime: non-negative-int,
 *     updatedAt: non-empty-string,
 *     warehouseId: uuid|null,
 *     weight: non-negative-int,
 * }
 *
 * @phpstan-type YMExpressOrderStatus 'cancelled'|'created'|'delivered'|'go'|'prepared'
 *
 * @phpstan-type YMFirebaseUserLookup array{
 *     tenant: non-empty-string,
 *     user: array{id: non-empty-string, email: non-empty-string}|string|null,
 * }
 *
 * @phpstan-type YMOrder array{
 *     address: YMAddress,
 *     area: non-empty-string,
 *     createdAt: non-empty-string,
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
 *     updatedAt: non-empty-string,
 *     warehouseDelayTime: non-negative-int,
 *     warehouseId: uuid|null,
 *     weight: non-negative-int,
 *     windowsOpened: non-negative-int|null,
 * }
 *
 * @phpstan-type YMPing array{response: 'pong'}
 *
 * @phpstan-type YMRole (
 *     RoleManager::ROLE_ADMIN|RoleManager::ROLE_API|RoleManager::ROLE_DRIVER|RoleManager::ROLE_GRID_VIEWER|
 *     RoleManager::ROLE_MARKETING|RoleManager::ROLE_SYSTEM|RoleManager::ROLE_TRAFFIC_CHIEF|
 *     RoleManager::ROLE_TRAFFIC_CHIEF_EXPRESS|RoleManager::ROLE_USER|RoleManager::ROLE_WAREHOUSE_SUPERVISOR|
 *     RoleManager::ROLE_WAREHOUSE_SUPERVISOR_VIEWER
 * )
 *
 * @phpstan-type YMServerInfo array{server: array<string, mixed>}
 *
 * @phpstan-type YMShift array{
 *     applySecondaryAreas: bool,
 *     areas: non-empty-string[],
 *     color: non-empty-string|null,
 *     createdAt: non-empty-string,
 *     cutoff: non-empty-string,
 *     date: non-empty-string,
 *     id: uuid,
 *     localCutoff: non-empty-string,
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
 *     updatedAt: non-empty-string,
 *     usedWeightCapacity: non-negative-int,
 *     warehouseId: uuid,
 *     weightCapacity: non-negative-int,
 *     timeWindows: list<YMTimeWindow>,
 *     virtualTimeWindows: list<YMVirtualTimeWindow>,
 * }
 *
 * @phpstan-type YMShiftSummary array{
 *     applySecondaryAreas: bool,
 *     areas: non-empty-string[],
 *     color: non-empty-string|null,
 *     createdAt: non-empty-string,
 *     cutoff: non-empty-string,
 *     date: non-empty-string,
 *     id: uuid,
 *     localCutoff: non-empty-string,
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
 *     updatedAt: non-empty-string,
 *     usedWeightCapacity: non-negative-int,
 *     warehouseId: uuid,
 *     weightCapacity: non-negative-int,
 * }
 *
 * @phpstan-type YMSpeedInformation array{
 *     createdAt: non-empty-string,
 *     extraLongSpeed: non-negative-int,
 *     id: uuid,
 *     longDistance: non-negative-int,
 *     longSpeed: non-negative-int,
 *     name: non-empty-string,
 *     shortDistance: non-negative-int,
 *     shortSpeed: non-negative-int,
 *     updatedAt: non-empty-string,
 * }
 *
 * @phpstan-type YMSystemUser array{id: uuid, name: non-empty-string, token: non-empty-string}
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
 * @phpstan-type YMTimeRange array{endTime: non-empty-string, startTime: non-empty-string}
 *
 * @phpstan-type YMTimeWindow array{
 *     areas: non-empty-string[],
 *     blockDynamicPricing: bool,
 *     children: uuid[],
 *     createdAt: non-empty-string,
 *     id: uuid,
 *     multiplier: non-negative-float,
 *     name: non-empty-string,
 *     nextConnectivityTime: int<0, 50>,
 *     orderCount: non-negative-int,
 *     parent: uuid|null,
 *     previousConnectivityTime: int<0, 50>,
 *     price: finite-float,
 *     secondaryAreas: non-empty-string[],
 *     shiftId: uuid,
 *     state: non-empty-string,
 *     status: non-empty-string,
 *     tags: non-empty-string[],
 *     timeCapacity: non-negative-int,
 *     timeOrderRestrictions: list<array{maxCapacity: non-negative-int, threshold: non-negative-int}>,
 *     timeRange: YMTimeRange,
 *     updatedAt: non-empty-string,
 *     usedTimeCapacity: non-negative-int,
 *     zone: array{
 *         enabled: bool,
 *         createdAt: non-empty-string,
 *         id: uuid,
 *         name: non-empty-string,
 *         points: array<array{latitude, longitude}>,
 *         tenantId: uuid,
 *         updatedAt: non-empty-string,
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
 * @phpstan-type YMDevelopmentVersion array{
 *     builtAt: non-empty-string,
 *     env: non-empty-string,
 *     hash: '',
 *     migration: non-empty-string|null,
 *     php?: non-empty-string,
 *     project: non-empty-string,
 *     type: 'Development',
 *     version: '',
 * }
 *
 * @phpstan-type YMVirtualTimeWindow array{
 *     createdAt: non-empty-string,
 *     date: non-empty-string,
 *     id: uuid,
 *     name: non-empty-string,
 *     price: finite-float,
 *     shiftId: uuid,
 *     tags: non-empty-string[],
 *     tenantId: uuid,
 *     timeRange: YMTimeRange,
 *     updatedAt: non-empty-string,
 *     warehouseId: uuid,
 * }
 *
 * @phpstan-type YMWarehouse array{
 *     address: YMAddress,
 *     applyIncentives: bool,
 *     areas: non-empty-string[],
 *     dailyInfo: list<YMWarehouseDailyInfo>,
 *     daysOff: non-empty-string[],
 *     enabled: bool,
 *     extraWindowsForVip: non-negative-int,
 *     hash: non-empty-string,
 *     id: uuid,
 *     itcEnabled: bool,
 *     lastExpressShiftDate: non-empty-string|null,
 *     lastShiftDate: non-empty-string|null,
 *     lastStorePickUpShiftDate: non-empty-string|null,
 *     mapProvincesList: non-empty-string[],
 *     maxGridDays: non-negative-int|null,
 *     maxOrders: non-negative-int,
 *     maxProductLines: non-negative-int|null,
 *     maxShifts: non-negative-int,
 *     maxStorePickUpGridDays: non-negative-int|null,
 *     maxStorePickUpOrders: non-negative-int,
 *     maxWeight: non-negative-int|null,
 *     name: non-empty-string,
 *     pricePerOrderGoal: finite-float,
 *     showFullRoute: bool,
 *     timezone: non-empty-string,
 *     updatedAt: non-empty-string,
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
 *     countdownCutoff: non-empty-string|null,
 *     countdownMaxOrders: non-negative-int|null,
 *     countdownMaxProductLines: non-negative-int|null,
 *     countdownMaxWeight: non-negative-int|null,
 *     date: non-empty-string,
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
 *     averageConvertedTransportDelayTime: non-negative-float,
 *     averageConvertedWarehouseDelayTime: non-negative-float,
 *     averageNonConvertedTransportDelayTime: non-negative-float,
 *     averageNonConvertedWarehouseDelayTime: non-negative-float,
 *     avgNonFirstWindowAddresses: non-negative-float,
 *     convertedAddresses: non-negative-int,
 *     cost: finite-float,
 *     costPerOrder: 0|finite-float,
 *     dataUntil: non-empty-string|null,
 *     date: non-empty-string,
 *     firstWindowAddresses: non-negative-int,
 *     gridsWithExpressAvailable: non-negative-int,
 *     gridsWithExpressTotal: non-negative-int,
 *     gridsWithN0Available: non-negative-int,
 *     gridsWithN1Available: non-negative-int,
 *     gridsWithN2Available: non-negative-int,
 *     id: uuid,
 *     lastOrder: non-empty-string|null,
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
 *     capacityRatio: float<0, 1>,
 *     capacityDiscount: non-negative-float,
 *     createdAt: non-empty-string,
 *     createdShifts: uuid[],
 *     cutoff: non-empty-string|null,
 *     date: non-empty-string,
 *     distance: non-negative-int|null,
 *     ecoDiscount: non-negative-float,
 *     id: uuid,
 *     maxOrders: non-negative-int|null,
 *     maxProductLines: non-negative-int|null,
 *     maxWeight: non-negative-int|null,
 *     multiplier: non-negative-float,
 *     noActivityDiscount: non-negative-float,
 *     orders: non-negative-int,
 *     ordersInvolver: non-negative-int|null,
 *     penalty: non-negative-int,
 *     rule: non-empty-string,
 *     shifts: uuid[],
 *     timeLeft: non-negative-int,
 *     timeWindowsInvolved: non-negative-int,
 *     totalStock: non-negative-int,
 *     updatedAt: non-empty-string,
 *     usedStock: non-negative-int,
 *     warehouseId: uuid,
 * }
 */
readonly class YieldmanagerClient extends AbstractService
{
    private const array EXPRESS_ORDER_STATUSES = ['cancelled', 'created', 'delivered', 'go', 'prepared'];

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
        self::validateStrings($orderNumber, $area, $shopperCode);
        self::validateQuantities($weight, $productLines);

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
     * @param non-empty-string $orderNumber
     */
    public function deleteOrder(string $orderNumber): void
    {
        $orderNumber = self::encodeReference($orderNumber);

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
        self::validateId($userId);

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
        self::validateId($warehouseId);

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
        self::validateStrings($area);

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
        self::validateStrings($area);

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
                'orderNumbers' => self::orderNumbers($orderNumbers),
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
                'orderNumbers' => self::orderNumbers($orderNumbers),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Sets the time window price for the given local date across the current tenant's warehouses.
     *
     * @param finite-float $price
     */
    public function executeSetTimeWindowPriceForAllWarehouses(LocalClock $date, float $price): void
    {
        self::validatePrice($price);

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
     * @param finite-float $price
     */
    public function executeSetWarehouseTimeWindowPrice(string $warehouseId, LocalClock $date, float $price): void
    {
        self::validateId($warehouseId);
        self::validatePrice($price);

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
        self::validatePositive($pagination->page, $pagination->maxResults);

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
     * @return list<YMDatabaseTenant>
     */
    public function getAllDatabaseTenants(int $page = 1): array
    {
        self::validatePositive($page);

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
     * @return list<YMDatabaseUser>
     */
    public function getAllDatabaseUsers(int $page = 1): array
    {
        self::validatePositive($page);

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
     * @return list<YMDatabaseUser>
     */
    public function getAllDatabaseUsersFromTools(int $page = 1): array
    {
        self::validatePositive($page);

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
     * @return list<YMDatabaseWarehouse>
     */
    public function getAllDatabaseWarehouses(int $page = 1): array
    {
        self::validatePositive($page);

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
     * @param uuid $warehouseId
     * @return list<YMExpressOrder>
     */
    public function getExpressOrdersByWarehouseAndDate(string $warehouseId, LocalClock $date): array
    {
        self::validateId($warehouseId);

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/express-orders",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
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
     * @return list<YMDatabaseOrder>
     */
    public function getLatestOrderMissingLocalCreationDate(): array
    {
        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/fixes/bad-orders",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param non-empty-string $orderNumber
     * @return YMOrder
     */
    public function getOrder(string $orderNumber): array
    {
        $orderNumber = self::encodeReference($orderNumber);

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
        self::validateId($warehouseId);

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
        self::validateId($warehouseId);

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/orders",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Returns build and migration details. Development builds can have an empty hash and version.
     *
     * @param bool $php include the server's PHP version
     * @return ($php is true
     *     ? (YMVersion|YMDevelopmentVersion)&array{env: non-empty-string, php: non-empty-string, ...}
     *     : (YMVersion|YMDevelopmentVersion)&array{env: non-empty-string, ...}
     * )
     */
    public function getProjectVersion(bool $php = false): array
    {
        if ($this->contextService()->isTest()) {
            $builtAt = Clock::now()->dateTimeString('Europe/Madrid');
            Validate::notEmpty($builtAt);
            $version = [
                'builtAt' => $builtAt,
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
        self::validatePositive($interval);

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
        self::validateId($shiftId);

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
        $orderNumber = self::encodeReference($orderNumber);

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
                'area' => self::encodeReference($area),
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
        self::validateId($warehouseId);
        ValidateEach::uuid4($ids ?? []);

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
        self::validateId($warehouseId);

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/shifts",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @param uuid $tenantId
     * @return YMTenant
     */
    public function getTenant(string $tenantId): array
    {
        self::validateId($tenantId);

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/tenants/{$tenantId}",
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Looks up a user by ID, external ID or email. Returns null on HTTP errors and in the test environment.
     *
     * @param non-empty-string $ref
     */
    public function getUser(string $ref): ?User
    {
        $ref = self::encodeReference($ref);
        if ($this->contextService()->isTest()) {
            return null;
        }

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
        self::validateId($userId);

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
                'uid' => self::encodeReference($uid),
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
        self::validateId($warehouseId);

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
        self::validateId($warehouseId);

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/admin/warehouses/{$warehouseId}/resume",
            data: [
                'date' => $date->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * Uses the back-office API.
     *
     * @param uuid $warehouseId
     * @return list<YMWarehouseRule>
     */
    public function getWarehouseRulesByDateRange(
        string $warehouseId,
        LocalClock $startDate,
        LocalClock $endDate,
    ): array {
        self::validateId($warehouseId);
        Validate::timeRange($startDate, $endDate);

        return $this->requestClient()->get(
            "{$this->yieldmanagerHost}/api/bo/warehouses/{$warehouseId}/rules",
            data: [
                'startDate' => $startDate->dateString(),
                'endDate' => $endDate->dateString(),
            ],
            headers: $this->getHeaders(),
        )->json();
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
     * Saves the warehouse fields supported by the Admin API.
     *
     * @param uuid $warehouseId
     * @param non-empty-string $name
     * @param non-empty-string $timezone
     */
    public function saveAdminWarehouse(string $warehouseId, string $name, Address $address, string $timezone): void
    {
        self::validateId($warehouseId);
        Validate::timezone($timezone);
        self::validateStrings($name);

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
     * @param non-empty-string $orderNumber
     * @param non-negative-int $weight
     * @param non-empty-string|null $shopperCode
     * @param non-negative-int|null $productLines
     * @param non-empty-string|null $area defaults to the postal code
     */
    public function saveExpressOrder(
        string $orderNumber,
        Address $address,
        int $weight,
        ?string $shopperCode = null,
        ?int $productLines = null,
        ?string $area = null,
    ): void {
        self::validateStrings($area, $shopperCode);
        self::validateQuantities($weight, $productLines);

        $orderNumber = self::encodeReference($orderNumber);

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
        Validate::inStringList($status, self::EXPRESS_ORDER_STATUSES);

        $orderNumber = self::encodeReference($orderNumber);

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
     * @param non-empty-string|null $area
     * @param non-empty-string|null $shopperCode
     * @param non-negative-int|null $weight
     * @param non-negative-int|null $productLines
     * @param non-negative-int|null $warehouseDelayTime
     * @param non-negative-int|null $transportDelayTime
     * @param non-negative-int|null $firstSlotDelayTime
     * @param non-negative-int|null $windowsOpened
     * @param non-negative-int|null $daysOpened
     */
    public function saveOrder(
        string $orderNumber,
        ?Address $address = null,
        ?string $area = null,
        ?string $shopperCode = null,
        ?int $weight = null,
        ?int $productLines = null,
        ?LocalClock $startTime = null,
        ?LocalClock $endTime = null,
        ?bool $returnal = null,
        ?int $warehouseDelayTime = null,
        ?int $transportDelayTime = null,
        ?int $firstSlotDelayTime = null,
        ?int $windowsOpened = null,
        ?int $daysOpened = null,
    ): void {
        self::validateStrings($area, $shopperCode);
        self::validateQuantities(
            $weight,
            $productLines,
            $warehouseDelayTime,
            $transportDelayTime,
            $firstSlotDelayTime,
            $windowsOpened,
            $daysOpened,
        );

        $orderNumber = self::encodeReference($orderNumber);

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
        self::validateStrings($name);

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
        self::validateId($tenantId);

        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/admin/tenants/{$tenantId}",
            data: [
                'metadata' => $metadata instanceof TenantMetadata ? $metadata->data(null) : $metadata,
            ],
            headers: $this->getHeaders(),
        );
    }

    /**
     * Creating a user requires a password and role. For an existing user, null leaves each field unchanged.
     * An empty warehouse list clears the assignments.
     *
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
        ValidateEach::uuid4($warehouses ?? []);
        Validate::email($email);
        ValidateOpt::role($role);
        self::validatePassword($password);
        self::validateStrings($name);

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
     * Replaces the back-office daily settings. Null clears a limit or cutoff and preserves the current day off.
     * Omitted lock and disableMarketingCampaign flags default to false.
     *
     * @param uuid $warehouseId
     * @param non-negative-int|null $maxOrders
     * @param non-negative-int|null $countdownMaxOrders
     * @param non-negative-int|null $countdownMaxProductLines
     * @param non-negative-int|null $countdownMaxWeight
     * @param non-negative-int|null $maxProductLines
     * @param non-negative-int|null $maxStorePickUpOrders
     * @param non-negative-int|null $maxWeight
     * @param non-negative-int|null $maxTrucks
     */
    public function saveWarehouseDailyInfo(
        string $warehouseId,
        LocalClock $date,
        ?bool $dayOff = null,
        ?int $maxOrders = null,
        ?Clock $countdownCutoff = null,
        ?int $countdownMaxOrders = null,
        ?int $countdownMaxProductLines = null,
        ?int $countdownMaxWeight = null,
        ?bool $disableMarketingCampaign = null,
        ?bool $lock = null,
        ?int $maxProductLines = null,
        ?int $maxStorePickUpOrders = null,
        ?int $maxWeight = null,
        ?int $maxTrucks = null,
    ): void {
        self::validateId($warehouseId);
        self::validateQuantities(
            $maxOrders,
            $countdownMaxOrders,
            $countdownMaxProductLines,
            $countdownMaxWeight,
            $maxProductLines,
            $maxStorePickUpOrders,
            $maxWeight,
            $maxTrucks,
        );

        $this->requestClient()->put(
            "{$this->yieldmanagerHost}/api/bo/warehouses/{$warehouseId}/daily-infos/{$date->dateString()}",
            data: [
                'countdownCutoff' => $countdownCutoff?->iso8601String(),
                'countdownMaxOrders' => $countdownMaxOrders,
                'countdownMaxProductLines' => $countdownMaxProductLines,
                'countdownMaxWeight' => $countdownMaxWeight,
                'dayOff' => $dayOff,
                'disableMarketingCampaign' => $disableMarketingCampaign,
                'lock' => $lock,
                'maxOrders' => $maxOrders,
                'maxProductLines' => $maxProductLines,
                'maxStorePickUpOrders' => $maxStorePickUpOrders,
                'maxWeight' => $maxWeight,
                'maxTrucks' => $maxTrucks,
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
        self::validateId($warehouseId);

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
        self::validateId($warehouseId);
        self::validateQuantities($maxOrders);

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
        self::validateId($warehouseId);
        self::validateQuantities($maxProductLines);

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
        self::validateId($warehouseId);
        self::validateQuantities($maxWeight);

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
        self::validateStrings($filename);

        $this->requestClient()->files(
            "{$this->yieldmanagerHost}/api/admin/tools/upload-capacities",
            filenames: ['file' => $filename],
            headers: $this->getHeaders(),
        );
    }

    /**
     * @return YMVersion|YMDevelopmentVersion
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

    /** @return non-empty-string */
    private static function encodeReference(string $reference): string
    {
        Validate::notEmpty($reference);

        return rawurlencode($reference);
    }

    /**
     * @param string[] $orderNumbers
     * @return list<non-empty-string>
     */
    private static function orderNumbers(array $orderNumbers): array
    {
        ValidateEach::notEmpty($orderNumbers);

        return array_values($orderNumbers);
    }

    /**
     * @return array{startTime: non-empty-string|null, endTime: non-empty-string|null}|null
     */
    private static function timeRange(?LocalClock $startTime, ?LocalClock $endTime): ?array
    {
        if ($startTime === null && $endTime === null) {
            return null;
        }

        if ($startTime !== null && $endTime !== null) {
            Validate::timeRange($startTime, $endTime);
        }

        $start = $startTime?->dateTimeString();
        $end = $endTime?->dateTimeString();
        ValidateOpt::notEmpty($start);
        ValidateOpt::notEmpty($end);

        return [
            'startTime' => $start,
            'endTime' => $end,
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

    private static function validateId(string $id): void
    {
        Validate::uuid4($id);
    }

    private static function validatePassword(?string $password): void
    {
        if ($password === null) {
            return;
        }

        $length = mb_strlen($password, 'UTF-8');
        if ($length < 6 || $length > 256) {
            throw new InvalidArgumentException('Password length must be between 6 and 256 characters.');
        }
    }

    private static function validatePositive(int ...$values): void
    {
        ValidateEach::greaterThan($values, 0);
    }

    private static function validatePrice(float $price): void
    {
        if (!is_finite($price)) {
            throw new InvalidArgumentException('Price must be finite.');
        }
    }

    private static function validateQuantities(?int ...$values): void
    {
        foreach ($values as $value) {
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
