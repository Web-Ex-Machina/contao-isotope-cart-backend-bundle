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

namespace IsotopeCartBackendBundle\Event;

use Isotope\CoreBundle\Model\ProductCollectionModel;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched after the current step of a cart has been calculated.
 */
class CartCurrentStepEvent extends Event
{
    public function __construct(
        private readonly ProductCollectionModel $cart,
        private ?string $step,
    ) {
    }

    public function getCart(): ProductCollectionModel
    {
        return $this->cart;
    }

    public function getStep(): ?string
    {
        return $this->step;
    }

    public function setStep(?string $step): self
    {
        $this->step = $step;

        return $this;
    }
}
