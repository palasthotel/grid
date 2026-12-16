<?php

namespace Palasthotel\Grid\Tests;

use Palasthotel\Grid\Editor;
use Palasthotel\Grid\ReuseBoxEditor;
use Palasthotel\Grid\ReuseContainerEditor;
use Palasthotel\Grid\Storage;
use PHPUnit\Framework\TestCase;

class EditorCssTest extends TestCase {

	private function editor(): Editor {
		return new Editor( new Storage( new RecordingQuery(), new NullHook(), 'test' ), '', new NullHook() );
	}

	public function test_rtl_css_always_follows_the_backend_css() {
		// Drupal passes 'ltr' or 'rtl', other integrations pass nothing
		foreach ( array( array(), array( false ), array( true ), array( 'ltr' ), array( 'rtl' ) ) as $args ) {
			$this->assertSame(
				array( 'css/grid-backend.css', 'css/rtl.css' ),
				$this->editor()->getEditorCSS( ...$args ),
				var_export( $args, true )
			);
		}
	}

	public function test_absolute_paths_keep_the_order() {
		$css = $this->editor()->getEditorCSS( false, true );

		$this->assertCount( 2, $css );
		$this->assertStringEndsWith( 'css/grid-backend.css', $css[0] );
		$this->assertStringEndsWith( 'css/rtl.css', $css[1] );
		$this->assertNotSame( $this->editor()->getEditorCSS(), $css );
	}

	public function test_reuse_editors_load_the_same_css() {
		$editor = $this->editor();
		$box    = new ReuseBoxEditor( $editor );
		$cont   = new ReuseContainerEditor( $editor );

		foreach ( array( false, true ) as $absolute ) {
			$expected = $editor->getEditorCSS( false, $absolute );
			$this->assertSame( $expected, $box->getCSS( $absolute ), 'box ' . var_export( $absolute, true ) );
			$this->assertSame( $expected, $cont->getCSS( $absolute ), 'container ' . var_export( $absolute, true ) );
		}
		$this->assertSame( $editor->getEditorCSS(), $box->getCSS() );
		$this->assertSame( $editor->getEditorCSS(), $cont->getCSS() );
	}

	/** rtl.css is loaded on LTR pages too, an unscoped rule would mirror those. */
	public function test_every_rtl_rule_is_scoped_to_an_rtl_document() {
		$css = preg_replace( '~/\*.*?\*/~s', '', file_get_contents( __DIR__ . '/../css/rtl.css' ) );
		preg_match_all( '~([^{}]+)\{~', $css, $matches );

		$this->assertNotEmpty( $matches[1] );
		foreach ( $matches[1] as $selectors ) {
			foreach ( explode( ',', $selectors ) as $selector ) {
				$this->assertStringStartsWith( '[dir="rtl"] ', trim( $selector ) );
			}
		}
	}
}
