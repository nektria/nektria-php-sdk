<?php

declare(strict_types=1);

namespace Nektria\Controller\Common;

use Nektria\Controller\Controller;
use Nektria\Exception\ResourceNotFoundException;
use Nektria\Util\Controller\Route;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

#[Route('/openapi')]
readonly class OpenApiController extends Controller
{
    #[Route(method: 'GET')]
    public function getOpenApiDocumentation(string $projectDir): BinaryFileResponse
    {
        $context = $this->requestData->getString('context');
        $type = $this->requestData->getString('type');

        $file = "{$projectDir}/public/{$type}.{$context}.yaml";

        if (!file_exists($file)) {
            throw new ResourceNotFoundException('Documentation', null);
        }

        $response = new BinaryFileResponse($file);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, "{$type}.{$context}.yaml");

        return $response;
    }
}
