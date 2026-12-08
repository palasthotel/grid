<?php
/**
 * @author Palasthotel <rezeption@palasthotel.de>
 * @copyright Copyright (c) 2014, Palasthotel
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * @package Palasthotel\Grid
 */

class grid_rss_box extends grid_list_box {
	/**
	 * Where SimplePie caches feeds. Defaults to a directory below the system temp dir;
	 * integrations can point it somewhere else.
	 *
	 * @var string|null
	 */
	public static $CACHE_DIR = null;

	/**
	 * @var SimplePie|null the feed of the last build()
	 */
	public $feed = null;

	public static function cacheDir() {
		$dir = self::$CACHE_DIR ?: rtrim( sys_get_temp_dir(), "/" ) . "/grid-rss-cache";
		if ( ! is_dir( $dir ) ) {
			mkdir( $dir, 0700, true );
		}
		return $dir;
	}

	public function __construct() {
		parent::__construct();
		$this->content->url      = "";
		$this->content->numItems = 15;
		$this->content->offset   = 0;
	}

	public function type() {
		return 'rss';
	}

	public function build( $editmode ) {
		if ( isset( $this->content->url ) && $this->content->url != "" ) {
			$pie = new SimplePie();
			$pie->set_cache_location( self::cacheDir() );

			$pie->set_feed_url( $this->content->url );
			$pie->set_item_limit( $this->content->numItems );

			$pie->init();
			$this->feed = $pie;

			$start = ( ! empty( $this->content->offset ) ) ? $this->content->offset : 0;
			$end   = $this->content->numItems;

			$i     = $this->content->numItems;
			$items = array();

			foreach ( $pie->get_items( $start, $end ) as $item ) {

				$_item = new grid_rss_box_item( $item );

				if ( $i == 0 ) {
					$_item->addClass( "grid-rss-item-first" );
				}
				if ( $i == $this->content->numItems - 1 ) {
					$_item->addClass( "grid-rss-item-last" );
				}

				$items[] = $_item;

				/*
				 * stop it on max items
				 */
				$i --;
				if ( $i < 0 ) {
					break;
				}

			}

			return $items;
		}

		return (string)t( "RSS Feed" );

	}

	public function contentStructure() {
		return array(
			array(
				'key'   => 'url',
				'label' => t( 'RSS-URL' ),
				'type'  => 'text',
			),
			array(
				'key'   => 'numItems',
				'label' => t( 'Number of items to show' ),
				'type'  => 'number',
			),
			array(
				'key'   => 'offset',
				'label' => t( 'Offset' ),
				'type'  => 'number',
			),
		);
	}

}

class grid_rss_box_item {

	/**
	 * URL schemes getSafePermalink(), getEnclosureUrl() and safeUrl() let through.
	 */
	const SAFE_URL_SCHEMES = array( 'http', 'https' );

	private $raw;
	private $classes;

	/**
	 * grid_rss_box_item constructor.
	 *
	 * @param \SimplePie\Item $raw
	 */
	function __construct( $raw ) {
		$this->raw     = $raw;
		$this->classes = array(
			"grid-rss-item",
		);
	}

	/**
	 * @return \SimplePie\Item
	 */
	public function getRaw(){
		return $this->raw;
	}

	public function addClass( $class ) {
		$this->classes[] = $class;
	}

	/**
	 * @return array
	 */
	public function getClasses() {
		return $this->classes;
	}

	/**
	 * The title as SimplePie returns it: sanitized HTML, not escaped for output.
	 *
	 * @return string '' if the item has no title
	 */
	public function getTitle() {
		return (string) $this->raw->get_title();
	}

	/**
	 * The description as SimplePie returns it: sanitized HTML, not escaped for output.
	 *
	 * @return string '' if the item has no description
	 */
	public function getDescription() {
		return (string) $this->raw->get_description();
	}

	/**
	 * @param string $format
	 *
	 * @return string '' if the item has no (parsable) date
	 */
	public function getDate( $format ) {
		return (string) $this->raw->get_date( $format );
	}

	/**
	 * The permalink as SimplePie returns it (HTML-encoded, any scheme).
	 *
	 * @return string '' if the item has no link
	 */
	public function getPermalink() {
		return (string) $this->raw->get_permalink();
	}

	/**
	 * The title as plain text (tags stripped, entities decoded). Escape it for output.
	 */
	public function getTitleText(): string {
		return self::plainText( $this->raw->get_title() );
	}

	/**
	 * The description as plain text (tags stripped, entities decoded). Escape it for output.
	 */
	public function getDescriptionText(): string {
		return self::plainText( $this->raw->get_description() );
	}

	/**
	 * The permalink if it is an http(s) URL, otherwise ''. Decoded - escape it for output.
	 */
	public function getSafePermalink(): string {
		return self::safeUrl( $this->raw->get_permalink() );
	}

	/**
	 * The link of the first enclosure if it is an http(s) URL, otherwise ''
	 * (also when the item has no enclosure). Decoded - escape it for output.
	 */
	public function getEnclosureUrl(): string {
		$enclosure = $this->raw->get_enclosure();
		if ( $enclosure === null ) {
			return '';
		}
		return self::safeUrl( $enclosure->get_link() );
	}

	/**
	 * Turns (SimplePie-sanitized) HTML into plain text: tags stripped, entities decoded.
	 * The result is not safe for HTML output, escape it.
	 */
	public static function plainText( ?string $html ): string {
		if ( $html === null || $html === '' ) {
			return '';
		}
		$text = html_entity_decode( strip_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $text ) ?? $text );
	}

	/**
	 * Returns the (entity-decoded) URL if its scheme is http or https, otherwise ''.
	 * The result is not escaped, use htmlspecialchars() for output.
	 */
	public static function safeUrl( ?string $url ): string {
		if ( $url === null ) {
			return '';
		}
		$url = trim( html_entity_decode( $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( $url === '' || preg_match( '/[\x00-\x1F\x7F]/', $url ) ) {
			return '';
		}
		$scheme = parse_url( $url, PHP_URL_SCHEME );
		if ( ! is_string( $scheme ) || ! in_array( strtolower( $scheme ), self::SAFE_URL_SCHEMES, true ) ) {
			return '';
		}
		return $url;
	}

}
