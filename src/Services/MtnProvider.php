<?php

namespace MobileMoney\Services;

use MobileMoney\Exceptions\MobileMoneyException;

class MtnProvider extends AbstractProvider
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

        $response = $this->makeRequest('POST', '/collection/token/', [
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode(
                    $this->config['api_user'] . ':' . $this->config['api_key']
                ),
                'Ocp-Apim-Subscription-Key' => $this->config['collection_subscription_key'],
            ],
        ]);

        if (!isset($response['data']['access_token'])) {
            throw new MobileMoneyException('Impossible d\'obtenir le token d\'accès MTN');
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

        $uuid = $this->generateUuid();

        $response = $this->makeRequest('POST', '/collection/v1_0/requesttopay', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getAccessToken(),
                'X-Reference-Id' => $uuid,
                'X-Target-Environment' => $this->config['environment'] === 'production' ? 'mtncameroon' : 'sandbox',
                'Ocp-Apim-Subscription-Key' => $this->config['collection_subscription_key'],
                'Content-Type' => 'application/json',
                'X-Callback-Url' => $this->config['callback_url'] ?? '',
            ],
            'json' => [
                'amount' => $this->formatAmount($amount),
                'currency' => $this->config['currency'],
                'externalId' => $reference,
                'payer' => [
                    'partyIdType' => 'MSISDN',
                    'partyId' => $phone,
                ],
                'payerMessage' => $metadata['payer_message'] ?? 'Paiement',
                'payeeNote' => $metadata['payee_note'] ?? 'Paiement reçu',
            ],
        ]);

        return [
            'success' => true,
            'provider' => 'mtn',
            'transaction_id' => $uuid,
            'reference' => $reference,
            'status' => 'pending',
            'message' => 'Demande de paiement initiée avec succès',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function checkTransactionStatus(string $transactionId): array
    {
        $response = $this->makeRequest('GET', "/collection/v1_0/requesttopay/{$transactionId}", [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getAccessToken(),
                'X-Target-Environment' => $this->config['environment'] === 'production' ? 'mtncameroon' : 'sandbox',
                'Ocp-Apim-Subscription-Key' => $this->config['collection_subscription_key'],
            ],
        ]);

        $data = $response['data'];
        
        return [
            'success' => true,
            'provider' => 'mtn',
            'transaction_id' => $transactionId,
            'status' => strtolower($data['status'] ?? 'unknown'),
            'amount' => $data['amount'] ?? null,
            'currency' => $data['currency'] ?? null,
            'external_id' => $data['externalId'] ?? null,
            'payer' => $data['payer'] ?? null,
            'reason' => $data['reason'] ?? null,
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

        $uuid = $this->generateUuid();

        // Obtenir le token pour disbursement
        $tokenResponse = $this->makeRequest('POST', '/disbursement/token/', [
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode(
                    $this->config['api_user'] . ':' . $this->config['api_key']
                ),
                'Ocp-Apim-Subscription-Key' => $this->config['disbursement_subscription_key'],
            ],
        ]);

        $token = $tokenResponse['data']['access_token'];

        $response = $this->makeRequest('POST', '/disbursement/v1_0/transfer', [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'X-Reference-Id' => $uuid,
                'X-Target-Environment' => $this->config['environment'] === 'production' ? 'mtncameroon' : 'sandbox',
                'Ocp-Apim-Subscription-Key' => $this->config['disbursement_subscription_key'],
                'Content-Type' => 'application/json',
                'X-Callback-Url' => $this->config['callback_url'] ?? '',
            ],
            'json' => [
                'amount' => $this->formatAmount($amount),
                'currency' => $this->config['currency'],
                'externalId' => $reference,
                'payee' => [
                    'partyIdType' => 'MSISDN',
                    'partyId' => $phone,
                ],
                'payerMessage' => $metadata['payer_message'] ?? 'Transfert',
                'payeeNote' => $metadata['payee_note'] ?? 'Transfert reçu',
            ],
        ]);

        return [
            'success' => true,
            'provider' => 'mtn',
            'transaction_id' => $uuid,
            'reference' => $reference,
            'status' => 'pending',
            'message' => 'Transfert initié avec succès',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function getBalance(): array
    {
        $response = $this->makeRequest('GET', '/collection/v1_0/account/balance', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getAccessToken(),
                'X-Target-Environment' => $this->config['environment'] === 'production' ? 'mtncameroon' : 'sandbox',
                'Ocp-Apim-Subscription-Key' => $this->config['collection_subscription_key'],
            ],
        ]);

        return [
            'success' => true,
            'provider' => 'mtn',
            'available_balance' => $response['data']['availableBalance'] ?? '0',
            'currency' => $response['data']['currency'] ?? $this->config['currency'],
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
}
