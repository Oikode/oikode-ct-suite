<?php
/**
 * Archiv-Template für CT-Beiträge (/aktuelles/).
 *
 * Wird genutzt, wenn das Theme kein eigenes archive-ct_beitrag.php
 * mitliefert (Template-Hierarchie). Karten-Markup geteilt mit dem
 * [okcts_beitraege]-Shortcode über Shortcodes::render_beitrag_card().
 *
 * @package Oikode\CtSuite
 */

use Oikode\CtSuite\Frontend\Shortcodes;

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
	<div class="okcts-beitraege-wrap">
		<header class="okcts-beitraege-header">
			<h1 class="okcts-beitraege-heading"><?php echo esc_html( post_type_archive_title( '', false ) ?: __( 'CT posts', 'oikode-ct-suite' ) ); ?></h1>
		</header>

		<?php if ( have_posts() ) : ?>
			<div class="okcts-beitraege okcts-beitraege-grid okcts-bp-card" style="--okcts-bp-cols:3;">
				<?php
				while ( have_posts() ) :
					the_post();
					echo Shortcodes::render_beitrag_card( get_post(), [ 'show_group' => true ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				endwhile;
				?>
			</div>

			<?php
			the_posts_pagination( [
				'mid_size'  => 2,
				'class'     => 'okcts-beitraege-pagination',
				'prev_text' => __( 'Previous', 'oikode-ct-suite' ),
				'next_text' => __( 'Next', 'oikode-ct-suite' ),
			] );
			?>
		<?php else : ?>
			<p class="okcts-beitraege-empty"><?php esc_html_e( 'No posts found.', 'oikode-ct-suite' ); ?></p>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
