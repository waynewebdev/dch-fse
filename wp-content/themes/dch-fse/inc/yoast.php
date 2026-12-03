<?php
/**
 * Yoast SEO integration. When Yoast is active it owns titles, descriptions,
 * canonicals, Open Graph, robots, the sitemap, and the JSON-LD graph; the
 * theme's own SEO modules stand down (see dch_fse_yoast_active()). This module
 * fills the gaps Yoast leaves for this site:
 *
 *   - one <title>: core's block-theme title tag is removed so it no longer
 *     prints a second copy after Yoast's
 *   - the company entity (GeneralContractor + founder) from content/site.php
 *     replaces Yoast's bare Organization in the schema graph
 *   - blog posts are credited to Josh, not the "admin" WP account
 *   - thin archives (author, date, and tag/category archives with fewer than
 *     DCH_FSE_THIN_ARCHIVE_MIN posts) are noindexed and kept out of the sitemap
 *   - a real fallback share image instead of none, or of a logo-sized image
 *     pulled from page content
 */

defined( 'ABSPATH' ) || exit;

if ( ! dch_fse_yoast_active() ) {
	return;
}

/** Tag/category archives with fewer published posts than this are noindexed. */
const DCH_FSE_THIN_ARCHIVE_MIN = 3;

/* -------------------------------------------------------------------------
 *  One <title>
 * ------------------------------------------------------------------------- */

/**
 * Block themes get their <title> from _block_template_render_title_tag(),
 * which core hooks onto wp_head while resolving the template. Yoast prints its
 * own <title> and doesn't remove that hook, so pages had two. Unhook it just
 * before wp_head runs.
 */
add_action( 'wp_head', static function (): void {
	remove_action( 'wp_head', '_block_template_render_title_tag', 1 );
}, 0 );

/* -------------------------------------------------------------------------
 *  Schema graph
 * ------------------------------------------------------------------------- */

add_filter( 'wpseo_schema_graph', static function ( $graph ) {
	if ( ! is_array( $graph ) ) {
		return $graph;
	}

	$org_id     = dch_fse_schema_id( 'organization' );
	$founder    = dch_fse_schema_founder();
	$founder_id = $founder ? $founder['@id'] : '';

	// Yoast's author Person nodes: dropped in favour of the founder entity.
	$author_ids = [];
	foreach ( $graph as $node ) {
		if ( 'Person' === ( $node['@type'] ?? '' ) && ( $node['@id'] ?? '' ) !== $founder_id ) {
			$author_ids[] = (string) ( $node['@id'] ?? '' );
		}
	}

	$out = [];
	foreach ( $graph as $node ) {
		$id   = (string) ( $node['@id'] ?? '' );
		$type = $node['@type'] ?? '';

		// Ours replaces any Organization Yoast generated, and the author nodes.
		if ( $id === $org_id || 'Organization' === $type || in_array( $id, $author_ids, true ) ) {
			continue;
		}

		if ( 'WebSite' === $type ) {
			$node['publisher'] = [ '@id' => $org_id ];
		}

		if ( $founder_id && isset( $node['author'] ) && in_array( (string) ( $node['author']['@id'] ?? '' ), $author_ids, true ) ) {
			$node['author'] = [ '@id' => $founder_id, 'name' => $founder['name'] ];
		}

		if ( in_array( $type, [ 'Article', 'BlogPosting' ], true ) ) {
			$node['publisher'] = [ '@id' => $org_id ];
		}

		$out[] = $node;
	}

	$out[] = dch_fse_schema_organization();
	if ( $founder ) {
		$out[] = $founder;
	}

	return $out;
}, 20 );

/** Meta author / Slack "Written by" — match the schema credit. */
add_filter( 'wpseo_meta_author', static function ( $name ) {
	$founder = dch_fse_schema_founder();
	return $founder && is_singular( 'post' ) ? $founder['name'] : $name;
} );

add_filter( 'wpseo_enhanced_slack_data', static function ( $data ) {
	$founder = dch_fse_schema_founder();
	if ( $founder && is_array( $data ) ) {
		foreach ( array_keys( $data ) as $label ) {
			if ( str_contains( (string) $label, 'Written by' ) ) {
				$data[ $label ] = $founder['name'];
			}
		}
	}
	return $data;
} );

/* -------------------------------------------------------------------------
 *  Thin archives: noindex + out of the sitemap
 * ------------------------------------------------------------------------- */

/** True for a tag/category archive term with too few posts to stand alone. */
function dch_fse_is_thin_term( $term ): bool {
	return $term instanceof WP_Term
		&& in_array( $term->taxonomy, [ 'post_tag', 'category' ], true )
		&& (int) $term->count < DCH_FSE_THIN_ARCHIVE_MIN;
}

add_filter( 'wpseo_robots_array', static function ( $robots ) {
	if ( ! is_array( $robots ) ) {
		return $robots;
	}
	$thin = is_author() || is_date()
		|| ( ( is_tag() || is_category() ) && dch_fse_is_thin_term( get_queried_object() ) );
	if ( $thin ) {
		$robots['index'] = 'noindex';
	}
	return $robots;
} );

