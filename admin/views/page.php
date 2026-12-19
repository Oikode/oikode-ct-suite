<?php
/**
 * Admin-Template-Wrapper: .ok-wrap + .ok-header + View-Include.
 * Side-Navigation gibt es nur innerhalb einzelner Views
 * (z. B. settings.php). Erwartet: $ok_view (dashboard|settings|debug)
 *
 * @package Oikode\CtSuite
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap ok-wrap ok-settings">

	<div class="ok-header">
		<h1>
			<span class="ok-wordmark">oikode<span class="ok-wordmark-dot" aria-hidden="true">.</span></span>
			<span class="ok-product-name"><?php esc_html_e( 'CT Integration Suite', 'oikode-ct-suite' ); ?></span>
		</h1>
		<span class="ok-version"><?php echo esc_html( 'v' . OKCTS_VERSION ); ?></span>
		<p class="ok-subtitle">
			<?php esc_html_e( 'Connection to ChurchTools – calendars, events, services and more.', 'oikode-ct-suite' ); ?>
		</p>
	</div>

	<?php require __DIR__ . '/' . $ok_view . '.php'; ?>

</div>
