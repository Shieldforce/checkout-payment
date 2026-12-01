@php
    $statusFinalizado = \Shieldforce\CheckoutPayment\Enums\StatusCheckoutEnum::finalizado->value;
    $isPaid = $this->statusCheckout == $statusFinalizado;
    // Links e botões seguem o status gravado no checkout (mesma regra de antes).
    $checkoutPaid = $this->checkout->status == $statusFinalizado;

    [$statusText, $statusClass, $statusIcon] = match ($this->statusCheckout) {
        \Shieldforce\CheckoutPayment\Enums\StatusCheckoutEnum::finalizado->value => ['Pagamento aprovado', 'cpp-ok', 'heroicon-o-check'],
        \Shieldforce\CheckoutPayment\Enums\StatusCheckoutEnum::pendente->value => ['Aguardando pagamento', 'cpp-wait', 'heroicon-o-clock'],
        \Shieldforce\CheckoutPayment\Enums\StatusCheckoutEnum::perdido->value => ['Pagamento recusado', 'cpp-bad', 'heroicon-o-x-mark'],
        \Shieldforce\CheckoutPayment\Enums\StatusCheckoutEnum::erro->value => ['Pagamento com erro', 'cpp-bad', 'heroicon-o-exclamation-triangle'],
        \Shieldforce\CheckoutPayment\Enums\StatusCheckoutEnum::rejeitado->value => ['Pagamento rejeitado', 'cpp-bad', 'heroicon-o-x-mark'],
        default => ['', 'cpp-wait', 'heroicon-o-clock'],
    };

    $iconBg = match ($statusClass) {
        'cpp-ok' => '#16a34a',
        'cpp-bad' => '#dc2626',
        default => 'rgb(var(--cpp-500))',
    };

    $methodLabel = $this->checkout->method_checked
        ? \Shieldforce\CheckoutPayment\Enums\MethodPaymentEnum::from($this->checkout->method_checked)->label()
        : 'Ainda não escolhida';
@endphp

@include('checkout-payment::partials.styles')

