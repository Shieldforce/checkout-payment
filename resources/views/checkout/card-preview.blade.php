@include('checkout-payment::partials.styles')

<div class="cpp cpp-preview">
    <div
        x-data="{
            card_number: @entangle('card_number').live,
            card_payer_name: @entangle('card_payer_name').live,
            card_validate: @entangle('card_validate').live,
            card_cvv: @entangle('card_cvv').live,
            formatNumber(num) {
                if (!num) return '0000 0000 0000 0000'
                return num.replace(/\D/g, '')
                    .replace(/(\d{4})(?=\d)/g, '$1 ')
                    .trim()
            }
        }"
        class="cpp-card"
    >
        <div class="cpp-card-top">
            {{-- IDs usados pelo script do Mercado Pago (banco e bandeira do cartão) --}}
            <span id="issuer-name-card">Meu Cartão</span>
            <img
                id="img-brand-card"
                src="https://storage.googleapis.com/star-lab/blog/OGs/image-not-found.png"
                title=""
                alt=""
            />
        </div>

        <div class="cpp-card-chip" aria-hidden="true"></div>

        <div class="cpp-card-number" x-text="formatNumber(card_number)"></div>

        <div class="cpp-card-bottom">
            <div>
                <small>Titular</small>
                <div x-text="card_payer_name || 'NOME DO TITULAR'"></div>
            </div>
            <div>
                <small>Validade</small>
                <div x-text="card_validate || 'MM/AA'"></div>
            </div>
        </div>
    </div>
</div>
