<?php
/**
 * 301s for URLs from the site's earlier versions (2016 static site, 2020–2025
 * WordPress theme) that Google, backlinks, and old bookmarks still request.
 * Each now lands on its closest current page instead of a 404, which also
 * passes the old URL's link equity on.
 *
 * Runs only when WordPress would otherwise 404, so a real page always wins.
 * Sources: Wayback Machine captures and the Redirection plugin's 404 log.
 * (/contact-us is already handled by a Redirection plugin rule.)
 */

defined( 'ABSPATH' ) || exit;

/**
 * Old path (no trailing slash, lowercase) => current path.
 *
 * @return array<string,string>
 */
function dch_fse_legacy_redirects(): array {
	return apply_filters( 'dch_fse_legacy_redirects', [
		// 2020–2025 WordPress site
		'/about-us'                       => '/about/',
		'/projects/8634-terra-mont-way'   => '/projects/terra-mont-way/',
		'/projects/8815-terra-mont-way'   => '/projects/terra-mont-way/',
		'/projects/40-pfieffer-rd'        => '/projects/',
		'/services/custom-homes'          => '/services/custom-home-building/',

		// 2016 static site
		'/home.html'                      => '/',
		'/about-1.html'                   => '/about/',
		'/contact-1.html'                 => '/contact/',
		'/testimonials-1.html'            => '/about/',
		'/kitchens.html'                  => '/projects/',
		'/exteriors.html'                 => '/projects/',

		// Common guesses seen in the 404 log
		'/team'                           => '/about/',
		'/our-team'                       => '/about/',
		'/meet-the-team'                  => '/about/',
		'/about/team'                     => '/about/',
		'/leadership'                     => '/about/',
		'/our-story'                      => '/about/',
		'/testimonials'                   => '/about/',
		'/contactus'                      => '/contact/',
		'/contact/contact'                => '/contact/',
		'/get-a-quote'                    => '/contact/',
		'/request-a-quote'                => '/contact/',
		'/free-estimate'                  => '/contact/',
		'/gallery'                        => '/projects/',
		'/portfolio'                      => '/projects/',
		'/our-work'                       => '/projects/',
	] );
}

add_action( 'template_redirect', static function (): void {
	if ( ! is_404() ) {
		return;
	}

	$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = strtolower( '/' . trim( rawurldecode( $path ), '/' ) );

	$map = dch_fse_legacy_redirects();
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301, 'Dynamic Custom Homes' );
		exit;
	}
}, 1 );
