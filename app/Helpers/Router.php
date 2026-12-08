<?php
declare(strict_types=1);

class Router
{
    public function dispatch(string $route): void
    {
        $parts = explode('/', $route);
        $first = $parts[0] ?: 'home';

        match ($first) {
            'home' => (new StoreController())->home(),
            'shop' => (new StoreController())->shop($parts[1] ?? null),
            'product' => (new StoreController())->product($parts[1] ?? ''),
            'cart' => (new CartController())->index(),
            'cart-add' => (new CartController())->add(),
            'cart-update' => (new CartController())->update(),
            'cart-remove' => (new CartController())->remove(),
            'cart-apply-coupon' => (new CartController())->applyCoupon(),
            'cart-remove-coupon' => (new CartController())->removeCoupon(),
            'checkout' => (new CheckoutController())->index(),
            'checkout-place' => (new CheckoutController())->place(),
            'payment-razorpay' => (new CheckoutController())->razorpayVerify(),
            'wishlist' => (new WishlistController())->index(),
            'wishlist-toggle' => (new WishlistController())->toggle(),
            'account' => (new AccountController())->index(),
            'login' => (new AccountController())->login(),
            'register' => (new AccountController())->register(),
            'logout' => (new AccountController())->logout(),
            'track-order' => (new AccountController())->track(),
            'search' => (new StoreController())->search(),
            'page' => (new StoreController())->page($parts[1] ?? ''),
            'contact-send' => (new StoreController())->contactSend(),
            'newsletter' => (new StoreController())->newsletter(),
            'order-success' => (new CheckoutController())->success($parts[1] ?? ''),
            'quick-view' => (new StoreController())->quickView(),
            'buy-now' => (new CheckoutController())->buyNow(),
            'account-profile' => (new AccountController())->profile(),
            default => $this->notFound(),
        };
    }

    private function notFound(): void
    {
        http_response_code(404);
        view_theme('404', ['title' => 'Page Not Found']);
    }
}
