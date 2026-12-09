<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Standalone form pages: a real, unlisted WordPress page per form.
 *
 * Each page is a post of type `epicforms_page`, reachable at
 * `/epicforms/<slug>/` (or `?epicforms_page=<slug>` with plain permalinks)
 * and kept out of search, menus and the admin menu. This class registers the
 * post type and keeps its links working; the pages themselves are created by
 * the form page lifecycle.
 *
 * Posts have no owner, so form pages exist for the site's own forms only
 * (owner ''): for any other owner every change is refused and no page is
 * found (since 1.6.0).
 *
 * @since 1.3.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/services
 */
class Epicformbuilder_Services_Form_Pages {

	public const POST_TYPE      = 'epicforms_page';
	public const REWRITE_SLUG   = 'epicforms';
	public const META_FORM      = '_epicforms_form_uid';
	public const META_INDEX     = '_epicforms_allow_indexing';
	public const REWRITE_OPTION = 'epicforms_rewrite_version';

	/**
	 * Slugs a page may not take, because `/epicforms/<slug>/` already means
	 * something else (`/epicforms/preview/` is the form preview).
	 */
	public const RESERVED_SLUGS = [ 'preview' ];

	/**
	 * Registers the post type. Runs on `init`.
	 *
	 * @return void
	 */
	public static function register(): void {
		register_post_type(
			self::POST_TYPE,
			[
				'labels'                => [
					'name'          => __( 'Form pages', 'epicforms' ),
					'singular_name' => __( 'Form page', 'epicforms' ),
				],
				'public'                => true,
				'publicly_queryable'    => true,
				'exclude_from_search'   => true,
				'show_ui'               => true,
				'show_in_menu'          => false,
				'show_in_nav_menus'     => false,
				'show_in_admin_bar'     => false,
				'show_in_rest'          => true,
				'rest_base'             => self::POST_TYPE,
				'rest_controller_class' => Epicformbuilder_Services_Form_Page_REST_Controller::class,
				'hierarchical'          => false,
				'has_archive'           => false,
				'capability_type'       => 'page',
				'map_meta_cap'          => true,
				'supports'              => [ 'title', 'editor', 'thumbnail', 'custom-fields', 'revisions' ],
				'rewrite'               => [
					'slug'       => self::REWRITE_SLUG,
					'with_front' => false,
					'feeds'      => false,
					'pages'      => false,
				],
				'query_var'             => self::POST_TYPE,
				'delete_with_user'      => false,
			]
		);

		add_post_type_support( self::POST_TYPE, 'elementor' );
	}

