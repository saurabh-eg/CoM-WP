<?php
/**
 * Brand marks drawn as inline SVG, the same shapes as the mobile app.
 * Colours come from CSS (currentColor + --com-amber), so one drawing works on light and dark.
 */
defined( 'ABSPATH' ) || exit;

function com_monogram(): string {
	return '<svg class="com-monogram" viewBox="0 0 512 512" aria-hidden="true" focusable="false"><g transform="translate(18 0)">'
		. '<path class="com-monogram__c" d="M386 147A170 170 0 1 0 386 365"/>'
		. '<path class="com-monogram__m" d="M179 362V172H221L256 226 291 172H333V362H291V250L256 304 221 250V362Z"/>'
		. '<path class="com-monogram__d" d="M256 318 282 362H230Z"/>'
		. '</g></svg>';
}

function com_delta(): string {
	return '<svg class="com-delta" viewBox="0 0 100 100" aria-hidden="true" focusable="false"><path d="M50 8 94 92H6Z"/></svg>';
}

/** "CONCEPT OF" over "MΔTHEMΔTICS", with both A's drawn as amber deltas. */
function com_wordmark(): string {
	$d = com_delta();
	return '<span class="com-wordmark" aria-hidden="true"><span class="com-wordmark__top">Concept of</span>'
		. '<span class="com-wordmark__main">M' . $d . 'THEM' . $d . 'TICS</span></span>';
}
