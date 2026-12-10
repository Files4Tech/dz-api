<?php

namespace App\Service\Analytics;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Saves the traces of a request (page visit, login, API call) after the response is sent.
 *
 * The listeners give the traces with record() during the request. On kernel.terminate, with
 * PHP-FPM, the visitor already has the response: the location of the IP address and the
 * database queries do not slow down the page.
 */
final class TrafficRecorder implements ResetInterface
{
    /**
     * @var list<Traceable>
     */
    private array $traces = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly IpLocator $ipLocator,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function record(Traceable $trace): void
    {
        $this->traces[] = $trace;
    }

    // After the listeners of kernel.terminate that record traces.
    #[AsEventListener(KernelEvents::TERMINATE, priority: -100)]
    public function save(): void
    {
        $traces = $this->traces;
        $this->traces = [];

        foreach ($traces as $trace) {
            try {
                $trace->setLocation($this->ipLocator->locate($trace->getIpAddress()));
                $this->insert($trace);
            } catch (\Throwable $exception) {
                // The statistics must never break the site.
                $this->logger->error('A trace could not be saved: {message}', ['message' => $exception->getMessage(), 'exception' => $exception]);
            }
        }
    }

    public function reset(): void
    {
        $this->traces = [];
    }

    /**
     * Inserts the trace with one SQL query. A flush() of the entity manager would also save
     * the changes that the request did not save on purpose, such as the data of an invalid form.
     */
    private function insert(Traceable $trace): void
    {
        /** @var ClassMetadata<Traceable> $metadata */
        $metadata = $this->entityManager->getClassMetadata($trace::class);
        $data = [];
        $types = [];
        foreach ($metadata->getFieldNames() as $field) {
            if ($metadata->isIdentifier($field)) {
                continue;
            }
            $column = $metadata->getColumnName($field);
            $data[$column] = $metadata->getFieldValue($trace, $field);
            $types[$column] = $metadata->getTypeOfField($field);
        }

        // The ManyToOne associations, such as the member who opened the page.
        foreach ($metadata->getAssociationNames() as $association) {
            if (!$metadata->isSingleValuedAssociation($association)) {
                continue;
            }
            // Each related entity (User, ApiToken) has a getId() method.
            $related = $metadata->getFieldValue($trace, $association);
            $data[$metadata->getSingleAssociationJoinColumnName($association)] = $related?->getId();
        }

        $this->entityManager->getConnection()->insert($metadata->getTableName(), $data, $types);
    }
}
