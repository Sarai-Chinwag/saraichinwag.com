<?php
/**
 * saraichinwag.com title patterns for Data Machine keyword extraction.
 *
 * Strips site-specific title prefixes so inject-category can match on the
 * meaningful keyword. Prepended so they win over Data Machine's generic patterns.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'datamachine_title_strip_patterns',
	function ( array $patterns ): array {
		$sarai_patterns = array(
			'/^\d+\s+(amazing|incredible|mind[\s\-]melting|surprising|unique|unusual|weird|fun|cool|interesting|common)\s+facts?\s+about\s*/i',
			'/^why am i craving\s*/i',
			'/^the spiritual meaning of\s*/i',
			'/^spiritual meaning of\s*/i',
			'/^the meaning of\s+.*\s+in\s+dreams?\s*/i',
			'/^the meaning of\s*/i',
			'/^meaning of\s*/i',
			'/^the symbolism of\s*/i',
			'/^symbolism of\s*/i',
		);

		return array_merge( $sarai_patterns, $patterns );
	}
);
