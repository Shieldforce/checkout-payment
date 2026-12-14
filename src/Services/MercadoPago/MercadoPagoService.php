<?php

namespace Shieldforce\CheckoutPayment\Services\MercadoPago;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Net\MPSearchRequest;
use Shieldforce\CheckoutPayment\Enums\TypeGatewayEnum;
use Shieldforce\CheckoutPayment\Enums\TypePeopleEnum;
use Shieldforce\CheckoutPayment\Models\CppCheckout;
use Shieldforce\CheckoutPayment\Models\CppGateways;

class MercadoPagoService
{
    public function __construct()
    {
        try {
            $cppGateways = CppGateways::where('name', TypeGatewayEnum::mercado_pago->value)
                ->where('active', true)
                ->first();

            if (/* !App::runningInConsole() && */ Schema::hasTable('cpp_gateways')) {
                MercadoPagoConfig::setAccessToken(Crypt::decrypt($cppGateways->field_2));
            }
        } catch (\Exception $e) {
        }
    }

    // A SDK devolve o corpo do erro já decodificado (array); exceções genéricas trazem string.
    private function friendlyErrorMessage(array | string | null $rawMessage): string
    {
        $decoded = is_array($rawMessage) ? $rawMessage : json_decode($rawMessage ?? '', true);

        if (! is_array($decoded)) {
            return filled($rawMessage) ? $rawMessage : 'Erro desconhecido ao comunicar com o Mercado Pago.';
        }

        // 7521: boleto registrado exige endereço completo do pagador
        if (($decoded['cause'][0]['code'] ?? null) == 7521) {
            return 'Endereço do pagador incompleto: para gerar boleto o Mercado Pago exige CEP, rua, número, '
                . 'bairro, cidade e UF válidos. Corrija o endereço no cadastro e tente novamente.';
        }

        $message = $decoded['cause'][0]['description'] ?? null;

        if (blank($message)) {
            $message = $decoded['message'] ?? null;
        }

        return filled($message) && is_string($message)
            ? $message
            : 'Erro desconhecido ao comunicar com o Mercado Pago.';
    }

    public function gerarPagamentoPix(
        $value,
        $description,
        $external_id,
        $payer_email,
        $payer_first_name,
    ) {
        try {
            $client = new PaymentClient;

            $payment = $client->create([
                'transaction_amount' => $value,
                'description' => $description,
                'payment_method_id' => 'pix',
                'external_reference' => $external_id,
                'payer' => [
                    'email' => $payer_email,
                    'first_name' => $payer_first_name,
                ],
            ]);

            $arrayPayment = json_decode(json_encode($payment), true);

            return [
                'id' => $payment->id ?? null,
                'qr_code_base64' => $payment->point_of_interaction->transaction_data->qr_code_base64 ?? null,
                'qr_code' => $payment->point_of_interaction->transaction_data->qr_code ?? null,
                'status' => $payment->status ?? null,
                'data' => $arrayPayment ?? null,
            ];
        } catch (MPApiException $e) {

            $code = $e->getApiResponse()->getStatusCode();
            $msg = $e->getApiResponse()->getContent();

            logger()->error('[Mercado Pago]', [
                'error' => $msg,
                'tag' => '[Mercado Pago]',
                'email' => $payer_email,
                'valor' => $value,
                'code' => $code,
                'external_id' => $external_id,
                'type' => 'pix',
            ]);

            return ['error' => true, 'message' => $this->friendlyErrorMessage($msg), 'code' => $code];

        } catch (\Throwable $e) {

            $code = $e->getCode();
            $msg = $e->getMessage();

            logger()->error('[Mercado Pago]', [
                'error' => $msg,
                'tag' => '[Mercado Pago]',
                'email' => $payer_email,
                'valor' => $value,
                'code' => $code,
                'external_id' => $external_id,
                'type' => 'pix',
            ]);

            return ['error' => true, 'message' => $this->friendlyErrorMessage($msg), 'code' => $code];
        }
    }

