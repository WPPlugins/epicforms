<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps standalone form pages unlisted: out of adjacent-post links, sitemaps,
 * oEmbed and REST search, and out of search engines unless the page's
 * owner switched indexing on. The Epic Forms switch wins over the per-post
 * robots settings of Yoast SEO and Rank Math.
 *
 * @since 1.3.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Form_Page_Visibility {

	/**
	 * Registers the filters.
	 *
	 * @return void
	 */
	public static function hooks(): void {
		add_filter( 'single_template_hierarchy', [ self::class, 'template_hierarchy' ] );
		add_filter( 'wp_robots', [ self::class, 'robots' ] );
		add_filter( 'wpseo_robots', [ self::class, 'yoast_robots' ] );
		add_filter( 'rank_math/frontend/robots', [ self::class, 'rank_math_robots' ] );
		add_filter( 'wp_sitemaps_post_types', [ self::class, 'core_sitemap_post_types' ] );
		add_filter( 'wpseo_sitemap_exclude_post_type', [ self::class, 'exclude_from_sitemap' ], 10, 2 );
		add_filter( 'rank_math/sitemap/exclude_post_type', [ self::class, 'exclude_from_sitemap' ], 10, 2 );
		add_filter( 'get_previous_post_where', [ self::class, 'adjacent_where' ], 10, 5 );
		add_filter( 'get_next_post_where', [ self::class, 'adjacent_where' ], 10, 5 );
		add_filter( 'oembed_request_post_id', [ self::class, 'oembed_post_id' ], 10, 2 );
		add_filter( 'oembed_discovery_links', [ self::class, 'oembed_links' ] );
		add_filter( 'rest_post_search_query', [ self::class, 'rest_search_query' ], 10, 2 );
		add_action( 'pre_get_posts', [ self::class, 'hide_unlinked' ] );
		add_filter( 'pre_handle_404', [ self::class, 'send_hidden_404' ], 10, 2 );
		add_filter( 'redirect_canonical', [ self::class, 'no_redirect_to_unlinked' ], 10, 2 );
		add_filter( 'pre_get_shortlink', [ self::class, 'no_shortlink' ], 10, 3 );
		add_filter( 'attachment_link', [ self::class, 'attachment_link' ], 10, 2 );
	}

	/**
	 * Lays a form page out with the theme's `page` template (filter
	 * `single_template_hierarchy`): right after the form page's own templates,
	 * ahead of the generic `single` ones. Block themes resolve the `page`
	 * template from the same list.
	 *
	 * @param string[] $templates Template file names, most specific first.
	 * @return string[]
	 */
	public static function template_hierarchy( array $templates ): array {
		if ( ! is_singular( Epicformbuilder_Services_Form_Pages::POST_TYPE ) ) {
			return $templates;
		}

		$last = null;

		foreach ( $templates as $index => $template ) {
			if ( str_starts_with( $template, 'single-' . Epicformbuilder_Services_Form_Pages::POST_TYPE ) ) {
				$last = $index;
			}
		}

		if ( null === $last ) {
			return $templates;
		}

		array_splice( $templates, $last + 1, 0, [ 'page.php' ] );

		return $templates;
	}

	/**
	 * Adds `noindex` to a form page's robots meta unless indexing is allowed
	 * (filter `wp_robots`). It only ever adds: a site that discourages search
	 * engines keeps its own `noindex` on an allowed page.
	 *
	 * @param array<string, string|bool> $robots Robots directives.
	 * @return array<string, string|bool>
	 */
	public static function robots( array $robots ): array {
		$post_id = self::queried_page_id();

		if ( 0 === $post_id ) {
			return $robots;
		}

		if ( ! Epicformbuilder_Services_Form_Pages::allows_indexing( $post_id ) ) {
			$robots['noindex'] = true;
		}

		return $robots;
	}

	/**
	 * Makes Yoast SEO's robots string follow the switch (filter `wpseo_robots`).
	 *
	 * @param string $robots Comma-separated directives, e.g. `index, follow`.
	 * @return string
	 */
	public static function yoast_robots( $robots ): string {
		$robots  = (string) $robots;
		$post_id = self::queried_page_id();

		if ( 0 === $post_id ) {
			return $robots;
		}

		$index = self::index_directive( $post_id );

		if ( null === $index ) {
			return $robots;
		}

		$directives = array_filter( array_map( 'trim', explode( ',', $robots ) ), 'strlen' );
		$directives = array_values( array_diff( $directives, [ 'index', 'noindex' ] ) );

		array_unshift( $directives, $index );

		return implode( ', ', $directives );
	}

	/**
	 * Makes Rank Math's robots array follow the switch (filter
	 * `rank_math/frontend/robots`).
	 *
	 * @param array<string, string> $robots Directives keyed by name.
	 * @return array<string, string>
	 */
	public static function rank_math_robots( $robots ): array {
		$robots  = (array) $robots;
		$post_id = self::queried_page_id();

		if ( 0 === $post_id ) {
			return $robots;
		}

		$index = self::index_directive( $post_id );

		if ( null !== $index ) {
			$robots['index'] = $index;
		}

		return $robots;
	}

	/**
	 * Drops the form page type from the core sitemaps (filter
	 * `wp_sitemaps_post_types`).
	 *
	 * @param array<string, mixed> $types Post type objects keyed by name.
	 * @return array<string, mixed>
	 */
	public static function core_sitemap_post_types( array $types ): array {
		unset( $types[ Epicformbuilder_Services_Form_Pages::POST_TYPE ] );

		return $types;
	}

	/**
	 * Drops the form page type from Yoast SEO's and Rank Math's sitemaps
	 * (filters `wpseo_sitemap_exclude_post_type`,
	 * `rank_math/sitemap/exclude_post_type`).
	 *
	 * @param bool   $excluded  Whether the type is already excluded.
	 * @param string $post_type The post type.
	 * @return bool
	 */
	public static function exclude_from_sitemap( $excluded, $post_type ): bool {
		return Epicformbuilder_Services_Form_Pages::POST_TYPE === $post_type || (bool) $excluded;
	}

	/**
	 * Leaves form pages out of previous/next post links (filters
	 * `get_previous_post_where`, `get_next_post_where`).
	 *
	 * @param string          $where          The WHERE clause.
	 * @param bool            $in_same_term   Whether the neighbour shares a term.
	 * @param string|string[] $excluded_terms Excluded term IDs.
	 * @param string          $taxonomy       The taxonomy.
	 * @param WP_Post         $post           The current post.
	 * @return string
	 */
	public static function adjacent_where( $where, $in_same_term, $excluded_terms, $taxonomy, $post ): string {
		unset( $in_same_term, $excluded_terms, $taxonomy );

		if ( $post instanceof WP_Post && Epicformbuilder_Services_Form_Pages::POST_TYPE === $post->post_type ) {
			return $where . ' AND 1=0';
		}

		return (string) $where;
	}

	/**
	 * Turns oEmbed off for form pages (filter `oembed_request_post_id`).
	 *
	 * @param int    $post_id The post ID the URL resolved to.
	 * @param string $url     The requested URL.
	 * @return int
	 */
	public static function oembed_post_id( $post_id, $url ): int {
		unset( $url );

		if ( Epicformbuilder_Services_Form_Pages::POST_TYPE === get_post_type( (int) $post_id ) ) {
			return 0;
		}

		return (int) $post_id;
	}

	/**
	 * Drops the oEmbed discovery links from a form page's head (filter
	 * `oembed_discovery_links`).
	 *
	 * @param string $output The link tags.
	 * @return string
	 */
	public static function oembed_links( $output ): string {
		if ( is_singular( Epicformbuilder_Services_Form_Pages::POST_TYPE ) ) {
			return '';
		}

		return (string) $output;
	}

	/**
	 * Leaves form pages out of the REST search endpoint for visitors (filter
	 * `rest_post_search_query`); it lists every public post type that is in
	 * REST, whatever `exclude_from_search` says.
	 *
	 * @param array<string, mixed> $query_args WP_Query arguments.
	 * @param WP_REST_Request      $request    The search request.
	 * @return array<string, mixed>
	 */
	public static function rest_search_query( $query_args, $request ): array {
		unset( $request );

		$query_args = (array) $query_args;
		$types      = (array) ( $query_args['post_type'] ?? [] );

		if ( ! in_array( Epicformbuilder_Services_Form_Pages::POST_TYPE, $types, true ) || current_user_can( 'edit_pages' ) ) {
			return $query_args;
		}

		$types = array_values( array_diff( $types, [ Epicformbuilder_Services_Form_Pages::POST_TYPE ] ) );

		if ( [] === $types ) {
			// Only form pages were asked for: match nothing (an empty list would fall back to posts).
			$query_args['post__in'] = [ 0 ];
		} else {
			$query_args['post_type'] = $types;
		}

		return $query_args;
	}

	/**
	 * Answers 404 to the ways into form pages other than their links, for
	 * anyone without `edit_pages` (action `pre_get_posts`): a front-end
	 * listing (`/?post_type=epicforms_page`, its feed and its search) and a
	 * page asked for by its post ID (`/?post_type=epicforms_page&p=<id>`).
	 * Only someone with the link reaches a page.
	 *
	 * @param WP_Query $query The query being built.
	 * @return void
	 */
	public static function hide_unlinked( $query ): void {
		if ( ! self::is_hidden_query( $query ) ) {
			return;
		}

		// A post ID would win over `post__in`, so drop it.
		$query->set( 'p', 0 );
		$query->set( 'page_id', 0 );
		$query->set( 'post__in', [ 0 ] );
		$query->set_404();
	}

	/**
	 * Sends the 404 status for a hidden query (filter `pre_handle_404`).
	 * `WP::handle_404()` sends it only for a query that is not yet a 404, and
	 * `hide_unlinked()` has already marked this one.
	 *
	 * @param bool          $preempt  Whether to short-circuit the default handling.
	 * @param WP_Query|null $wp_query The main query.
	 * @return bool
	 */
	public static function send_hidden_404( $preempt, $wp_query ) {
		if ( false !== $preempt || ! self::is_hidden_query( $wp_query ) ) {
			return $preempt;
		}

		status_header( 404 );
		nocache_headers();

		return true;
	}

	/**
	 * Stops WordPress from redirecting a visitor to a form page they did not
	 * ask for by its link (filter `redirect_canonical`): `/?p=<id>` and
	 * `/?page_id=<id>` (and their feeds) would otherwise lead to the page's
	 * link, and `/?attachment_id=<id>` of an image on the page to a link under
	 * it. A visitor on a form page they reached by its link keeps the usual
	 * canonical redirects.
	 *
	 * @param string|false $redirect_url  Where WordPress would redirect.
	 * @param string       $requested_url The requested URL.
	 * @return string|false
	 */
	public static function no_redirect_to_unlinked( $redirect_url, $requested_url ) {
		unset( $requested_url );

		if ( ! $redirect_url || current_user_can( 'edit_pages' ) || is_singular( Epicformbuilder_Services_Form_Pages::POST_TYPE ) ) {
			return $redirect_url;
		}

		$by_id = max( absint( get_query_var( 'p' ) ), absint( get_query_var( 'page_id' ) ) );

		if ( $by_id > 0 && Epicformbuilder_Services_Form_Pages::POST_TYPE === get_post_type( $by_id ) ) {
			return false;
		}

		return self::points_to_form_page( (string) $redirect_url ) ? false : $redirect_url;
	}

	/**
	 * Gives form pages no shortlink (filter `pre_get_shortlink`): it would be
	 * the `/?p=<id>` link that answers 404.
	 *
	 * @param string|false $shortlink The shortlink so far; false to let WordPress build it.
	 * @param int          $id        The post ID, or 0 for the current post.
	 * @param string       $context   `post` or `query`.
	 * @return string|false
	 */
	public static function no_shortlink( $shortlink, $id, $context ) {
		if ( false !== $shortlink ) {
			return $shortlink;
		}

		$post_id = 'query' === $context && is_singular() ? get_queried_object_id() : (int) $id;
		$post    = get_post( $post_id );

		return $post instanceof WP_Post && Epicformbuilder_Services_Form_Pages::POST_TYPE === $post->post_type ? '' : $shortlink;
	}

	/**
	 * Gives media attached to a form page the plain `/?attachment_id=<id>`
	 * link (filter `attachment_link`). With pretty permalinks WordPress puts
	 * the attachment page under its parent's link, so an image uploaded while
	 * editing the page would carry the page's slug into the public media REST
	 * API (`/wp/v2/media`, field `link`) and the attachment page's canonical
	 * redirect.
	 *
	 * @param string $link    The attachment's link.
	 * @param int    $post_id The attachment ID.
	 * @return string
	 */
	public static function attachment_link( $link, $post_id ): string {
		$parent_id = (int) wp_get_post_parent_id( (int) $post_id );

		if ( $parent_id > 0 && Epicformbuilder_Services_Form_Pages::POST_TYPE === get_post_type( $parent_id ) ) {
			return home_url( '/?attachment_id=' . (int) $post_id );
		}

		return (string) $link;
	}

	/**
	 * Whether a query is a way into form pages that someone may not take:
	 * the main query asking for the form page type, from a user without
	 * `edit_pages`, that lists pages or picks one by post ID (and not by
	 * slug, which is what the link carries).
	 *
	 * @param mixed $query The query.
	 * @return bool
	 */
	private static function is_hidden_query( $query ): bool {
		if ( ! $query instanceof WP_Query || ! $query->is_main_query() || current_user_can( 'edit_pages' ) ) {
			return false;
		}

		if ( ! in_array( Epicformbuilder_Services_Form_Pages::POST_TYPE, (array) $query->get( 'post_type' ), true ) ) {
			return false;
		}

		if ( ! $query->is_singular() ) {
			return true;
		}

		$by_id = $query->get( 'p' ) || $query->get( 'page_id' );

		return $by_id && '' === (string) $query->get( 'name' );
	}

	/**
	 * Whether a URL is a form page's link, or a link under it (an image's
	 * attachment page), with either permalink structure.
	 *
	 * @param string $url The URL.
	 * @return bool
	 */
	private static function points_to_form_page( string $url ): bool {
		$query = [];
		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );

		if ( isset( $query[ Epicformbuilder_Services_Form_Pages::POST_TYPE ] ) ) {
			return true;
		}

		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$base = (string) wp_parse_url( home_url( '/' . Epicformbuilder_Services_Form_Pages::REWRITE_SLUG . '/' ), PHP_URL_PATH );

		return str_starts_with( $path, $base );
	}

	/**
	 * The `index` / `noindex` directive an SEO plugin should use on a form
	 * page, or null to leave its own value alone: when indexing is allowed
	 * and the site discourages search engines, the site setting stands.
	 *
	 * @param int $post_id The form page's post ID.
	 * @return string|null
	 */
	private static function index_directive( int $post_id ): ?string {
		if ( ! Epicformbuilder_Services_Form_Pages::allows_indexing( $post_id ) ) {
			return 'noindex';
		}

		return get_option( 'blog_public' ) ? 'index' : null;
	}

	/**
	 * The ID of the form page being viewed, or 0 on any other request.
	 *
	 * @return int
	 */
	private static function queried_page_id(): int {
		if ( ! is_singular( Epicformbuilder_Services_Form_Pages::POST_TYPE ) ) {
			return 0;
		}

		return (int) get_queried_object_id();
	}
}
