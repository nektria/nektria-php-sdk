<?php

declare(strict_types=1);

namespace Nektria\Controller\Common;

use Nektria\Controller\Controller;
use Nektria\Dto\Clock;
use Nektria\Service\ContextService;
use Nektria\Util\Controller\Route;
use Nektria\Util\FileUtil;
use Nektria\Util\JsonUtil;
use Nektria\Util\StringUtil;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Process\Process;
use Throwable;

use function count;
use function is_array;

#[Route('/postman')]
readonly class PostmanController extends Controller
{
    private const string SAMPLE_ID = '9baff5ad-db09-4fc0-b876-948b44e4158a';

    #[Route(method: 'GET')]
    public function getPostmanDocumentation(ContextService $contextService): BinaryFileResponse
    {
        $file = "{$contextService->project}.json";
        $body = $this->buildPostmanCollection($contextService);

        FileUtil::tmpWrite($file, JsonUtil::encode($body));

        $response = new BinaryFileResponse("/tmp/{$file}");
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $file);

        return $response;
    }

    /**
     * @return nmap<mixed>
     */
    private function buildPostmanCollection(ContextService $contextService): array
    {
        $postmanId = match ($contextService->project) {
            'compass' => '068a161d-eacb-4922-ad59-cfc33f57606a',
            'metrics' => '493fdd90-bd82-466f-b4f1-23e2c65abdf7',
            'offlinemanager' => '89d6e197-b091-42cf-b06d-16772fa6e62f',
            'proxy-carrefour' => '58e7b81f-aecc-492c-a440-7b25957443dd',
            'proxy-dia' => '237cb057-d27b-4ed0-b458-3e5d8e237587',
            'proxy-fontvella' => 'afff0b97-a25e-4e7e-b5c0-41b6486df761',
            'routemanager' => '230de982-7d00-423d-b146-166fa019fcaf',
            'yieldmanager' => 'd4f9b932-ff22-4b71-985c-5034d0f879ed',
            default => 'bd5c586b-4b1c-47be-a867-d9927e39177c',
        };

        $host = "{{host_{$contextService->project}}}";
        $host = str_replace('-', '_', $host);

        $command = new Process(array_merge(['../bin/console', 'debug:router', '--format=json']));
        $command->run();

        $data = JsonUtil::decode($command->getOutput());

        /**
         * @var nmap<array{
         *          name: string,
         *          item: array{
         *              name: string,
         *              item: nlist<array{
         *                  name: string,
         *                  request: array{
         *                      description: string,
         *                      method: string,
         *                      header?: nlist<array{
         *                          key: string,
         *                          value: string,
         *                          type: string,
         *                      }>,
         *                      url: array{
         *                      raw: string,
         *                  },
         *              }
         *          }>
         *      }
         * }> $bcs
         */
        $bcs = [];

        /**
         * @var nmap<array{
         *      name: string,
         *      item: array{
         *          name: string,
         *          request: array{
         *              description: string,
         *              method: string,
         *              header?: nlist<array{
         *                  key: string,
         *                  value: string,
         *                  type: string,
         *              }>,
         *              url: array{
         *                  raw: string,
         *                  path: nlist<string>,
         *                  raw: string,
         *              },
         *          }
         *      }
         *  }> $ctrls
         */
        $ctrls = [];

        /**
         * @var array{
         *     name: string,
         *     item: nlist<array{
         *         name: string,
         *         item: nlist<array{
         *             name: string,
         *             request: array{
         *                 body?: array{
         *                     mode: string,
         *                     raw: string,
         *                     options: array{
         *                         raw: array{
         *                             language: string
         *                         }
         *                     }
         *                 }|null,
         *                 description: string,
         *                 method: string,
         *                  header?: nlist<array{
         *                      key: string,
         *                      value: string,
         *                      type: string,
         *                  }>,
         *                  url: array{
         *                      host: nlist<string>,
         *                      path: nlist<string>,
         *                      raw: string,
         *                      query?: nlist<array{
         *                          key: string,
         *                          value: string
         *                      }>|null
         *                  },
         *             }
         *         }>
         *     }>,
         *     auth: array{
         *         type: string,
         *         bearer: nlist<array{
         *             key: string,
         *             value: string,
         *             type: string
         *         }>
         *     },
         *     event?: array{
         *         listen: string,
         *         script: array{
         *             type: string,
         *             exec: nlist<string>
         *         }
         *     }|null
         * } $items
         */
        $items = [];

        foreach ($data as $key => $item) {
            if ($contextService->isStaging() || $contextService->isProd()) {
                if (!str_starts_with($key, 'app_api2_')) {
                    continue;
                }

                if (str_contains($key, 'hidden')) {
                    continue;
                }
            }

            if (
                !str_starts_with($item['defaults']['_controller'], 'App')
                && !str_starts_with($item['defaults']['_controller'], 'Nektria')
            ) {
                continue;
            }

            $suf = '';
            $folder3 = '';
            if (str_starts_with($item['defaults']['_controller'], 'Nektria')) {
                $suf = ' SDK';
                $folder3 = 'sdk';
            }

            $parts = explode('\\', $item['defaults']['_controller']);
            $folder1 = $parts[2];
            $folder2 = explode('Controller', $parts[3])[0];

            if (!isset($bcs[$folder1])) {
                $bcs[$folder1] = [
                    'name' => $folder1,
                    'item' => [],
                ];

                if ($folder1 === 'Private') {
                    $bcs[$folder1]['auth'] = [
                        'type' => 'bearer',
                        'bearer' => [
                            [
                                'key' => 'token',
                                'value' => '{{api_admin_key}}',
                                'type' => 'string',
                            ],
                        ],
                    ];
                } elseif ($folder1 === 'Admin') {
                    $bcs[$folder1]['auth'] = [
                        'type' => 'apikey',
                        'apikey' => [
                            [
                                'key' => 'value',
                                'value' => '{{api_admin_key}}',
                                'type' => 'string',
                            ],
                            [
                                'key' => 'key',
                                'value' => 'x-api-id',
                                'type' => 'string',
                            ],
                        ],
                    ];
                } elseif (str_starts_with($folder1, 'Api') || $folder1 === 'Web') {
                    $bcs[$folder1]['auth'] = [
                        'type' => 'apikey',
                        'apikey' => [
                            [
                                'key' => 'value',
                                'value' => '{{api_key}}',
                                'type' => 'string',
                            ],
                            [
                                'key' => 'key',
                                'value' => 'x-api-id',
                                'type' => 'string',
                            ],
                        ],
                    ];
                }
            }

            if (!isset($ctrls["{$folder1}_{$folder2}_{$folder3}"])) {
                $ctrls["{$folder1}_{$folder2}_{$folder3}"] = [
                    'name' => "{$folder2}{$suf}",
                    'item' => [],
                ];
            }

            $ctrls["{$folder1}_{$folder2}_{$folder3}"]['item'][] = $this->buildPostmanRequest(
                $key,
                $host,
                $item,
                $contextService,
            );
        }

        if ($contextService->isLocalEnvironment() || $contextService->isQA()) {
            $data = [];

            try {
                $command = new Process(array_merge(['../bin/console', 'list', '--format=json']));
                $command->run();

                $data = JsonUtil::decode($command->getOutput())['commands'];
            } catch (Throwable) {
                $command = new Process(array_merge(['../bin/console', 'list', '--raw']));
                $command->run();

                $lines = explode("\n", $command->getOutput());
                foreach ($lines as $line) {
                    $name = explode(' ', $line)[0];
                    $data[] = [
                        'name' => $name,
                        'definition' => [
                            'arguments' => [],
                        ],
                    ];
                }
            }

            $adminConsole = [];
            $sdkConsole = [];
            $consoleItems = [];
            foreach ($data as $item) {
                if (
                    !str_starts_with($item['name'], 'admin:')
                    && !str_starts_with($item['name'], 'sdk:')
                ) {
                    continue;
                }

                $args = [];
                foreach ($item['definition']['arguments'] as $arg) {
                    if ($arg['is_required'] === true) {
                        $args[] = $arg['name'];
                    } else {
                        $args[] = "[{$arg['name']}]";
                    }
                }

                $body = [
                    'command' => $item['name'],
                    'args' => $args,
                ];

                $transformed = [
                    'name' => $item['name'],
                    'request' => [
                        'body' => [
                            'mode' => 'raw',
                            'raw' => JsonUtil::encode($body, true),
                            'options' => [
                                'raw' => [
                                    'language' => 'json',
                                ],
                            ],
                        ],
                        'description' => $item['name'],
                        'method' => 'PATCH',
                        'url' => [
                            'raw' => "{$host}/api/admin/tools/console",
                            'host' => [$host],
                            'path' => ['api/admin/tools/console'],
                        ],
                    ],
                ];

                if (str_starts_with($item['name'], 'admin:')) {
                    $adminConsole[] = $transformed;
                } else {
                    $sdkConsole[] = $transformed;
                }
            }

            if (count($adminConsole) > 0) {
                $consoleItems[] = [
                    'name' => 'Admin',
                    'item' => $adminConsole,
                ];
            }

            if (count($sdkConsole) > 0) {
                $consoleItems[] = [
                    'name' => 'SDK',
                    'item' => $sdkConsole,
                ];
            }

            $bcs['Console'] = [
                'name' => 'Console',
                'item' => $consoleItems,
                'auth' => [
                    'type' => 'apikey',
                    'apikey' => [
                        [
                            'key' => 'value',
                            'value' => '{{api_admin_key}}',
                            'type' => 'string',
                        ],
                        [
                            'key' => 'key',
                            'value' => 'x-api-id',
                            'type' => 'string',
                        ],
                    ],
                ],
            ];
        }

        foreach ($ctrls as $key => $ctrl) {
            $f1 = explode('_', $key)[0];
            $bcs[$f1]['item'][] = $ctrl;
        }

        foreach ($bcs as $bc) {
            $items[] = $bc;
        }

        $host = "{{host_{$contextService->project}}}";
        $host = str_replace('-', '_', $host);
        $fixedProjectName = $contextService->project;
        $parts = explode('-', $fixedProjectName);
        foreach ($parts as $i => $part) {
            $parts[$i] = ucfirst($part);
        }
        $fixedProjectName = implode(' ', $parts);
        $project = $contextService->project;
        $uri = $this->request->getUri();

        $extraLine = '';
        if ($this->context->isPlayEnvironment()) {
            $extraLine = "\n| `api_admin_key` | API key used to authenticate requests |";
        }

        $cleanHost = str_replace(['{{', '}}'], '', $host);

        return [
            'info' => [
                '_exporter_id' => '4175778',
                '_postman_id' => $postmanId,
                'description' => "## {$fixedProjectName}\n\n" .
                    "This collection covers the **{$fixedProjectName}** service.\n\n## " .
                    "Getting Started\n\nBefore sending any request, make sure to configure the following variables " .
                    "in your active environment:\n\n| Variable | Description |\n| --- | --- |\n| `{$cleanHost}` | " .
                    "Base URL of the {$fixedProjectName} service (e.g. `https://{$project}.nektria.net`) |\n| " .
                    "`api_key` | API key used to authenticate requests |{$extraLine}\n\n> " .
                    '**Note:** Variables prefixed with a hyphen (`-`) ' .
                    "are optional. Remove the hyphen if you want to include the value in the request.\n\n" .
                    "Download {$fixedProjectName}'s last version collection from `$uri` .\n\n" .
                    "### [$uri]($uri)",
                'name' => $fixedProjectName,
                'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            ],
            'item' => $items,
            'auth' => [],
            'event' => [],
        ];
    }

    /**
     * @param array{
     *          path: string,
     *          method: string,
     *          header?: nlist<array{
     *              key: string,
     *              value: string,
     *              type: string,
     *          }>,
     *          defaults: array{
     *              _controller: string,
     *          }
     *      } $data
     *
     * @return array{
     *          name: string,
     *          request: array{
     *              header?: nlist<array{
     *                  key: string,
     *                  value: string,
     *                  type: string,
     *              }>,
     *         body?: array{
     *             mode: string,
     *             raw?: string,
     *             formdata?: nlist<array{
     *                key: string,
     *                type: string,
     *                src: nlist<string>
     *             }>,
     *             options?: array{
     *                 raw: array{
     *                     language: string
     *                 }
     *             }
     *         },
     *         description: string,
     *         method: string,
     *              header?: nlist<array{
     *                  key: string,
     *                  value: string,
     *                  type: string,
     *              }>,
     *         url: array{
     *            raw: string,
     *            host: nlist<string>,
     *            path: nlist<string>,
     *              header?: nlist<array{
     *                  key: string,
     *                  value: string,
     *                  type: string,
     *              }>,
     *            query?: nlist<array{
     *                key: string,
     *                value: string
     *            }>
     *         },
     *     },
     *     event?: nlist<array{
     *         listen: string,
     *         script: array{
     *             type: string,
     *             exec: nlist<string>
     *         }
     *     }>|null
     * }
     */
    private function buildPostmanRequest(string $key, string $host, array $data, ContextService $contextService): array
    {
        $origin = 'External/Postman';
        if ($this->context->isPlayEnvironment()) {
            $origin = 'Nektria/Postman';
        }

        $extraHeader = [
            [
                'key' => 'x-nektria-app',
                'value' => str_contains($contextService->project, 'proxy')
                    ? 'nektria-proxy'
                    : $contextService->project,
                'type' => 'text',
            ],
            [
                'key' => 'X-origin',
                'value' => $origin,
                'type' => 'text',
            ],
            [
                'key' => 'Accept-Language',
                'value' => 'es-ES',
                'type' => 'text',
            ],
        ];

        if ($this->context->isPlayEnvironment()) {
            $extraHeader[] = [
                'key' => 'x-trace',
                'value' => '00000000-0000-4000-8000-000000000000',
                'type' => 'text',
            ];
        }

        $public = $contextService->isStaging() || $contextService->isProd();
        $description = $public ? $key : "{$key} ({$data['defaults']['_controller']})";
        $path = $data['path'];
        $path = str_replace(['{', '}'], [':', ''], $path);
        $path = str_replace(':tenantId', '{{tenantId}}', $path);

        $pathArgs = [];

        $pathParts = explode('{{', $path);

        foreach ($pathParts as $part) {
            if (!str_starts_with($part, ':')) {
                continue;
            }

            $part = explode('}}', $part)[0];
            $pathArgs[] = "pm.collectionVariables.set('{$part}', 'value');";
        }

        $url = "{$host}{$path}";
        $path = substr($path, 1);
        $method = explode('|', $data['method'])[0];
        $name = explode('::', $data['defaults']['_controller'])[1];

        $fixedName = '';
        foreach (str_split($name) as $letter) {
            if ($letter >= 'A' && $letter <= 'Z' && $fixedName !== '') {
                $fixedName .= ' ';
            }
            $fixedName .= $letter;
        }
        $fixedName = ucwords($fixedName);
        $fixedName = str_replace('Execute ', '', $fixedName);

        $file = str_replace('\\', '/', explode('::', $data['defaults']['_controller'])[0]) . '.php';
        $file = str_replace(['App', 'Nektria/'], ['/workspace/src', '/workspace/vendor/nektria/php-sdk/src/'], $file);

        $json = $this->buildPostmanRequestBody($file, $name);

        if ($json !== null && $method === 'GET') {
            $query = [];
            foreach ($json as $k => $value) {
                if ($value === true) {
                    $value = 'true';
                } elseif ($value === false) {
                    $value = 'false';
                } elseif ($value === null) {
                    $value = 'null';
                } elseif (is_array($value)) {
                    $value = implode(',', $value);
                } else {
                    $value = (string) $value;
                }

                $query[] = [
                    'key' => str_starts_with($k, '-') ? substr($k, 1) : $k,
                    'value' => $value,
                ];
            }

            return [
                'name' => $fixedName,
                'request' => [
                    'description' => $description,
                    'method' => $method,
                    'header' => $extraHeader,
                    'url' => [
                        'raw' => $url,
                        'host' => [$host],
                        'path' => [$path],
                        'query' => $query,
                    ],
                ],
                'event' => [
                    [
                        'listen' => 'prerequest',
                        'script' => [
                            'type' => 'text/javascript',
                            'exec' => $pathArgs,
                        ],
                    ],
                ],
            ];
        }

        if ($json !== null && $method === 'POST' && str_contains($key, '_upload')) {
            $formData = [];
            foreach (array_keys($json) as $field) {
                $formData[] = [
                    'key' => $field,
                    'type' => 'file',
                    'src' => [],
                ];
            }

            return [
                'name' => $fixedName,
                'request' => [
                    'body' => [
                        'mode' => 'formdata',
                        'formdata' => $formData,
                    ],
                    'description' => $description,
                    'method' => $method,
                    'header' => $extraHeader,
                    'url' => [
                        'raw' => $url,
                        'host' => [$host],
                        'path' => [$path],
                    ],
                ],
                'event' => [
                    [
                        'listen' => 'prerequest',
                        'script' => [
                            'type' => 'text/javascript',
                            'exec' => $pathArgs,
                        ],
                    ],
                ],
            ];
        }

        if ($json !== null) {
            return [
                'name' => $fixedName,
                'request' => [
                    'body' => [
                        'mode' => 'raw',
                        'raw' => JsonUtil::encode($json, true),
                        'options' => [
                            'raw' => [
                                'language' => 'json',
                            ],
                        ],
                    ],
                    'description' => $description,
                    'method' => $method,
                    'header' => $extraHeader,
                    'url' => [
                        'raw' => $url,
                        'host' => [$host],
                        'path' => [$path],
                    ],
                ],
                'event' => [
                    [
                        'listen' => 'prerequest',
                        'script' => [
                            'type' => 'text/javascript',
                            'exec' => $pathArgs,
                        ],
                    ],
                ],
            ];
        }

        return [
            'name' => $fixedName,
            'request' => [
                'description' => $description,
                'method' => $method,
                'header' => $extraHeader,
                'url' => [
                    'raw' => $url,
                    'host' => [$host],
                    'path' => [$path],
                ],
            ],
            'event' => [
                [
                    'listen' => 'prerequest',
                    'script' => [
                        'type' => 'text/javascript',
                        'exec' => $pathArgs,
                    ],
                ],
            ],
        ];
    }

    /**
     * @param non-empty-string $file
     * @return nmap<mixed>|null
     */
    private function buildPostmanRequestBody(string $file, string $method): ?array
    {
        $content = FileUtil::read($file);
        $fileLines = explode("\n", $content);
        $lines = [];
        $inside = false;
        foreach ($fileLines as $line) {
            if (str_starts_with($line, "    public function {$method}")) {
                $inside = true;
            }

            if ($inside) {
                $lines[] = $line;

                if ($line === '    }') {
                    break;
                }
            }
        }

        $found = false;
        $body = [];

        $hash = [];

        $previousLine = '';

        $defaultNow = Clock::now();
        $defaultStartTime = $defaultNow->setTime(16);
        $defaultEndTime = $defaultNow->setTime(18);

        foreach ($lines as $line) {
            $line = $previousLine . StringUtil::trim($line);
            $previousLine = '';
            // A comma can separate the field and the two limits across multiple lines.
            if (preg_match('/->(?:get|retrieve)(?:Min|Max|Range)\w+\([^)]*$/', $line) === 1) {
                $previousLine = $line;

                continue;
            }
            if (
                !str_ends_with($line, ',')
                && !str_ends_with($line, ';')
                && !str_ends_with($line, '}')
                && !str_ends_with($line, '{')
            ) {
                $previousLine = $line;

                continue;
            }

            if (
                !str_contains($line, '->requestData->')
                && !str_contains($line, '->getFile(')
                && !str_contains($line, '->retrieveFile(')
            ) {
                continue;
            }

            if (
                str_contains($line, '->requestData->hasField')) {
                continue;
            }

            $optional = false;
            $pagination = false;
            $matches = [];
            if (str_contains($line, '->retrievePagination')) {
                $optional = true;
                $pagination = true;
            }

            if (!$pagination) {
                if (str_contains($line, '->getFile')) {
                    $optional = true;
                    $pattern = '/get(\w+)\((\'|")([^\'"]+)\2/';
                } elseif (str_contains($line, '->retrieveFile')) {
                    $pattern = '/retrieve(\w+)\((\'|")([^\'"]+)\2/';
                } else {
                    $optional = !str_contains($line, '->requestData->retrieve');
                    $prefix = $optional ? 'get' : 'retrieve';
                    $pattern = '/requestData->' . $prefix . '(\w+)\(\s*(?:[^()]*?\bfield:\s*)?(\'|")([^\'"]+)\2/';
                }

                preg_match($pattern, $line, $matches);

                if (count($matches) === 0) {
                    throw new RuntimeException();
                }
                $found = true;
                $type = $matches[1];
                $name = $matches[3];
                $isList = str_ends_with($type, 'NList');
                if ($isList) {
                    $type = substr($type, 0, -5);
                }

                $sample = match ($type) {
                    'Address' => [
                        'addressLine1' => 'string',
                        'addressLine2' => 'string',
                        'city' => 'string',
                        'countryCode' => 'ES',
                        'elevator' => true,
                        'latitude' => 0.1,
                        'longitude' => 0.2,
                        'postalCode' => 'string',
                    ],
                    'File' => [],
                    'Array', 'ScalarNMap' => [],
                    'Bool' => true,
                    'Clock', 'ClockAsLocal', 'LocalClock', 'ClockFromLocal' => (string) $defaultNow,
                    'ClockTz' => $defaultNow->iso8601String(),
                    'Coordinates' => ['latitude' => 0.1, 'longitude' => 0.2],
                    'Date', 'LocalDate' => $defaultNow->dateString(),
                    'Email' => 'user@example.com',
                    'Float', 'NonNegativeFloat', 'PositiveFloat' => 1.2,
                    'NegativeFloat', 'NonPositiveFloat' => -1.2,
                    'Id' => self::SAMPLE_ID,
                    'IdsCSV' => 'ID_1,ID_2,...,ID_N',
                    'Int', 'NonNegativeInt', 'PositiveInt' => 1,
                    'NegativeInt', 'NonPositiveInt' => -1,
                    'Latitude' => 0.1,
                    'Length' => [],
                    'Longitude' => 0.2,
                    'MinInt', 'MaxInt', 'RangeInt',
                    'MinFloat', 'MaxFloat', 'RangeFloat',
                    'MinString', 'MaxString', 'MinMaxString' => $this->rangeSample($type, $line),
                    'Password' => 'example-password',
                    'Percentile' => 0.95,
                    'String', 'NonEmptyString' => 'string',
                    'Metadata' => [],
                    default => '?',
                };

                if ($type === 'String' || $type === 'NonEmptyString') {
                    if (str_contains($name, 'startTime')) {
                        $sample = $defaultStartTime->dateTimeString();
                    } elseif (str_contains($name, 'endTime')) {
                        $sample = $defaultEndTime->dateTimeString();
                    }
                }

                if ($sample === '?') {
                    throw new RuntimeException($type);
                }
                if ($isList) {
                    $sample = [$sample];
                }

                $parts = array_reverse(explode('.', $name));
                $partsLen = count($parts);

                foreach ($parts as $i => $part) {
                    if ($part === '') {
                        throw new RuntimeException("Invalid field name '{$name}'.");
                    }

                    if ($i === ($partsLen - 1)) {
                        if ($optional) {
                            $body["-{$part}"] = $sample;
                        } else {
                            $body[$part] = $sample;
                        }

                        break;
                    }

                    if (str_contains($part, '$')) {
                        $sample = [$sample];
                    } else {
                        $remain = '';
                        for ($j = $i + 1; $j < $partsLen; ++$j) {
                            $remain .= $parts[$j];
                        }

                        $mix = [];
                        if ($remain !== '') {
                            $mix = $hash[$remain] ?? [];
                        }

                        $mix[$part] = $sample;
                        $sample = $mix;
                        ksort($sample);

                        $hash[$remain] = $sample;
                    }
                }
            } else {
                $found = true;
                $body['maxResults'] = 100;
                $body['page'] = 1;
            }
        }

        if (!$found) {
            return null;
        }

        ksort($body);

        return $body;
    }

    private function rangeSample(string $type, string $line): int | float | string
    {
        preg_match('/->(?:get|retrieve)\w+\(([^)]*)\)/', $line, $call);
        $limits = [];
        foreach (explode(',', $call[1] ?? '') as $index => $argument) {
            if (preg_match('/^\s*(?:(min|max)(?:Length)?:\s*)?([+-]?[\d.]+(?:[eE][+-]?\d+)?)\s*$/', $argument, $match) !== 1) {
                continue;
            }

            $key = $match[1] !== '' ? $match[1] : ($index === 1 && !str_starts_with($type, 'Max') ? 'min' : 'max');
            $limits[$key] = $match[2];
        }

        if (str_ends_with($type, 'String')) {
            $length = max((int) ($limits['min'] ?? 0), min(6, (int) ($limits['max'] ?? 6)));

            return str_pad(substr('string', 0, $length), $length, 'x');
        }

        $sample = $limits['min'] ?? $limits['max'] ?? 1;

        return str_ends_with($type, 'Float') ? (float) $sample : (int) $sample;
    }
}
