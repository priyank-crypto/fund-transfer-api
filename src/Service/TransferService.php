<?php

namespace App\Service;

use App\Entity\Account;
use App\Entity\MoneyTransfer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class TransferService
{
    private EntityManagerInterface $em;
    private CacheInterface $cache;
    private LoggerInterface $logger;

    public function __construct(
        EntityManagerInterface $em,
        CacheInterface $cache,
        LoggerInterface $logger
    ) {
        $this->em = $em;
        $this->cache = $cache;
        $this->logger = $logger;
    }

    /**
     * Executes a money transfer in a single database transaction.
     *
     * @throws \RuntimeException on validation or processing errors
     */
    public function transfer(
        string $idempotencyKey,
        string $sourceExternalId,
        string $destinationExternalId,
        string $amount
    ): MoneyTransfer {
        if ($sourceExternalId === $destinationExternalId) {
            throw new \RuntimeException('Source and destination accounts must differ');
        }

        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new \RuntimeException('Amount must be positive');
        }

        $cacheKey = sprintf('transfer_idem_%s', hash('sha256', $idempotencyKey));

        // Two requests with the same idempotency key arrive at the exact same time
        // we can implement a lock to prevent the same request from being processed twice (RACE CONDITION)

        /** @var MoneyTransfer $transfer */
        $transfer = $this->cache->get($cacheKey, function (ItemInterface $item) use (
            $sourceExternalId,
            $destinationExternalId,
            $amount
        ) {
            $item->expiresAfter(3600);
            return $this->doTransfer($sourceExternalId, $destinationExternalId, $amount);
        });

        return $transfer;
    }

    private function doTransfer(
        string $sourceExternalId,
        string $destinationExternalId,
        string $amount
    ): MoneyTransfer {
        $this->em->beginTransaction();

        try {
            $accountRepo = $this->em->getRepository(Account::class);

            /** @var Account|null $source */
            $source = $accountRepo->findOneBy(['externalId' => $sourceExternalId]);
            /** @var Account|null $destination */
            $destination = $accountRepo->findOneBy(['externalId' => $destinationExternalId]);

            if (!$source || !$destination) {
                throw new \RuntimeException('One or both accounts not found');
            }

            $source->debit($amount);
            $destination->credit($amount);

            $transfer = new MoneyTransfer(
                bin2hex(random_bytes(16)),
                $source,
                $destination,
                $amount
            );

            $transfer->markCompleted();

            $this->em->persist($transfer);
            $this->em->flush();
            $this->em->commit();

            $this->logger->info('Transfer completed', [
                'transfer_id' => $transfer->getExternalId(),
                'source' => $sourceExternalId,
                'destination' => $destinationExternalId,
                'amount' => $amount,
            ]);

            return $transfer;
        } catch (\Throwable $e) {
            $this->em->rollback();
            $this->logger->error('Transfer failed', [
                'source' => $sourceExternalId,
                'destination' => $destinationExternalId,
                'amount' => $amount,
                'error' => $e->getMessage(),
            ]);

            throw new \RuntimeException('Transfer failed: ' . $e->getMessage(), 0, $e);
        }
    }
}


