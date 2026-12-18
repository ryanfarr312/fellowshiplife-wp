<?php
/**
 * Shared Event Ticket style helpers (VB + frontend parity).
 *
 * @package MEE\Modules\EventTicket
 * @since ??
 */

namespace MEE\Modules\EventTicket\EventTicketTrait;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

trait TicketStylesTrait {

	/**
	 * Ticket design attribute names that receive generated styles.
	 *
	 * @return string[]
	 */
	public static function ticket_style_attr_names(): array {
		return [
			'ticketContainer',
			'ticketTitle',
			'ticketDescription',
			'ticketPrice',
			'ticketAvailability',
			'quantityControls',
			'ticketFooterQuantity',
			'ticketFooterTotal',
			'ticketButton',
			'rsvpContainer',
			'rsvpTitle',
			'rsvpText',
			'rsvpButton',
			'checkoutContainer',
			'checkoutTitle',
			'checkoutText',
			'checkoutLinks',
			'checkoutFields',
			'checkoutButton',
			'successContainer',
			'successTitle',
			'successText',
			'successLinks',
			'notice',
			'confirmationContainer',
			'confirmationText',
			'confirmationLinks',
		];
	}

	/**
	 * CSS selector for a ticket design attribute.
	 *
	 * @param string $order_class Module order class.
	 * @param string $attr_name   Attribute name.
	 *
	 * @return string
	 */
	public static function ticket_style_selector( string $order_class, string $attr_name ): string {
		$selectors = [
			// Only the tickets form card — wrapper paints a square outer box.
			'ticketContainer'       => [
				"{$order_class} form.tribe-tickets__tickets-form",
				"{$order_class} .tribe-tickets__tickets-form",
				"{$order_class} .event-tickets .tribe-tickets__tickets-form",
				"{$order_class} .tribe-tickets__tickets-wrapper > .tribe-tickets__tickets-form",
				"{$order_class} .tribe-tickets__tickets-wrapper > .tribe-tickets__form",
				// Legacy / VB mockup.
				"{$order_class} form.tribe-tickets",
				"{$order_class} form.tribe-tickets.tribe-common",
			],
			'ticketTitle'           => [
				"{$order_class} .tribe-tickets__tickets-title",
				"{$order_class} .tribe-tickets__tickets-item-content-title",
				"{$order_class} .tribe-tickets__tickets-item-content-title-container",
				// Legacy / VB mockup.
				"{$order_class} .tribe-tickets__title",
				"{$order_class} .tribe-tickets__item__content__title",
			],
			'ticketDescription'     => [
				"{$order_class} .tribe-tickets__tickets-item-details-content",
				// Legacy / VB mockup.
				"{$order_class} .tribe-tickets__item__details__content",
				"{$order_class} .tribe-tickets__item__details__summary",
			],
			'ticketPrice'           => [
				"{$order_class} .tribe-tickets__tickets-item-extra-price",
				"{$order_class} .tribe-tickets__tickets-item-extra-price .tribe-amount",
				"{$order_class} .tribe-tickets__tickets-item-extra-price .tribe-currency-symbol",
				"{$order_class} .tribe-tickets__tickets-sale-price",
				// Legacy / VB mockup.
				"{$order_class} .tribe-tickets__item__extra__price",
				"{$order_class} .tribe-tickets__sale_price",
				"{$order_class} .tribe-tickets-price-amount",
			],
			'ticketAvailability'    => [
				"{$order_class} .tribe-tickets__tickets-item-extra-available",
				"{$order_class} .tribe-tickets__tickets-item-extra-available-quantity",
				// Legacy / VB mockup.
				"{$order_class} .tribe-tickets__item__extra__available",
				"{$order_class} .tribe-tickets__item__extra__available__quantity",
			],
			'quantityControls'      => [
				// Outer wrapper only — background/border must not paint +/- and input separately.
				"{$order_class} .tribe-tickets__tickets-item-quantity",
				// Legacy / VB mockup.
				"{$order_class} .tribe-tickets__item__quantity",
			],
			'ticketFooterQuantity'  => [
				// Outer wrappers only — text-align/margins must target the flex item.
				"{$order_class} .tribe-tickets__tickets-footer-quantity",
				// Legacy / VB mockup.
				"{$order_class} .tribe-tickets__footer__quantity",
			],
			'ticketFooterTotal'     => [
				"{$order_class} .tribe-tickets__tickets-footer-total",
				// Legacy / VB mockup.
				"{$order_class} .tribe-tickets__footer__total",
			],
			'ticketButton'          => [
				"{$order_class} .tribe-tickets__tickets-buy",
				"{$order_class} button.tribe-tickets__tickets-buy",
				"{$order_class} #tribe-tickets__tickets-buy",
				"{$order_class} .tribe-tickets__tickets-footer .tribe-common-c-btn",
				// Legacy / VB mockup.
				"{$order_class} .tribe-tickets__buy",
				"{$order_class} button.tribe-tickets__buy",
			],
			// Only the RSVP card wrapper — #rsvp-now / .tribe-tickets__rsvp paint a square outer box.
			'rsvpContainer'         => [
				"{$order_class} .tribe-tickets__rsvp-wrapper",
				"{$order_class} .event-tickets .tribe-tickets__rsvp-wrapper",
				"{$order_class} #rsvp-now .tribe-tickets__rsvp-wrapper",
			],
			'rsvpTitle'             => [
				"{$order_class} .tribe-tickets__rsvp-title",
				"{$order_class} .tribe-tickets__rsvp-header",
			],
			'rsvpText'              => [
				"{$order_class} .tribe-tickets__rsvp-description",
				"{$order_class} .tribe-tickets__rsvp-description p",
				"{$order_class} .tribe-tickets__rsvp-attendance",
				"{$order_class} .tribe-tickets__rsvp-attendance-number",
				"{$order_class} .tribe-tickets__rsvp-attendance-going",
				"{$order_class} .tribe-tickets__rsvp-availability",
				"{$order_class} .tribe-tickets__rsvp-availability-quantity",
				"{$order_class} .tribe-tickets__rsvp-availability-days-to-rsvp",
				"{$order_class} .tribe-tickets__rsvp-actions-rsvp",
				"{$order_class} .tribe-tickets__rsvp-details",
			],
			'rsvpButton'            => [
				"{$order_class} .tribe-tickets__rsvp-actions-button-going",
				"{$order_class} .tribe-tickets__rsvp-actions .tribe-common-c-btn:not(.tribe-tickets__rsvp-form-button--cancel)",
				"{$order_class} .tribe-tickets__rsvp-actions .tribe-common-cta:not(.tribe-tickets__rsvp-form-button--cancel)",
				"{$order_class} .tribe-tickets__rsvp-wrapper button:not(.tribe-tickets__rsvp-form-button--cancel):not(.tribe-tickets__rsvp-actions-button-not-going)",
				"{$order_class} .tribe-tickets__rsvp-form-button:not(.tribe-tickets__rsvp-form-button--cancel)",
			],
			'checkoutContainer'     => [
				"{$order_class} .tribe-tickets__commerce-checkout",
				"{$order_class} .event-tickets .tribe-tickets__commerce-checkout",
			],
			'checkoutTitle'         => [
				"{$order_class} .tribe-tickets__commerce-checkout-header-title",
				"{$order_class} .tribe-tickets__commerce-checkout-cart-header-title",
			],
			'checkoutText'          => [
				"{$order_class} .tribe-tickets__commerce-checkout-cart",
				"{$order_class} .tribe-tickets__commerce-checkout-footer",
				"{$order_class} .tribe-tickets__commerce-checkout-header",
			],
			'checkoutLinks'         => [
				"{$order_class} .tribe-tickets__commerce-checkout a",
				"{$order_class} .tribe-tickets__commerce-checkout-header-link-modify-attendees",
				"{$order_class} .tribe-tickets__commerce-checkout-header-link-back-to-event",
			],
			'checkoutFields'        => [
				"{$order_class} .tribe-tickets__commerce-checkout input",
				"{$order_class} .tribe-tickets__commerce-checkout select",
				"{$order_class} .tribe-tickets__commerce-checkout textarea",
				"{$order_class} .tribe-tickets__commerce-checkout .card_field",
			],
			'checkoutButton'        => [
				"{$order_class} .tribe-tickets__commerce-checkout button:not(.paypal-button)",
				"{$order_class} .tribe-tickets__commerce-checkout input[type='submit']",
				"{$order_class} .tribe-tickets__commerce-checkout .tribe-common-c-btn",
			],
			'successContainer'      => [
				"{$order_class} .tribe-tickets__commerce-order",
			],
			'successTitle'          => [
				"{$order_class} .tribe-tickets__commerce-order-header-title",
			],
			'successText'           => [
				"{$order_class} .tribe-tickets__commerce-order-description",
				"{$order_class} .tribe-tickets__commerce-order-details",
			],
			'successLinks'          => [
				"{$order_class} .tribe-tickets__commerce-order-footer-link",
				"{$order_class} .tribe-tickets__commerce-order a",
			],
			'notice'                => [
				"{$order_class} .tribe-tickets__notice",
				"{$order_class} #tribe-tickets__notice__tickets-in-cart",
			],
			'confirmationContainer' => [
				"{$order_class} .my-attendance-list",
				"{$order_class} ul.tribe-tickets.my-attendance-list",
			],
			'confirmationText'      => [
				"{$order_class} .my-attendance-list li",
				"{$order_class} .my-attendance-list .datetime",
			],
			'confirmationLinks'     => [
				"{$order_class} .my-attendance-list a",
				"{$order_class} .my-attendance-list .event-post-link",
				"{$order_class} .my-attendance-list .event-post-direct-tickets-link",
			],
		];

		if ( empty( $selectors[ $attr_name ] ) ) {
			return $order_class;
		}

		return implode( ', ', $selectors[ $attr_name ] );
	}

