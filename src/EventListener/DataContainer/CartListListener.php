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

namespace IsotopeCartBackendBundle\EventListener\DataContainer;

use Contao\Config;
use Contao\CoreBundle\Csrf\ContaoCsrfTokenManager;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Date;
use Contao\MemberModel;
use Contao\StringUtil;
use Isotope\CoreBundle\Model\AddressModel;
use Isotope\CoreBundle\Model\ConfigModel;
use Isotope\CoreBundle\Model\PaymentModel;
use Isotope\CoreBundle\Model\ProductCollectionItemModel;
use Isotope\CoreBundle\Model\ProductCollectionModel;
use Isotope\CoreBundle\Model\ShippingModel;
use Isotope\CoreBundle\ProductCollection\Cart\Cart;
use Isotope\CoreBundle\Store\Address\AddressConfigFactory;
use Isotope\CoreBundle\Store\Address\AddressFormatter;
use Isotope\CoreBundle\Store\Context\StoreContext;
use Isotope\CoreBundle\Store\Context\StoreContextFactory;
use Isotope\CoreBundle\Store\Price\CalculatedPrice;
use Isotope\CoreBundle\Store\Price\PriceFormatter;
use IsotopeCartBackendBundle\Cart\CartCurrentStep;
use IsotopeCartBackendBundle\Event\CartLabelEvent;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

