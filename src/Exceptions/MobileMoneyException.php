<?php

namespace MobileMoney\Exceptions;

use Exception;

class MobileMoneyException extends Exception
{
    protected array $context = [];

    public function __construct(string $message = "", int $code = 0, ?\Throwable $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }

    /**
     * Obtenir le contexte de l'exception
     *
     * @return array
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Définir le contexte de l'exception
     *
     * @param array $context
     * @return self
     */
    public function setContext(array $context): self
    {
        $this->context = $context;
        return $this;
    }

    /**
     * Convertir l'exception en tableau
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'context' => $this->context,
        ];
    }
}