<div class="cpp">
    <div class="cpp-status">
        <div class="cpp-status-hero">
            @if ($isPaid)
                <div class="cpp-status-icon" style="background: {{ $iconBg }};">
                    <x-heroicon-o-check />
                </div>
            @elseif ($statusClass === 'cpp-bad')
                <div class="cpp-status-icon" style="background: {{ $iconBg }};">
                    <x-dynamic-component :component="$statusIcon" />
                </div>
            @else
                <div class="cpp-spinner" style="width: 4.5rem; height: 4.5rem;" role="status"></div>
            @endif

            @if ($statusText)
                <h3>{{ $statusText }}</h3>
            @endif

            <p class="cpp-muted" style="max-width: 32ch; margin: 0;">
                @if ($isPaid)
                    Tudo certo! O pagamento foi confirmado.
                @elseif ($statusClass === 'cpp-bad')
                    Tente outra forma de pagamento abaixo.
                @else
                    Assim que o pagamento for confirmado, esta tela atualiza sozinha.
                @endif
            </p>
        </div>

        <div class="cpp-summary">
            <h3>Resumo do pedido</h3>
            <dl>
                <div>
                    <dt>Cliente</dt>
                    <dd>{{ $this->step2->first_name ?? '' }} {{ $this->step2->last_name ?? '' }}</dd>
                </div>
                <div>
                    <dt>E-mail</dt>
                    <dd>{{ $this->step2->email ?? '' }}</dd>
                </div>
                <div>
                    <dt>Forma de pagamento</dt>
                    <dd>{{ $methodLabel }}</dd>
                </div>
                <div>
                    <dt>Situação</dt>
                    <dd><span class="cpp-pill {{ $statusClass }}">{{ $statusText ?: '-' }}</span></dd>
                </div>
                <div class="cpp-total">
                    <dt>Valor</dt>
                    <dd>
                        R$ {{ isset($this->checkout->total_price)
                            ? number_format($this->checkout->total_price ?? 0, 2, ',', '.')
                            : '...' }}
                    </dd>
                </div>
            </dl>

            @if ($this->checkout->last_payment_error)
                <div class="cpp-alert">
                    <strong>Não foi possível gerar o pagamento</strong>
                    {{ $this->checkout->last_payment_error }}
                </div>
            @endif

            {{--
                Mostra o boleto/pix já gerado mesmo sem registro no histórico de tentativas
                (checkouts antigos, de antes da tabela cpp_checkout_sicoob_attempts existir,
                nunca aparecem lá mas têm o link salvo em step4 normalmente).
            --}}
            <div class="cpp-actions">
                @if (! $checkoutPaid && ($this->step4?->url_billet ?? null))
                    <a href="{{ $this->step4->url_billet }}" target="_blank" rel="noopener" class="cpp-btn cpp-btn-primary">
                        <x-heroicon-o-document-text /> Ver boleto gerado
                    </a>
                @elseif (! $checkoutPaid && ($this->step4?->url_qrcode ?? null))
                    <a href="{{ $this->step4->url_qrcode }}" target="_blank" rel="noopener" class="cpp-btn cpp-btn-primary">
                        <x-heroicon-o-qr-code /> Ver Pix gerado
                    </a>
                @endif

                @if ($this->checkout->status != $statusFinalizado)
                    <button type="button" class="cpp-btn cpp-btn-ghost" wire:click="$dispatch('choose-other-method')">
                        <x-heroicon-o-arrow-path /> Escolher outro método
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Atualização automática --}}
    @if (isset($this->checkout->startOnStep) && $this->checkout->startOnStep == 5)
        <div wire:poll.30s="refreshStatusCheckout"></div>
    @endif

    <section class="cpp-history">
        <div class="cpp-history-head">
            <h3>Tentativas de pagamento</h3>
        </div>

        <div class="cpp-table-wrap">
            <table class="cpp-table">
                <thead>
                <tr>
                    <th>#</th>
                    <th>Forma</th>
                    <th>Situação</th>
                    <th>Data</th>
                    <th>Ação</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($this->attempts as $i => $attempt)
                    @php
                        $attemptMethod = match (strtolower($attempt['method'] ?? '')) {
                            'bolbradesco' => 'Boleto',
                            'bolsicoob' => 'Boleto/Pix (Sicoob)',
                            default => ucfirst($attempt['method'] ?? '-'),
                        };
                        $attemptClass = match ($attempt['status'] ?? '') {
                            'approved' => 'cpp-ok',
                            'rejected' => 'cpp-bad',
                            default => 'cpp-wait',
                        };
                        $payUrl = null;
                        if (! $checkoutPaid && in_array(strtolower($attempt['method'] ?? ''), ['pix'])) {
                            $payUrl = $attempt['data']['point_of_interaction']['transaction_data']['ticket_url'] ?? null;
                        } elseif (! $checkoutPaid && in_array(strtolower($attempt['method'] ?? ''), ['bolbradesco', 'bolsicoob'])) {
                            $payUrl = $attempt['data']['transaction_details']['external_resource_url'] ?? null;
                        }
                    @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $attemptMethod }}</td>
                        <td><span class="cpp-pill {{ $attemptClass }}">{{ ucfirst($attempt['status'] ?? '-') }}</span></td>
                        <td class="cpp-muted">
                            {{ isset($attempt['data']['date_created'])
                                ? \Carbon\Carbon::parse($attempt['data']['date_created'])->format('d/m/Y H:i')
                                : '-' }}
                        </td>
                        <td>
                            @if ($payUrl)
                                <a href="{{ $payUrl }}" target="_blank" rel="noopener" class="cpp-btn cpp-btn-ghost" style="padding: .4rem .75rem;">
                                    Ir para pagamento
                                </a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="cpp-empty-row">Nenhuma tentativa de pagamento ainda.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
