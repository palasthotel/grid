<?php

namespace Palasthotel\Grid\Tests;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../components/grid_list_box.php';
require_once __DIR__ . '/../components/grid_rss_box.php';

class RssBoxTest extends TestCase {

	/**
	 * Parses an inline feed without network access or cache.
	 *
	 * @return \grid_rss_box_item[]
	 */
	private function items( string $xml ): array {
		$pie = new \SimplePie\SimplePie();
		$pie->enable_cache( false );
		$pie->set_raw_data( $xml );
		$this->assertTrue( $pie->init(), (string) $pie->error() );
		return array_map(
			static fn( $item ) => new \grid_rss_box_item( $item ),
			$pie->get_items()
		);
	}

	private function rss( string $items ): string {
		return '<?xml version="1.0" encoding="UTF-8"?>'
			. '<rss version="2.0"><channel><title>Feed</title><link>https://example.org/</link>'
			. '<description>Test feed</description>' . $items . '</channel></rss>';
	}

	private function render( array $items ): string {
		$box = new \grid_rss_box();
		$box->title = 'Box title';
		$box->titleurl = 'https://example.org/?a=1&b="2"';
		$render = function ( $content ) {
			ob_start();
			include __DIR__ . '/../templates/components/grid-box-rss.tpl.php';
			return ob_get_clean();
		};
		return $render->call( $box, $items );
	}

	public function test_getters_return_strings_for_an_empty_item() {
		$items = $this->items( $this->rss( '<item><guid isPermaLink="false">x</guid></item>' ) );
		$this->assertCount( 1, $items );
		$item = $items[0];

		$this->assertSame( '', $item->getTitle() );
		$this->assertSame( '', $item->getDescription() );
		$this->assertSame( '', $item->getDate( 'd.m.Y' ) );
		$this->assertSame( '', $item->getPermalink() );
		$this->assertSame( '', $item->getTitleText() );
		$this->assertSame( '', $item->getDescriptionText() );
		$this->assertSame( '', $item->getSafePermalink() );
		$this->assertSame( '', $item->getEnclosureUrl() );
		$this->assertSame( array( 'grid-rss-item' ), $item->getClasses() );
	}

	public function test_existing_getters_keep_their_values() {
		$item = $this->items( $this->rss(
			'<item><title>Tom &amp; Jerry</title><link>https://example.org/a?x=1&amp;y=2</link>'
			. '<description>&lt;p&gt;Hello &lt;b&gt;world&lt;/b&gt;&lt;/p&gt;</description>'
			. '<pubDate>Tue, 08 Dec 2026 10:15:00 +0000</pubDate></item>'
		) )[0];

		$this->assertSame( 'Tom &amp; Jerry', $item->getTitle() );
		$this->assertSame( '<p>Hello <b>world</b></p>', $item->getDescription() );
		$this->assertSame( '08.12.2026', $item->getDate( 'd.m.Y' ) );
		$this->assertSame( 'https://example.org/a?x=1&amp;y=2', $item->getPermalink() );

		$this->assertSame( 'Tom & Jerry', $item->getTitleText() );
		$this->assertSame( 'Hello world', $item->getDescriptionText() );
		$this->assertSame( 'https://example.org/a?x=1&y=2', $item->getSafePermalink() );
	}

	public function test_enclosure_url() {
		$items = $this->items( $this->rss(
			'<item><title>a</title><enclosure url="https://cdn.example.org/a.mp3" length="1" type="audio/mpeg"/>'
			. '<enclosure url="https://cdn.example.org/b.mp3" length="1" type="audio/mpeg"/></item>'
			. '<item><title>b</title><enclosure url="javascript:alert(1)" length="1" type="audio/mpeg"/></item>'
			. '<item><title>c</title></item>'
		) );

		$this->assertSame( 'https://cdn.example.org/a.mp3', $items[0]->getEnclosureUrl() );
		$this->assertSame( '', $items[1]->getEnclosureUrl() );
		$this->assertSame( '', $items[2]->getEnclosureUrl() );
	}

