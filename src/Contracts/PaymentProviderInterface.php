<?php

namespace MobileMoney\Contracts;

interface PaymentProviderInterface
{
    /**
     * Initialiser une demande de paiement
     *
     * @param string $phone Numéro de téléphone
     * @param float $amount Montant
     * @param string $reference Référence unique
     * @param array $metadata Données supplémentaires
     * @return array
     */
    public function requestPayment(string $phone, float $amount, string $reference, array $metadata = []): array;

    /**
     * Vérifier le statut d'une transaction
     *
     * @param string $transactionId ID de la transaction
     * @return array
     */
    public function checkTransactionStatus(string $transactionId): array;

    /**
     * Effectuer un transfert (disbursement)
     *
     * @param string $phone Numéro de téléphone
     * @param float $amount Montant
     * @param string $reference Référence unique
     * @param array $metadata Données supplémentaires
     * @return array
     */
    public function transfer(string $phone, float $amount, string $reference, array $metadata = []): array;

    /**
     * Obtenir le solde du compte
     *
     * @return array
     */
    public function getBalance(): array;

    /**
     * Valider un numéro de téléphone
     *
     * @param string $phone
     * @return bool
     */
    public function validatePhoneNumber(string $phone): bool;

    /**
     * Formater un numéro de téléphone
     *
     * @param string $phone
     * @return string
     */
    public function formatPhoneNumber(string $phone): string;
}
