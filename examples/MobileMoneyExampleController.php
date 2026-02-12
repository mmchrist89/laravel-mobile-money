<?php

namespace App\Http\Controllers\Examples;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use MobileMoney\Facades\MobileMoney;
use MobileMoney\Exceptions\MobileMoneyException;
use MobileMoney\Models\Transaction;

/**
 * Exemple complet d'utilisation du package Mobile Money
 */
class MobileMoneyExampleController extends Controller
{
    /**
     * Exemple 1 : Demander un paiement simple
     */
    public function requestSimplePayment(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string',
            'amount' => 'required|numeric|min:100',
        ]);

        try {
            $transaction = MobileMoney::requestPayment(
                phone: $validated['phone'],
                amount: $validated['amount']
            );

            return response()->json([
                'success' => true,
                'transaction_id' => $transaction->transaction_id,
                'message' => 'Veuillez confirmer le paiement sur votre téléphone',
            ]);
        } catch (MobileMoneyException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Exemple 2 : Paiement avec détection automatique du provider
     */
    public function smartPayment(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string',
            'amount' => 'required|numeric|min:100',
            'order_id' => 'required|integer',
        ]);

        try {
            // Le package détecte automatiquement si c'est MTN ou Airtel
            $transaction = MobileMoney::smartPayment(
                phone: $validated['phone'],
                amount: $validated['amount'],
                options: [
                    'reference' => 'ORDER-' . $validated['order_id'],
                    'metadata' => [
                        'order_id' => $validated['order_id'],
                        'customer_name' => $request->user()->name ?? 'Guest',
                        'description' => 'Achat en ligne',
                    ],
                ]
            );

            // Détecté le provider utilisé
            $provider = $transaction->provider;

            return response()->json([
                'success' => true,
                'transaction_id' => $transaction->transaction_id,
                'provider' => $provider,
                'message' => "Paiement initié via {$provider}. Veuillez confirmer sur votre téléphone.",
            ]);
        } catch (MobileMoneyException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Exemple 3 : Vérifier le statut d'une transaction
     */
    public function checkTransactionStatus($transactionId)
    {
        try {
            $transaction = MobileMoney::checkStatus($transactionId);

            return response()->json([
                'success' => true,
                'status' => $transaction->status,
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
                'phone' => $transaction->phone,
                'created_at' => $transaction->created_at->toDateTimeString(),
            ]);
        } catch (MobileMoneyException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Exemple 4 : Effectuer un transfert (disbursement)
     */
    public function makeTransfer(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string',
            'amount' => 'required|numeric|min:500',
            'provider' => 'nullable|in:mtn,airtel',
        ]);

        // Vérifier le solde de l'utilisateur (exemple)
        if (auth()->user()->balance < $validated['amount']) {
            return response()->json([
                'success' => false,
                'message' => 'Solde insuffisant',
            ], 400);
        }

        try {
            $transaction = MobileMoney::transfer(
                phone: $validated['phone'],
                amount: $validated['amount'],
                options: [
                    'provider' => $validated['provider'] ?? MobileMoney::detectProvider($validated['phone']),
                    'metadata' => [
                        'user_id' => auth()->id(),
                        'type' => 'withdrawal',
                        'reason' => 'Retrait demandé par l\'utilisateur',
                    ],
                ]
            );

            // Déduire du solde utilisateur
            auth()->user()->decrement('balance', $validated['amount']);

            return response()->json([
                'success' => true,
                'transaction_id' => $transaction->transaction_id,
                'message' => 'Transfert initié avec succès',
            ]);
        } catch (MobileMoneyException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Exemple 5 : Obtenir le solde du compte
     */
    public function getBalance($provider = null)
    {
        try {
            $balance = MobileMoney::getBalance($provider);

            return response()->json([
                'success' => true,
                'provider' => $balance['provider'],
                'balance' => $balance['available_balance'],
                'currency' => $balance['currency'],
            ]);
        } catch (MobileMoneyException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Exemple 6 : Lister les transactions avec filtres
     */
    public function listTransactions(Request $request)
    {
        $query = Transaction::query();

        // Filtrer par provider
        if ($request->has('provider')) {
            $query->provider($request->provider);
        }

        // Filtrer par statut
        if ($request->has('status')) {
            $query->status($request->status);
        }

        // Filtrer par type
        if ($request->has('type')) {
            $query->type($request->type);
        }

        // Filtrer par date
        if ($request->has('from')) {
            $query->where('created_at', '>=', $request->from);
        }

        if ($request->has('to')) {
            $query->where('created_at', '<=', $request->to);
        }

        $transactions = $query->latest()->paginate(20);

        return response()->json($transactions);
    }

    /**
     * Exemple 7 : Détecter le provider d'un numéro
     */
    public function detectProvider(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string',
        ]);

        $provider = MobileMoney::detectProvider($validated['phone']);

        if ($provider) {
            return response()->json([
                'success' => true,
                'phone' => $validated['phone'],
                'provider' => $provider,
                'message' => "Ce numéro est détecté comme {$provider}",
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Impossible de détecter le provider pour ce numéro',
        ], 400);
    }

    /**
     * Exemple 8 : Statistiques des transactions
     */
    public function getStatistics()
    {
        $stats = [
            'total_transactions' => Transaction::count(),
            'successful_transactions' => Transaction::successful()->count(),
            'pending_transactions' => Transaction::pending()->count(),
            'failed_transactions' => Transaction::failed()->count(),
            'total_amount' => Transaction::successful()->sum('amount'),
            'by_provider' => [
                'mtn' => [
                    'count' => Transaction::provider('mtn')->count(),
                    'amount' => Transaction::provider('mtn')->successful()->sum('amount'),
                ],
                'airtel' => [
                    'count' => Transaction::provider('airtel')->count(),
                    'amount' => Transaction::provider('airtel')->successful()->sum('amount'),
                ],
            ],
            'by_type' => [
                'collection' => Transaction::type('collection')->count(),
                'disbursement' => Transaction::type('disbursement')->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'statistics' => $stats,
        ]);
    }

    /**
     * Exemple 9 : Vérifier toutes les transactions en attente
     */
    public function checkPendingTransactions()
    {
        $pendingTransactions = Transaction::pending()
            ->where('created_at', '>', now()->subHours(24))
            ->get();

        $results = [];

        foreach ($pendingTransactions as $transaction) {
            try {
                $updated = MobileMoney::checkStatus(
                    $transaction->transaction_id,
                    $transaction->provider
                );

                $results[] = [
                    'transaction_id' => $transaction->transaction_id,
                    'old_status' => 'pending',
                    'new_status' => $updated->status,
                ];
            } catch (MobileMoneyException $e) {
                $results[] = [
                    'transaction_id' => $transaction->transaction_id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'checked' => count($pendingTransactions),
            'results' => $results,
        ]);
    }

    /**
     * Exemple 10 : Lister les providers disponibles
     */
    public function availableProviders()
    {
        $providers = MobileMoney::availableProviders();

        return response()->json([
            'success' => true,
            'providers' => $providers,
            'count' => count($providers),
        ]);
    }
}
