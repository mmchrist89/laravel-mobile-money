<?php

namespace MobileMoney\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \MobileMoney\Contracts\PaymentProviderInterface provider(?string $provider = null)
 * @method static \MobileMoney\Models\Transaction requestPayment(string $phone, float $amount, array $options = [])
 * @method static \MobileMoney\Models\Transaction checkStatus(string $transactionId, ?string $provider = null)
 * @method static \MobileMoney\Models\Transaction transfer(string $phone, float $amount, array $options = [])
 * @method static array getBalance(?string $provider = null)
 * @method static string|null detectProvider(string $phone)
 * @method static \MobileMoney\Models\Transaction smartPayment(string $phone, float $amount, array $options = [])
 * @method static array availableProviders()
 *
 * @see \MobileMoney\Services\MobileMoneyManager
 */
class MobileMoney extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'mobile-money';
    }
}
