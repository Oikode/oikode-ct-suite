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

use Oikode\CtSuite\Sync\PostSync;

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main okcts-beitrag-single-wrap">
	<?php
	while ( have_posts() ) :
		the_post();
		$terms = get_the_terms( get_post(), PostSync::TAX );
		?>
		<article <?php post_class( 'okcts-beitrag-single' ); ?>>
			<header class="okcts-beitrag-single-header">
				<div class="okcts-beitrag-meta">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					<?php if ( $terms && ! is_wp_error( $terms ) ) : ?>
						<span class="okcts-beitrag-group"><?php echo esc_html( (string) $terms[0]->name ); ?></span>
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
	endwhile;
	?>
</main>
<?php
get_footer();
