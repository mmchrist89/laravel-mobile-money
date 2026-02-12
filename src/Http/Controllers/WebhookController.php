<?php

namespace MobileMoney\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use MobileMoney\Models\Transaction;

class WebhookController extends Controller
{
    /**
     * Gérer le callback MTN
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function mtnCallback(Request $request)
    {
        try {
            $data = $request->all();
            
            Log::channel(config('mobile-money.logging.channel'))
                ->info('[MTN] Callback reçu', ['data' => $data]);

            // Trouver la transaction
            $transaction = Transaction::where('transaction_id', $data['referenceId'] ?? null)
                ->orWhere('reference', $data['externalId'] ?? null)
                ->first();

            if ($transaction) {
                $status = strtolower($data['status'] ?? 'unknown');
                
                $transaction->update([
                    'status' => $status,
                    'callback_data' => $data,
                ]);

                // Déclencher un événement si vous utilisez des événements Laravel
                // event(new TransactionUpdated($transaction));
            }

            return response()->json([
                'success' => true,
                'message' => 'Callback traité avec succès',
            ]);
        } catch (\Exception $e) {
            Log::error('[MTN] Erreur callback: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du traitement du callback',
            ], 500);
        }
    }

    /**
     * Gérer le callback Airtel
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function airtelCallback(Request $request)
    {
        try {
            $data = $request->all();
            
            Log::channel(config('mobile-money.logging.channel'))
                ->info('[Airtel] Callback reçu', ['data' => $data]);

            // Trouver la transaction
            $transaction = Transaction::where('transaction_id', $data['transaction']['id'] ?? null)
                ->orWhere('reference', $data['transaction']['id'] ?? null)
                ->first();

            if ($transaction) {
                $statusMap = [
                    'TS' => 'success',
                    'TF' => 'failed',
                    'TIP' => 'pending',
                ];
                
                $status = $statusMap[$data['transaction']['status'] ?? 'TIP'] ?? 'pending';
                
                $transaction->update([
                    'status' => $status,
                    'callback_data' => $data,
                ]);

                // Déclencher un événement
                // event(new TransactionUpdated($transaction));
            }

            return response()->json([
                'success' => true,
                'message' => 'Callback traité avec succès',
            ]);
        } catch (\Exception $e) {
            Log::error('[Airtel] Erreur callback: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du traitement du callback',
            ], 500);
        }
    }
}
