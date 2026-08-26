<?php

namespace App\Patterns\Proxy;

/**
 * PROXY PATTERN (subject interface)
 *
 * Both the real service and its protection proxy implement this, so
 * ajax/chat.php and ajax/signaling.php always talk to the proxy without
 * knowing it's a proxy.
 */
interface ConsultationServiceInterface
{
    public function sendMessage(int $consultationId, int $requestingUserId, string $body): void;

    /** @return array<int,array{id:int,sender_id:int,body:string,sent_at:string}> */
    public function fetchMessages(int $consultationId, int $requestingUserId, int $sinceId = 0): array;

    public function getRoomId(int $consultationId, int $requestingUserId): string;
}
