<?php

namespace App\Security;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class ApiKeyAuthenticator implements EventSubscriberInterface
{
    private string $apiKeysCsv;
    private string $appEnv;

    /**
     * @param string $apiKeysCsv Comma-separated list of valid API keys from env (API_KEYS)
     * @param string $appEnv     Kernel environment (e.g. dev, prod, test)
     */
    public function __construct(string $apiKeysCsv, string $appEnv)
    {
        $this->apiKeysCsv = $apiKeysCsv;
        $this->appEnv = $appEnv;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 10],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        // Skip auth entirely in test environment to keep tests simple
        if ($this->appEnv === 'test') {
            return;
        }

        $request = $event->getRequest();

        // Only protect API routes
        $path = $request->getPathInfo();
        if (strpos($path, '/api/') !== 0) {
            return;
        }

        $providedKey = $request->headers->get('X-API-Key');

        $validKeys = array_filter(array_map('trim', explode(',', $this->apiKeysCsv)));

        if ($providedKey === null || $providedKey === '' || !in_array($providedKey, $validKeys, true)) {
            $response = new JsonResponse(
                ['error' => 'Invalid or missing API key'],
                JsonResponse::HTTP_UNAUTHORIZED
            );

            $event->setResponse($response);
        }
    }
}


