<?php
/**
 * @package     DevDad CI4 OpenAI
 * @author      Alwyn C. Joubert (DevDad)
 * @title       OpenAI Integration for CodeIgniter 4
 * @copyright   Copyright (c) 2026 Alwyn C. Joubert (DevDad)
 * @license     Proprietary License
 */
declare(strict_types=1);

namespace DevDad\OpenAI\Transport;

use DevDad\OpenAI\Exception\OpenAIException;

final class CurlTransport implements TransportInterface
{
    public function __construct(private int $timeout = 60, private int $connectTimeout = 10)
    {
        if ($timeout < 1 || $connectTimeout < 1) {
            throw new \InvalidArgumentException('Timeouts must be positive.');
        }
    }

    public function send(string $apiKey, array $payload): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $handle = curl_init('https://api.openai.com/v1/responses');
        if ($handle === false) {
            throw new OpenAIException('Could not initialize the HTTP transport.');
        }

        try {
            curl_setopt_array($handle, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json'],
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $response = curl_exec($handle);
            if ($response === false) {
                // Avoid including request bodies, keys or remote error text in exceptions.
                throw new OpenAIException(curl_errno($handle) === CURLE_OPERATION_TIMEDOUT
                    ? 'OpenAI request timed out.' : 'Could not connect to OpenAI.');
            }

            return ['status' => (int) curl_getinfo($handle, CURLINFO_HTTP_CODE), 'body' => $response];
        } finally {
            curl_close($handle);
        }
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