    public function gerarPagamentoBoleto(
        $value,
        $description,
        $external_id,
        $payer_email,
        $payer_first_name,
        $payer_last_name,
        $due_date,
        $document,
        $document_type,
        $address,
        $phone = null
    ) {
        try {
            $client = new PaymentClient;

            // Telefone vazio/'0' não vai para a MP: mandar um número inválido pesa mais no
            // antifraude do que não mandar nada.
            $phoneDigits = preg_replace('/\D/', '', (string) $phone);
            if (strlen($phoneDigits) >= 12 && str_starts_with($phoneDigits, '55')) {
                $phoneDigits = substr($phoneDigits, 2);
            }
            $payerPhone = strlen($phoneDigits) >= 10
                ? ['area_code' => substr($phoneDigits, 0, 2), 'number' => substr($phoneDigits, 2)]
                : null;

            $payment = $client->create([
                'transaction_amount' => $value,
                'description' => $description,
                'payment_method_id' => 'bolbradesco',
                'external_reference' => $external_id,
                'payer' => [
                    'email' => $payer_email,
                    'first_name' => $payer_first_name,
                    'last_name' => $payer_last_name,
                    'identification' => [
                        'type' => $document_type,
                        'number' => $document,
                    ],
                    'address' => [
                        'zip_code' => trim($address['zip_code']),
                        'city' => isset($address['city']) ? trim($address['city']) : null,
                        'street_name' => isset($address['street_name']) ? trim($address['street_name']) : null,
                        'street_number' => ! empty($address['street_number']) ? trim($address['street_number']) : 's/n',
                        'neighborhood' => isset($address['neighborhood']) ? trim($address['neighborhood']) : null,
                        'federal_unit' => isset($address['federal_unit']) ? trim($address['federal_unit']) : 'RJ',
                    ],
                ] + ($payerPhone ? ['phone' => $payerPhone] : []),
                'date_of_expiration' => $due_date,
            ]);

            $arrayPayment = json_decode(json_encode($payment), true);

            return [
                'id' => $payment->id ?? null,
                'barcode' => $payment->transaction_details->barcode->content ?? null,
                'pdf' => $payment->transaction_details->external_resource_url ?? null,
                'status' => $payment->status ?? null,
                'data' => $arrayPayment ?? null,
            ];
        } catch (MPApiException $e) {

            $code = $e->getApiResponse()->getStatusCode();
            $msg = $e->getApiResponse()->getContent();

            logger()->error('[Mercado Pago]', [
                'error' => $msg,
                'tag' => '[Mercado Pago]',
                'email' => $payer_email,
                'valor' => $value,
                'code' => $code,
                'external_id' => $external_id,
                'type' => 'boleto',
            ]);

            logger([
                'boleto' => 'error_address',
                $address ?? null,
            ]);

            return ['error' => true, 'message' => $this->friendlyErrorMessage($msg), 'code' => $code];
        } catch (\Throwable $e) {

            $code = $e->getCode();
            $msg = $e->getMessage();

            logger()->error('[Mercado Pago]', [
                'error' => $msg,
                'tag' => '[Mercado Pago]',
                'email' => $payer_email,
                'valor' => $value,
                'code' => $code,
                'external_id' => $external_id,
                'type' => 'boleto',
            ]);

            logger([
                'boleto' => 'error_address',
                $address ?? null,
            ]);

            return ['error' => true, 'message' => $this->friendlyErrorMessage($msg), 'code' => $code];
        }
    }

    public function gerarPagamentoCartao(
        $value,
        $description,
        $external_id,
        $payer_email,
        $payer_first_name,
        $token_card, // token enviado pelo frontend
        $installments,
        $payment_method_id,
    ) {
        try {
            $client = new PaymentClient;

            $payment = $client->create([
                'transaction_amount' => $value,
                'token' => $token_card,
                'description' => $description,
                'payment_method_id' => $payment_method_id,
                'installments' => $installments,
                'payer' => [
                    'email' => $payer_email,
                    'first_name' => $payer_first_name,
                ],
                'external_reference' => $external_id,
            ]);

            $arrayPayment = json_decode(json_encode($payment), true);

            return [
                'id' => $payment->id ?? null,
                'status' => $payment->status ?? null,
                'data' => $arrayPayment ?? null,
            ];
        } catch (MPApiException $e) {
            $code = $e->getApiResponse()->getStatusCode();
            $msg = $e->getApiResponse()->getContent();

            logger()->error('[Mercado Pago]', [
                'error' => $msg,
                'tag' => '[Mercado Pago]',
                'email' => $payer_email,
                'valor' => $value,
                'code' => $code,
                'external_id' => $external_id,
                'type' => 'cartão',
            ]);

            return ['error' => true, 'message' => $this->friendlyErrorMessage($msg), 'code' => $code];
        } catch (\Throwable $e) {
            $code = $e->getCode();
            $msg = $e->getMessage();

            logger()->error('[Mercado Pago]', [
                'error' => $msg,
                'tag' => '[Mercado Pago]',
                'email' => $payer_email,
                'valor' => $value,
                'code' => $code,
                'external_id' => $external_id,
                'type' => 'cartão',
            ]);

            return ['error' => true, 'message' => $this->friendlyErrorMessage($msg), 'code' => $code];
        }
    }

    public function obertPagamento($paymentId)
    {
        if (! isset($paymentId)) {
            return null;
        }

        $client = new PaymentClient;

        return $client->get($paymentId);
    }

