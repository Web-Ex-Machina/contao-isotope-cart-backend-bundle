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

use Contao\ArrayUtil;

$GLOBALS['BE_MOD']['isotope'] ??= [];

$ordersPosition = array_search('iso_orders', array_keys($GLOBALS['BE_MOD']['isotope']), true);

ArrayUtil::arrayInsert(
    $GLOBALS['BE_MOD']['isotope'],
    false === $ordersPosition ? 0 : $ordersPosition + 1,
    [
        'iso_carts' => [
            'tables' => ['tl_iso_product_collection', 'tl_iso_product_collection_item', 'tl_iso_address'],
        ],
    ]
);
