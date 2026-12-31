<?php
/**
 * Amazon product: a product on Amazon as a card or a link button. The link carries the site's
 * partner tag and goes through /go/ so clicks are counted. With Creators API access the product's
 * title and picture come from Amazon; without it the block shows its own title and no picture.
 *
 * @package CrazyLinks
 *
 * @var array<string, mixed>             $block
 * @var array<string, mixed>             $props
 * @var \CrazyLinks\Render\RenderContext $ctx
 */

defined( 'ABSPATH' ) || exit;

$crazylinks_asin = \CrazyLinks\Amazon\Products::sanitize_asin( $props['asin'] ?? '' );
$crazylinks_href = $ctx->href( $block, \CrazyLinks\Amazon\Products::url( $crazylinks_asin ) );
if ( '' === $crazylinks_href ) {
	if ( 'preview' === $ctx->mode ) {
		echo '<p class="cl-product__empty">' . esc_html__( 'Amazon product block: enter the product ID or paste its Amazon link. Visitors see nothing until then.', 'crazylinks' ) . '</p>';
	}
	return;
}
$crazylinks_item = \CrazyLinks\Amazon\Products::item( $crazylinks_asin );
if ( ! $crazylinks_item && \CrazyLinks\Amazon\Products::is_connected() ) {
	// Amazon gave nothing this time: a cached page is short-lived so the picture appears soon after it does.
	$ctx->note_boundary( $ctx->now + \CrazyLinks\Render\Cache::EXTERNAL_DATA_TTL );
}

$crazylinks_cta   = '' !== trim( (string) ( $props['button_text'] ?? '' ) ) ? (string) $props['button_text'] : __( 'View on Amazon', 'crazylinks' );
$crazylinks_name  = trim( (string) ( $props['title'] ?? '' ) );
$crazylinks_name  = '' !== $crazylinks_name ? $crazylinks_name : (string) ( $crazylinks_item['title'] ?? '' );
$crazylinks_sub   = (string) ( $props['subtitle'] ?? '' );
$crazylinks_image = (string) ( $crazylinks_item['image'] ?? '' );
$crazylinks_label = '' !== $crazylinks_name ? $crazylinks_cta . ': ' . $crazylinks_name : $crazylinks_cta;
$crazylinks_note  = '';
if ( ! $ctx->amazon_disclosed && ! empty( \CrazyLinks\Settings::get( 'amazon_disclosure' ) ) && '' !== \CrazyLinks\Amazon\Products::partner_tag() ) {
	/**
	 * Filters the Amazon Associates statement printed under the first Amazon product on a page.
	 * Return '' to print none.
	 *
	 * @param string $text Statement.
	 */
	$crazylinks_note       = (string) apply_filters( 'crazylinks_amazon_disclosure', __( 'As an Amazon Associate I earn from qualifying purchases.', 'crazylinks' ) );
	$ctx->amazon_disclosed = true;
}
?>
<?php if ( 'button' === ( $props['display'] ?? 'card' ) ) : ?>
<a class="cl-link cl-link--classic<?php echo '' !== $crazylinks_image ? ' cl-link--thumb' : ''; ?> cl-product__link cl-amazon" href="<?php echo esc_url( $crazylinks_href, \CrazyLinks\Schema\UrlPolicy::WEB_SCHEMES ); ?>" rel="sponsored nofollow noopener" aria-label="<?php echo esc_attr( $crazylinks_label ); ?>">
	<?php if ( '' !== $crazylinks_image ) : ?>
		<img class="cl-link__thumb" src="<?php echo esc_url( $crazylinks_image, [ 'https' ] ); ?>" alt="" width="44" height="44" loading="lazy" decoding="async" referrerpolicy="no-referrer">
	<?php endif; ?>
	<span class="cl-link__body">
		<span class="cl-link__title"><?php echo esc_html( '' !== $crazylinks_name ? $crazylinks_name : $crazylinks_cta ); ?></span>
		<?php if ( '' !== $crazylinks_sub ) : ?>
			<span class="cl-link__subtitle"><?php echo esc_html( $crazylinks_sub ); ?></span>
		<?php endif; ?>
	</span>
</a>
<?php else : ?>
<article class="cl-product cl-amazon">
	<?php if ( '' !== $crazylinks_image ) : ?>
		<img class="cl-product__img" src="<?php echo esc_url( $crazylinks_image, [ 'https' ] ); ?>" alt="" width="480" height="480" loading="lazy" decoding="async" referrerpolicy="no-referrer">
	<?php endif; ?>
	<?php if ( '' !== $crazylinks_name || '' !== $crazylinks_sub ) : ?>
	<div class="cl-product__body">
		<?php if ( '' !== $crazylinks_name ) : ?>
			<p class="cl-product__name"><?php echo esc_html( $crazylinks_name ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $crazylinks_sub ) : ?>
			<p class="cl-product__sub"><?php echo esc_html( $crazylinks_sub ); ?></p>
		<?php endif; ?>
	</div>
	<?php endif; ?>
	<a class="cl-link cl-link--classic cl-product__buy" href="<?php echo esc_url( $crazylinks_href, \CrazyLinks\Schema\UrlPolicy::WEB_SCHEMES ); ?>" rel="sponsored nofollow noopener" aria-label="<?php echo esc_attr( $crazylinks_label ); ?>"><?php echo esc_html( $crazylinks_cta ); ?></a>
</article>
<?php endif; ?>
<?php if ( '' !== $crazylinks_note ) : ?>
<p class="cl-amazon__note"><?php echo esc_html( $crazylinks_note ); ?></p>
<?php endif; ?>
