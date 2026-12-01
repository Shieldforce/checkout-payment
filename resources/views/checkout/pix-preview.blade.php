@php
    $qrBase64 = $this->base_qrcode ?? $this->step4->base_qrcode ?? null;
    $pixLink = $this->url_qrcode ?? $this->step4->url_qrcode ?? null;
    // O gateway devolve o link do Pix (http...) ou o código copia e cola.
    $pixIsUrl = $pixLink && str_starts_with($pixLink, 'http');
@endphp

@include('checkout-payment::partials.styles')

<div
    class="cpp cpp-box"
    x-data="{
        first_name: @entangle('first_name').live,
        last_name: @entangle('last_name').live,
        copied: false,
        copy(text) {
            navigator.clipboard?.writeText(text).then(() => {
                this.copied = true
                setTimeout(() => this.copied = false, 2500)
            })
        }
    }"
>
    <div class="cpp-box-head"><x-heroicon-o-qr-code /> Pagar com Pix</div>

    @if ($qrBase64)
        <div class="cpp-qr">
            <img src="data:image/png;base64,{{ $qrBase64 }}" alt="QR Code do Pix">
        </div>
        <p class="cpp-muted">Abra o app do seu banco, escolha <strong>Pix</strong> e leia o QR Code.</p>

        @if ($pixLink && ! $pixIsUrl)
            <div class="cpp-copy">
                <input type="text" readonly value="{{ $pixLink }}" aria-label="Código Pix copia e cola" onclick="this.select()">
                <button type="button" class="cpp-btn cpp-btn-primary" x-on:click="copy(@js($pixLink))">
                    <x-heroicon-o-clipboard-document />
                    <span x-text="copied ? 'Copiado!' : 'Copiar'"></span>
                </button>
            </div>
        @elseif ($pixIsUrl)
            <div class="cpp-actions" style="justify-content: center;">
                <a href="{{ $pixLink }}" target="_blank" rel="noopener" class="cpp-btn cpp-btn-primary">
                    <x-heroicon-o-arrow-top-right-on-square />
                    Abrir Pix
                </a>
            </div>
        @endif
    @else
        <div class="cpp-spinner" role="status" aria-label="Gerando Pix"></div>
        <p class="cpp-muted">Gerando o QR Code do Pix...</p>
    @endif

    <p class="cpp-muted" style="margin-top: 1rem;">
        Pagador: <strong x-text="(first_name || '') + ' ' + (last_name || '')"></strong>
    </p>
</div>
