<?php

namespace App\Http\Controllers;

use App\Services\RegistroCompraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use JsonException;

class WooCommerceController extends Controller
{
    public function store(Request $requisicao, RegistroCompraService $registro): JsonResponse|Response
    {
        $segredo = config('integracoes.woocommerce.segredo');
        if (! is_string($segredo) || $segredo === '') {
            return response()->json(['message' => 'Recebimento indisponível.'], 503);
        }

        $corpo = $requisicao->getContent();
        $assinatura_recebida = $requisicao->header('X-WC-Webhook-Signature');
        $topico = $requisicao->header('X-WC-Webhook-Topic');

        if ($assinatura_recebida === null
            && $topico === null
            && ! $requisicao->isJson()
            && preg_match('/^webhook_id=[1-9][0-9]*$/D', $corpo)) {
            return response()->json(['situacao' => 'disponivel']);
        }

        $assinatura = base64_encode(hash_hmac('sha256', $corpo, $segredo, true));
        if (! hash_equals($assinatura, $assinatura_recebida ?? '')) {
            return response()->json(['message' => 'Assinatura do webhook inválida.'], 401);
        }

        if ($topico !== 'order.updated') {
            return response()->noContent();
        }

        try {
            $entrada = json_decode($corpo, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response()->json(['message' => 'O corpo do webhook deve ser um JSON válido.'], 400);
        }

        if (! is_array($entrada)) {
            return response()->json(['message' => 'O webhook deve conter um pedido.'], 400);
        }

        $pedido = Validator::make($entrada, [
            'id' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'string'],
        ], [
            'required' => 'O campo :attribute é obrigatório no pedido.',
            'integer' => 'O identificador do pedido deve ser inteiro.',
            'min' => 'O identificador do pedido deve ser positivo.',
            'string' => 'O estado do pedido deve ser texto.',
        ])->validate();

        if (! in_array($pedido['status'], ['processing', 'completed'], true)) {
            return response()->noContent();
        }

        if (($entrada['currency'] ?? null) !== 'BRL') {
            return response()->json(['message' => 'O pedido deve usar a moeda BRL.'], 422);
        }

        $compra = $registro->registrarCompra($this->mapearCompra($entrada), 'woocommerce');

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

    private function mapearCompra(array $pedido): array
    {
        $cobranca = is_array($pedido['billing'] ?? null) ? $pedido['billing'] : [];
        $metadados = is_array($pedido['meta_data'] ?? null) ? $pedido['meta_data'] : [];
        $cpf = $cobranca['cpf'] ?? null;

        if ($cpf === null || $cpf === '') {
            foreach ($metadados as $metadado) {
                if (is_array($metadado) && in_array($metadado['key'] ?? null, ['_billing_cpf', 'billing_cpf'], true)) {
                    $cpf = $metadado['value'] ?? null;
                    break;
                }
            }
        }

        $itens = $pedido['line_items'] ?? null;
        $data_utc = $pedido['date_created_gmt'] ?? null;
        $produtos = null;

        if (is_array($itens)) {
            $produtos = [];
            foreach ($itens as $indice => $item) {
                $produtos[$indice] = $this->mapearItem($item);
            }
        }

        return [
            'codigo_referencia' => 'woocommerce:'.$pedido['id'],
            'data_compra' => is_string($data_utc) ? $data_utc.'Z' : null,
            'valor_total' => $pedido['total'] ?? null,
            'desconto' => $pedido['discount_total'] ?? null,
            'observacoes' => $pedido['customer_note'] ?? null,
            'cliente' => [
                'nome' => implode(' ', array_filter([
                    $cobranca['first_name'] ?? null,
                    $cobranca['last_name'] ?? null,
                ], 'is_string')),
                'email' => $cobranca['email'] ?? null,
                'cpf' => $cpf,
            ],
            'produtos' => $produtos,
        ];
    }

    private function mapearItem(mixed $item): array
    {
        $item = is_array($item) ? $item : [];
        $id_produto = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $id_variacao = filter_var($item['variation_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantidade = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $total = $item['total'] ?? null;
        $codigo_produto = null;
        $valor_unitario = null;

        if ($id_produto) {
            $codigo_produto = (string) $id_produto;
            if ($id_variacao) {
                $codigo_produto .= ':'.$id_variacao;
            }
        }

        if ($quantidade && is_string($total) && preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D', $total)) {
            $valor_por_unidade = bcdiv($total, (string) $quantidade, 3);
            $valor_unitario = bcadd($valor_por_unidade, '0.005', 2);
        }

        return [
            'id_externo' => $codigo_produto,
            'nome' => $item['name'] ?? null,
            'quantidade' => $item['quantity'] ?? null,
            'valor_unitario' => $valor_unitario,
            'valor_total' => $total,
        ];
    }
}
