# Guide d'installation détaillé

## Prérequis

- PHP >= 8.1
- Laravel >= 10.0
- Composer
- Compte développeur MTN MoMo (optionnel)
- Compte développeur Airtel Money (optionnel)

## Installation pas à pas

### 1. Installer le package

```bash
composer require mmchrist89/laravel-mobile-money
```

### 2. Publier les fichiers de configuration

```bash
php artisan vendor:publish --provider="MobileMoney\MobileMoneyServiceProvider"
```

Ou publier sélectivement :

```bash
# Publier uniquement la configuration
php artisan vendor:publish --tag=mobile-money-config

# Publier uniquement les migrations
php artisan vendor:publish --tag=mobile-money-migrations
```

### 3. Configuration MTN Mobile Money

#### a. Créer un compte sur MTN MoMo Developer

1. Visitez [https://momodeveloper.mtn.com/](https://momodeveloper.mtn.com/)
2. Créez un compte
3. Souscrivez aux produits Collection et Disbursement

#### b. Obtenir les clés API

En mode sandbox, utilisez l'API pour générer vos clés :

```bash
# Générer un API User
curl -X POST https://sandbox.momodeveloper.mtn.com/v1_0/apiuser \
  -H "Content-Type: application/json" \
  -H "Ocp-Apim-Subscription-Key: YOUR_SUBSCRIPTION_KEY" \
  -d '{"providerCallbackHost": "votre-domaine.com"}'

# Générer une API Key
curl -X POST https://sandbox.momodeveloper.mtn.com/v1_0/apiuser/YOUR_API_USER/apikey \
  -H "Ocp-Apim-Subscription-Key: YOUR_SUBSCRIPTION_KEY"
```

#### c. Configurer le .env

```env
MTN_ENABLED=true
MTN_ENVIRONMENT=sandbox
MTN_CURRENCY=XAF
MTN_COUNTRY=CM
MTN_API_USER=votre-api-user-uuid
MTN_API_KEY=votre-api-key
MTN_SUBSCRIPTION_KEY=votre-primary-key
MTN_COLLECTION_SUBSCRIPTION_KEY=votre-collection-key
MTN_DISBURSEMENT_SUBSCRIPTION_KEY=votre-disbursement-key
MTN_BASE_URL=https://sandbox.momodeveloper.mtn.com
MTN_CALLBACK_URL=https://votre-domaine.com/mobile-money/webhooks/mtn
```

### 4. Configuration Airtel Money

#### a. Créer un compte développeur Airtel

1. Visitez [https://developers.airtel.africa/](https://developers.airtel.africa/)
2. Créez un compte
3. Créez une application

#### b. Obtenir les identifiants

Dans votre dashboard Airtel, récupérez :

- Client ID
- Client Secret
- PIN (pour les disbursements)

#### c. Configurer le .env

```env
AIRTEL_ENABLED=true
AIRTEL_ENVIRONMENT=staging
AIRTEL_CURRENCY=XAF
AIRTEL_COUNTRY=CM
AIRTEL_CLIENT_ID=votre-client-id
AIRTEL_CLIENT_SECRET=votre-client-secret
AIRTEL_PIN=votre-pin
AIRTEL_BASE_URL=https://openapiuat.airtel.africa
AIRTEL_CALLBACK_URL=https://votre-domaine.com/mobile-money/webhooks/airtel
```

### 5. Exécuter les migrations

```bash
php artisan migrate
```

### 6. Vérifier l'installation

Créez un fichier de test `routes/web.php` :

```php
use MobileMoney\Facades\MobileMoney;

Route::get('/test-mobile-money', function () {
    try {
        // Tester la connexion MTN
        $balance = MobileMoney::getBalance('mtn');

        return response()->json([
            'success' => true,
            'balance' => $balance,
            'providers' => MobileMoney::availableProviders(),
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
        ], 500);
    }
});
```

Visitez `/test-mobile-money` pour vérifier que tout fonctionne.

## Configuration pour la production

### 1. Modifier l'environnement

```env
MTN_ENVIRONMENT=production
MTN_BASE_URL=https://momoapi.mtn.com

AIRTEL_ENVIRONMENT=production
AIRTEL_BASE_URL=https://openapi.airtel.africa
```

### 2. Obtenir les identifiants de production

Contactez MTN et Airtel pour obtenir vos identifiants de production.

### 3. Configurer HTTPS

Assurez-vous que votre application utilise HTTPS en production.

### 4. Configurer les callbacks

Les URLs de callback doivent être accessibles publiquement et en HTTPS :

```env
MTN_CALLBACK_URL=https://votre-domaine.com/mobile-money/webhooks/mtn
AIRTEL_CALLBACK_URL=https://votre-domaine.com/mobile-money/webhooks/airtel
```

## Dépannage

### Erreur : "Provider non disponible"

Vérifiez que le provider est activé dans votre `.env` :

```env
MTN_ENABLED=true
AIRTEL_ENABLED=true
```

### Erreur : "Impossible d'obtenir le token"

Vérifiez vos identifiants API dans le `.env`.

### Erreur : "Transaction non trouvée"

Assurez-vous que les migrations ont été exécutées :

```bash
php artisan migrate:status
```

### Logs

Activez les logs pour déboguer :

```env
MOBILE_MONEY_LOGGING=true
```

Les logs seront disponibles dans `storage/logs/laravel.log`.

## Support

Pour toute question ou problème :

- Ouvrez une issue sur GitHub
- Consultez la documentation complète dans README.md
