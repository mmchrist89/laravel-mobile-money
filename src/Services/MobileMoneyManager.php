<?php

namespace MobileMoney\Services;

use Illuminate\Support\Facades\DB;
use MobileMoney\Contracts\PaymentProviderInterface;
use MobileMoney\Exceptions\MobileMoneyException;
use MobileMoney\Models\Transaction;

class MobileMoneyManager
{
    protected array $providers = [];
    protected ?string $defaultProvider = null;

    public function __construct()
    {
        $this->defaultProvider = config('mobile-money.default');
        $this->registerProviders();
    }

    /**
     * Enregistrer les providers
     */
    protected function registerProviders(): void
    {
        $mtnConfig = config('mobile-money.mtn');
        if ($mtnConfig['enabled'] ?? false) {
            $this->providers['mtn'] = new MtnProvider($mtnConfig, 'mtn');
        }

        $airtelConfig = config('mobile-money.airtel');
        if ($airtelConfig['enabled'] ?? false) {
            $this->providers['airtel'] = new AirtelProvider($airtelConfig, 'airtel');
        }
    }

    /**
     * Obtenir un provider spécifique
     *
     * @param string|null $provider
     * @return PaymentProviderInterface
     * @throws MobileMoneyException
     */
    public function provider(?string $provider = null): PaymentProviderInterface
    {
        $provider = $provider ?? $this->defaultProvider;

        if (!isset($this->providers[$provider])) {
            throw new MobileMoneyException("Provider '{$provider}' non disponible");
        }

        return $this->providers[$provider];
    }

    /**
     * Demander un paiement
     *
     * @param string $phone
     * @param float $amount
     * @param array $options
     * @return Transaction
     * @throws MobileMoneyException
     */
    public function requestPayment(string $phone, float $amount, array $options = []): Transaction
    {
        $provider = $options['provider'] ?? $this->defaultProvider;
        $reference = $options['reference'] ?? $this->generateReference();
        $metadata = $options['metadata'] ?? [];

        DB::beginTransaction();
        try {
            // Créer la transaction en base
            $transaction = Transaction::create([
                'provider' => $provider,
                'type' => 'collection',
                'phone' => $phone,
                'amount' => $amount,
                'currency' => config("mobile-money.{$provider}.currency"),
                'reference' => $reference,
                'status' => 'pending',
                'metadata' => $metadata,
            ]);

            // Effectuer la demande auprès du provider
            $result = $this->provider($provider)->requestPayment(
                $phone,
                $amount,
                $reference,
                $metadata
            );

            // Mettre à jour la transaction
            $transaction->update([
                'transaction_id' => $result['transaction_id'],
                'provider_response' => $result,
            ]);

            DB::commit();

            return $transaction->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw new MobileMoneyException('Erreur lors de la demande de paiement: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Vérifier le statut d'une transaction
     *
     * @param string $transactionId
     * @param string|null $provider
     * @return Transaction
     * @throws MobileMoneyException
     */
    public function checkStatus(string $transactionId, ?string $provider = null): Transaction
    {
        $transaction = Transaction::where('transaction_id', $transactionId)->first();

        if (!$transaction) {
            throw new MobileMoneyException('Transaction non trouvée');
        }

        $provider = $provider ?? $transaction->provider;

        $result = $this->provider($provider)->checkTransactionStatus($transactionId);

        $transaction->update([
            'status' => $result['status'],
            'provider_response' => array_merge(
                $transaction->provider_response ?? [],
                ['last_check' => $result]
            ),
        ]);

        return $transaction->fresh();
    }

    /**
     * Effectuer un transfert
     *
     * @param string $phone
     * @param float $amount
     * @param array $options
     * @return Transaction
     * @throws MobileMoneyException
     */
    public function transfer(string $phone, float $amount, array $options = []): Transaction
    {
        $provider = $options['provider'] ?? $this->defaultProvider;
        $reference = $options['reference'] ?? $this->generateReference();
        $metadata = $options['metadata'] ?? [];

        DB::beginTransaction();
        try {
            // Créer la transaction en base
            $transaction = Transaction::create([
                'provider' => $provider,
                'type' => 'disbursement',
                'phone' => $phone,
                'amount' => $amount,
                'currency' => config("mobile-money.{$provider}.currency"),
                'reference' => $reference,
                'status' => 'pending',
                'metadata' => $metadata,
            ]);

            // Effectuer le transfert
            $result = $this->provider($provider)->transfer(
                $phone,
                $amount,
                $reference,
                $metadata
            );

            // Mettre à jour la transaction
            $transaction->update([
                'transaction_id' => $result['transaction_id'],
                'provider_response' => $result,
            ]);

            DB::commit();

            return $transaction->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw new MobileMoneyException('Erreur lors du transfert: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Obtenir le solde
     *
     * @param string|null $provider
     * @return array
     */
    public function getBalance(?string $provider = null): array
    {
        return $this->provider($provider)->getBalance();
    }

    /**
     * Détecter automatiquement le provider à partir du numéro
     *
     * @param string $phone
     * @return string|null
     */
    public function detectProvider(string $phone): ?string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Préfixes MTN Cameroun
        $mtnPrefixes = ['237650', '237651', '237652', '237653', '237654', '237680', '237681', '237682', '237683'];
        
        // Préfixes Airtel Cameroun
        $airtelPrefixes = ['237690', '237691', '237692', '237693', '237694', '237695', '237696', '237697', '237698', '237699'];

        foreach ($mtnPrefixes as $prefix) {
            if (str_starts_with($phone, $prefix) || str_starts_with('237' . $phone, $prefix)) {
                return 'mtn';
            }
        }

        foreach ($airtelPrefixes as $prefix) {
            if (str_starts_with($phone, $prefix) || str_starts_with('237' . $phone, $prefix)) {
                return 'airtel';
            }
        }

        return null;
    }

    /**
     * Paiement intelligent (détection automatique du provider)
     *
     * @param string $phone
     * @param float $amount
     * @param array $options
     * @return Transaction
     */
    public function smartPayment(string $phone, float $amount, array $options = []): Transaction
    {
        if (!isset($options['provider'])) {
            $detectedProvider = $this->detectProvider($phone);
            if ($detectedProvider) {
                $options['provider'] = $detectedProvider;
            }
        }

        return $this->requestPayment($phone, $amount, $options);
    }

    /**
     * Générer une référence unique
     *
     * @return string
     */
    protected function generateReference(): string
    {
        return 'MM-' . strtoupper(uniqid() . bin2hex(random_bytes(4)));
    }

    /**
     * Obtenir les providers disponibles
     *
     * @return array
     */
    public function availableProviders(): array
    {
        return array_keys($this->providers);
    }
}
