<?php
/** Theme support, image sizes, nav locations, content width, text domain. */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', static function (): void {
	load_theme_textdomain( 'dch-fse', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'html5', [
		'search-form',
		'comment-form',
		'comment-list',
		'gallery',
		'caption',
		'style',
		'script',
		'navigation-widgets',
	] );

	add_image_size( 'dch-hero',  1920, 1080, true );
	add_image_size( 'dch-card',   800,  600, true );
	add_image_size( 'dch-thumb',  400,  300, true );

	register_nav_menus( [
		'primary' => __( 'Primary Navigation', 'dch-fse' ),
		'footer'  => __( 'Footer Navigation',  'dch-fse' ),
	] );

	if ( ! isset( $GLOBALS['content_width'] ) ) {
		$GLOBALS['content_width'] = 1200;
	}
} );

add_filter( 'image_size_names_choose', static function ( array $sizes ): array {
	return $sizes + [
		'dch-hero'  => __( 'DCH Hero (1920×1080)', 'dch-fse' ),
		'dch-card'  => __( 'DCH Card (800×600)',   'dch-fse' ),
		'dch-thumb' => __( 'DCH Thumb (400×300)',  'dch-fse' ),
	];
} );

/**
 * Templates and parts can reference a synced wp_navigation post by slug rather
 * than by post ID:
 *
 *     <!-- wp:navigation {"dchFseNavSlug":"primary"} /-->
 *
 * At render time we resolve the slug to the matching wp_navigation post ID and
 * inject it as the standard `ref` attribute. This keeps templates portable
 * across environments where IDs differ.
 */
add_filter( 'render_block_data', static function ( array $parsed_block ): array {
	if ( 'core/navigation' !== ( $parsed_block['blockName'] ?? '' ) ) {
		return $parsed_block;
	}
	if ( empty( $parsed_block['attrs']['dchFseNavSlug'] ) ) {
		return $parsed_block;
	}

	$slug = (string) $parsed_block['attrs']['dchFseNavSlug'];
	unset( $parsed_block['attrs']['dchFseNavSlug'] );

	if ( function_exists( 'dch_fse_get_navigation_id' ) ) {
		$ref = dch_fse_get_navigation_id( $slug );
		if ( $ref > 0 ) {
			$parsed_block['attrs']['ref'] = $ref;
		}
	}

	return $parsed_block;
} );

/**
 * Register the dch-fse pattern category. Pattern files in /patterns/*.php are
 * auto-discovered by WordPress in block themes; we just need to provide the
 * category label so they group together in the inserter.
 */
add_action( 'init', static function (): void {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category( 'dch-fse', [
			'label'       => __( 'DCH FSE', 'dch-fse' ),
			'description' => __( 'Patterns for the Dynamic Custom Homes theme.', 'dch-fse' ),
		] );
	}

	// [dch_year] — current year, for copyright lines in template parts.
	add_shortcode( 'dch_year', static function (): string {
		return gmdate( 'Y' );
	} );
} );

/**
 * Company facts. Single source of truth for every year figure on the site, in
 * schema, and in copy, so the numbers agree everywhere and update each year:
 *
 *   - DCH_FSE_FOUNDED_YEAR   — Dynamic Custom Homes the company was founded.
 *   - DCH_FSE_BUILDING_SINCE — Josh Maas has been building homes since.
 *
 * "Years of experience" copy uses BUILDING_SINCE; "founded / since" copy about
 * the company uses FOUNDED_YEAR.
 */
const DCH_FSE_FOUNDED_YEAR   = 2015;
const DCH_FSE_BUILDING_SINCE = 2007;

/** Whole years the company has been in business (never below 1). */
function dch_fse_years_in_business(): int {
	return max( 1, (int) current_time( 'Y' ) - DCH_FSE_FOUNDED_YEAR );
}

/** Whole years Josh has been building homes (never below 1). */
function dch_fse_years_building(): int {
	return max( 1, (int) current_time( 'Y' ) - DCH_FSE_BUILDING_SINCE );
}

/** Whole years since a given year (never below 1). */
function dch_fse_years_since( int $year ): int {
	return max( 1, (int) current_time( 'Y' ) - $year );
}

/**
 * Server-render the year figures and counters in block templates, so crawlers
 * and AI tools (which mostly don't run JS) read the real numbers instead of the
 * "0" placeholder a counter starts from. JS still updates/animates them:
 *
 *   <span data-dch-years-since="2007">N</span>  → N = years since 2007
 *   <span data-dch-counter data-since="2007" …>0</span> → years since 2007
 *   <span data-dch-counter … data-to="95" …>0</span>    → 95
 *   <span data-dch-year>2026</span>              → current year
 */
add_filter( 'render_block', static function ( string $html ): string {
	if ( ! str_contains( $html, 'data-dch-' ) ) {
		return $html;
	}

	$html = preg_replace_callback(
		'#(<span\b[^>]*\bdata-dch-years-since="(\d{4})"[^>]*>)[^<]*(</span>)#',
		static fn ( array $m ): string => $m[1] . dch_fse_years_since( (int) $m[2] ) . $m[3],
		$html
	);

	$html = preg_replace_callback(
		'#(<span\b[^>]*\bdata-dch-counter\b[^>]*>)[^<]*(</span>)#',
		static function ( array $m ): string {
			if ( preg_match( '#\bdata-since="(\d{4})"#', $m[1], $since ) ) {
				$value = dch_fse_years_since( (int) $since[1] );
			} elseif ( preg_match( '#\bdata-to="(-?\d+)"#', $m[1], $to ) ) {
				$value = (int) $to[1];
			} else {
				return $m[0];
			}
			return $m[1] . $value . $m[2];
		},
		$html
	);

	return (string) preg_replace(
		'#(<span\b[^>]*\bdata-dch-year\b[^>]*>)[^<]*(</span>)#',
		'${1}' . current_time( 'Y' ) . '${2}',
		$html
	);
} );

/**
 * True when Yoast SEO is active. Yoast owns titles, meta descriptions, Open
 * Graph, canonicals, robots meta, the XML sitemap, and the schema graph; the
 * theme's own SEO modules step aside and feed company data into Yoast instead
 * (see inc/yoast.php).
 */
function dch_fse_yoast_active(): bool {
	return defined( 'WPSEO_VERSION' );
}