	/**
	 * Flushes the rewrite rules once per plugin version, so the page links
	 * work after an install or an update without a visit to Permalinks.
	 * Runs on `wp_loaded`, after every `init` callback has added its rules
	 * (a flush during `init` would drop the rules added after it), and waits
	 * out cron and AJAX requests for the next normal one.
	 *
	 * @return void
	 */
	public static function maybe_flush_rewrites(): void {
		if ( wp_doing_cron() || wp_doing_ajax() || EPICFORMS_VERSION === get_option( self::REWRITE_OPTION ) ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( self::REWRITE_OPTION, EPICFORMS_VERSION );
	}

	/**
	 * Whether a form page's owner has let search engines index it.
	 *
	 * @param int $post_id The form page's post ID.
	 * @return bool
	 */
	public static function allows_indexing( int $post_id ): bool {
		return '1' === get_post_meta( $post_id, self::META_INDEX, true );
	}

	/**
	 * The form's page: the newest post of the type for that form, in any
	 * status, the trash included.
	 *
	 * @param string $form_uid The form's uid.
	 * @return WP_Post|null
	 */
	public static function find( string $form_uid ): ?WP_Post {
		if ( ! Epicformbuilder_Services_Admin_Features::site_owner() ) {
			return null;
		}

		$posts = get_posts(
			[
				'post_type'        => self::POST_TYPE,
				'post_status'      => [ 'publish', 'future', 'draft', 'pending', 'private', 'trash' ],
				'meta_key'         => self::META_FORM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => $form_uid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'orderby'          => 'ID',
				'order'            => 'DESC',
				'numberposts'      => 1,
				'suppress_filters' => true,
			]
		);

		return $posts[0] ?? null;
	}

	/**
	 * Gives a form its page: creates it, or brings a removed one back
	 * published with the content its owner left in it.
	 *
	 * @param string $form_uid The form's uid.
	 * @return WP_Post|WP_Error
	 */
	public static function enable( string $form_uid ) {
		require_once __DIR__ . '/../../admin/class-epicformbuilder-wordpress-preview.php';
		require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-form-drafts.php';
		require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';

		if ( ! Epicformbuilder_Services_Admin_Features::site_owner() ) {
			return Epicformbuilder_Services_Admin_Features::refusal();
		}

		if ( '' === Epicformbuilder_Wordpress_Preview::sanitize_form_id( $form_uid ) ) {
			return new WP_Error( 'epicforms_invalid_form', __( 'Invalid form.', 'epicforms' ), [ 'status' => 400 ] );
		}

		$draft = ( new Epicformbuilder_Repositories_Form_Drafts( new Epicformbuilder_Factories_Form() ) )->get( $form_uid );

		if ( $draft instanceof Epicformbuilder_Models_No_Form || ! empty( $draft->is_deleted ) ) {
			return new WP_Error( 'epicforms_form_not_found', __( 'Form not found.', 'epicforms' ), [ 'status' => 404 ] );
		}

		$existing = self::find( $form_uid );

		if ( null !== $existing ) {
			if ( 'trash' === $existing->post_status ) {
				wp_untrash_post( $existing->ID );
			}

			if ( 'publish' !== get_post_status( $existing->ID ) ) {
				$updated = wp_update_post(
					[
						'ID'          => $existing->ID,
						'post_status' => 'publish',
					],
					true
				);

				if ( is_wp_error( $updated ) ) {
					return $updated;
				}
			}

			return get_post( $existing->ID );
		}

		$title      = (string) ( $draft->json->title ?? '' );
		$title      = '' !== trim( $title ) ? $title : 'Form';
		$use_editor = Epicformbuilder_Services_Form_Page_Content::elementor_available();

		// wp_insert_post() unslashes what it gets, so slash it or a backslash in the title is lost.
		$id = wp_insert_post(
			wp_slash(
				[
					'post_type'    => self::POST_TYPE,
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_name'    => '' !== sanitize_title( $title ) ? sanitize_title( $title ) : 'form',
					'post_content' => $use_editor
						? Epicformbuilder_Services_Form_Page_Content::shortcode( $form_uid )
						: Epicformbuilder_Services_Form_Page_Content::block_markup( $form_uid ),
					'meta_input'   => [ self::META_FORM => $form_uid ],
				]
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		if ( $use_editor ) {
			Epicformbuilder_Services_Form_Page_Content::seed_elementor( $id, $form_uid );
		}

		return get_post( $id );
	}

	/**
	 * Takes a form's page down by moving it to the trash, where re-enabling
	 * finds it again.
	 *
	 * @param string $form_uid The form's uid.
	 * @return bool False when the page could not be trashed.
	 */
	public static function disable( string $form_uid ): bool {
		$post = self::find( $form_uid );

		if ( null === $post || 'trash' === $post->post_status ) {
			return true;
		}

		return (bool) wp_trash_post( $post->ID );
	}

	/**
	 * Changes the last part of a page's link.
	 *
	 * @param string $form_uid The form's uid.
	 * @param string $slug     The wanted slug.
	 * @return WP_Post|WP_Error The page, carrying the slug WordPress settled on.
	 */
	public static function set_slug( string $form_uid, string $slug ) {
		$post = self::published( $form_uid );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$slug = sanitize_title( $slug );

		if ( '' === $slug ) {
			return new WP_Error( 'epicforms_invalid_slug', __( 'Enter a link ending made of letters, numbers or dashes.', 'epicforms' ), [ 'status' => 400 ] );
		}

		$updated = wp_update_post(
			[
				'ID'        => $post->ID,
				'post_name' => $slug,
			],
			true
		);

		return is_wp_error( $updated ) ? $updated : get_post( $post->ID );
	}

	/**
	 * Lets search engines index a page, or not.
	 *
	 * @param string $form_uid The form's uid.
	 * @param bool   $allow    Whether indexing is allowed.
	 * @return WP_Post|WP_Error
	 */
	public static function set_indexing( string $form_uid, bool $allow ) {
		$post = self::published( $form_uid );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		if ( $allow ) {
			update_post_meta( $post->ID, self::META_INDEX, '1' );
		} else {
			delete_post_meta( $post->ID, self::META_INDEX );
		}

		return $post;
	}

	/**
	 * What the dashboard shows about a form's page.
	 *
	 * @param WP_Post|null $post The form's page, if it has one.
	 * @return array
	 */
	public static function summary( ?WP_Post $post ): array {
		if ( null === $post || 'publish' !== $post->post_status ) {
			return [ 'enabled' => false ];
		}

		$elementor = Epicformbuilder_Services_Form_Page_Content::is_elementor_page( $post->ID );

		return [
			'enabled'       => true,
			'pageId'        => $post->ID,
			'link'          => get_permalink( $post ),
			'slug'          => $post->post_name,
			'allowIndexing' => self::allows_indexing( $post->ID ),
			'editor'        => $elementor ? 'elementor' : 'block',
			'editUrl'       => admin_url( 'post.php?post=' . $post->ID . '&action=' . ( $elementor ? 'elementor' : 'edit' ) ),
		];
	}

	/**
	 * The links of the published pages among some forms, with one query.
	 *
	 * @param string[] $form_uids Form uids.
	 * @return array<string,string> Form uid => permalink.
	 */
	public static function links_for( array $form_uids ): array {
		if ( empty( $form_uids ) || ! Epicformbuilder_Services_Admin_Features::site_owner() ) {
			return [];
		}

		$posts = get_posts(
			[
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'publish',
				'meta_query'       => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					[
						'key'     => self::META_FORM,
						'value'   => array_values( array_map( 'strval', $form_uids ) ),
						'compare' => 'IN',
					],
				],
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'numberposts'      => -1,
				'suppress_filters' => true,
			]
		);

		$links = [];

		foreach ( $posts as $post ) {
			// Oldest first, so the newest page of a form is the one that stays.
			$links[ (string) get_post_meta( $post->ID, self::META_FORM, true ) ] = get_permalink( $post );
		}

		return $links;
	}

	/**
	 * Takes a form's page down when the form is deleted (action
	 * `epicforms_form_deleted`).
	 *
	 * @param string $uid The deleted form's uid.
	 * @return void
	 */
	public static function form_deleted( $uid ): void {
		self::disable( (string) $uid );
	}

	/**
	 * Deletes every form page for good, trash included. The uninstall runs
	 * without the plugin loaded, so this works without the post type.
	 *
	 * @return int How many pages were deleted.
	 */
	public static function delete_all(): int {
		global $wpdb;

		$ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", self::POST_TYPE ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		$deleted = 0;

		foreach ( $ids as $id ) {
			if ( wp_delete_post( (int) $id, true ) ) {
				++$deleted;
			}
		}

		return $deleted;
	}

	/**
	 * A form's page, when it is published.
	 *
	 * @param string $form_uid The form's uid.
	 * @return WP_Post|WP_Error
	 */
	private static function published( string $form_uid ) {
		if ( ! Epicformbuilder_Services_Admin_Features::site_owner() ) {
			return Epicformbuilder_Services_Admin_Features::refusal();
		}

		$post = self::find( $form_uid );

		if ( null === $post || 'publish' !== $post->post_status ) {
			return new WP_Error( 'epicforms_page_not_found', __( 'This form has no page.', 'epicforms' ), [ 'status' => 404 ] );
		}

		return $post;
	}

	/**
	 * Keeps a page from taking a reserved slug (filter `wp_unique_post_slug`).
	 *
	 * @param string $slug          The slug WordPress settled on.
	 * @param int    $post_id       The post's ID.
	 * @param string $post_status   The post's status.
	 * @param string $post_type     The post's type.
	 * @param int    $post_parent   The post's parent ID.
	 * @param string $original_slug The slug that was asked for.
	 * @return string
	 */
	public static function reserve_slugs( $slug, $post_id, $post_status, $post_type, $post_parent, $original_slug ): string {
		unset( $original_slug );

		if ( self::POST_TYPE !== $post_type || ! in_array( $slug, self::RESERVED_SLUGS, true ) ) {
			return $slug;
		}

		// Back through WordPress, so a taken `preview-2` becomes `preview-3`.
		return wp_unique_post_slug( $slug . '-2', $post_id, $post_status, $post_type, $post_parent );
	}

	/**
	 * Keeps a trashed page's slug (filter `wp_unique_post_slug`). WordPress
	 * renames a post it trashes to `<slug>__trashed` so another post can take
	 * the slug; a form page's link may be printed on a QR code, so while the
	 * page is in the trash its slug stays taken, and turning the page back on
	 * gives it the same link.
	 *
	 * @param string $slug          The slug WordPress settled on.
	 * @param int    $post_id       The post's ID.
	 * @param string $post_status   The post's status.
	 * @param string $post_type     The post's type.
	 * @param int    $post_parent   The post's parent ID.
	 * @param string $original_slug The slug that was asked for.
	 * @return string
	 */
	public static function keep_trashed_slug( $slug, $post_id, $post_status, $post_type, $post_parent, $original_slug ): string {
		unset( $post_parent, $original_slug );

		$slug = (string) $slug;

		if ( self::POST_TYPE !== $post_type || 'trash' !== $post_status || ! str_ends_with( $slug, '__trashed' ) ) {
			return $slug;
		}

		$desired = (string) get_post_meta( (int) $post_id, '_wp_desired_post_slug', true );

		return '' !== $desired ? $desired : substr( $slug, 0, -strlen( '__trashed' ) );
	}
}
