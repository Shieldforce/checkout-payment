{{--
    Estilo do checkout. Autocontido: não depende do Tailwind do sistema onde o plugin
    está instalado. A cor vem de CheckoutPaymentPlugin::color(); sem ela, usa a cor
    primária do painel. Com cor definida, as variáveis --primary-* são redefinidas só
    dentro do checkout, e os componentes do Filament (etapas, botões, campos) seguem.
--}}
@php
    $cppPalette = config('checkout-payment.palette');
    $cppShades = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];
@endphp
@once
<style>
    .cpp {
        @foreach ($cppShades as $shade)
            --cpp-{{ $shade }}: {{ $cppPalette[$shade] ?? "var(--primary-{$shade})" }};
        @endforeach
        @if ($cppPalette)
            @foreach ($cppShades as $shade)
                --primary-{{ $shade }}: {{ $cppPalette[$shade] }};
            @endforeach
        @endif
        --cpp-surface: #ffffff;
        --cpp-muted: #f6f6f7;
        --cpp-border: rgba(15, 15, 20, .08);
        --cpp-text: #17171c;
        --cpp-soft: #5f6170;
        --cpp-shadow: 0 1px 2px rgba(15, 15, 20, .06), 0 8px 24px -12px rgba(15, 15, 20, .18);
        color: var(--cpp-text);
    }
    .dark .cpp {
        --cpp-surface: #17171b;
        --cpp-muted: #1f1f25;
        --cpp-border: rgba(255, 255, 255, .08);
        --cpp-text: #f4f4f6;
        --cpp-soft: #a1a3b0;
        --cpp-shadow: 0 1px 2px rgba(0, 0, 0, .4), 0 8px 24px -12px rgba(0, 0, 0, .6);
    }
    .cpp *, .cpp *::before, .cpp *::after { box-sizing: border-box; }

    /* ---------- Etapas (wizard do Filament) ---------- */
    .cpp .fi-fo-wizard { border-radius: 1.25rem; box-shadow: var(--cpp-shadow); overflow: hidden; }
    .cpp .fi-fo-wizard-header { background: var(--cpp-muted); }
    .cpp .fi-fo-wizard-header-step-button { padding-top: 1.1rem; padding-bottom: 1.1rem; }
    .cpp .fi-fo-wizard-header-step-label { font-weight: 650; }

    /* ---------- Formas de pagamento ---------- */
    .cpp-methods { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); margin-top: .5rem; }
    .cpp-method {
        position: relative; display: flex; align-items: center; gap: 1rem; text-align: left;
        width: 100%; padding: 1.15rem 1.25rem; cursor: pointer;
        border: 2px solid var(--cpp-border); border-radius: 1.1rem;
        background: var(--cpp-surface); color: var(--cpp-text);
        transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .cpp-method:hover { border-color: rgba(var(--cpp-500), .55); transform: translateY(-2px); }
    .cpp-method.is-active {
        border-color: rgb(var(--cpp-500));
        box-shadow: 0 0 0 4px rgba(var(--cpp-500), .15), 0 10px 24px -14px rgba(var(--cpp-600), .8);
    }
    .cpp-method-icon {
        flex: none; width: 3rem; height: 3rem; border-radius: .9rem; display: grid; place-items: center;
        background: rgba(var(--cpp-500), .12); color: rgb(var(--cpp-600));
    }
    .dark .cpp-method-icon { color: rgb(var(--cpp-300)); }
    .cpp-method.is-active .cpp-method-icon { background: rgb(var(--cpp-500)); color: #fff; }
    .cpp-method-icon svg { width: 1.5rem; height: 1.5rem; }
    .cpp .cpp-method strong { display: block; font-size: 1.02rem; font-weight: 700; color: var(--cpp-text); }
    .cpp .cpp-method .cpp-method-icon svg { color: rgb(var(--cpp-600)); stroke: currentColor; }
    .dark .cpp .cpp-method .cpp-method-icon svg { color: rgb(var(--cpp-300)); }
    .cpp .cpp-method.is-active .cpp-method-icon svg { color: #fff; }
    .cpp-method span { display: block; font-size: .82rem; color: var(--cpp-soft); margin-top: .1rem; }
    .cpp-method-check {
        position: absolute; top: .75rem; right: .75rem; width: 1.35rem; height: 1.35rem; border-radius: 999px;
        border: 2px solid var(--cpp-border); display: grid; place-items: center; color: #fff;
    }
    .cpp-method.is-active .cpp-method-check { background: rgb(var(--cpp-500)); border-color: rgb(var(--cpp-500)); }
    .cpp-method-check svg { width: .85rem; height: .85rem; }
    .cpp-hint { text-align: center; font-size: .85rem; color: var(--cpp-soft); margin: .9rem 0 0; }

    /* ---------- Itens do pedido ---------- */
    .cpp-items { display: grid; gap: .75rem; }
    .cpp-item {
        display: grid; grid-template-columns: 4.5rem minmax(0, 1fr) auto; gap: 1rem; align-items: center;
        padding: .85rem; border: 1px solid var(--cpp-border); border-radius: 1rem; background: var(--cpp-surface);
    }
    .cpp-item img { width: 4.5rem; height: 4.5rem; border-radius: .8rem; object-fit: cover; background: var(--cpp-muted); }
    .cpp-item h4 { margin: 0; font-size: .98rem; font-weight: 700; }
    .cpp-item-desc { font-size: .8rem; color: var(--cpp-soft); margin-top: .15rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .cpp-item-price { text-align: right; white-space: nowrap; }
    .cpp-item-price strong { display: block; font-size: 1.02rem; font-weight: 800; }
    .cpp-item-price span { font-size: .78rem; color: var(--cpp-soft); }

    /* ---------- Cartões de pré-visualização (cartão, pix, boleto) ---------- */
    .cpp-preview { display: flex; justify-content: center; padding: .5rem 0 1rem; }
    .cpp-card {
        position: relative; width: 100%; max-width: 380px; aspect-ratio: 1.586 / 1; border-radius: 1.25rem;
        padding: 1.4rem 1.5rem; color: #fff; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between;
        background:
            radial-gradient(120% 120% at 100% 0%, rgba(var(--cpp-400), .85) 0%, transparent 55%),
            linear-gradient(135deg, #15151b 0%, #2a2a33 100%);
        box-shadow: 0 24px 48px -20px rgba(0, 0, 0, .55);
    }
    .cpp-card::after {
        content: ""; position: absolute; width: 18rem; height: 18rem; right: -7rem; bottom: -9rem; border-radius: 999px;
        border: 2.5rem solid rgba(255, 255, 255, .05);
    }
    .cpp-card > * { position: relative; z-index: 1; }
    .cpp-card-top { display: flex; justify-content: space-between; align-items: center; font-size: .85rem; font-weight: 600; }
    .cpp-card-top img { height: 1.5rem; width: auto; background: #fff; border-radius: .3rem; padding: .1rem .25rem; }
    .cpp-card-chip { width: 2.6rem; height: 1.9rem; border-radius: .4rem; background: linear-gradient(135deg, #f5d98b, #c9a24a); }
    .cpp-card-number { font-family: ui-monospace, "SFMono-Regular", Menlo, monospace; font-size: clamp(1.05rem, 4.6vw, 1.35rem); letter-spacing: .14em; }
    .cpp-card-bottom { display: flex; justify-content: space-between; gap: 1rem; }
    .cpp-card-bottom small { display: block; font-size: .62rem; text-transform: uppercase; letter-spacing: .12em; opacity: .7; }
    .cpp-card-bottom div > div { font-size: .88rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 14rem; }

    .cpp-box {
        width: 100%; max-width: 420px; margin: 0 auto; padding: 1.5rem; text-align: center;
        border: 1px solid var(--cpp-border); border-radius: 1.25rem; background: var(--cpp-surface); box-shadow: var(--cpp-shadow);
    }
    .cpp-box-head { display: flex; align-items: center; justify-content: center; gap: .5rem; font-weight: 700; font-size: 1.05rem; }
    .cpp-box-head svg { width: 1.35rem; height: 1.35rem; color: rgb(var(--cpp-500)); }
    .cpp-qr { margin: 1.25rem auto; width: 200px; height: 200px; padding: .6rem; border-radius: 1rem; background: #fff; border: 1px solid var(--cpp-border); }
    .cpp-qr img { width: 100%; height: 100%; object-fit: contain; }
    .cpp-copy { display: flex; gap: .5rem; margin-top: .75rem; }
    .cpp-copy input {
        flex: 1; min-width: 0; font-size: .78rem; padding: .6rem .75rem; border-radius: .7rem;
        border: 1px solid var(--cpp-border); background: var(--cpp-muted); color: var(--cpp-text);
    }
    .cpp-muted { color: var(--cpp-soft); font-size: .85rem; }
    .cpp-billet-frame { width: 100%; height: 75vh; border: 1px solid var(--cpp-border); border-radius: 1rem; background: #fff; }

    .cpp-btn {
        appearance: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: .45rem;
        border-radius: .8rem; border: 1px solid transparent; padding: .65rem 1.05rem; font-size: .88rem; font-weight: 650;
        text-decoration: none; transition: all .15s ease; white-space: nowrap;
    }
    .cpp-btn svg { width: 1.05rem; height: 1.05rem; }
    .cpp-btn-primary { background: rgb(var(--cpp-500)); color: #fff; box-shadow: 0 8px 20px -10px rgba(var(--cpp-600), .9); }
    .cpp-btn-primary:hover { background: rgb(var(--cpp-600)); }
    .cpp-btn-ghost { background: transparent; color: var(--cpp-text); border-color: var(--cpp-border); }
    .cpp-btn-ghost:hover { border-color: rgba(var(--cpp-500), .6); color: rgb(var(--cpp-600)); }

    .cpp-spinner {
        width: 3rem; height: 3rem; margin: 1rem auto; border-radius: 999px;
        border: 4px solid rgba(var(--cpp-500), .18); border-top-color: rgb(var(--cpp-500));
        animation: cpp-spin 1s linear infinite;
    }
    @keyframes cpp-spin { to { transform: rotate(360deg); } }

    /* ---------- Status final ---------- */
    .cpp-status { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 900px) { .cpp-status { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); } }
    .cpp-status-hero {
        display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: .75rem;
        padding: 2rem 1.5rem; border-radius: 1.25rem; min-height: 16rem;
        background: radial-gradient(80% 80% at 50% 0%, rgba(var(--cpp-500), .16), transparent 70%), var(--cpp-muted);
        border: 1px solid var(--cpp-border);
    }
    .cpp-status-icon { width: 4.5rem; height: 4.5rem; border-radius: 999px; display: grid; place-items: center; color: #fff; }
    .cpp-status-icon svg { width: 2.25rem; height: 2.25rem; }
    .cpp-status-hero h3 { margin: 0; font-size: 1.3rem; font-weight: 800; }
    .cpp-pill { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .8rem; border-radius: 999px; font-size: .78rem; font-weight: 700; }
    .cpp-ok { background: rgba(22, 163, 74, .14); color: #15803d; }
    .cpp-wait { background: rgba(var(--cpp-500), .14); color: rgb(var(--cpp-700)); }
    .cpp-bad { background: rgba(220, 38, 38, .12); color: #b91c1c; }
    .dark .cpp-ok { color: #4ade80; } .dark .cpp-wait { color: rgb(var(--cpp-300)); } .dark .cpp-bad { color: #f87171; }
    .cpp-summary { padding: 1.5rem; border: 1px solid var(--cpp-border); border-radius: 1.25rem; background: var(--cpp-surface); }
    .cpp-summary h3 { margin: 0 0 1rem; font-size: 1.1rem; font-weight: 750; }
    .cpp-summary dl { margin: 0; display: grid; gap: .7rem; }
    .cpp-summary dl div { display: flex; justify-content: space-between; gap: 1rem; font-size: .92rem; }
    .cpp-summary dt { color: var(--cpp-soft); }
    .cpp-summary dd { margin: 0; font-weight: 600; text-align: right; }
    .cpp-summary .cpp-total dd { font-size: 1.35rem; font-weight: 800; }
    .cpp-alert { margin-top: 1rem; padding: .9rem 1rem; border-radius: .9rem; background: rgba(220, 38, 38, .08); border: 1px solid rgba(220, 38, 38, .25); font-size: .88rem; }
    .cpp-alert strong { display: block; color: #b91c1c; }
    .dark .cpp-alert strong { color: #f87171; }
    .cpp-actions { display: flex; flex-wrap: wrap; gap: .6rem; margin-top: 1.25rem; }

    .cpp-history { margin-top: 2rem; }
    .cpp-history-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .9rem; }
    .cpp-history-head h3 { margin: 0; font-size: 1.05rem; font-weight: 750; }
    .cpp-table-wrap { overflow-x: auto; border: 1px solid var(--cpp-border); border-radius: 1rem; background: var(--cpp-surface); }
    .cpp-table { width: 100%; border-collapse: collapse; font-size: .88rem; }
    .cpp-table th { text-align: left; font-weight: 600; color: var(--cpp-soft); background: var(--cpp-muted); padding: .7rem 1rem; white-space: nowrap; }
    .cpp-table td { padding: .75rem 1rem; border-top: 1px solid var(--cpp-border); }
    .cpp-table .cpp-empty-row { text-align: center; color: var(--cpp-soft); padding: 1.5rem; }
</style>
@endonce

@include('checkout-payment::partials.confirm')
