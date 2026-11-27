<?php
/**
 * @package     DevDad CI4 OpenAI
 * @author      Alwyn C. Joubert (DevDad)
 * @title       OpenAI Integration for CodeIgniter 4
 * @copyright   Copyright (c) 2026 Alwyn C. Joubert (DevDad)
 * @license     Proprietary License
 */
declare(strict_types=1);

namespace DevDad\OpenAI\Config;

use CodeIgniter\Config\BaseConfig;

class OpenAI extends BaseConfig
{
    public string $apiKey = '';
    public string $model = 'gpt-4.1-mini';
    public int $timeout = 60;
    public int $connectTimeout = 10;
    public int $maxOutputTokens = 1200;
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
