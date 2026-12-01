@include('checkout-payment::partials.styles')

<div class="cpp cpp-items">
    @if (isset($this->items))
        @foreach ($this->items as $item)
            <article class="cpp-item">
                <img
                    src="{{ $item['img'] ?? 'https://static.vecteezy.com/system/resources/previews/028/047/017/non_2x/3d-check-product-free-png.png' }}"
                    alt="{{ $item['name'] }}"
                    loading="lazy"
                >
                <div>
                    <h4>{{ $item['name'] }}</h4>
                    @if (filled($item['description'] ?? null))
                        <div class="cpp-item-desc">{{ strip_tags($item['description']) }}</div>
                    @endif
                </div>
                <div class="cpp-item-price">
                    <strong>R$ {{ number_format($item['price'], 2, ',', '.') }}</strong>
                    <span>Qtd. {{ $item['quantity'] }}</span>
                </div>
            </article>
        @endforeach
    @endif
</div>
