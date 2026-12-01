<?php

namespace Shieldforce\CheckoutPayment;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Route;
use Shieldforce\CheckoutPayment\Enums\TypeGatewayEnum;
use Shieldforce\CheckoutPayment\Pages\CPPGatewaysPage;
use Shieldforce\CheckoutPayment\Pages\DashboardMercadoPago;
use Shieldforce\CheckoutPayment\Pages\InternalCheckoutWizard;
use Shieldforce\CheckoutPayment\Resources\CppCheckoutResource;

class CheckoutPaymentPlugin implements Plugin
{
    public TypeGatewayEnum $typeGateway;

    public string $labelGroupSidebar = 'Checkout Payment';

    /**
     * Cor de destaque do checkout (paleta do Filament, ex.: Color::Orange, ou hex).
     * Sem cor definida, o checkout usa a cor primária do painel onde está instalado.
     */
    protected array | string | null $color = null;

    public function getId(): string
    {
        return 'checkout-payment';
    }

    public function register(Panel $panel): void
    {
        $panel
            // Confirmações com SweetAlert2 disponíveis em qualquer página do painel.
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('checkout-payment::partials.confirm'),
            )
            ->routes(function () {
                Route::get('/checkout/{cppCheckoutUuid?}', InternalCheckoutWizard::class)
                    ->name('checkout.external')
                    ->defaults('external', 1);
            })
            ->resources([
                CppCheckoutResource::class,
            ])
            ->pages([
                InternalCheckoutWizard::class,
                CPPGatewaysPage::class,
                DashboardMercadoPago::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        config()->set('checkout-payment.sidebar_group', $this->labelGroupSidebar);
        config()->set('checkout-payment.type_gateway', $this->typeGateway);
        config()->set('checkout-payment.palette', $this->getColor());
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(static::class)->getId());

        return $plugin;
    }

    public function setTypeGateway(
        $typeGateway
    ): static {
        $this->typeGateway = $typeGateway;

        return $this;
    }

    public function setLabelGroupSidebar(
        string $labelGroupSidebar
    ): static {
        $this->labelGroupSidebar = $labelGroupSidebar;

        return $this;
    }

    public function getLabelGroupSidebar()
    {
        return $this->labelGroupSidebar;
    }

    public function color(array | string $color): static
    {
        $this->color = $color;

        return $this;
    }

    /**
     * @return array<int, string>|null tons 50..950 em "r, g, b"
     */
    public function getColor(): ?array
    {
        if (is_string($this->color)) {
            return Color::hex($this->color);
        }

        return $this->color;
    }
}
