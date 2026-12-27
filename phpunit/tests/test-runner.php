<?php
/**
 * Tests for maintenance result aggregation.
 *
 * @package AutoClose
 */

use WebberZone\AutoClose\Features\Comments;
use WebberZone\AutoClose\Features\Revisions;
use WebberZone\AutoClose\Maintenance\Runner;
use WebberZone\AutoClose\Maintenance\Status;

/**
 * Maintenance runner tests.
 */
class RunnerTest extends WP_UnitTestCase {

	/**
	 * Clear persisted runner status after each test.
	 */
	public function tear_down() {
		delete_option( Status::OPTION_NAME );

		parent::tear_down();
	}

	/**
	 * A preview does not persist an attempt or completed run.
	 */
	public function test_preview_does_not_update_run_history() {
		$comments  = new RunnerCommentsTestDouble();
		$revisions = new RunnerRevisionsTestDouble();

		$summary = ( new Runner( $comments, $revisions ) )->preview();

		$this->assertSame( 'dry-run', $summary['mode'] );
		$this->assertSame( 'skipped', $summary['outcome'] );
		$this->assertSame( array(), Status::get_saved() );
	}
}

/**
 * Comments processor double for read-only preview.
 */
class RunnerCommentsTestDouble extends Comments {

	/**
	 * Return an empty preview result.
	 *
	 * @param int $sample_limit Sample limit.
	 * @return array Preview result.
	 */
	public function get_preview( int $sample_limit = 10 ): array {
		return array( 'status' => 'skipped', 'errors' => array() );
	}
}

/**
 * Revisions processor double for read-only preview.
 */
class RunnerRevisionsTestDouble extends Revisions {

	/**
	 * Return an empty preview result.
	 *
	 * @param int          $sample_limit    Sample limit.
	 * @param array|string $post_ids        Parent post IDs.
	 * @param bool         $respect_setting Whether to respect the deletion setting.
	 * @param string       $mode            Preview mode.
	 * @return array Preview result.
	 */
	public function get_preview( int $sample_limit = 10, $post_ids = array(), bool $respect_setting = true, string $mode = 'prune' ): array {
		return array( 'status' => 'skipped', 'errors' => array() );
	}
}
