<?php

namespace App\Core\EventListener;

use App\Core\Dto\NATS\NATSMessage;
use App\Core\Entity\User;
use App\Core\Enum\NATSMessageBodyAction;
use App\Core\Enum\NATSMessageBodyType;
use App\Core\Service\NATSClientService;
use App\Core\Util\StringHelper;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
class EntityChangeNATSListener
{
    private array $insertions = [];
    private array $updates = [];
    private array $deletions = [];

    public static array $entitiesToNotifyFor = [
        User::class,
    ];

    public function __construct(
        private LoggerInterface $logger,
        private NATSClientService $natsClientService,
    ) {}

    private function getBaseClassName(object $entity): string
    {
        $className = get_class($entity);
        if (str_contains($className, 'Proxies\\__CG__\\')) {
            $className = substr($className, strpos($className, '\\__CG__\\') + 8);
        }
        return $className;
    }

    public function onFlush(OnFlushEventArgs $eventArgs): void
    {
        $objectManager = $eventArgs->getObjectManager();
        $unitOfWork = $objectManager->getUnitOfWork();

        $this->insertions = [];
        $this->updates = [];
        $this->deletions = [];

        $captureEntityFn = function (array $entities, array &$capturedEntities) {
            foreach ($entities as $entity) {
                $class = $this->getBaseClassName($entity);

                if (in_array($class, self::$entitiesToNotifyFor)) {
                    $capturedEntities[] = [
                        'id' => (string) $entity->getId(),
                        'entity' => $entity
                    ];
                }
            }
        };

        $captureEntityFn($unitOfWork->getScheduledEntityUpdates(), $this->updates);
        $captureEntityFn($unitOfWork->getScheduledEntityDeletions(), $this->deletions);
        $captureEntityFn($unitOfWork->getScheduledEntityInsertions(), $this->insertions);
        
        if (!empty($this->updates) || !empty($this->insertions) || !empty($this->deletions)) {
            $this->logger->info("Doctrine flush detected relevant changes", [
                'insertions' => count($this->insertions),
                'updates' => count($this->updates),
                'deletions' => count($this->deletions),
            ]);
        }
    }

    public function postFlush(PostFlushEventArgs $eventArgs): void
    {

        if (empty($this->insertions) && empty($this->updates) && empty($this->deletions)) {
            return;
        }

        $objectManager = $eventArgs->getObjectManager();
        $unitOfWork = $objectManager->getUnitOfWork();

        $triggerNotifyFn = function (array $changes, NATSMessageBodyAction $action) use ($unitOfWork) {
            foreach ($changes as $change) {
                $entity = $change['entity'];
                $class = $this->getBaseClassName($entity);
                
                $data = $this->prepareData($action, $entity);

                $this->notify($action, $class, $change['id'], $data);
            }
        };

        $triggerNotifyFn($this->updates, NATSMessageBodyAction::UPDATED);
        $triggerNotifyFn($this->deletions, NATSMessageBodyAction::DELETED);
        $triggerNotifyFn($this->insertions, NATSMessageBodyAction::CREATED);
        
        $this->insertions = [];
        $this->updates = [];
        $this->deletions = [];
    }

    private function notify(NATSMessageBodyAction $action, string $entityClass, string $entityId, array $data = []): void
    {
        $shortName = (new \ReflectionClass($entityClass))->getShortName();
        $entityName = StringHelper::camelCaseToSnakeCase($shortName);

        $subject = NATSClientService::generateSubject($entityName, $action->value, $entityId);

        $this->logger->info("Notify and publish on NATS: " . $subject);

        $recipientId = $entityId;

        $message = NATSMessage::factory(
            $subject,
            $entityName,
            NATSMessageBodyType::NOTIFY,
            $action,
            $data,
            null, 
            $recipientId
        );

        $this->natsClientService->publish($subject, $message);
    }

    private function prepareData(NATSMessageBodyAction $action, object $entity): array
    {
        if ($action === NATSMessageBodyAction::DELETED) {
            return ['id' => (string) $entity->getId()];
        }

        $data = [];
        if (method_exists($entity, 'getId')) {
            $data['id'] = (string) $entity->getId();
        }
        if (method_exists($entity, 'getEmail')) {
            $data['email'] = $entity->getEmail();
        }
        if (method_exists($entity, 'getRoles')) {
            $data['roles'] = $entity->getRoles();
        }

        return $data;
    }
}