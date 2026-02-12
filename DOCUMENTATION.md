# 📦 Laravel Mobile Money Package - Documentation Complète

## 🎯 Vue d'ensemble

Ce package Laravel permet d'intégrer facilement **MTN Mobile Money** et **Airtel Money** dans vos applications Laravel.

## 📂 Structure du package

```
laravel-mobile-money/
├── src/
│   ├── Config/
│   │   └── mobile-money.php          # Configuration du package
│   ├── Contracts/
│   │   └── PaymentProviderInterface.php  # Interface des providers
│   ├── Services/
│   │   ├── AbstractProvider.php      # Classe de base
│   │   ├── MtnProvider.php           # Service MTN
│   │   ├── AirtelProvider.php        # Service Airtel
│   │   └── MobileMoneyManager.php    # Gestionnaire principal
│   ├── Models/
│   │   └── Transaction.php           # Modèle Transaction
│   ├── Database/
│   │   └── Migrations/
│   │       └── create_mobile_money_transactions_table.php
│   ├── Exceptions/
│   │   └── MobileMoneyException.php  # Exception personnalisée
│   ├── Facades/
│   │   └── MobileMoney.php           # Facade Laravel
│   ├── Http/
│   │   └── Controllers/
│   │       └── WebhookController.php # Gestion des webhooks
│   ├── routes.php                    # Routes du package
│   └── MobileMoneyServiceProvider.php # Service Provider
├── tests/
│   └── Unit/
│       └── MobileMoneyManagerTest.php
├── examples/
│   └── MobileMoneyExampleController.php
├── composer.json
├── README.md
├── QUICKSTART.md
├── INSTALLATION.md
├── CHANGELOG.md
├── CONTRIBUTING.md
├── LICENSE
└── .env.example
```

## 🔑 Fonctionnalités principales

### 1. Demande de paiement (Collection)

```php
MobileMoney::requestPayment('237650123456', 5000);
```

### 2. Transfert d'argent (Disbursement)

```php
MobileMoney::transfer('237690123456', 2000);
```

### 3. Vérification de statut

```php
MobileMoney::checkStatus($transactionId);
```

### 4. Consultation du solde

```php
MobileMoney::getBalance('mtn');
```

### 5. Détection automatique du provider

```php
MobileMoney::detectProvider('237650123456'); // retourne 'mtn'
MobileMoney::smartPayment('237650123456', 5000); // utilise MTN automatiquement
```

## 🔧 Configuration requise

### Variables d'environnement MTN

```env
MTN_ENABLED=true
MTN_ENVIRONMENT=sandbox
MTN_CURRENCY=XAF
MTN_COUNTRY=CM
MTN_API_USER=votre-api-user
MTN_API_KEY=votre-api-key
MTN_SUBSCRIPTION_KEY=votre-subscription-key
MTN_COLLECTION_SUBSCRIPTION_KEY=votre-collection-key
MTN_DISBURSEMENT_SUBSCRIPTION_KEY=votre-disbursement-key
MTN_BASE_URL=https://sandbox.momodeveloper.mtn.com
MTN_CALLBACK_URL=https://votre-domaine.com/mobile-money/webhooks/mtn
```

### Variables d'environnement Airtel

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

## 📊 Schéma de la base de données

### Table: mobile_money_transactions

| Colonne           | Type          | Description                |
| ----------------- | ------------- | -------------------------- |
| id                | bigint        | Identifiant unique         |
| provider          | string        | mtn ou airtel              |
| type              | string        | collection ou disbursement |
| transaction_id    | string        | ID unique du provider      |
| reference         | string        | Référence unique           |
| phone             | string        | Numéro de téléphone        |
| amount            | decimal(15,2) | Montant                    |
| currency          | string(3)     | Devise (XAF, EUR, etc.)    |
| status            | string        | pending, success, failed   |
| metadata          | json          | Données additionnelles     |
| provider_response | json          | Réponse du provider        |
| callback_data     | json          | Données du webhook         |
| created_at        | timestamp     | Date de création           |
| updated_at        | timestamp     | Date de mise à jour        |

## 🔄 Flux de traitement

### Demande de paiement

```
1. Client appelle MobileMoney::requestPayment()
2. Package crée une transaction en BD (status: pending)
3. Package envoie la requête au provider (MTN/Airtel)
4. Provider retourne un transaction_id
5. Transaction mise à jour avec le transaction_id
6. Client reçoit la réponse
7. Utilisateur final confirme sur son téléphone
8. Provider envoie un webhook
9. Package met à jour le status (success/failed)
```

