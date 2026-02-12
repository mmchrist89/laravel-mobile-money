<?php

namespace MobileMoney\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use MobileMoney\Contracts\PaymentProviderInterface;
use MobileMoney\Exceptions\MobileMoneyException;

abstract class AbstractProvider implements PaymentProviderInterface
{
    protected Client $client;
    protected array $config;
    protected string $provider;

    public function __construct(array $config, string $provider)
    {
        $this->config = $config;
        $this->provider = $provider;
        $this->client = new Client([
            'base_uri' => $config['base_url'],
            'timeout' => $config['timeout'] ?? 30,
            'verify' => $config['environment'] === 'production',
        ]);
    }

    /**
     * Effectuer une requête HTTP
     *
     * @param string $method
     * @param string $endpoint
     * @param array $options
     * @return array
     * @throws MobileMoneyException
     */
    protected function makeRequest(string $method, string $endpoint, array $options = []): array
    {
        try {
            $this->logRequest($method, $endpoint, $options);

            $response = $this->client->request($method, $endpoint, $options);
            $body = json_decode($response->getBody()->getContents(), true);

            $this->logResponse($response->getStatusCode(), $body);

            return [
                'success' => true,
                'status_code' => $response->getStatusCode(),
                'data' => $body,
            ];
        } catch (GuzzleException $e) {
            $this->logError($e);
            
            throw new MobileMoneyException(
                "Erreur {$this->provider}: " . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Générer un UUID v4
     *
     * @return string
     */
    protected function generateUuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    }

    /**
     * Logger une requête
     */
    protected function logRequest(string $method, string $endpoint, array $options): void
    {
        if (config('mobile-money.logging.enabled')) {
            Log::channel(config('mobile-money.logging.channel'))->info(
                "[{$this->provider}] Request: {$method} {$endpoint}",
                ['options' => $this->sanitizeLogData($options)]
            );
        }
    }

    /**
     * Logger une réponse
     */
    protected function logResponse(int $statusCode, ?array $body): void
    {
        if (config('mobile-money.logging.enabled')) {
            Log::channel(config('mobile-money.logging.channel'))->info(
                "[{$this->provider}] Response: {$statusCode}",
                ['body' => $this->sanitizeLogData($body)]
            );
        }
    }

    /**
     * Logger une erreur
     */
    protected function logError(\Throwable $e): void
    {
        if (config('mobile-money.logging.enabled')) {
            Log::channel(config('mobile-money.logging.channel'))->error(
                "[{$this->provider}] Error: {$e->getMessage()}",
                [
                    'exception' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]
            );
        }
    }

    /**
     * Nettoyer les données sensibles des logs
     */
    protected function sanitizeLogData($data): array
    {
        if (!is_array($data)) {
            return [];
        }

        $sensitiveKeys = ['password', 'pin', 'secret', 'api_key', 'token', 'authorization'];
        
        array_walk_recursive($data, function (&$value, $key) use ($sensitiveKeys) {
            if (in_array(strtolower($key), $sensitiveKeys)) {
                $value = '***REDACTED***';
            }
        });

        return $data;
    }

    /**
     * Valider un montant
     */
    protected function validateAmount(float $amount): bool
    {
        return $amount > 0;
    }

    /**
     * Formater un montant
     */
    protected function formatAmount(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