	/**
	 * Decoration enabled per ticket attribute.
	 *
	 * @param string $attr_name Attribute name.
	 *
	 * @return string[]
	 */
	public static function ticket_attr_decorations( string $attr_name ): array {
		$container = [ 'background', 'border', 'boxShadow', 'spacing' ];
		$text      = [ 'font' ];
		$control   = [ 'background', 'border', 'boxShadow', 'font', 'spacing' ];
		$button    = [ 'background', 'border', 'button', 'font', 'spacing' ];

		$map = [
			'ticketContainer'       => $container,
			'ticketTitle'           => $text,
			'ticketDescription'     => $text,
			'ticketPrice'           => $text,
			'ticketAvailability'    => $text,
			'quantityControls'      => $control,
			'ticketFooterQuantity'  => $text,
			'ticketFooterTotal'     => $text,
			'ticketButton'          => $button,
			'rsvpContainer'         => $container,
			'rsvpTitle'             => $text,
			'rsvpText'              => $text,
			'rsvpButton'            => $button,
			'checkoutContainer'     => $container,
			'checkoutTitle'         => $text,
			'checkoutText'          => $text,
			'checkoutLinks'         => $text,
			'checkoutFields'        => $control,
			'checkoutButton'        => $button,
			'successContainer'      => $container,
			'successTitle'          => $text,
			'successText'           => $text,
			'successLinks'          => $text,
			'notice'                => $control,
			'confirmationContainer' => $container,
			'confirmationText'      => $text,
			'confirmationLinks'     => $text,
		];

		return $map[ $attr_name ] ?? [];
	}

