<?php

namespace MobileMoney\Services;

use MobileMoney\Exceptions\MobileMoneyException;

class AirtelProvider extends AbstractProvider
{
    private ?string $accessToken = null;
    private ?int $tokenExpiresAt = null;

    /**
     * Obtenir le token d'accès
     *
     * @return string
     * @throws MobileMoneyException
     */
    protected function getAccessToken(): string
    {
        if ($this->accessToken && $this->tokenExpiresAt > time()) {
            return $this->accessToken;
        }

        $response = $this->makeRequest('POST', '/auth/oauth2/token', [
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => '*/*',
            ],
            'json' => [
                'client_id' => $this->config['client_id'],
                'client_secret' => $this->config['client_secret'],
                'grant_type' => 'client_credentials',
            ],
        ]);

        if (!isset($response['data']['access_token'])) {
            throw new MobileMoneyException('Impossible d\'obtenir le token d\'accès Airtel');
        }

        $this->accessToken = $response['data']['access_token'];
        $this->tokenExpiresAt = time() + ($response['data']['expires_in'] ?? 3600) - 60;

        return $this->accessToken;
    }

    /**
     * {@inheritdoc}
     */
    public function requestPayment(string $phone, float $amount, string $reference, array $metadata = []): array
    {
        if (!$this->validateAmount($amount)) {
            throw new MobileMoneyException('Montant invalide');
        }

        $phone = $this->formatPhoneNumber($phone);
        
        if (!$this->validatePhoneNumber($phone)) {
            throw new MobileMoneyException('Numéro de téléphone invalide');
        }

        $response = $this->makeRequest('POST', '/merchant/v2/payments/', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getAccessToken(),
                'Content-Type' => 'application/json',
                'X-Country' => $this->config['country'],
                'X-Currency' => $this->config['currency'],
            ],
            'json' => [
                'reference' => $reference,
                'subscriber' => [
                    'country' => $this->config['country'],
                    'currency' => $this->config['currency'],
                    'msisdn' => $phone,
                ],
                'transaction' => [
                    'amount' => $this->formatAmount($amount),
                    'country' => $this->config['country'],
                    'currency' => $this->config['currency'],
                    'id' => $reference,
                ],
            ],
        ]);

        $data = $response['data']['data'] ?? $response['data'];

        return [
            'success' => true,
            'provider' => 'airtel',
            'transaction_id' => $data['transaction']['id'] ?? $reference,
            'reference' => $reference,
            'status' => $this->mapAirtelStatus($data['transaction']['status'] ?? 'pending'),
            'message' => $data['transaction']['message'] ?? 'Demande de paiement initiée avec succès',
            'raw_data' => $data,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function checkTransactionStatus(string $transactionId): array
    {
        $response = $this->makeRequest('GET', "/standard/v1/payments/{$transactionId}", [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getAccessToken(),
                'Content-Type' => 'application/json',
                'X-Country' => $this->config['country'],
                'X-Currency' => $this->config['currency'],
            ],
        ]);

        $data = $response['data']['data'] ?? $response['data'];
        
        return [
            'success' => true,
            'provider' => 'airtel',
            'transaction_id' => $transactionId,
            'status' => $this->mapAirtelStatus($data['transaction']['status'] ?? 'unknown'),
            'amount' => $data['transaction']['amount'] ?? null,
            'currency' => $data['transaction']['currency'] ?? null,
            'message' => $data['transaction']['message'] ?? null,
            'raw_data' => $data,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function transfer(string $phone, float $amount, string $reference, array $metadata = []): array
    {
        if (!$this->validateAmount($amount)) {
            throw new MobileMoneyException('Montant invalide');
        }

        $phone = $this->formatPhoneNumber($phone);
        
        if (!$this->validatePhoneNumber($phone)) {
            throw new MobileMoneyException('Numéro de téléphone invalide');
        }

        $response = $this->makeRequest('POST', '/standard/v1/disbursements/', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getAccessToken(),
                'Content-Type' => 'application/json',
                'X-Country' => $this->config['country'],
                'X-Currency' => $this->config['currency'],
            ],
            'json' => [
                'payee' => [
                    'msisdn' => $phone,
                ],
                'reference' => $reference,
                'pin' => $this->config['pin'],
                'transaction' => [
                    'amount' => $this->formatAmount($amount),
                    'id' => $reference,
                ],
            ],
        ]);

        $data = $response['data']['data'] ?? $response['data'];

        return [
            'success' => true,
            'provider' => 'airtel',
            'transaction_id' => $data['transaction']['id'] ?? $reference,
            'reference' => $reference,
            'status' => $this->mapAirtelStatus($data['transaction']['status'] ?? 'pending'),
            'message' => 'Transfert initié avec succès',
            'raw_data' => $data,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function getBalance(): array
    {
        $response = $this->makeRequest('GET', '/standard/v1/users/balance', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getAccessToken(),
                'Content-Type' => 'application/json',
                'X-Country' => $this->config['country'],
                'X-Currency' => $this->config['currency'],
            ],
        ]);

        $data = $response['data']['data'] ?? $response['data'];

        return [
            'success' => true,
            'provider' => 'airtel',
            'available_balance' => $data['balance'] ?? '0',
            'currency' => $this->config['currency'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function validatePhoneNumber(string $phone): bool
    {
        // Format international sans le +
        return preg_match('/^237[26]\d{8}$/', $phone) === 1;
    }

    /**
     * {@inheritdoc}
     */
    public function formatPhoneNumber(string $phone): string
    {
        // Nettoyer le numéro
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Ajouter le code pays si nécessaire (Cameroun par défaut)
        if (strlen($phone) === 9) {
            $phone = '237' . $phone;
        } elseif (strlen($phone) === 10 && substr($phone, 0, 1) === '0') {
            $phone = '237' . substr($phone, 1);
        }
        
        return $phone;
    }

    /**
     * Mapper le statut Airtel vers un statut standard
     *
     * @param string $status
     * @return string
     */
    private function mapAirtelStatus(string $status): string
    {
        $statusMap = [
            'TS' => 'success',
            'TIP' => 'pending',
            'TF' => 'failed',
            'TA' => 'pending',
            'TR' => 'pending',
        ];

        return $statusMap[strtoupper($status)] ?? strtolower($status);
    }
}