    public function buscarPagamentoPorExternalId($externalId)
    {
        if (! $externalId) {
            return [];
        }

        try {
            $client = new PaymentClient;

            $payments = $client->search(
                request: new MPSearchRequest(
                    50,
                    0,
                    filters: [
                        'external_reference' => $externalId,
                    ]
                )
            );

            $results = $payments->results ?? [];

            logger($results);

            $result = [];

            foreach ($results as $payment) {
                $arrayPayment = json_decode(json_encode($payment), true);

                $result[] = [
                    'id' => $payment->id ?? null,
                    'status' => $payment->status ?? null,
                    'method' => $payment->payment_method_id ?? null,
                    'data' => $arrayPayment,
                ];
            }

            return $result;

        } catch (MPApiException $e) {
            $code = $e->getApiResponse()->getStatusCode();
            $msg = $e->getMessage();

            logger('[Mercado Pago] - Erro ao buscar pagamento por external_id: ' . $msg);

            return [];
        } catch (\Throwable $e) {
            logger('[Mercado Pago] - Erro ao buscar pagamento por external_id: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * Confirma ao vivo se existe pagamento aprovado pra esse external_id. Diferente de
     * buscarPagamentoPorExternalId(), NÃO engole exceção — deixa subir pra quem chama poder
     * distinguir "sem pagamento" (false) de "não deu pra confirmar agora" (exception), usado
     * pra travar edição/exclusão de cobrança já paga com segurança.
     */
    public function pagamentoAprovado(string $externalId): bool
    {
        $client = new PaymentClient;

        $payments = $client->search(
            request: new MPSearchRequest(
                50,
                0,
                filters: [
                    'external_reference' => $externalId,
                ]
            )
        );

        foreach ($payments->results ?? [] as $payment) {
            if (($payment->status ?? null) === 'approved') {
                return true;
            }
        }

        return false;
    }

    public function listarPagamentos(
        int $limit = 50,
        int $offset = 0,
        array $filters = [],
    ): array {
        try {
            $client = new PaymentClient;

            // API não aceita esse filtro no search
            unset($filters['payer.email']);

            // sort válido para sdk 3.5.1
            $sort = $filters['sort'] ?? 'id';
            unset($filters['sort']);

            $payload = array_filter(
                array_merge([
                    'sort' => $sort,
                    'criteria' => 'desc',
                ], $filters),
                fn ($v) => $v !== null && $v !== ''
            );

            logger([
                'mercado_pago_payload' => $payload,
                'limit' => $limit,
                'offset' => $offset,
            ]);

            $payments = $client->search(
                request: new MPSearchRequest(
                    $limit,
                    $offset,
                    $payload
                )
            );

            $results = collect($payments->results ?? []);

            $data = [];

            foreach ($results as $payment) {

                $cc = CppCheckout::where('uuid', $payment->external_reference)->first();
                $transaction = $cc?->referencable;
                $order = $transaction?->order;
                $clientData = $order?->client;

                $typePeople = $clientData?->type_people == TypePeopleEnum::F->value
                    ? 'CPF'
                    : 'CNPJ';

                $email = $payment?->payer?->email
                    ?? $clientData?->email;

                $documentNumber = $payment?->payer?->identification?->number
                    ?? $clientData?->document;

                $documentType = $payment?->payer?->identification?->type
                    ?? $typePeople;

                $data[] = [
                    'id' => $payment->id ?? null,
                    'status' => $payment->status ?? null,
                    'method' => $payment->payment_method_id ?? null,
                    'value' => $payment->transaction_amount ?? 0,
                    'external' => $payment->external_reference ?? null,
                    'created' => $payment->date_created ?? null,
                    'payer' => $email,
                    'first_name' => $payment->payer->first_name ?? null,
                    'last_name' => $payment->payer->last_name ?? null,
                    'due_date' => $payment->date_of_expiration ?? null,
                    'document_number' => $documentNumber,
                    'document_type' => $documentType,
                    'transaction_id' => $transaction?->id ?? null,
                    'order_id' => $order?->id ?? null,
                ];
            }

            return [
                'data' => $data,
                'paging' => [
                    'total' => $payments->paging->total ?? 0,
                    'limit' => $payments->paging->limit ?? $limit,
                    'offset' => $payments->paging->offset ?? $offset,
                ],
            ];

        } catch (\Throwable $e) {

            logger([
                'mercado_pago_error' => $e->getMessage(),
            ]);

            return [
                'data' => [],
                'paging' => [
                    'total' => 0,
                    'limit' => $limit,
                    'offset' => $offset,
                ],
            ];
        }
    }

    public function cancelarPagamento($paymentId): array
    {
        try {

            if (! $paymentId) {
                return [
                    'success' => false,
                    'message' => 'Payment ID não informado.',
                ];
            }

            $client = new PaymentClient;

            $payment = $client->cancel($paymentId);

            return [
                'success' => true,
                'id' => $payment->id ?? null,
                'status' => $payment->status ?? null,
                'detail' => $payment->status_detail ?? null,
                'data' => json_decode(json_encode($payment), true),
            ];

        } catch (MPApiException $e) {

            logger()->error('[Mercado Pago] cancelarPagamento', [
                'payment_id' => $paymentId,
                'error' => $e->getApiResponse()->getContent(),
            ]);

            return [
                'success' => false,
                'message' => 'Erro ao cancelar pagamento.',
                'error' => $e->getApiResponse()->getContent(),
            ];

        } catch (\Throwable $e) {

            logger()->error('[Mercado Pago] cancelarPagamento', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
