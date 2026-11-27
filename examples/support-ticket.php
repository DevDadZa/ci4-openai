<?php
/**
 * @package     DevDad CI4 OpenAI
 * @author      Alwyn C. Joubert (DevDad)
 * @title       OpenAI Integration for CodeIgniter 4
 * @copyright   Copyright (c) 2026 Alwyn C. Joubert (DevDad)
 * @license     Proprietary License
 */
declare(strict_types=1);

use DevDad\OpenAI\Client;
use DevDad\OpenAI\Transport\CurlTransport;
use DevDad\OpenAI\Transport\TransportInterface;

require dirname(__DIR__) . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$live = in_array('--live', $argv, true);
$schema = ['type' => 'object', 'properties' => [
    'summary' => ['type' => 'string'],
    'category' => ['type' => 'string', 'enum' => ['access', 'outage', 'other']],
    'priority' => ['type' => 'string', 'enum' => ['low', 'medium', 'high']],
    'suggested_reply' => ['type' => 'string'],
], 'required' => ['summary', 'category', 'priority', 'suggested_reply'], 'additionalProperties' => false];

// A deterministic fixture lets contributors run the demo without an API account.
$transport = $live ? new CurlTransport() : new class implements TransportInterface {
    public function send(string $apiKey, array $payload): array
    {
        $result = ['summary' => 'All five branch staff cannot access the ticket system.',
            'category' => 'outage', 'priority' => 'high',
            'suggested_reply' => 'Thank you for reporting this. Please share the error message and when the issue started so we can investigate.'];
        return ['status' => 200, 'body' => json_encode(['status' => 'completed', 'output' => [
            ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($result, JSON_THROW_ON_ERROR)]]],
        ]], JSON_THROW_ON_ERROR)];
    }
};

try {
    $client = new Client($transport, $live ? (getenv('OPENAI_API_KEY') ?: '') : 'demo-only',
        getenv('OPENAI_MODEL') ?: 'gpt-4.1-mini');
    echo $live ? "LIVE MODE: sends a fictional ticket to OpenAI.\n" : "OFFLINE DEMO: fixture response; no API call.\n";
    echo json_encode($client->extract('All five staff at our fictional branch cannot log in to the ticket system. Please help.', $schema, 'support_ticket'), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (\Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
