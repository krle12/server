<?php

namespace App\Core\Dto\NATS;

use App\Core\Enum\NATSMessageBodyAction;
use App\Core\Enum\NATSMessageBodyType;
use JsonSerializable;

class NATSMessageBody implements JsonSerializable
{
    public function __construct(
        private readonly NATSMessageBodyType $type,
        private readonly NATSMessageBodyAction $action,
        private readonly array $data = [],
        private readonly ?string $call = null
    ) {}

    public function jsonSerialize(): array
    {
        return [
            'type' => $this->type->value,
            'action' => $this->action->value,
            'data' => $this->data,
            'call' => $this->call
        ];
    }
}