<?php

namespace App\Services\Atestia\Contracts;

use App\Models\AtestiaCliente;

interface ConectorVerificacion
{
    public function key(): string;

    public function consultar(AtestiaCliente $cliente, array $context = []): array;

    public function reconsultar(AtestiaCliente $cliente, array $context = []): array;
}
