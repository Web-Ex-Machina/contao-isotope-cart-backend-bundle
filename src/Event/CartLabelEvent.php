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

use Contao\DataContainer;
use Isotope\CoreBundle\Model\ProductCollectionModel;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched after the values to display a cart row in the back end have been calculated.
 */
class CartLabelEvent extends Event
{
    /**
     * @param array<string, mixed> $row          The tl_iso_product_collection row
     * @param array<int, mixed>    $argsOriginal The values originally calculated by Contao
     * @param array<int, mixed>    $args         The values calculated by this bundle
     */
    public function __construct(
        private readonly array $row,
        private readonly ?string $label,
        private readonly DataContainer $dc,
        private readonly array $argsOriginal,
        private readonly ProductCollectionModel $cart,
        private array $args,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getRow(): array
    {
        return $this->row;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getDataContainer(): DataContainer
    {
        return $this->dc;
    }

    /**
     * @return array<int, mixed>
     */
    public function getArgsOriginal(): array
    {
        return $this->argsOriginal;
    }

    public function getCart(): ProductCollectionModel
    {
        return $this->cart;
    }

    /**
     * @return array<int, mixed>
     */
    public function getArgs(): array
    {
        return $this->args;
    }

    /**
     * @param array<int, mixed> $args
     */
    public function setArgs(array $args): self
    {
        $this->args = $args;

        return $this;
    }
}
