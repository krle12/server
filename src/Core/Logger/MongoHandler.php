<?php

namespace App\Core\Logger;

use Monolog\Handler\AbstractProcessingHandler;
use Monolog\LogRecord;
use MongoDB\Client;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class MongoHandler extends AbstractProcessingHandler
{
    private ?\MongoDB\Collection $collection = null;

    public function __construct(
        #[Autowire('%mongo.url%')] private readonly string $url,
        #[Autowire('%mongo.db.name%')] private readonly string $db,
        #[Autowire('%mongo.enabled%')] private readonly bool $enabled,
        #[Autowire('%project.name%')] private readonly string $projectName,
    ) {
        parent::__construct(\Monolog\Logger::DEBUG, true);

        if ($this->enabled) {
            try {
                $client = new Client($this->url);
                $this->collection = $client->selectDatabase($this->db)->selectCollection('logs');
            } catch (\Exception $e) {
                
            }
        }
    }

    protected function write(LogRecord $record): void
    {
        if (!$this->enabled || !$this->collection) {
            return;
        }

        $context = $this->sanitizeContext($record->context);

        $this->collection->insertOne([
            'message'  => $record->message,
            'level'    => $record->level->getName(),
            'context'  => $context,
            'channel'  => $record->channel,
            'datetime' => $record->datetime->format('Y-m-d H:i:s'),
            'project'  => $this->projectName,
        ]);
    }

    private function sanitizeContext(array $context): array
    {
        array_walk_recursive($context, function (&$value) {
            if ($value instanceof \Doctrine\DBAL\ParameterType) {
                $value = $value->name;
            } elseif (is_object($value) && !method_exists($value, '__toString')) {
                $value = get_class($value);
            }
        });

        return $context;
    }
}