add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', static function ( $excluded ) {
	$thin = get_terms( [
		'taxonomy'   => [ 'post_tag', 'category' ],
		'hide_empty' => false,
		'fields'     => 'all',
	] );
	if ( is_wp_error( $thin ) ) {
		return $excluded;
	}
	foreach ( $thin as $term ) {
		if ( dch_fse_is_thin_term( $term ) ) {
			$excluded[] = (int) $term->term_id;
		}
	}
	return $excluded;
} );

// Drop a taxonomy's sitemap from the index entirely while every term is thin.
add_filter( 'wpseo_sitemap_exclude_taxonomy', static function ( $exclude, $taxonomy ) {
	if ( $exclude || ! in_array( $taxonomy, [ 'post_tag', 'category' ], true ) ) {
		return $exclude;
	}
	$terms = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => true, 'fields' => 'all' ] );
	if ( is_wp_error( $terms ) ) {
		return $exclude;
	}
	foreach ( $terms as $term ) {
		if ( ! dch_fse_is_thin_term( $term ) ) {
			return false;
		}
	}
	return true;
}, 10, 2 );

// Single-author site: author archives duplicate the blog, so no author sitemap.
add_filter( 'wpseo_sitemap_exclude_author', '__return_empty_array' );

/* -------------------------------------------------------------------------
 *  Meta description fallback
 * ------------------------------------------------------------------------- */

/**
 * Pages without a hand-written Yoast description (projects, the newer service
 * and area pages) would otherwise ship none. Fall back to the copy the page
 * actually opens with: the hero lede for service/area pages, the overview
 * paragraph for projects. A description set in Yoast always wins.
 */
add_filter( 'wpseo_metadesc', static function ( $description ) {
	if ( '' !== trim( (string) $description ) || ! is_singular( 'page' ) ) {
		return $description;
	}

	$post = get_queried_object();
	$slug = $post instanceof WP_Post ? $post->post_name : '';
	$text = '';

	if ( function_exists( 'dch_fse_is_service_child' ) && dch_fse_is_service_child() ) {
		$text = (string) ( dch_fse_service_child_data()[ $slug ]['lede'] ?? '' );
	} elseif ( function_exists( 'dch_fse_is_area_child' ) && dch_fse_is_area_child() ) {
		$text = (string) ( dch_fse_area_data()[ $slug ]['lede'] ?? '' );
	} elseif ( function_exists( 'dch_fse_is_project_page' ) && dch_fse_is_project_page() && $post instanceof WP_Post ) {
		$intro = dch_fse_project_parse_content( (string) $post->post_content )['intro'];
		if ( '' !== $intro ) {
			$text = get_the_title( $post ) . ', a custom home by Dynamic Custom Homes. ' . $intro;
		}
	}

	return '' !== $text ? dch_fse_trim_description( $text ) : $description;
} );

/** Plain text, at most ~155 characters, cut on a word boundary. */
function dch_fse_trim_description( string $text, int $max = 155 ): string {
	$text = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $max - 1 );
	$cut = preg_replace( '/[\s,;:.\-–—]+\S*$/u', '', $cut );
	return rtrim( $cut, " ,;:.-–—" ) . '…';
}

/* -------------------------------------------------------------------------
 *  Share image
 * ------------------------------------------------------------------------- */

/**
 * Several template-rendered pages (home, about, services) still carry the old
 * Brixey theme's demo markup in post_content. It never renders, but Yoast
 * picks its first image as the share image — a 220×70 logo on the homepage, a
 * stock photo on About. Drop those demo images, and fall back to the real
 * share image wherever nothing else is left (and always on the homepage).
 */
add_filter( 'wpseo_frontend_presentation', static function ( $presentation ) {
	if ( ! is_object( $presentation ) || ! empty( $presentation->dch_fse_images_done ) ) {
		return $presentation;
	}

	$images = (array) $presentation->open_graph_images;
	$images = array_filter(
		$images,
		static fn ( $image ): bool => ! dch_fse_is_template_demo_image( (string) ( $image['url'] ?? '' ) )
	);

	// Pages created over WP-CLI can miss Yoast's indexing; use the featured image.
	if ( ! $images && is_singular() && has_post_thumbnail() ) {
		$featured = wp_get_attachment_image_src( (int) get_post_thumbnail_id(), 'full' );
		if ( $featured ) {
			$images[ $featured[0] ] = [
				'url'    => $featured[0],
				'width'  => (int) $featured[1],
				'height' => (int) $featured[2],
				'type'   => (string) get_post_mime_type( (int) get_post_thumbnail_id() ),
			];
		}
	}

	if ( ! $images || is_front_page() ) {
		$default = dch_fse_default_share_image();
		$images  = [ $default['url'] => $default ] + $images;
	}

	$presentation->open_graph_images   = $images;
	$presentation->dch_fse_images_done = true;
	return $presentation;
} );

/** Demo images imported with the old Brixey theme ("custom-img-203-copyright.png"). */
function dch_fse_is_template_demo_image( string $url ): bool {
	return (bool) preg_match( '#/custom-img-\d+-copyright[^/]*$#', $url );
}

/** @return array{url:string,width:int,height:int,type:string} */
function dch_fse_default_share_image(): array {
	$url  = dch_fse_resolve_image_url( (string) ( dch_fse_site( 'default_og_image' ) ?: '' ) );
	$dims = dch_fse_image_dimensions( $url );
	return [
		'url'    => $url,
		'width'  => $dims['width'],
		'height' => $dims['height'],
		'type'   => 'image/jpeg',
	];
}