class CartListListener
{
    public const BACKEND_MODULE = 'iso_carts';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly RouterInterface $router,
        private readonly ContaoCsrfTokenManager $csrfTokenManager,
        private readonly TranslatorInterface $translator,
        private readonly Environment $twig,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly StoreContextFactory $storeContextFactory,
        private readonly PriceFormatter $priceFormatter,
        private readonly AddressFormatter $addressFormatter,
        private readonly AddressConfigFactory $addressConfigFactory,
        private readonly CartCurrentStep $cartCurrentStep,
    ) {
    }

    /**
     * Turns the order list into a cart list when browsing our module.
     *
     * Runs before Isotope's own onload callbacks, so its permission filters are
     * still appended to ours.
     */
    #[AsCallback('tl_iso_product_collection', 'config.onload', priority: 100)]
    public function onLoad(?DataContainer $dc = null): void
    {
        if (self::BACKEND_MODULE !== $this->requestStack->getCurrentRequest()?->query->get('do')) {
            return;
        }

        $dca = &$GLOBALS['TL_DCA']['tl_iso_product_collection'];

        $dca['list']['sorting']['filter'] = [['type=?', Cart::getType()]];
        $dca['list']['sorting']['fields'] = ['id DESC'];
        $dca['list']['sorting']['panelLayout'] = 'search,limit';
        $dca['list']['sorting']['defaultSearchField'] = 'id';
        $dca['list']['label']['fields'] = ['id', 'member', 'total', 'store_id', 'cart_current_step', 'cart_last_action', 'cart_actions'];
        $dca['list']['label']['showColumns'] = true;
        $dca['list']['label']['label_callback'] = [self::class, 'getCartLabel'];
        $dca['list']['global_operations'] = [];
        $dca['list']['operations'] = array_values(array_filter(
            $dca['list']['operations'] ?? [],
            static fn ($operation, $key) => 'delete' === $key || 'delete' === $operation,
            \ARRAY_FILTER_USE_BOTH,
        ));

        foreach ($dca['fields'] as &$config) {
            if (true === ($config['filter'] ?? false)) {
                $config['filter'] = false;
            }
            if (true === ($config['sorting'] ?? false)) {
                $config['sorting'] = false;
            }
        }
    }

    /**
     * Generates the cart label.
     *
     * @param array<string, mixed> $row
     * @param array<int, mixed>    $args
     *
     * @return array<int, mixed>
     */
    public function getCartLabel(array $row, ?string $label, DataContainer $dc, array $args): array
    {
        $argsOriginal = $args;
        $cart = ProductCollectionModel::findById($row['id']);

        if (null === $cart) {
            return $args;
        }

        $config = ConfigModel::findById($row['config_id']);
        $context = $config ? $this->storeContextFactory->create((int) $row['store_id'], $config, (string) $row['language'], (string) $row['uniqid'], ((int) $row['member']) ?: null) : null;

        foreach ($GLOBALS['TL_DCA'][$dc->table]['list']['label']['fields'] as $i => $field) {
            switch ($field) {
                case 'total':
                    $args[$i] = $this->formatPrice((float) $row['total'], $context);
                    break;

                case 'member':
                    $args[$i] = $this->formatMember((int) $row['member']);
                    break;

                case 'store_id':
                    $args[$i] = $config
                        ? StringUtil::specialchars($config->name).'<br><small class="tl_gray">ID '.(int) $row['store_id'].'</small>'
                        : (int) $row['store_id'];
                    break;

                case 'cart_current_step':
                    $step = $this->cartCurrentStep->calculate($cart);
                    $args[$i] = null === $step ? '-' : $this->translateStep($step);
                    break;

                case 'cart_last_action':
                    $args[$i] = Date::parse(Config::get('datimFormat'), (int) $row['tstamp']);
                    break;

                case 'cart_actions':
                    $args[$i] = $this->twig->render('@Contao/backend/iso_cart/cart_details.html.twig', [
                        'cart_id' => (int) $row['id'],
                        'colspan' => \count($GLOBALS['TL_DCA'][$dc->table]['list']['label']['fields']) - 1,
                        'cart_items' => $this->getItems($cart, $context),
                        'billing_address' => $this->formatAddress($config, 'billing', (int) $row['billing_address_id']),
                        'shipping_address' => $this->formatAddress($config, 'shipping', (int) $row['shipping_address_id']),
                        'shipping_method' => ShippingModel::findById($row['shipping_id'])?->name,
                        'payment_method' => PaymentModel::findById($row['payment_id'])?->name,
                    ]);
                    break;
            }
        }

        return $this->eventDispatcher->dispatch(new CartLabelEvent($row, $label, $dc, $argsOriginal, $cart, $args))->getArgs();
    }

    /**
     * @return list<array{sku: string, name: string, qty: int, price: string, tax_free_price: string}>
     */
    private function getItems(ProductCollectionModel $cart, ?StoreContext $context): array
    {
        $items = [];

        foreach (ProductCollectionItemModel::findByCollection((int) $cart->id) ?? [] as $item) {
            $items[] = [
                'sku' => (string) $item->sku,
                'name' => (string) $item->label,
                'qty' => (int) $item->quantity,
                'price' => $this->formatPrice((float) $item->price, $context),
                'tax_free_price' => $this->formatPrice((float) $item->tax_free_price, $context),
            ];
        }

        return $items;
    }

    private function formatPrice(float $price, ?StoreContext $context): string
    {
        if (null === $context) {
            return number_format($price, 2);
        }

        return (string) $this->priceFormatter->toHtml(new CalculatedPrice($price, $price), $context);
    }

    private function formatMember(int $memberId): string
    {
        if (0 === $memberId) {
            return '-';
        }

        if (null === ($member = MemberModel::findById($memberId))) {
            return '#'.$memberId;
        }

        $title = $this->translator->trans('tl_member.show', [$memberId], 'contao_tl_member');
        $url = $this->router->generate('contao_backend', [
            'do' => 'member',
            'act' => 'show',
            'id' => $memberId,
            'popup' => 1,
            'rt' => $this->csrfTokenManager->getDefaultTokenValue(),
        ]);

        return \sprintf(
            '<a href="%s" title="%s" onclick="Backend.openModalIframe({\'title\':\'%s\',\'url\':this.href});return false">%s</a>',
            StringUtil::specialchars($url),
            StringUtil::specialchars($title),
            StringUtil::specialchars(str_replace("'", "\\'", $title)),
            StringUtil::specialchars(trim($member->firstname.' '.$member->lastname)),
        );
    }

    private function formatAddress(?ConfigModel $config, string $type, int $addressId): ?string
    {
        if (null === $config || null === ($address = AddressModel::findById($addressId))) {
            return null;
        }

        return $this->twig->render(
            '@Contao/backend/isotope/address.html.twig',
            $this->addressFormatter->getData($address, $this->addressConfigFactory->createFromConfig($config, $type)),
        );
    }

    private function translateStep(string $step): string
    {
        $id = 'ICBE.LBL.cartStep.'.$step;
        $translated = $this->translator->trans($id, [], 'contao_default');

        return $translated === $id ? $step : $translated;
    }
}
