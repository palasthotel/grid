<?php

namespace Palasthotel\Grid\Tests;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../components/grid_static_box.php';
require_once __DIR__ . '/../components/grid_list_box.php';

class MetaSearchTest extends TestCase {

	public function test_base_classes_are_not_offered_in_meta_search() {
		$this->assertSame( array(), ( new \grid_static_base_box() )->metaSearch( '', '' ) );
		$this->assertSame( array(), ( new \grid_list_box() )->metaSearch( '', '' ) );
	}

	public function test_subclasses_are_offered_in_meta_search() {
		$static = new class extends \grid_static_base_box {};
		$list   = new class extends \grid_list_box {};

		$this->assertSame( array( $static ), $static->metaSearch( '', '' ) );
		$this->assertSame( array( $list ), $list->metaSearch( '', '' ) );
	}

}
