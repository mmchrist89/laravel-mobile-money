# 🚀 Guide de Démarrage Rapide

## Installation en 5 minutes

### 1. Installer le package

```bash
composer require mmchrist89/laravel-mobile-money
```

### 2. Publier et migrer

```bash
php artisan vendor:publish --tag=mobile-money-config
php artisan migrate
```

### 3. Configurer le .env

```env
# Provider par défaut
MOBILE_MONEY_DEFAULT_PROVIDER=mtn

# MTN Mobile Money
MTN_ENABLED=true
MTN_API_USER=votre-api-user
MTN_API_KEY=votre-api-key
MTN_COLLECTION_SUBSCRIPTION_KEY=votre-collection-key

# Airtel Money
AIRTEL_ENABLED=true
AIRTEL_CLIENT_ID=votre-client-id
AIRTEL_CLIENT_SECRET=votre-client-secret
```

### 4. Utiliser le package

```php
use MobileMoney\Facades\MobileMoney;

// Demander un paiement
$transaction = MobileMoney::requestPayment('237650123456', 5000);

// Vérifier le statut
$status = MobileMoney::checkStatus($transaction->transaction_id);

// Effectuer un transfert
$transfer = MobileMoney::transfer('237690123456', 2000);
```

## Fonctionnalités principales

### 🔵 Paiement simple

```php
MobileMoney::requestPayment(
    phone: '237650123456',
    amount: 5000
);
```

### 🔵 Paiement intelligent (détection auto)

```php
MobileMoney::smartPayment(
    phone: '237650123456', // MTN détecté automatiquement
    amount: 5000
);
```

### 🔵 Transfert d'argent

```php
MobileMoney::transfer(
    phone: '237690123456',
    amount: 2000,
    options: ['provider' => 'airtel']
);
```

### 🔵 Vérification de statut

```php
$transaction = MobileMoney::checkStatus($transactionId);

if ($transaction->isSuccessful()) {
    // Paiement réussi
}
```

### 🔵 Consultation du solde

```php
$balance = MobileMoney::getBalance('mtn');
echo $balance['available_balance'];
```

## Exemples pratiques

### E-commerce

```php
public function checkout(Request $request)
{
    $transaction = MobileMoney::smartPayment(
        $request->phone,
        $request->total,
        [
            'reference' => 'ORDER-' . $request->order_id,
            'metadata' => ['order_id' => $request->order_id]
        ]
    );

    return response()->json([
        'transaction_id' => $transaction->transaction_id,
        'message' => 'Confirmez le paiement sur votre téléphone'
    ]);
}
```

### Retrait d'argent

```php
public function withdraw(Request $request)
{
    $transaction = MobileMoney::transfer(
        $request->phone,
        $request->amount,
        ['provider' => MobileMoney::detectProvider($request->phone)]
    );

    return response()->json([
        'success' => true,
        'transaction_id' => $transaction->transaction_id
    ]);
}
```

## Gestion des transactions

### Filtrer les transactions

```php
// Toutes les transactions réussies
Transaction::successful()->get();

// Transactions MTN
Transaction::provider('mtn')->get();

// Transactions en attente
Transaction::pending()->get();
```

### Webhooks automatiques

Les webhooks sont automatiquement configurés :

- MTN : `/mobile-money/webhooks/mtn`
- Airtel : `/mobile-money/webhooks/airtel`

## Providers supportés

### MTN Mobile Money

- ✅ Collection (Demande de paiement)
- ✅ Disbursement (Transfert)
- ✅ Vérification de statut
- ✅ Consultation de solde

### Airtel Money

- ✅ Collection (Demande de paiement)
- ✅ Disbursement (Transfert)
- ✅ Vérification de statut
- ✅ Consultation de solde

## Configuration avancée

### Changer le provider par défaut

```env
MOBILE_MONEY_DEFAULT_PROVIDER=airtel
```

### Activer/désactiver un provider

```env
MTN_ENABLED=true
AIRTEL_ENABLED=false
```

### Logging

```env
MOBILE_MONEY_LOGGING=true
MOBILE_MONEY_LOG_CHANNEL=stack
```

## Dépannage rapide

### Erreur de token

✅ Vérifiez vos identifiants dans `.env`

### Transaction non trouvée

✅ Exécutez `php artisan migrate`

### Provider non disponible

✅ Vérifiez `XXX_ENABLED=true` dans `.env`

## Prochaines étapes

📚 Consultez le [README complet](README.md) pour plus de détails
📖 Voir [INSTALLATION.md](INSTALLATION.md) pour la configuration détaillée
💡 Explorez [examples/](examples/) pour plus d'exemples

## Support

🐛 Issues : [GitHub Issues](https://github.com/mmchrist89/laravel-mobile-money/issues)
📧 Email : votre@email.com

---

**Fait avec ❤️ pour la communauté Laravel**
