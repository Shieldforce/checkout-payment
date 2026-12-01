@php
    $billetUrl = $this->url_billet ?? $this->step4->url_billet ?? null;
@endphp

@include('checkout-payment::partials.styles')

<div class="cpp">
    @if ($billetUrl)
        <div class="cpp-actions" style="justify-content: space-between; align-items: center; margin: 0 0 .9rem;">
            <div class="cpp-box-head" style="justify-content: flex-start;"><x-heroicon-o-document-text /> Seu boleto</div>
            <a href="{{ $billetUrl }}" target="_blank" rel="noopener" class="cpp-btn cpp-btn-primary">
                <x-heroicon-o-arrow-down-tray />
                Baixar boleto em PDF
            </a>
        </div>
        <iframe src="{{ $billetUrl }}" class="cpp-billet-frame" title="Boleto"></iframe>
    @else
        <div class="cpp-box">
            <div class="cpp-box-head"><x-heroicon-o-document-text /> Pagar com boleto</div>
            <div class="cpp-spinner" role="status" aria-label="Gerando boleto"></div>
            <p class="cpp-muted">Gerando o boleto...</p>
        </div>
    @endif
</div>
