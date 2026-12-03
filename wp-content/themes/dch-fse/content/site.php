<?php
/**
 * Site-level configuration. Single source of truth for brand identity,
 * organization data, and per-environment overrides.
 *
 * Consumed by inc/page-registry.php (via dch_fse_site()), the SEO pipeline,
 * the schema builders, and the performance preconnect emitter.
 */

defined( 'ABSPATH' ) || exit;

return [

	'name'    => 'Dynamic Custom Homes',
	'tagline' => 'Custom homes, built for the way you live.',

	// Canonical site URL. Filterable per-environment via dch_fse_site_url.
	'url' => apply_filters( 'dch_fse_site_url', home_url( '/' ) ),

	// Path is theme-relative. Resolved against get_template_directory_uri()
	// when emitted as an absolute URL.
	'default_og_image' => '/assets/images/og-default.jpg',

	// Company entity for schema. Keep these facts identical to Google Business
	// Profile, Houzz, BBB, and Facebook — AI tools and Google cross-check them.
	// Year figures come from DCH_FSE_FOUNDED_YEAR / DCH_FSE_BUILDING_SINCE in
	// inc/setup.php.
	'organization' => [
		'legal_name'  => 'Dynamic Custom Homes',
		// schema.org types: GeneralContractor is a LocalBusiness subtype, which
		// is what local and AI search key on for a builder.
		'types'       => [ 'Organization', 'GeneralContractor' ],
		'description' => 'Family-owned custom home builder serving San Antonio, Boerne, New Braunfels, and the Texas Hill Country. Builds on the client\'s lot with cost-plus pricing; custom homes, design-build, and large remodels.',
		'logo'        => '/assets/images/dch-logo@2x.webp',
		'image'       => '/assets/images/og-default.jpg',
		// Service-area business: no street address is published.
		'address'     => [
			'street'      => '',
			'locality'    => 'San Antonio',
			'region'      => 'TX',
			'postal_code' => '',
			'country'     => 'US',
		],
		'phone'       => '+1-210-488-7755',
		'email'       => 'Josh@DynamicHomesTexas.com',
		'area_served' => [
			'San Antonio, TX',
			'Boerne, TX',
			'New Braunfels, TX',
			'Marble Falls, TX',
			'Horseshoe Bay, TX',
			'Canyon Lake, TX',
			'Texas Hill Country',
		],
		'knows_about' => [
			'Custom home building',
			'Design-build',
			'Building on your own lot',
			'Luxury custom homes',
			'Semi-custom homes',
			'Home remodeling and additions',
			'Outdoor living and casitas',
			'Energy-efficient homes',
			'Hill Country lot evaluation',
			'Cost-plus construction pricing',
		],
		'founder'     => [
			'name'           => 'Joshua Maas',
			'alternate_name' => 'Josh Maas',
			'job_title'      => 'Owner & Custom Home Builder',
			'image'          => '/assets/images/about-josh-hero.webp',
			'url_path'       => '/about/',
		],
		'sameAs'      => [
			'https://www.facebook.com/dynamichomestexas/',
			'https://www.instagram.com/dynamichomestexas/',
			'https://www.houzz.com/professionals/home-builders/dynamic-custom-homes-texas-pfvwus-pf~916146460',
			'https://www.bbb.org/us/tx/boerne/profile/custom-home-builder/dynamic-custom-homes-0825-1000193466',
		],
	],

	// Third-party origins to <link rel="preconnect">. Empty by default.
	'preconnect_origins' => [],

	// Reserved for future hreflang work. Primary language only for now.
	'languages' => [ 'en-US' ],
];
