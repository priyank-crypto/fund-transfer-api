<?php

namespace App\Tests\Functional;

use App\Entity\Account;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class TransferControllerTest extends WebTestCase
{
    private EntityManagerInterface $em;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient(); // boots the kernel once in a supported way
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $connection = $this->em->getConnection();

        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        $connection->executeStatement('TRUNCATE TABLE accounts');
        $connection->executeStatement('TRUNCATE TABLE money_transfers');
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');

        $source = new Account('ACC_SOURCE', '100.00');
        $destination = new Account('ACC_DEST', '0.00');

        $this->em->persist($source);
        $this->em->persist($destination);
        $this->em->flush();
    }

    public function testSuccessfulTransfer(): void
    {
        $payload = [
            'source_account_id' => 'ACC_SOURCE',
            'destination_account_id' => 'ACC_DEST',
            'amount' => '10.00',
            'idempotency_key' => 'test-key-1',
        ];

        $this->client->request(
            'POST',
            '/api/transfers',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR)
        );

        $this->assertResponseStatusCodeSame(201);

        $data = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertEquals('COMPLETED', $data['status']);
        $this->assertArrayHasKey('transfer_id', $data);
    }
}


