<?php
/**
 * HTML for the block.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

namespace RAN\EcwidShopTeaser\Commerce\Rendering;

use RAN\EcwidShopTeaser\Commerce\Ecwid\ProductRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns the block's settings and its products into HTML.
 */
final class EcwidProductGrid {
	/**
	 * Build the block's HTML for a page.
	 *
	 * Visitors get nothing when there are no products. People who can edit posts
	 * get a message that says why.
	 *
	 * @param array<string,mixed> $attributes Block attributes, as saved in the post.
	 * @return string Escaped HTML.
	 */
	public static function render( $attributes ): string {
		$attributes = self::normalize_attributes( $attributes );
		$repository = new ProductRepository();
		$result     = $repository->get_product_cards( $attributes );
		$products   = $result['products'];
		$source     = $result['source'];
		$message    = $result['message'];

		if ( empty( $products ) ) {
			return self::render_empty_state( $message );
		}

		$classes = array( 'ran-ecwid-shop-teaser' );

		if ( ! empty( $attributes['className'] ) ) {
			$classes[] = sanitize_html_class( $attributes['className'] );
		}

		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'class'            => implode( ' ', array_filter( $classes ) ),
				'style'            => self::get_presentation_style( $attributes ),
				'data-source'      => $source,
				'data-category-id' => (string) $attributes['categoryId'],
			)
		);

		ob_start();
		?>
		<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() returns escaped attributes. ?>>
			<?php foreach ( $products as $product ) : ?>
				<?php
				$is_available    = ! empty( $product['enabled'] ) && ! empty( $product['in_stock'] );
				$product_classes = array( 'ran-ecwid-shop-teaser-card' );

				if ( ! $is_available ) {
					$product_classes[] = 'ran-ecwid-shop-teaser-card--unavailable';
				}

				?>
				<article class="<?php echo esc_attr( implode( ' ', $product_classes ) ); ?>">
					<a class="ran-ecwid-shop-teaser-card__link" href="<?php echo esc_url( $product['url'] ); ?>">
						<span class="ran-ecwid-shop-teaser-card__media">
							<img
								src="<?php echo esc_url( $product['image_url'] ); ?>"
								alt="<?php echo esc_attr( $product['image_alt'] ); ?>"
								loading="lazy"
							/>
						</span>
						<h3 class="ran-ecwid-shop-teaser-card__title"><?php echo esc_html( $product['name'] ); ?></h3>
						<?php if ( '' !== $product['price'] ) : ?>
							<p class="ran-ecwid-shop-teaser-card__price"><?php echo esc_html( $product['price'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! $is_available ) : ?>
							<p class="ran-ecwid-shop-teaser-card__availability"><?php esc_html_e( 'Unavailable', 'ran-shop-teaser-for-ecwid' ); ?></p>
						<?php endif; ?>
					</a>
				</article>
			<?php endforeach; ?>
		</div>
		<?php // Kept outside the grid, where it would hold empty columns open. ?>
		<?php if ( self::should_render_debug_notice( $message ) ) : ?>
			<p class="ran-ecwid-shop-teaser__notice"><?php echo esc_html( $message ); ?></p>
		<?php endif; ?>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Replace missing or unsafe attributes with defaults, because anyone who can edit the post can change them.
	 *
	 * @param array<string,mixed> $attributes Block attributes, as saved in the post.
	 * @return array<string,mixed> Every attribute the renderer uses.
	 */
	private static function normalize_attributes( $attributes ): array {
		return array(
			'sourceMode'            => 'category',
			'categoryId'            => absint( $attributes['categoryId'] ?? 0 ),
			'limit'                 => min( 24, max( 1, absint( $attributes['limit'] ?? 12 ) ) ),
			'showUnavailable'       => ! empty( $attributes['showUnavailable'] ),
			'cacheTtl'              => max( 60, absint( $attributes['cacheTtl'] ?? 300 ) ),
			'fallbackMode'          => sanitize_key( $attributes['fallbackMode'] ?? 'last-good-cache-static' ),
			'staticFallbackEnabled' => ! isset( $attributes['staticFallbackEnabled'] ) || false !== $attributes['staticFallbackEnabled'],
			'className'             => isset( $attributes['className'] ) ? (string) $attributes['className'] : '',
			'style'                 => isset( $attributes['style'] ) && is_array( $attributes['style'] ) ? $attributes['style'] : array(),
			'gridGap'               => self::normalize_float( $attributes['gridGap'] ?? 1.5, 1.5, 0, 4 ),
			'imageAspectRatio'      => self::allowlisted_value( $attributes['imageAspectRatio'] ?? '3 / 2', array( '3 / 2', '1 / 1', '4 / 5' ), '3 / 2' ),
			'imageFit'              => self::allowlisted_value( $attributes['imageFit'] ?? 'cover', array( 'cover', 'contain' ), 'cover' ),
			'imageShape'            => self::allowlisted_value( $attributes['imageShape'] ?? 'square', array( 'square', 'soft', 'round' ), 'square' ),
			'imageWidth'            => self::normalize_float( $attributes['imageWidth'] ?? 18, 18, 0, 100 ),
			'imageWidthValue'       => self::spacing_value( $attributes['imageWidthValue'] ?? '18rem' ),
			'textAlign'             => self::allowlisted_value( $attributes['textAlign'] ?? 'center', array( 'left', 'center', 'right' ), 'center' ),
			'textColor'             => self::normalize_css_color( $attributes['textColor'] ?? '' ),
			'titleColor'            => self::normalize_css_color( $attributes['titleColor'] ?? '' ),
			'descriptionColor'      => self::normalize_css_color( $attributes['descriptionColor'] ?? '' ),
			'titleSize'             => self::font_size_slug( $attributes['titleSize'] ?? 'medium', 'medium' ),
			'titleCustomSize'       => self::normalize_float( $attributes['titleCustomSize'] ?? 0, 0, 0, 96 ),
			'titleFontStyle'        => self::allowlisted_value( $attributes['titleFontStyle'] ?? '', array( '', 'normal', 'italic' ), '' ),
			'titleFontWeight'       => self::allowlisted_value( $attributes['titleFontWeight'] ?? '', array( '', '100', '200', '300', '400', '500', '600', '700', '800', '900' ), '' ),
			'titleLineHeight'       => self::normalize_optional_line_height( $attributes['titleLineHeight'] ?? '' ),
			'titleTransform'        => self::allowlisted_value( $attributes['titleTransform'] ?? 'uppercase', array( 'uppercase', 'none', 'lowercase', 'capitalize' ), 'uppercase' ),
			'priceSize'             => self::font_size_slug( $attributes['priceSize'] ?? 'small', 'small' ),
			'priceCustomSize'       => self::normalize_float( $attributes['priceCustomSize'] ?? 0, 0, 0, 64 ),
			'priceFontStyle'        => self::allowlisted_value( $attributes['priceFontStyle'] ?? '', array( '', 'normal', 'italic' ), '' ),
			'priceFontWeight'       => self::allowlisted_value( $attributes['priceFontWeight'] ?? '', array( '', '100', '200', '300', '400', '500', '600', '700', '800', '900' ), '' ),
			'priceLineHeight'       => self::normalize_optional_line_height( $attributes['priceLineHeight'] ?? '' ),
			'priceColor'            => self::normalize_css_color( $attributes['priceColor'] ?? '' ),
		);
	}

	/**
	 * Build the block's inline style from its design settings.
	 *
	 * The editor preview has its own version, `getPresentationStyle()`, so change both together.
	 *
	 * @param array<string,mixed> $attributes Normalized attributes.
	 * @return string CSS declarations.
	 */
	private static function get_presentation_style( array $attributes ): string {
		$image_shape_values  = array(
			'square' => '0',
			'soft'   => '0.5rem',
			'round'  => '999rem',
		);
		$image_margin_inline = 'auto';

		if ( 'left' === $attributes['textAlign'] ) {
			$image_margin_inline = '0 auto';
		} elseif ( 'right' === $attributes['textAlign'] ) {
			$image_margin_inline = 'auto 0';
		}

		$block_gap  = self::block_gap_value( $attributes['style']['spacing']['blockGap'] ?? '' );
		$card_width = '' !== $attributes['imageWidthValue'] ? $attributes['imageWidthValue'] : '18rem';

		$styles = array(
			'--ran-ecwid-shop-teaser--image-aspect-ratio: ' . $attributes['imageAspectRatio'],
			'--ran-ecwid-shop-teaser--image-object-fit: ' . $attributes['imageFit'],
			'--ran-ecwid-shop-teaser--image-border-radius: ' . $image_shape_values[ $attributes['imageShape'] ],
			'--ran-ecwid-shop-teaser--card-inline-size: ' . $card_width,
			'--ran-ecwid-shop-teaser--image-margin-inline: ' . $image_margin_inline,
			'--ran-ecwid-shop-teaser--text-align: ' . $attributes['textAlign'],
			'--ran-ecwid-shop-teaser--title-font-size: ' . self::font_size_value( $attributes['titleCustomSize'], self::font_size_preset_value( $attributes['titleSize'], 'medium', self::title_font_size_fallback( $attributes['titleSize'] ) ) ),
			'--ran-ecwid-shop-teaser--title-font-style: ' . ( '' !== $attributes['titleFontStyle'] ? $attributes['titleFontStyle'] : 'normal' ),
			'--ran-ecwid-shop-teaser--title-font-weight: ' . ( '' !== $attributes['titleFontWeight'] ? $attributes['titleFontWeight'] : '800' ),
			'--ran-ecwid-shop-teaser--title-line-height: ' . ( '' !== $attributes['titleLineHeight'] ? $attributes['titleLineHeight'] : '1.18' ),
			'--ran-ecwid-shop-teaser--title-text-transform: ' . $attributes['titleTransform'],
			'--ran-ecwid-shop-teaser--price-font-size: ' . self::font_size_value( $attributes['priceCustomSize'], self::font_size_preset_value( $attributes['priceSize'], 'small', self::price_font_size_fallback( $attributes['priceSize'] ) ) ),
			'--ran-ecwid-shop-teaser--price-font-style: ' . ( '' !== $attributes['priceFontStyle'] ? $attributes['priceFontStyle'] : 'normal' ),
			'--ran-ecwid-shop-teaser--price-font-weight: ' . ( '' !== $attributes['priceFontWeight'] ? $attributes['priceFontWeight'] : '400' ),
			'--ran-ecwid-shop-teaser--price-line-height: ' . ( '' !== $attributes['priceLineHeight'] ? $attributes['priceLineHeight'] : '1.4' ),
		);

		if ( '' !== $block_gap ) {
			$styles[] = '--ran-ecwid-shop-teaser--gap: ' . $block_gap;
		} elseif ( self::is_non_default_float( $attributes['gridGap'], 1.5 ) ) {
			$styles[] = '--ran-ecwid-shop-teaser--gap: ' . $attributes['gridGap'] . 'rem';
		}

		$title_color = '' !== $attributes['titleColor']
			? $attributes['titleColor']
			: ( '' !== $attributes['descriptionColor'] ? $attributes['descriptionColor'] : $attributes['textColor'] );
		$price_color = '' !== $attributes['priceColor'] ? $attributes['priceColor'] : $attributes['textColor'];

		if ( '' !== $title_color ) {
			$styles[] = '--ran-ecwid-shop-teaser--title-color: ' . $title_color;
		}

		if ( '' !== $price_color ) {
			$styles[] = '--ran-ecwid-shop-teaser--price-color: ' . $price_color;
		}

		$styles = array_merge(
			$styles,
			self::box_spacing_styles( $attributes['style']['spacing']['padding'] ?? array(), 'padding' ),
			self::box_spacing_styles( $attributes['style']['spacing']['margin'] ?? array(), 'margin' )
		);

		return implode( '; ', $styles );
	}

	/**
	 * Turn WordPress's block spacing setting into a gap between cards.
	 *
	 * @param mixed $value Saved `spacing.blockGap` value: one length, or an array with `top` and `left`.
	 * @return string CSS value, or an empty string when there's nothing usable.
	 */
	private static function block_gap_value( $value ): string {
		if ( is_array( $value ) ) {
			$row_gap    = self::spacing_value( $value['top'] ?? '' );
			$column_gap = self::spacing_value( $value['left'] ?? '' );

			return trim( implode( ' ', array_filter( array( $row_gap, $column_gap ) ) ) );
		}

		return self::spacing_value( $value );
	}

	/**
	 * Accept a spacing preset, a CSS length, or a simple `clamp()` or `calc()`, and drop anything else.
	 *
	 * @param mixed $value Saved spacing value.
	 * @return string CSS value, or an empty string when it isn't allowed.
	 */
	private static function spacing_value( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = trim( $value );

		if ( '' === $value ) {
			return '';
		}

		if ( preg_match( '/^var:preset\|spacing\|([a-z0-9-]+)$/i', $value, $matches ) ) {
			return 'var(--wp--preset--spacing--' . sanitize_title( $matches[1] ) . ')';
		}

		if (
			preg_match( '/^var\(--wp--preset--spacing--[a-z0-9-]+\)$/i', $value ) ||
			preg_match( '/^0(?:\.0+)?$/', $value ) ||
			preg_match( '/^\d*\.?\d+(px|rem|em|%|vw|vh)$/i', $value ) ||
			preg_match( '/^(?:clamp|calc)\([a-z0-9.,+\-*\/% ()]+\)$/i', $value )
		) {
			return $value;
		}

		return '';
	}

	/**
	 * Turn saved padding or margin into one CSS declaration for each side that's set.
	 *
	 * @param mixed  $value Saved spacing, which should be an array with a value for each side.
	 * @param string $property Either `padding` or `margin`.
	 * @return list<string>
	 */
	private static function box_spacing_styles( $value, string $property ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$styles = array();
		$sides  = array( 'top', 'right', 'bottom', 'left' );

		foreach ( $sides as $side ) {
			$spacing_value = self::spacing_value( $value[ $side ] ?? '' );

			if ( '' !== $spacing_value ) {
				$styles[] = $property . '-' . $side . ': ' . $spacing_value;
			}
		}

		return $styles;
	}

	/**
	 * Choose between a custom font size and a preset.
	 *
	 * @param int|float $custom_size Custom size in pixels, or 0 for none.
	 * @param string    $fallback CSS value to use when there's no custom size.
	 * @return string
	 */
	private static function font_size_value( int|float $custom_size, string $fallback ): string {
		if ( $custom_size <= 0 ) {
			return $fallback;
		}

		return $custom_size . 'px';
	}

	/**
	 * Refer to one of the theme's font sizes, with a size to use if the theme doesn't have it.
	 *
	 * @param string $slug Font size slug.
	 * @param string $fallback_slug Slug to use when the first one is empty.
	 * @param string $fallback_size CSS size to use when the theme has no such preset.
	 * @return string
	 */
	private static function font_size_preset_value( $slug, string $fallback_slug, string $fallback_size ): string {
		$slug = self::font_size_slug( $slug, $fallback_slug );

		return sprintf(
			'var(--wp--preset--font-size--%1$s, %2$s)',
			$slug,
			$fallback_size
		);
	}

	/**
	 * Get a product name size for themes without the chosen preset.
	 *
	 * @param string $slug Font size slug.
	 * @return string CSS size.
	 */
	private static function title_font_size_fallback( $slug ): string {
		$sizes = array(
			'small'   => '0.875rem',
			'medium'  => '1.25rem',
			'large'   => '1.5rem',
			'x-large' => '2rem',
		);

		return $sizes[ $slug ] ?? '1.25rem';
	}

	/**
	 * Get a price size for themes without the chosen preset.
	 *
	 * @param string $slug Font size slug.
	 * @return string CSS size.
	 */
	private static function price_font_size_fallback( $slug ): string {
		$sizes = array(
			'small'   => '0.875rem',
			'medium'  => '1rem',
			'large'   => '1.125rem',
			'x-large' => '1.25rem',
		);

		return $sizes[ $slug ] ?? '0.875rem';
	}

	/**
	 * Clean a saved font size slug.
	 *
	 * @param mixed  $value Saved slug.
	 * @param string $fallback Slug to use when the saved one isn't usable.
	 * @return string
	 */
	private static function font_size_slug( $value, string $fallback ) {
		$value = is_string( $value ) ? sanitize_title( $value ) : '';

		return '' !== $value ? $value : $fallback;
	}

	/**
	 * Tell whether an older numeric setting was changed, so only a real choice is output.
	 *
	 * @param mixed $value Setting to check.
	 * @param float $default_value Default value.
	 * @return bool
	 */
	private static function is_non_default_float( $value, float $default_value ): bool {
		return is_numeric( $value ) && abs( (float) $value - $default_value ) > 0.0001;
	}

	/**
	 * Keep a saved number within limits.
	 *
	 * @param mixed     $value Saved number.
	 * @param int|float $fallback Value to use when it isn't a number.
	 * @param int|float $min Lowest value allowed.
	 * @param int|float $max Highest value allowed.
	 * @return int|float
	 */
	private static function normalize_float( $value, int|float $fallback, int|float $min, int|float $max ): int|float {
		if ( ! is_numeric( $value ) ) {
			return $fallback;
		}

		return min( $max, max( $min, (float) $value ) );
	}

	/**
	 * Keep a saved number within limits, or leave it unset.
	 *
	 * @param mixed     $value Saved number.
	 * @param int|float $min Lowest value allowed.
	 * @param int|float $max Highest value allowed.
	 * @return string Number, or an empty string when there isn't one.
	 */
	private static function normalize_optional_float( $value, int|float $min, int|float $max ): string {
		if ( '' === $value || ! is_numeric( $value ) ) {
			return '';
		}

		return (string) min( $max, max( $min, (float) $value ) );
	}

	/**
	 * Turn a saved line height, which may be a number or a preset, into a plain number for CSS.
	 *
	 * @param mixed $value Saved line height.
	 * @return string Number from 0.8 to 3, or an empty string when it isn't usable.
	 */
	private static function normalize_optional_line_height( $value ): string {
		if ( is_array( $value ) ) {
			$value = $value['value'] ?? $value['slug'] ?? '';
		}

		$value = is_string( $value ) || is_numeric( $value ) ? self::line_height_token( (string) $value ) : '';

		if ( '' === $value ) {
			return '';
		}

		$token_values = array(
			'low'    => '1.1',
			'small'  => '1.1',
			'normal' => '1.4',
			'medium' => '1.4',
			'high'   => '1.7',
			'large'  => '1.7',
		);

		if ( isset( $token_values[ $value ] ) ) {
			return $token_values[ $value ];
		}

		return self::normalize_optional_float( $value, 0.8, 3 );
	}

	/**
	 * Reduce a reference to a line height preset to its slug.
	 *
	 * @param string $value Saved line height.
	 * @return string Slug, or the value in lowercase when it isn't a preset.
	 */
	private static function line_height_token( string $value ) {
		$value = strtolower( trim( $value ) );

		if ( preg_match( '/^var:preset\|line-height\|([a-z0-9-]+)$/i', $value, $matches ) ) {
			return sanitize_title( $matches[1] );
		}

		if ( preg_match( '/^var\(--wp--preset--line-height--([a-z0-9-]+)\)$/i', $value, $matches ) ) {
			return sanitize_title( $matches[1] );
		}

		return $value;
	}

	/**
	 * Accept a hex color or one of the theme's colors, and drop anything else.
	 *
	 * @param mixed $value Saved color.
	 * @return string CSS color, or an empty string when it isn't allowed.
	 */
	private static function normalize_css_color( $value ): string {
		$value = is_string( $value ) ? $value : '';
		$color = sanitize_hex_color( $value );

		if ( is_string( $color ) ) {
			return $color;
		}

		if ( preg_match( '/^var\(--wp--preset--color--[a-z0-9-]+\)$/i', $value ) ) {
			return $value;
		}

		if ( preg_match( '/^var:preset\|color\|([a-z0-9-]+)$/i', $value, $matches ) ) {
			return 'var(--wp--preset--color--' . sanitize_title( $matches[1] ) . ')';
		}

		return '';
	}

	/**
	 * Accept a saved setting only if it's one of the allowed values.
	 *
	 * @param mixed             $value Saved setting.
	 * @param array<int,string> $allowed Allowed values.
	 * @param string            $fallback Value to use otherwise.
	 * @return string
	 */
	private static function allowlisted_value( $value, array $allowed, string $fallback ): string {
		$value = is_string( $value ) ? $value : '';

		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * Tell whether to show a message below the products.
	 *
	 * Only people who can edit posts see it, and only while `WP_DEBUG` is on.
	 *
	 * @param string $message Message for editors.
	 * @return bool
	 */
	private static function should_render_debug_notice( $message ): bool {
		return '' !== $message && current_user_can( 'edit_posts' ) && defined( 'WP_DEBUG' ) && WP_DEBUG;
	}

	/**
	 * Explain an empty block to people who can edit posts, and show visitors nothing.
	 *
	 * @param string $message Message for editors, or an empty string for a general one.
	 * @return string Escaped HTML, or an empty string for visitors.
	 */
	private static function render_empty_state( $message ): string {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}

		if ( '' === $message ) {
			$message = __( 'No Ecwid products are available for this grid.', 'ran-shop-teaser-for-ecwid' );
		}

		return sprintf(
			'<div class="ran-ecwid-shop-teaser ran-ecwid-shop-teaser--empty"><p class="ran-ecwid-shop-teaser__notice">%s</p></div>',
			esc_html( $message )
		);
	}
}
