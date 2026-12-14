<?php
/**
 * Front-end: display rules, markup output and asset loading.
 *
 * @package Spluggy
 */

defined( 'ABSPATH' ) || exit;

class Topnote_Frontend {

	/** @var array[] Applicable bars: id => array( config, revision ). */
	private static $bars = array();
	/** @var int[] IDs already printed. */
	private static $printed = array();
	/** @var bool */
	private static $preview = false;

	public static function init() {
		if ( is_admin() ) {
			return;
		}
		add_action( 'wp', array( __CLASS__, 'collect' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_body_open', array( __CLASS__, 'print_top' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'print_rest' ), 5 );
	}

	/* ---------------------------------------------------------------- rules */

	public static function current_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$path = (string) strtok( $uri, '?' );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $home && '/' !== $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) - 1 );
		}
		return strtolower( trim( rawurldecode( $path ), '/' ) );
	}

	private static function path_matches( $list ) {
		$cur = self::current_path();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $list ) as $raw ) {
			$raw = trim( $raw );
			if ( '' === $raw ) {
				continue;
			}
			$pattern = trim( strtolower( $raw ), '/' );
			$re = '#^' . str_replace( '\*', '.*', preg_quote( $pattern, '#' ) ) . '$#';
			if ( preg_match( $re, $cur ) ) {
				return true;
			}
		}
		return false;
	}

	private static function ids( $csv ) {
		return array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $csv ) ) );
	}

	/**
	 * Display rules. Logic: "Show on" options are combined with OR; any exclusion wins;
	 * visitor rules (logged-in state, roles) are combined with the location result using AND.
	 */
	public static function matches( $c ) {
		$logged = is_user_logged_in();
		if ( 'in' === $c['login'] && ! $logged ) {
			return false;
		}
		if ( 'out' === $c['login'] && $logged ) {
			return false;
		}
		if ( ! empty( $c['roles'] ) ) {
			if ( ! $logged ) {
				return false;
			}
			$user = wp_get_current_user();
			if ( ! array_intersect( (array) $c['roles'], (array) $user->roles ) ) {
				return false;
			}
		}
		$qid = is_singular() ? (int) get_queried_object_id() : 0;
		if ( $qid && in_array( $qid, self::ids( $c['exclude_ids'] ), true ) ) {
			return false;
		}
		if ( '' !== $c['exclude_paths'] && self::path_matches( $c['exclude_paths'] ) ) {
			return false;
		}
		switch ( $c['show_on'] ) {
			case 'home':
				return is_front_page();
			case 'selected':
				if ( $qid && in_array( $qid, self::ids( $c['include_ids'] ), true ) ) {
					return true;
				}
				if ( $qid && ! empty( $c['post_types'] ) && in_array( get_post_type( $qid ), (array) $c['post_types'], true ) ) {
					return true;
				}
				return '' !== $c['include_paths'] && self::path_matches( $c['include_paths'] );
			default:
				return true;
		}
	}

	public static function collect() {
		$preview_id = 0;
		if ( isset( $_GET['topnote_preview'], $_GET['topnote_nonce'] ) && is_scalar( $_GET['topnote_preview'] ) && is_string( $_GET['topnote_nonce'] ) && current_user_can( apply_filters( 'topnote_capability', 'manage_options' ) ) ) {
			$preview_id = absint( $_GET['topnote_preview'] );
			$nonce      = sanitize_text_field( wp_unslash( $_GET['topnote_nonce'] ) );
			if ( ! wp_verify_nonce( $nonce, 'topnote_preview_' . $preview_id ) ) {
				$preview_id = 0;
			}
		}
		if ( $preview_id && Topnote_Config::CPT === get_post_type( $preview_id ) ) {
			self::$preview = true;
			self::$bars[ $preview_id ] = array( Topnote_Config::get( $preview_id ), (int) get_post_modified_time( 'U', true, $preview_id ) );
			if ( ! Topnote_Settings::state( 'viewed' ) ) {
				Topnote_Settings::set_state( 'viewed', true );
			}
			return;
		}
		$ids = get_posts(
			array(
				'post_type'      => Topnote_Config::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $ids as $id ) {
			$c = Topnote_Config::get( $id );
			if ( 'active' !== Topnote_Config::status( $c ) || ! self::matches( $c ) ) {
				continue;
			}
			if ( 'notification' === $c['type'] && $c['countdown_on'] && 'hide_bar' === $c['countdown_action'] ) {
				$end = Topnote_Config::ts( $c['countdown_end'] );
				if ( $end && time() >= $end ) {
					continue;
				}
			}
			self::$bars[ $id ] = array( $c, (int) get_post_modified_time( 'U', true, $id ) );
		}
	}

	/* --------------------------------------------------------------- assets */

	public static function assets() {
		if ( empty( self::$bars ) ) {
			return;
		}
		$st = Topnote_Settings::get();
		wp_enqueue_style( 'topnote-frontend', TOPNOTE_URL . 'assets/css/frontend.css', array(), TOPNOTE_VERSION );
		$t = (int) $st['bp_tablet'];
		$m = (int) $st['bp_mobile'];
		$css  = '@media (min-width:' . ( $t + 1 ) . 'px){.topnote--no-desktop{display:none!important}}';
		$css .= '@media (min-width:' . ( $m + 1 ) . 'px) and (max-width:' . $t . 'px){.topnote--no-tablet{display:none!important}}';
		$css .= '@media (max-width:' . $m . 'px){.topnote--no-mobile{display:none!important}}';
		wp_add_inline_style( 'topnote-frontend', $css );

		// Gate scripted display rules before the body is rendered.
		wp_register_script( 'topnote-display', false, array(), TOPNOTE_VERSION, false );
		wp_enqueue_script( 'topnote-display' );
		wp_add_inline_script( 'topnote-display', 'document.documentElement.classList.add("topnote-js");' );

		wp_register_script( 'topnote-frontend', TOPNOTE_URL . 'assets/js/frontend.js', array(), TOPNOTE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		$sticky = array();
		foreach ( self::$bars as $id => $row ) {
			$c = $row[0];
			if ( 'sticky' !== $c['type'] ) {
				continue;
			}
			$sticky[] = array(
				'id'         => (int) $id,
				'selector'   => $c['st_selector'],
				'distance'   => (int) $c['st_distance'],
				'transition' => $c['st_transition'],
				'duration'   => (int) $c['st_duration'],
				'colors'     => (bool) $c['st_colors'],
				'bg'         => self::rgba( $c['st_bg'], $c['st_opacity'] ),
				'text'       => $c['st_text'],
				'link'       => $c['st_link'],
				'z'          => (int) $c['z_index'],
				'hide'       => (bool) $c['st_hide_on_scroll'],
				'desktop'    => (bool) $c['dev_desktop'],
				'tablet'     => (bool) $c['dev_tablet'],
				'mobile'     => (bool) $c['dev_mobile'],
			);
		}
		$data = array(
			'preview' => self::$preview,
			'bp'      => array( 'tablet' => $t, 'mobile' => $m ),
			'sticky'  => $sticky,
		);
		wp_add_inline_script( 'topnote-frontend', 'window.TopnoteData=' . wp_json_encode( $data ) . ';', 'before' );
		wp_enqueue_script( 'topnote-frontend' );
	}

	public static function rgba( $hex, $opacity ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return '';
		}
		return sprintf( 'rgba(%d,%d,%d,%s)', hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ), round( max( 0, min( 100, (int) $opacity ) ) / 100, 2 ) );
	}

	/* --------------------------------------------------------------- markup */

	public static function print_top() {
		foreach ( self::$bars as $id => $row ) {
			if ( 'notification' === $row[0]['type'] && 'top' === $row[0]['pos'] ) {
				self::render( $id, $row[0], $row[1] );
			}
		}
	}

	public static function print_rest() {
		foreach ( self::$bars as $id => $row ) {
			if ( 'notification' === $row[0]['type'] ) {
				self::render( $id, $row[0], $row[1] );
			}
		}
	}

	private static function style_vars( $c ) {
		$v = array(
			'--tn-bg'       => $c['use_gradient'] ? 'linear-gradient(90deg,' . $c['bg_color'] . ',' . $c['bg_color2'] . ')' : $c['bg_color'],
			'--tn-text'     => $c['text_color'],
			'--tn-btn-bg'   => $c['btn_bg'],
			'--tn-btn-text' => $c['btn_text_color'],
			'--tn-radius'   => (int) $c['btn_radius'] . 'px',
			'--tn-fs'       => (int) $c['font_size'] . 'px',
			'--tn-fw'       => (int) $c['font_weight'],
			'--tn-py'       => (int) $c['padding_y'] . 'px',
			'--tn-maxw'     => $c['max_width'] ? (int) $c['max_width'] . 'px' : '100%',
			'--tn-border'   => $c['border_color'],
			'--tn-bw'       => (int) $c['border_width'] . 'px',
			'--tn-z'        => (int) $c['z_index'],
			'--tn-align'    => 'left' === $c['text_align'] ? 'flex-start' : ( 'right' === $c['text_align'] ? 'flex-end' : 'center' ),
		);
		if ( '' !== $c['bg_image'] ) {
			$v['--tn-img'] = 'url("' . str_replace( array( '"', '\\', ')' ), array( '%22', '', '%29' ), $c['bg_image'] ) . '")';
		}
		$s = '';
		foreach ( $v as $k => $val ) {
			$s .= $k . ':' . $val . ';';
		}
		return $s;
	}

	private static function render( $id, $c, $rev ) {
		if ( in_array( $id, self::$printed, true ) ) {
			return;
		}
		self::$printed[] = $id;

		$classes = array( 'topnote', 'topnote--notification', 'topnote--' . $c['pos'], 'topnote--' . $c['pos_mode'], 'topnote-id-' . (int) $id );
		if ( ! $c['dev_desktop'] ) {
			$classes[] = 'topnote--no-desktop';
		}
		if ( ! $c['dev_tablet'] ) {
			$classes[] = 'topnote--no-tablet';
		}
		if ( ! $c['dev_mobile'] ) {
			$classes[] = 'topnote--no-mobile';
		}
		if ( $c['btn_animate'] ) {
			$classes[] = 'topnote--pulse';
		}
		if ( $c['shadow'] ) {
			$classes[] = 'topnote--shadow';
		}
		$gate = ! self::$preview && ( $c['delay'] > 0 || $c['scroll_pct'] > 0 || 'always' !== $c['frequency'] );
		if ( $gate ) {
			$classes[] = 'topnote--pending';
		}

		$msgs = array( $c['message'] );
		if ( '' !== $c['extra_messages'] ) {
			$msgs = array_merge( $msgs, explode( "\n", $c['extra_messages'] ) );
		}
		$end = ( $c['countdown_on'] && $c['countdown_end'] ) ? Topnote_Config::ts( $c['countdown_end'] ) : 0;

		printf(
			'<div id="topnote-%1$d" class="%2$s" role="region" aria-label="%3$s" style="%4$s" data-id="%1$d" data-pos="%5$s" data-mode="%6$s" data-delay="%7$d" data-scroll="%8$d" data-autoclose="%9$d" data-freq="%10$s" data-days="%11$d" data-rev="%12$d" data-reopen="%13$d" data-rotate="%14$d" data-gate="%15$d">',
			(int) $id,
			esc_attr( implode( ' ', $classes ) ),
			esc_attr__( 'Announcement', 'spluggy-notification-bar' ),
			esc_attr( self::style_vars( $c ) ),
			esc_attr( $c['pos'] ),
			esc_attr( $c['pos_mode'] ),
			(int) $c['delay'],
			(int) $c['scroll_pct'],
			(int) $c['auto_close'],
			esc_attr( $c['frequency'] ),
			(int) $c['freq_days'],
			(int) $rev,
			$c['reopen'] ? 1 : 0,
			(int) $c['rotate_secs'],
			$gate ? 1 : 0
		);
		echo '<div class="topnote__inner">';

		if ( 'none' !== $c['icon'] && '' !== $c['icon'] ) {
			echo '<span class="topnote__icon">' . Topnote_Config::icon_svg( $c['icon'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from a fixed map.
		}
		if ( '' !== $c['emoji'] ) {
			echo '<span class="topnote__emoji" aria-hidden="true">' . esc_html( $c['emoji'] ) . '</span>';
		}

		echo '<div class="topnote__msgs">';
		foreach ( $msgs as $i => $m ) {
			$m = wp_kses( $m, Topnote_Config::allowed_html(), array( 'http', 'https', 'mailto', 'tel' ) );
			if ( $c['use_shortcodes'] ) {
				$m = do_shortcode( $m );
			}
			printf( '<span class="topnote__msg"%s>%s</span>', $i > 0 ? ' hidden' : '', $m ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized with wp_kses above.
		}
		echo '</div>';

		if ( $end ) {
			printf(
				'<span class="topnote__countdown" role="timer" aria-live="off" data-end="%1$d" data-action="%2$s"><span class="topnote__cd-label">%3$s</span> <span class="topnote__cd-time"></span></span>',
				(int) $end,
				esc_attr( $c['countdown_action'] ),
				esc_html( $c['countdown_label'] )
			);
		}

		echo '<span class="topnote__actions">';
		if ( '' !== $c['coupon_code'] ) {
			printf(
				'<button type="button" class="topnote__coupon" data-code="%1$s" data-copied="%2$s"><span class="topnote__coupon-code">%1$s</span> <span class="topnote__coupon-label">%3$s</span></button>',
				esc_attr( $c['coupon_code'] ),
				esc_attr__( 'Copied!', 'spluggy-notification-bar' ),
				esc_html( $c['coupon_label'] )
			);
		}
		if ( '' !== $c['btn_text'] && '' !== $c['btn_url'] ) {
			printf(
				'<a class="topnote__btn" href="%1$s"%2$s>%3$s</a>',
				esc_url( $c['btn_url'] ),
				$c['btn_newtab'] ? ' target="_blank" rel="noopener noreferrer"' : '',
				esc_html( $c['btn_text'] )
			);
		}
		if ( '' !== $c['link_text'] && '' !== $c['link_url'] ) {
			printf( '<a class="topnote__link" href="%s">%s</a>', esc_url( $c['link_url'] ), esc_html( $c['link_text'] ) );
		}
		echo '</span></div>';

		if ( $c['close_button'] ) {
			printf(
				'<button type="button" class="topnote__close" aria-label="%s"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M6.4 5 5 6.4 10.6 12 5 17.6 6.4 19l5.6-5.6 5.6 5.6 1.4-1.4-5.6-5.6L19 6.4 17.6 5 12 10.6z"/></svg></button>',
				esc_attr__( 'Close announcement', 'spluggy-notification-bar' )
			);
		}
		echo '</div>';
		if ( $c['close_button'] && $c['reopen'] ) {
			printf(
				'<button type="button" class="topnote__reopen topnote__reopen--%1$s" data-for="%2$d" aria-label="%3$s" hidden style="--tn-bg:%4$s;--tn-text:%5$s;--tn-z:%6$d">%7$s</button>',
				esc_attr( $c['pos'] ),
				(int) $id,
				esc_attr__( 'Show announcement', 'spluggy-notification-bar' ),
				esc_attr( $c['bg_color'] ),
				esc_attr( $c['text_color'] ),
				(int) $c['z_index'],
				'<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M3 9v6h3l6 4V5L6 9H3zm13 .5v5a3 3 0 0 0 0-5z"/></svg>'
			);
		}
	}
}
