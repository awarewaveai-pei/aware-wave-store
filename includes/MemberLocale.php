<?php
/**
 * The member's language (1.6.7, FALANG-PLAN F6). Mail to a member is written in the language they use the site in, and
 * its link lands on that language's pages -- also when staff send it from wp-admin, where the request speaks the staff
 * member's language. Kept in user meta aware_wave_locale, written on registration and on each front-end login; empty =
 * the site default. Own meta, not WordPress's `locale` user field: that one is also the wp-admin language of staff who
 * log in on an /en/ page.
 *
 * @package AwareWave\Store
 */

namespace AwareWave\Store;

final class MemberLocale {

	const META = 'aware_wave_locale';

	public static function register(): void {
		// Priority 5: before EmailVerification::onRegister (10) mails the first link.
		add_action( 'user_register', array( self::class, 'remember' ), 5 );
		add_action( 'wp_login', array( self::class, 'rememberLogin' ), 10, 2 );
	}

	/** Stores the language of the current front-end request; wp-admin, cron and WP-CLI speak someone else's. */
	public static function remember( $userId ): void {
		$userId = (int) $userId;
		if ( $userId < 1 || is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		$locale = determine_locale();
		if ( $locale !== '' && (string) get_user_meta( $userId, self::META, true ) !== $locale ) {
			update_user_meta( $userId, self::META, $locale );
		}
	}

	public static function rememberLogin( $login, $user ): void {
		if ( is_object( $user ) && isset( $user->ID ) ) {
			self::remember( (int) $user->ID );
		}
	}

	/**
	 * Runs $write in the member's language and hands it that language's home URL; returns what $write returns.
	 * The member's own front-end request counts as their language now (they may have switched since they logged in).
	 */
	public static function speak( int $userId, callable $write ) {
		if ( get_current_user_id() === $userId ) {
			self::remember( $userId );
		}
		$locale   = (string) get_user_meta( $userId, self::META, true );
		$switched = $locale !== '' && switch_to_locale( $locale );
		try {
			return $write( self::homeUrl( $locale ) );
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * My Account in the language the member is on, for redirects after a member action. Front-end handlers must run on
	 * 'wp' or later: Falang adds its page_link translation on parse_request (falang 1.4.9 class-falang-public.php:202),
	 * so at 'init' this is the default-language page. An admin-post form goes back to the page it was posted from.
	 */
	public static function accountUrl(): string {
		if ( is_admin() ) {
			$from = wp_get_referer();
			if ( is_string( $from ) && $from !== '' && wp_validate_redirect( $from, '' ) !== '' ) {
				return $from;
			}
		}
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
	}

	/** The home URL of a language by Falang's slug rule (Language_Switcher::get_home_url); home_url('/') otherwise. */
	public static function homeUrl( string $locale ): string {
		// FALANG() is a bare global (falang 1.4.9 includes/api.php:175); any API gap falls back to home_url, never a fatal mid-mail.
		$core  = function_exists( 'FALANG' ) ? FALANG() : null;
		$model = is_object( $core ) && method_exists( $core, 'get_model' ) ? $core->get_model() : null;
		if ( $locale !== '' && is_object( $model )
			&& method_exists( $model, 'get_language_by_locale' ) && method_exists( $model, 'get_default_locale' ) && method_exists( $model, 'get_option' ) ) {
			$language = $model->get_language_by_locale( $locale );
			if ( $language ) {
				return self::falangHome(
					// The raw home option: home_url() already carries this request's language; get_site_url() (which Falang's
					// own switcher uses) is the WordPress folder, not the public home, on sites that differ.
					trailingslashit( (string) get_option( 'home' ) ),
					(string) $language->slug,
					$locale === $model->get_default_locale(),
					(bool) $model->get_option( 'show_slug' ),
					(bool) get_option( 'permalink_structure' )
				);
			}
		}
		return home_url( '/' );
	}

	public static function falangHome( string $siteUrl, string $slug, bool $isDefault, bool $showSlug, bool $pretty ): string {
		if ( $isDefault && ! $showSlug ) {
			return $siteUrl;
		}
		return $pretty ? $siteUrl . $slug . '/' : $siteUrl . ( strpos( $siteUrl, '?' ) === false ? '?' : '&' ) . 'lang=' . rawurlencode( $slug );
	}
}
