<?php

namespace Palasthotel\Grid\Tests;

use Palasthotel\Grid\Template;
use PHPUnit\Framework\TestCase;

class TemplateTest extends TestCase {

	public function test_get_path_works_without_wordpress() {
		$this->assertFalse( function_exists( 'trailingslashit' ) );
		$dir = realpath( __DIR__ . '/../templates/components' );

		$template = new Template( function ( Template $template ) use ( $dir ) {
			$template->addPath( '/does/not/exist' );
			$template->addPath( $dir . '/' );
		} );
		$this->assertSame( $dir . '/grid-box-rss.tpl.php', $template->getPath( 'grid-box-rss.tpl.php' ) );
		$this->assertFalse( $template->getPath( 'missing.tpl.php' ) );

		$template = new Template( function ( Template $template ) use ( $dir ) {
			$template->addPath( $dir );
		} );
		$this->assertSame( $dir . '/grid.tpl.php', $template->getPath( 'grid.tpl.php' ) );
	}
}
