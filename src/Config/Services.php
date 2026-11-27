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

use CodeIgniter\Config\BaseService;
use DevDad\OpenAI\Client;
use DevDad\OpenAI\Transport\CurlTransport;

class Services extends BaseService
{
    public static function openai(bool $getShared = true): Client
    {
        if ($getShared) {
            return static::getSharedInstance('openai');
        }

        $config = config('OpenAI');

        return new Client(new CurlTransport($config->timeout, $config->connectTimeout),
            $config->apiKey, $config->model, $config->maxOutputTokens);
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
