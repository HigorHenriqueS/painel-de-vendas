<?php

namespace App\Http\Controllers;

use App\Services\RegistroCompraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompraController extends Controller
{
    public function store(Request $requisicao, RegistroCompraService $registro): JsonResponse
    {
        $token = config('integracoes.compras.token');
        if (! is_string($token) || $token === '') {
            return response()->json(['message' => 'Recebimento indisponível.'], 503);
        }

        if (! hash_equals($token, $requisicao->bearerToken() ?? '')) {
            return response()->json(['message' => 'Credencial de integração inválida.'], 401);
        }

        if (! $requisicao->isJson()) {
            return response()->json(['message' => 'Envie a compra em JSON.'], 415);
        }

        $compra = $registro->registrarCompra($requisicao->json()->all(), 'api');

        if ($compra->wasRecentlyCreated) {
            return response()->json([
                'codigo_referencia' => $compra->codigo_referencia,
                'situacao' => 'registrada',
            ], 201);
        }

        return response()->json([
            'codigo_referencia' => $compra->codigo_referencia,
            'situacao' => 'duplicada',
        ]);
    }
}
