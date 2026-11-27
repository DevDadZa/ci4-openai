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
use PHPUnit\Framework\TestCase;

final class IntegrationTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require dirname(__DIR__) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
    }

    public function testFrameworkDiscoversAndSharesService(): void
    {
        self::assertInstanceOf(Client::class, service('openai'));
        self::assertSame(service('openai'), service('openai'));
        self::assertNotSame(service('openai'), \DevDad\OpenAI\Config\Services::openai(false));
    }

    public function testConfigurationReadsEnvironment(): void
    {
        $previous = getenv('openai.model');
        putenv('openai.model=test-model');
        try {
            self::assertSame('test-model', (new \DevDad\OpenAI\Config\OpenAI())->model);
        } finally {
            putenv($previous === false ? 'openai.model' : 'openai.model=' . $previous);
        }
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
