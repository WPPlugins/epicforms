<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says which owner the current request belongs to.
 *
 * An owner is whatever an add-on uses to keep one tenant's forms, entries and
 * settings apart from another's. On an ordinary WordPress site there is one
 * owner, the empty string, and nothing changes. An add-on supplies its own
 * provider through the `epicforms_owner_provider` filter.
 *
 * Owner ids must be unique regardless of letter case, because some stores,
 * such as WordPress option names, compare names case-insensitively.
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/owner
 */
interface Epicformbuilder_Owner_Provider {

	/**
	 * The owner of the current request.
	 *
	 * Core calls this each time it needs the owner, so a provider may cache
	 * inside itself.
	 *
	 * It must not ask core for the owner while it answers, directly or through
	 * the logger or owner settings: such a call gets the unknown owner (it is
	 * logged once). Epicformbuilder_Owner::of_form() is fine; it reads across
	 * owners.
	 *
	 * @since 1.6.0
	 *
	 * @return string|null '' (no owner), an id of 1 to 64 characters from
	 *                     [A-Za-z0-9._:-], or null when the owner can't be
	 *                     told. Core refuses owner-scoped work for null and
	 *                     for anything malformed; it never falls back to ''.
	 */
	public function current(): ?string;
}
