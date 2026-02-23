<?php

namespace App\Controller;

use App\Service\TransferService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class TransferController extends AbstractController
{
    #[Route('/api/transfers', name: 'create_transfer', methods: ['POST'])]
    public function create(Request $request, TransferService $transferService): JsonResponse
    {
        $data = json_decode($request->getContent() ?: '{}', true);

        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], 400);
        }

        $requiredFields = ['source_account_id', 'destination_account_id', 'amount', 'idempotency_key'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                return $this->json(['error' => sprintf('Missing field: %s', $field)], 422);
            }
        }

        try {
            $transfer = $transferService->transfer(
                (string) $data['idempotency_key'],
                (string) $data['source_account_id'],
                (string) $data['destination_account_id'],
                (string) $data['amount']
            );
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }

        return $this->json([
            'transfer_id' => $transfer->getExternalId(),
            'status' => 'COMPLETED',
        ], 201);
    }
}


