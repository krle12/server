<?php

namespace App\Core\Service;

use App\Core\Dto\NATS\NATSMessage;
use Basis\Nats\Client;
use Basis\Nats\Configuration;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class NATSClientService
{
    private Client $natsClient;
    private bool $connected = false;

    public function __construct(
        private LoggerInterface $logger,
        #[Autowire('%env(NATS_HOST)%')] private readonly string $natsHost,
        #[Autowire('%env(NATS_PORT)%')] private readonly string $natsPort,
        #[Autowire('%env(NATS_USERNAME)%')] private readonly string $natsUsername,
        #[Autowire('%env(NATS_PASSWORD)%')] private readonly string $natsPassword,
        #[Autowire('%env(bool:NATS_ENABLED)%')] private readonly bool $enabled,
    ) {
        if (!$this->enabled) {
            $this->logger->warning("NATS is disabled by configuration");
            return;
        }

        try {
            $this->natsClient = $this->createClient();
            $this->connected = true;
        } catch (\Throwable $e) {
            $this->logger->error("Could not connect to NATS on startup: " . $e->getMessage());
        }
    }

    private function createClient(): Client
    {
        $config = new Configuration(
            host: $this->natsHost,
            port: (int)$this->natsPort,
            user: $this->natsUsername,
            pass: $this->natsPassword,
            timeout: 1.0 
        );

        $client = new Client($config);
        

        return $client;
    }

    public function publish(string $subject, NATSMessage $message): void
    {
        if (!$this->enabled) {
            return;
        }

        try {
            if (!$this->connected || !$this->natsClient->ping()) {
                $this->reconnectToNats();
            }
            
            if (!$this->connected) {
                $this->logger->error("Cannot publish message, NATS not connected.");
                return;
            }

            $this->logger->info("Publishing to {$subject}");

            $stream = $this->natsClient->getApi()->getStream('user_notifications');

            if ($stream === null) {

                $this->logger->error("NATS stream 'user_notifications' not found. Cannot publish.");
                
                return;
            }

            $stream->put('user.notifications', json_encode($message));

            $this->logger->info("Published message to NATS stream '{$stream->getName()}'");

        } catch (\Throwable $e) {
            $this->logger->error("Failed to publish to NATS: " . $e->getMessage());
        }
    }

        public static function generateSubject(
        string $contextName,
        string $action = '',
        string $entityId = null,
    ): string {
        $subject = implode('.', ['user.notifications', $contextName]);

        $subject .= (!empty($entityId) ? '.' . $entityId : '');

        if(!empty($action)) {
            $subject .= '.' . $action;
        }

        return str_replace(' ', '', $subject);
    }

    private function reconnectToNats(): void
    {
        $this->logger->warning("Reconnecting to NATS");
        try {
            $this->natsClient = $this->createClient();
            if ($this->natsClient->ping()) {
                $this->connected = true;
                $this->logger->info("Reconnected to NATS.");
            }
        } catch (\Throwable $e) {
            $this->connected = false;
            $this->logger->error("Reconnection failed: " . $e->getMessage());
        }
    }
}