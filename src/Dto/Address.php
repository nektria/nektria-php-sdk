<?php

declare(strict_types=1);

namespace Nektria\Dto;

use Nektria\Document\Document;
use Nektria\Service\ContextService;
use Nektria\Util\StringUtil;
use Symfony\Component\String\Slugger\AsciiSlugger;

readonly class Address extends Document
{
    /**
     * @param non-empty-string $addressLine1
     * @param non-empty-string $postalCode
     * @param string<2, 2> $countryCode
     * @param latitude $latitude
     * @param longitude $longitude
     */
    public function __construct(
        public string $addressLine1,
        public string $addressLine2,
        public bool $elevator,
        public string $postalCode,
        public string $city,
        public string $countryCode,
        public float $latitude,
        public float $longitude,
    ) {
        parent::__construct();
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== 0.0 && $this->longitude !== 0.0;
    }

    public function normalize(): string
    {
        $addressLine1 = StringUtil::capitalize($this->addressLine1);
        $addressLine2 = StringUtil::capitalize($this->addressLine2);
        $postalCode = $this->postalCode;
        $city = StringUtil::capitalize($this->city);
        $countryCode = strtoupper($this->countryCode);

        return StringUtil::trim("{$addressLine1}, {$addressLine2}, ({$postalCode}) {$city} {$countryCode}");
    }

    public function shortSlug(): string
    {
        $slugger = new AsciiSlugger();

        return strtolower($slugger->slug(
            StringUtil::trim(
                "{$this->addressLine1} {$this->postalCode} {$this->city} {$this->countryCode}",
            ),
        )->toString());
    }

    /**
     * @return non-empty-string
     */
    public function slug(): string
    {
        $slugger = new AsciiSlugger();

        $parsed = strtolower($slugger->slug(
            StringUtil::trim(
                "{$this->addressLine1} {$this->addressLine2} {$this->postalCode} {$this->city} {$this->countryCode}",
            ),
        )->toString());

        return $parsed === '' ? '-' : $parsed;
    }

    /**
     * @return array{
     *     addressLine1: non-empty-string,
     *     addressLine2: string,
     *     elevator: bool,
     *     postalCode: non-empty-string,
     *     city: string,
     *     countryCode: string<2, 2>,
     *     latitude: latitude,
     *     longitude: longitude,
     * }
     */
    protected function transformToArray(?ContextService $context): array
    {
        return [
            'addressLine1' => $this->addressLine1,
            'addressLine2' => $this->addressLine2,
            'elevator' => $this->elevator,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
            'countryCode' => $this->countryCode,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
