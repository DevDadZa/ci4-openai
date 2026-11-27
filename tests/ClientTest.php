<?php
/**
 * @package     DevDad CI4 OpenAI
 * @author      Alwyn C. Joubert (DevDad)
 * @title       OpenAI Integration for CodeIgniter 4
 * @copyright   Copyright (c) 2026 Alwyn C. Joubert (DevDad)
 * @license     Proprietary License
 */
declare(strict_types=1);

namespace DevDad\OpenAI\Tests;

use DevDad\OpenAI\Client;
use DevDad\OpenAI\Exception\OpenAIException;
use DevDad\OpenAI\Transport\TransportInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    private function transport(array $body, int $status = 200): TransportInterface
    {
        return new class ($body, $status) implements TransportInterface {
            public array $payload = [];
            public function __construct(private array $body, private int $status) {}
            public function send(string $apiKey, array $payload): array
            {
                $this->payload = $payload;
                return ['status' => $this->status, 'body' => json_encode($this->body, JSON_THROW_ON_ERROR)];
            }
        };
    }

    private function completed(string $text): array
    {
        return ['status' => 'completed', 'output' => [
            ['type' => 'reasoning'],
            ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => $text]]],
        ]];
    }

    public function testTextAndStorageDefaults(): void
    {
        $transport = $this->transport($this->completed('Hello'));
        self::assertSame('Hello', (new Client($transport, 'test-key'))->generate('Hi'));
        self::assertFalse($transport->payload['store']);
        self::assertSame(1200, $transport->payload['max_output_tokens']);
    }

    public function testSummaryUsesDedicatedInstructions(): void
    {
        $transport = $this->transport($this->completed('Summary'));
        self::assertSame('Summary', (new Client($transport, 'test-key'))->summarize('A long ticket'));
        self::assertStringContainsString('Summarize', $transport->payload['instructions']);
    }

    public function testStructuredExtraction(): void
    {
        $transport = $this->transport($this->completed('{"priority":"high"}'));
        $schema = ['type' => 'object', 'properties' => ['priority' => ['type' => 'string']],
            'required' => ['priority'], 'additionalProperties' => false];
        $result = (new Client($transport, 'test-key'))->extract('System down', $schema);
        self::assertSame(['priority' => 'high'], $result);
        self::assertTrue($transport->payload['text']['format']['strict']);
        self::assertSame($schema, $transport->payload['text']['format']['schema']);
    }

    public static function failures(): array
    {
        return [[401], [429], [500], [400]];
    }

    #[DataProvider('failures')]
    public function testHttpErrorsAreSanitized(int $status): void
    {
        $client = new Client($this->transport(['error' => ['message' => 'SECRET']], $status), 'test-key');
        try {
            $client->generate('Hi');
            self::fail('Expected an exception.');
        } catch (OpenAIException $e) {
            self::assertSame($status, $e->httpStatus);
            self::assertStringNotContainsString('SECRET', $e->getMessage());
        }
    }

    public function testIncompleteOutputIsRejected(): void
    {
        $this->expectException(OpenAIException::class);
        (new Client($this->transport(['status' => 'incomplete']), 'test-key'))->generate('Hi');
    }

    public function testRefusalIsRejected(): void
    {
        $this->expectException(OpenAIException::class);
        $body = ['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'refusal']]]]];
        (new Client($this->transport($body), 'test-key'))->generate('Hi');
    }

    public function testInvalidStructuredOutputIsRejected(): void
    {
        $this->expectException(OpenAIException::class);
        (new Client($this->transport($this->completed('not json')), 'test-key'))->extract('Hi', ['type' => 'object']);
    }

    public function testMissingKeyNeverCallsTransport(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects(self::never())->method('send');
        $this->expectException(\InvalidArgumentException::class);
        (new Client($transport, ''))->generate('Hi');
    }

    public function testEmptyInputNeverCallsTransport(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects(self::never())->method('send');
        $this->expectException(\InvalidArgumentException::class);
        (new Client($transport, 'test-key'))->generate(' ');
    }

    public function testMalformedResponseIsRejected(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->method('send')->willReturn(['status' => 200, 'body' => '<html>bad gateway</html>']);
        $this->expectException(OpenAIException::class);
        (new Client($transport, 'test-key'))->generate('Hi');
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