	public function test_enclosure_url_from_atom() {
		$item = $this->items(
			'<?xml version="1.0" encoding="UTF-8"?><feed xmlns="http://www.w3.org/2005/Atom">'
			. '<title>Feed</title><id>urn:feed</id><updated>2026-12-08T10:00:00Z</updated>'
			. '<entry><title>a</title><id>urn:a</id><updated>2026-12-08T10:00:00Z</updated>'
			. '<link rel="alternate" href="https://example.org/a"/>'
			. '<link rel="enclosure" href="https://cdn.example.org/a.jpg" type="image/jpeg" length="1"/></entry></feed>'
		)[0];

		$this->assertSame( 'https://example.org/a', $item->getSafePermalink() );
		$this->assertSame( 'https://cdn.example.org/a.jpg', $item->getEnclosureUrl() );
	}

	public static function urls(): array {
		return array(
			'http'              => array( 'http://example.org/', 'http://example.org/' ),
			'https'             => array( 'https://example.org/a?b=1', 'https://example.org/a?b=1' ),
			'upper case scheme' => array( 'HTTPS://example.org/', 'HTTPS://example.org/' ),
			'entities decoded'  => array( 'https://example.org/?a=1&amp;b=2', 'https://example.org/?a=1&b=2' ),
			'trimmed'           => array( '  https://example.org/ ', 'https://example.org/' ),
			'javascript'        => array( 'javascript:alert(1)', '' ),
			'encoded javascript' => array( 'javascript&#58;alert(1)', '' ),
			'JavaScript'        => array( 'JaVaScRiPt:alert(1)', '' ),
			'data'              => array( 'data:text/html;base64,PHNjcmlwdD4=', '' ),
			'vbscript'          => array( 'vbscript:msgbox', '' ),
			'control character' => array( "java\tscript:alert(1)", '' ),
			'newline in http'   => array( "https://example.org/\n", 'https://example.org/' ),
			'relative'          => array( '/path', '' ),
			'protocol relative' => array( '//example.org/', '' ),
			'mailto'            => array( 'mailto:a@example.org', '' ),
			'empty'             => array( '', '' ),
			'null'              => array( null, '' ),
		);
	}

	/**
	 * @dataProvider urls
	 */
	#[\PHPUnit\Framework\Attributes\DataProvider( 'urls' )]
	public function test_safe_url( ?string $url, string $expected ) {
		$this->assertSame( $expected, \grid_rss_box_item::safeUrl( $url ) );
	}

	public function test_unsafe_permalinks_are_dropped() {
		$item = $this->items( $this->rss(
			'<item><title>x</title><link>javascript:alert(document.cookie)</link></item>'
		) )[0];

		$this->assertSame( '', $item->getSafePermalink() );
	}

	public function test_template_escapes_feed_data() {
		$items = $this->items( $this->rss(
			'<item><title>&lt;img src=x onerror=alert(1)&gt;Evil &amp;lt;b&amp;gt;</title>'
			. '<link>javascript:alert(1)</link>'
			. '<description><![CDATA[<p onclick="alert(2)">Text <script>alert(3)</script>&quot;q&quot;</p>]]></description></item>'
			. '<item><title>Good</title><link>https://example.org/a?x=1&amp;y=2</link><description>ok</description></item>'
		) );

		$html = $this->render( $items );

		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( '<p', $html );
		$this->assertStringNotContainsString( 'javascript:', $html );
		$this->assertStringNotContainsString( 'onclick', $html );
		// a text title is shown as text, never parsed as markup
		$this->assertStringContainsString( '&lt;img src=x onerror=alert(1)&gt;Evil &amp;lt;b&amp;gt;', $html );
		$this->assertStringContainsString( '&quot;q&quot;', $html );
		$this->assertStringContainsString( '<li class="grid-rss-item"><a>', $html );
		$this->assertStringContainsString( '<a href="https://example.org/a?x=1&amp;y=2">', $html );
		$this->assertStringContainsString( 'href="https://example.org/?a=1&amp;b=&quot;2&quot;"', $html );
		$this->assertStringContainsString( '>Box title</a>', $html );
	}
}