	/**
	 * Style props with explicit selectors + !important for a ticket attribute.
	 *
	 * @param string $order_class Module order class.
	 * @param string $attr_name   Attribute name.
	 *
	 * @return array
	 */
	public static function ticket_element_style_props( string $order_class, string $attr_name ): array {
		$decorations = self::ticket_attr_decorations( $attr_name );

		if ( empty( $decorations ) ) {
			return [];
		}

		$selector = self::ticket_style_selector( $order_class, $attr_name );
		$props    = [];

		// Quantity: box styles on outer wrapper only; font on wrapper + children.
		$font_selector = $selector;
		if ( 'quantityControls' === $attr_name ) {
			$font_selector = implode(
				', ',
				[
					"{$order_class} .tribe-tickets__tickets-item-quantity",
					"{$order_class} .tribe-tickets__tickets-item-quantity-remove",
					"{$order_class} .tribe-tickets__tickets-item-quantity-add",
					"{$order_class} .tribe-tickets__tickets-item-quantity-number",
					"{$order_class} .tribe-tickets__tickets-item-quantity-number-input",
					"{$order_class} .tribe-tickets__item__quantity",
					"{$order_class} .tribe-tickets__item__quantity__remove",
					"{$order_class} .tribe-tickets__item__quantity__add",
					"{$order_class} .tribe-tickets-quantity",
				]
			);
		}

		foreach ( $decorations as $decoration ) {
			$decoration_selector = ( 'quantityControls' === $attr_name && 'font' === $decoration )
				? $font_selector
				: $selector;

			$props[ $decoration ] = [
				'important' => true,
				'selectors' => [
					'desktop' => [ 'value' => $decoration_selector ],
					'tablet'  => [ 'value' => $decoration_selector ],
					'phone'   => [ 'value' => $decoration_selector ],
				],
			];
		}

		return $props;
	}
}
