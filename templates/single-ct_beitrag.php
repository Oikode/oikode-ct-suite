<?php
/**
 * Einzelansicht eines CT-Beitrags.
 *
 * Wird genutzt, wenn das Theme kein eigenes single-ct_beitrag.php
 * mitliefert. Das Beitragsbild wird nicht separat ausgegeben – die Bilder
 * stehen bereits im Inhalt (core/image/gallery, siehe Loader-Filter).
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Frontend\Shortcodes;
use Oikode\CtSuite\Sync\PostSync;

defined( 'ABSPATH' ) || exit;

wp_enqueue_style(
	'ok-ctsuite-frontend',
	OKCTS_URL . 'assets/css/ok-ctsuite-frontend.css',
	[],
	(string) filemtime( OKCTS_DIR . 'assets/css/ok-ctsuite-frontend.css' )
);

get_header();
?>
<main id="primary" class="site-main">
	<div class="okcts-beitraege-wrap okcts-beitrag-single-wrap">
		<?php
		while ( have_posts() ) :
			the_post();
			$terms = get_the_terms( get_post(), PostSync::TAX );
			$term  = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
			$meta  = Shortcodes::beitrag_group_meta( get_post() );
			$color = (string) ( $meta['color'] ?? '' );
			?>
			<article <?php post_class( 'okcts-beitrag-single' ); ?>>
				<header class="okcts-beitrag-single-header">
					<div class="okcts-bc-meta">
						<span class="okcts-bc-meta-item"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
							<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></span>
						<?php if ( $term ) : ?>
							<span class="okcts-bc-meta-item okcts-bc-meta-group"<?php echo '' !== $color ? ' style="--okcts-bgroup:' . esc_attr( $color ) . '"' : ''; ?>><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>
								<?php echo esc_html( (string) $term->name ); ?></span>
						<?php endif; ?>
					</div>
					<h1 class="okcts-beitrag-single-title"><?php the_title(); ?></h1>
				</header>

				<div class="okcts-beitrag-single-content entry-content">
					<?php the_content(); ?>
				</div>

				<footer class="okcts-beitrag-single-footer">
					<a class="okcts-beitrag-back" href="<?php echo esc_url( (string) get_post_type_archive_link( PostSync::CPT ) ); ?>">
						&larr; <?php esc_html_e( 'Back to overview', 'oikode-ct-suite' ); ?>
					</a>
				</footer>
			</article>
			<?php
			if ( $term ) {
				$more = get_posts( [
					'post_type'      => PostSync::CPT,
					'post_status'    => 'publish',
					'posts_per_page' => 3,
					'post__not_in'   => [ get_the_ID() ],
					'orderby'        => 'date',
					'order'          => 'DESC',
					'tax_query'      => [ [
						'taxonomy' => PostSync::TAX,
						'field'    => 'term_id',
						'terms'    => [ $term->term_id ],
					] ],
				] );
				if ( $more ) :
					?>
					<aside class="okcts-beitrag-related">
						<h2 class="okcts-beitraege-heading"><?php esc_html_e( 'More posts from this group', 'oikode-ct-suite' ); ?></h2>
						<div class="okcts-beitraege okcts-beitraege-grid okcts-bp-card" style="--okcts-bp-cols:3;">
							<?php
							foreach ( $more as $rel ) {
								echo Shortcodes::render_beitrag_card( $rel, [ 'excerpt_words' => 15 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
						</div>
					</aside>
					<?php
				endif;
			}
		endwhile;
		?>
	</div>
</main>
<?php
get_footer();
