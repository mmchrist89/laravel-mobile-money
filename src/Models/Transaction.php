<?php

namespace MobileMoney\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider',
        'type',
        'transaction_id',
        'reference',
        'phone',
        'amount',
        'currency',
        'status',
        'metadata',
        'provider_response',
        'callback_data',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'metadata' => 'array',
        'provider_response' => 'array',
        'callback_data' => 'array',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        
        $this->table = config('mobile-money.database.transactions_table', 'mobile_money_transactions');
        
        if ($connection = config('mobile-money.database.connection')) {
            $this->connection = $connection;
        }
    }

    /**
     * Vérifier si la transaction est réussie
     *
     * @return bool
     */
    public function isSuccessful(): bool
    {
        return $this->status === 'success' || $this->status === 'successful';
    }

    /**
     * Vérifier si la transaction est en attente
     *
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Vérifier si la transaction a échoué
     *
     * @return bool
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Marquer la transaction comme réussie
     *
     * @return bool
     */
    public function markAsSuccessful(): bool
    {
        return $this->update(['status' => 'success']);
    }

    /**
     * Marquer la transaction comme échouée
     *
     * @param string|null $reason
     * @return bool
     */
    public function markAsFailed(?string $reason = null): bool
    {
        $update = ['status' => 'failed'];
        
        if ($reason) {
            $metadata = $this->metadata ?? [];
            $metadata['failure_reason'] = $reason;
            $update['metadata'] = $metadata;
        }

        return $this->update($update);
    }

    /**
     * Scope pour filtrer par provider
     */
    public function scopeProvider($query, string $provider)
    {
        return $query->where('provider', $provider);
    }

    /**
     * Scope pour filtrer par type
     */
    public function scopeType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope pour les transactions réussies
     */
    public function scopeSuccessful($query)
    {
        return $query->whereIn('status', ['success', 'successful']);
    }

    /**
     * Scope pour les transactions en attente
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope pour les transactions échouées
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
