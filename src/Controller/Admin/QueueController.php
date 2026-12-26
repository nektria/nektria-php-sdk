<?php

declare(strict_types=1);

namespace Nektria\Controller\Admin;

use Nektria\Controller\Controller;
use Nektria\Document\ArrayDocument;
use Nektria\Document\DocumentResponse;
use Nektria\Infrastructure\ArrayDocumentReadModel;
use Nektria\Util\Controller\Route;

#[Route('/api/admin/queues')]
readonly class QueueController extends Controller
{
    /**
     * @param non-empty-string $queue
     */
    #[Route('/{queue}', method: 'DELETE')]
    public function deleteQueueMessages(ArrayDocumentReadModel $arrayDocumentReadModel, string $queue): DocumentResponse
    {
        $arrayDocumentReadModel->deleteAQueue($queue);

        return $this->emptyResponse();
    }

    /**
     * @param non-empty-string $queue
     * @param non-empty-string $field
     * @param non-empty-string $value
     */
    #[Route('/{queue}/{field}/{value}', method: 'DELETE')]
    public function deleteQueueMessagesByFieldValue(
        ArrayDocumentReadModel $arrayDocumentReadModel,
        string $queue,
        string $field,
        string $value,
    ): DocumentResponse {
        $arrayDocumentReadModel->deleteQueuesFromFieldAndValue(
            $queue,
            field: $field,
            value: $value,
        );

        return $this->emptyResponse();
    }

    #[Route('', method: 'GET')]
    public function getMessageCountsByQueueAndClass(ArrayDocumentReadModel $arrayDocumentReadModel): DocumentResponse
    {
        $list = $arrayDocumentReadModel->readAllQueuesMessages();

        $queues = $list->classify('queue_name');
        $data = [];

        foreach ($queues as $name => $messages) {
            $data[$name] = $messages->data($this->context);
        }

        return $this->documentResponse(new ArrayDocument($data));
    }

    /**
     * @param non-empty-string $ref
     */
    #[Route('/{ref}', method: 'GET')]
    public function getQueueMessageFieldValues(
        string $ref,
        ArrayDocumentReadModel $arrayDocumentReadModel,
    ): DocumentResponse {
        $list = $arrayDocumentReadModel->readValuesFromQueueMessages(
            queue: $ref,
            field: $this->requestData->retrieveNonEmptyString('field'),
        );

        return $this->documentResponse($list);
    }
}
