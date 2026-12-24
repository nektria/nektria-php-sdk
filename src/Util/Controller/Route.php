<?php

declare(strict_types=1);

namespace Nektria\Util\Controller;

use Attribute;

#[Attribute]
class Route extends \Symfony\Component\Routing\Attribute\Route
{
    private const string NON_EMPTY_SEGMENT = '^[^/]+$';

    private const string UUID_V4 = '^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$';

    public function __construct(string $path = '', ?string $method = null)
    {
        $priority = 10 - substr_count($path, '{');
        preg_match_all('/\{!?([a-zA-Z_]\w*)\}/', $path, $matches);
        $requirements = [];

        foreach ($matches[1] as $name) {
            $isId = str_ends_with($name, 'Id') || str_ends_with($name, 'id');
            $requirements[$name] = $isId ? self::UUID_V4 : self::NON_EMPTY_SEGMENT;
        }

        parent::__construct(
            $path,
            requirements: $requirements,
            methods: $method === null ? [] : [$method],
            priority: $priority,
        );
    }
}
