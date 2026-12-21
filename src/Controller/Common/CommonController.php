<?php

declare(strict_types=1);

namespace Nektria\Controller\Common;

use Nektria\Controller\Controller;
use Nektria\Document\ArrayDocument;
use Nektria\Document\DocumentResponse;
use Nektria\Dto\Clock;
use Nektria\Infrastructure\ArrayDocumentReadModel;
use Nektria\Service\ContextService;
use Nektria\Service\HealthService;
use Nektria\Util\Controller\Route;
use Nektria\Util\FileUtil;
use Nektria\Util\JsonUtil;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Throwable;

use function count;

use const PHP_VERSION;

readonly class CommonController extends Controller
{
    #[Route('/healthz', method: 'GET')]
    public function getServiceHealth(HealthService $healthService): DocumentResponse
    {
        $data = $healthService->check();
        ksort($data['results']);

        return $this->documentResponse(
            new ArrayDocument($data),
            count($data['errors']) === 0 ? DocumentResponse::HTTP_OK : DocumentResponse::HTTP_SERVICE_UNAVAILABLE,
        );
    }

    #[Route('/ping', method: 'GET')]
    public function getServicePing(): DocumentResponse
    {
        return $this->documentResponse(new ArrayDocument(['response' => 'pong']));
    }

    #[Route('/version', method: 'GET')]
    public function getProjectVersion(ContainerInterface $container, ContextService $contextService): DocumentResponse
    {
        $migrationVersion = null;

        try {
            if ($container->has(ArrayDocumentReadModel::class)) {
                /** @var ArrayDocumentReadModel $readModel */
                $readModel = $container->get(ArrayDocumentReadModel::class);
                $versions = $readModel->readCustom(
                    table: 'doctrine_migration_versions',
                    order: 'version',
                    page: 1,
                    limit: 100,
                    filters: [],
                );
                $migration = $versions->first()->data ?? ['version' => 'DoctrineMigrations\\none'];

                $migrationVersion = explode('\\', $migration['version'])[1];
            }
        } catch (Throwable) {
        }

        try {
            $versionFile = JsonUtil::decode(FileUtil::read('/workspace/NK_VERSION'));
        } catch (Throwable) {
            $versionFile = [
                'builtAt' => Clock::now()->toLocal('Europe/Madrid')->dateTimeString(),
                'hash' => '',
                'type' => 'Development',
                'version' => '',
            ];
        }
        $versionFile['env'] ??= $contextService->env();
        $versionFile['project'] ??= $contextService->project();
        $versionFile['migration'] = $migrationVersion;

        if ($this->requestData->hasField('php')) {
            $versionFile['php'] = PHP_VERSION;
        }

        return $this->documentResponse(new ArrayDocument($versionFile));
    }
}