### Vérification de statut

```
1. Client appelle MobileMoney::checkStatus($transactionId)
2. Package interroge l'API du provider
3. Provider retourne le statut actuel
4. Package met à jour la transaction en BD
5. Client reçoit le statut
```

## 🎨 Exemples d'utilisation

### E-commerce

```php
public function processOrder(Request $request)
{
    $transaction = MobileMoney::smartPayment(
        phone: $request->phone,
        amount: $request->total,
        options: [
            'reference' => 'ORDER-' . $request->order_id,
            'metadata' => [
                'order_id' => $request->order_id,
                'customer_id' => auth()->id(),
            ]
        ]
    );

    return response()->json([
        'transaction_id' => $transaction->transaction_id,
        'status' => $transaction->status,
    ]);
}
```

### Système de retrait

```php
public function withdraw(Request $request)
{
    // Vérifier le solde
    if (auth()->user()->balance < $request->amount) {
        return response()->json(['error' => 'Solde insuffisant'], 400);
    }

    // Effectuer le transfert
    $transaction = MobileMoney::transfer(
        phone: $request->phone,
        amount: $request->amount,
        options: ['provider' => MobileMoney::detectProvider($request->phone)]
    );

    // Déduire du solde
    auth()->user()->decrement('balance', $request->amount);

    return response()->json(['success' => true]);
}
```

### Webhook handler

```php
// Automatiquement géré par le package
// Route: POST /mobile-money/webhooks/mtn
// Route: POST /mobile-money/webhooks/airtel

// Les transactions sont mises à jour automatiquement
```

## 📈 Statistiques et reporting

```php
// Statistiques globales
$stats = [
    'total' => Transaction::count(),
    'successful' => Transaction::successful()->count(),
    'pending' => Transaction::pending()->count(),
    'failed' => Transaction::failed()->count(),
    'total_amount' => Transaction::successful()->sum('amount'),
];

// Par provider
$mtnStats = Transaction::provider('mtn')->successful()->sum('amount');
$airtelStats = Transaction::provider('airtel')->successful()->sum('amount');

// Par type
$collections = Transaction::type('collection')->count();
$disbursements = Transaction::type('disbursement')->count();
```

## 🔐 Sécurité

1. **Données sensibles** : Automatiquement masquées dans les logs
2. **HTTPS** : Requis en production
3. **Validation** : Tous les numéros et montants sont validés
4. **Tokens** : Gestion automatique et sécurisée des tokens d'accès
5. **Callbacks** : Vérification des webhooks recommandée (à implémenter selon vos besoins)

## 🧪 Tests

```bash
# Lancer tous les tests
composer test

# Tests unitaires uniquement
./vendor/bin/phpunit tests/Unit

# Tests avec couverture
./vendor/bin/phpunit --coverage-html coverage
```

## 🚀 Déploiement en production

1. **Obtenir les identifiants de production** auprès de MTN et Airtel
2. **Configurer les variables d'environnement** :
   ```env
   MTN_ENVIRONMENT=production
   MTN_BASE_URL=https://momoapi.mtn.com
   AIRTEL_ENVIRONMENT=production
   AIRTEL_BASE_URL=https://openapi.airtel.africa
   ```
3. **Configurer HTTPS** sur votre serveur
4. **Tester les webhooks** avec les URLs de production
5. **Monitorer les logs** pour détecter les anomalies

## 📞 Support

- **Documentation** : README.md, QUICKSTART.md, INSTALLATION.md
- **Exemples** : examples/MobileMoneyExampleController.php
- **Issues** : GitHub Issues
- **Email** : votre@email.com

## 🎯 Roadmap

- [ ] Support de Orange Money
- [ ] Support de Moov Money
- [ ] Interface d'administration
- [ ] Rapports PDF automatiques
- [ ] Support multi-devises avancé
- [ ] Webhooks signés pour plus de sécurité
- [ ] Tests d'intégration complets

## 📝 Licence

MIT License - Voir LICENSE pour plus de détails

---

**Version** : 1.0.0  
**Dernière mise à jour** : 12 février 2026  
**Auteur** : MOBOKO MOKOMA CHRIST (IA)  
**Fait avec ❤️ pour la communauté Laravel**
