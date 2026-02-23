<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'accounts')]
class Account
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 64, unique: true)]
    private string $externalId;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 2)]
    private string $balance;

    #[ORM\Version]
    #[ORM\Column(type: 'integer')]
    private int $version = 1;

    public function __construct(string $externalId, string $initialBalance)
    {
        $this->externalId = $externalId;
        $this->balance = $initialBalance;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getExternalId(): string
    {
        return $this->externalId;
    }

    public function getBalance(): string
    {
        return $this->balance;
    }

    public function credit(string $amount): void
    {
        $this->balance = bcadd($this->balance, $amount, 2);
    }

    public function debit(string $amount): void
    {
        if (bccomp($this->balance, $amount, 2) < 0) {
            throw new \RuntimeException('Insufficient funds');
        }

        $this->balance = bcsub($this->balance, $amount, 2);
    }
}


