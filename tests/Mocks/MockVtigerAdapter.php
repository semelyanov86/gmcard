<?php

declare(strict_types=1);

namespace Tests\Mocks;

use App\Contracts\VtigerCrmInterface;
use App\Data\PopUpData;
use App\Data\VtigerContactData;
use App\Data\VtigerPotentialData;

class MockVtigerAdapter implements VtigerCrmInterface
{
    public function createLead(PopUpData $dto): array
    {
        return [
            'id' => '10x123',
            'lastname' => $dto->name ?? 'Test',
            'email' => $dto->email ?? 'test@example.com',
        ];
    }

    public function createContact(VtigerContactData $dto): string
    {
        return '12x456';
    }

    public function createPotential(VtigerPotentialData $dto): string
    {
        return '13x789';
    }

    public function findContactByEmail(string $email): ?string
    {
        return null;
    }

    public function findPotentialBySource(string $source): ?string
    {
        return null;
    }

    public function findPotentialOfContact(string $contactId, string $namePrefix): ?string
    {
        return null;
    }
}
