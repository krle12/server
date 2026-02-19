<?php

namespace App\Core\Dto\NATS;

use App\Core\Enum\NATSMessageBodyAction;
use App\Core\Enum\NATSMessageBodyType;
use JsonSerializable;
use Symfony\Component\Uid\Uuid;

class NATSMessage implements JsonSerializable
{
    private string $idMessage;
    private string $context;

    public function __construct(
        private string $subject,
        string $context,
        private readonly NATSMessageBodyType $type,
        private readonly NATSMessageBodyAction $action,
        private readonly NATSMessageBody $body,
        private readonly array $data = [],
        private readonly ?string $idSender = null,
        private readonly ?string $idRecipient = null,
        private readonly ?string $call = null,
    ) {
        $this->idMessage = Uuid::v7()->toRfc4122();
        $this->context   = 'server.' . $context;
    }

    public static function factory(
        string $subject,
        string $context,
        NATSMessageBodyType $type,
        NATSMessageBodyAction $action,
        array $data = [],
        string $idSender = null,
        string $idRecipient = null,
        string $call = null
    ): NATSMessage {
        $body = new NATSMessageBody($type, $action, $data, $call);

        return new NATSMessage($subject, $context, $type, $action, $body, $data, $idSender, $idRecipient, $call);
    }

    public function jsonSerialize(): array {
        return [
            'id_message'  => $this->idMessage,
            'body'        => $this->body,
            'context'     => $this->context,
            'subject'     => $this->subject,
            'idRecipient' => $this->idRecipient,
            'idSender'    => $this->idSender
        ];
    }
}