<?php

declare(strict_types=1);

/**
 * Isotope Cart Backend Bundle for Contao Open Source CMS
 * Copyright (c) 2015-2026 Web ex Machina
 *
 * @category ContaoBundle
 * @package  Web-Ex-Machina/contao-isotope-cart-backend-bundle
 * @author   Web ex Machina <contact@webexmachina.fr>
 * @link     https://github.com/Web-Ex-Machina/contao-isotope-cart-backend-bundle/
 */

namespace IsotopeCartBackendBundle\Cart;

use Isotope\CoreBundle\Model\ProductCollectionModel;
use IsotopeCartBackendBundle\Event\CartCurrentStepEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class CartCurrentStep
{
    public const WEBSITE_SURFING = 'websiteSurfing';
    public const SHIPMENT_METHOD_SELECTION = 'shipmentMethodSelection';
    public const PAYMENT_METHOD_SELECTION = 'paymentMethodSelection';
    public const CHECKOUT_INFO = 'checkoutInfo';

    public function __construct(private readonly EventDispatcherInterface $eventDispatcher)
    {
    }

    /**
     * Returns the current step of a cart.
     *
     * Isotope 3 stores the checkout choices on the cart itself and only creates
     * the order once the customer confirms it (the cart is then deleted), so the
     * step is deduced from the cart's own columns.
     */
    public function calculate(ProductCollectionModel $cart): ?string
    {
        // default steps :
        // 1/ chose address
        // 2/ chose shipping method
        // 3/ chose payment method
        // 4/ review order
        if (0 !== (int) $cart->payment_id) { // user chose payment method
            $step = self::CHECKOUT_INFO;
        } elseif (0 !== (int) $cart->shipping_id) { // user chose shipping method
            $step = self::PAYMENT_METHOD_SELECTION;
        } elseif (0 !== (int) $cart->billing_address_id) { // user chose its address
            $step = self::SHIPMENT_METHOD_SELECTION;
        } else { // nothing chosen yet = user is browsing or filling its address
            $step = self::WEBSITE_SURFING;
        }

        return $this->eventDispatcher->dispatch(new CartCurrentStepEvent($cart, $step))->getStep();
    }
}
