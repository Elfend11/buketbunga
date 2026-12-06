<?php

namespace App\Contracts;

use App\Models\Conversation;

interface ChatAssistantInterface
{
    public function sendWelcomeGreeting(Conversation $conversation): void;

    public function handleCustomerMessage(Conversation $conversation, string $message): bool;

    public function handleMenuChoice(Conversation $conversation, string $choice): void;
}
