@php
    $opcoes = [
        [
            'id' => 1,
            'titulo' => 'Cartão de crédito',
            'icone' => 'heroicon-o-credit-card',
            'descricao' => 'Pague à vista ou parcelado',
        ],
        [
            'id' => 3,
            'titulo' => 'Pix',
            'icone' => 'heroicon-o-qr-code',
            'descricao' => 'Pague pelo app do banco com QR Code',
        ],
        [
            'id' => 4,
            'titulo' => 'Boleto',
            'icone' => 'heroicon-o-document-text',
            'descricao' => 'Pague no app do banco ou na lotérica',
        ],
    ];

    $selecionado = $getState();
@endphp

@include('checkout-payment::partials.styles')

<div
    x-data="{
        selecionado: Number(@entangle($getStatePath())),
        init() {}
    }"
    x-init="init()"
    class="cpp cpp-methods"
    role="radiogroup"
    aria-label="Forma de pagamento"
>
    @foreach ($opcoes as $opcao)
        <button
            type="button"
            role="radio"
            class="cpp-method"
            wire:click="$set('method_checked', '{{ $opcao['id'] }}')"
            wire:loading.class="pointer-events-none opacity-50"
            wire:target="method_checked"
            @click="selecionado = {{ $opcao['id'] }};"
            :class="{ 'is-active': selecionado == @js($opcao['id']) }"
            :aria-checked="selecionado == @js($opcao['id'])"
        >
            <span class="cpp-method-icon">
                <x-dynamic-component :component="$opcao['icone']" />
            </span>
            <span>
                <strong>{{ $opcao['titulo'] }}</strong>
                <span>{{ $opcao['descricao'] }}</span>
            </span>
            <span class="cpp-method-check"><x-heroicon-m-check /></span>
        </button>
    @endforeach

    <p class="cpp-hint" style="grid-column: 1 / -1;" x-show="! selecionado" x-cloak>
        Escolha uma forma de pagamento para continuar.
    </p>
</div>
