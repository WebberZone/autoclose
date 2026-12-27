<?php
/**
 * Tests for discussion status maintenance.
 *
 * @package AutoClose
 */

use WebberZone\AutoClose\Features\Comments;
use WebberZone\AutoClose\Options_API;

/**
 * Discussion maintenance tests.
 */
class CommentsTest extends WP_UnitTestCase {

	/**
	 * Discussion processor.
	 *
	 * @var Comments
	 */
	private $comments;

	/**
	 * Set up each test.
	 */
	public function set_up() {
		parent::set_up();

		delete_option( 'acc_legacy_status_migration_complete' );

		$this->comments = new Comments();
		$this->set_settings(
			array(
				'close_comment'      => 0,
				'close_pbtb'         => 0,
				'comment_post_types' => 'post',
				'pbtb_post_types'    => 'post',
				'comment_age'        => 90,
				'pbtb_age'           => 90,
			)
		);
	}

	/**
	 * Tear down each test.
	 */
	public function tear_down() {
		delete_option( 'acc_legacy_status_migration_complete' );
		delete_option( Options_API::SETTINGS_OPTION );
		Options_API::flush_cache();

		parent::tear_down();
	}

	/**
	 * Save plugin settings and flush the request cache.
	 *
	 * @param array $settings Settings to save.
	 */
	private function set_settings( array $settings ) {
		update_option( Options_API::SETTINGS_OPTION, $settings );
		Options_API::flush_cache();
	}

	/**
	 * Unpublished posts are not closed by a scheduled run.
	 */
	public function test_draft_posts_are_not_closed() {
		$this->set_settings(
			array(
				'close_comment'      => 1,
				'close_pbtb'         => 1,
				'comment_post_types' => 'post',
				'pbtb_post_types'    => 'post',
				'comment_age'        => 0,
				'pbtb_age'           => 0,
			)
		);

		$draft = self::factory()->post->create(
			array(
				'post_status'    => 'draft',
				'comment_status' => 'open',
				'ping_status'    => 'open',
			)
		);

		$this->comments->process_comments();

		$this->assertSame( 'open', get_post_field( 'comment_status', $draft ) );
		$this->assertSame( 'open', get_post_field( 'ping_status', $draft ) );
	}

	/**
	 * Reopening comments does not suppress an independent ping close.
	 */
	public function test_reopen_window_only_excludes_comments() {
		$this->set_settings(
			array(
				'close_comment'      => 1,
				'close_pbtb'         => 1,
				'comment_post_types' => 'post',
				'pbtb_post_types'    => 'post',
				'comment_age'        => 0,
				'pbtb_age'           => 0,
			)
		);
		$post_id = self::factory()->post->create(
			array(
				'comment_status' => 'open',
				'ping_status'    => 'open',
			)
		);
		update_post_meta( $post_id, '_acc_reopen_until', time() + DAY_IN_SECONDS );

		$result = $this->comments->process_comments();

		$this->assertSame( 'open', get_post_field( 'comment_status', $post_id ) );
		$this->assertSame( 'closed', get_post_field( 'ping_status', $post_id ) );
		$this->assertSame( 0, $result['comments_closed'] );
		$this->assertSame( 1, $result['pings_closed'] );
	}

	/**
	 * A per-post-type override closes one type while leaving another, disabled, type untouched.
	 */
	public function test_process_comments_respects_per_post_type_age_override() {
		$this->set_settings(
			array(
				'close_comment'      => 1,
				'close_pbtb'         => 0,
				'comment_post_types' => 'post,page',
				'comment_age'        => 0,
				'comment_age_page'   => -1,
			)
		);

		$post_id = self::factory()->post->create( array( 'comment_status' => 'open' ) );
		$page_id = self::factory()->post->create(
			array(
				'post_type'      => 'page',
				'comment_status' => 'open',
			)
		);

		$result = $this->comments->process_comments();

		$this->assertSame( 1, $result['comments_closed'] );
		$this->assertSame( 'closed', get_post_field( 'comment_status', $post_id ) );
		$this->assertSame( 'open', get_post_field( 'comment_status', $page_id ) );
	}

	/**
	 * A post is closed by the count threshold even when its age is disabled.
	 */
	public function test_count_threshold_closes_regardless_of_disabled_age() {
		$this->set_settings(
			array(
				'close_comment'           => 1,
				'close_pbtb'              => 0,
				'comment_post_types'      => 'post',
				'comment_age_post'        => -1,
				'comment_count_threshold' => 2,
			)
		);

		$post_id = self::factory()->post->create( array( 'comment_status' => 'open' ) );
		self::factory()->comment->create_many(
			2,
			array(
				'comment_post_ID'  => $post_id,
				'comment_approved' => '1',
			)
		);

		$result = $this->comments->process_comments();

		$this->assertSame( 1, $result['comments_closed'] );
		$this->assertSame( 'closed', get_post_field( 'comment_status', $post_id ) );
	}

	/**
	 * Pingbacks, spam, unapproved comments, and notes do not count toward the threshold.
	 */
	public function test_count_threshold_excludes_ineligible_comment_types() {
		$this->set_settings(
			array(
				'close_comment'           => 1,
				'close_pbtb'              => 0,
				'comment_post_types'      => 'post',
				'comment_age_post'        => -1,
				'comment_count_threshold' => 2,
			)
		);

		$post_id = self::factory()->post->create( array( 'comment_status' => 'open' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $post_id, 'comment_approved' => '1' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $post_id, 'comment_approved' => '0' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $post_id, 'comment_approved' => 'spam' ) );
		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $post_id,
				'comment_approved' => '1',
				'comment_type'     => 'pingback',
			)
		);
		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $post_id,
				'comment_approved' => '1',
				'comment_type'     => 'note',
			)
		);

		$result = $this->comments->process_comments();

		$this->assertSame( 0, $result['comments_closed'] );
		$this->assertSame( 'open', get_post_field( 'comment_status', $post_id ) );
	}

	/**
	 * A post meeting both the age and count conditions is only counted once.
	 */
	public function test_post_matching_both_conditions_counted_once() {
		$this->set_settings(
			array(
				'close_comment'           => 1,
				'close_pbtb'              => 0,
				'comment_post_types'      => 'post',
				'comment_age'             => 0,
				'comment_count_threshold' => 1,
			)
		);

		$post_id = self::factory()->post->create( array( 'comment_status' => 'open' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $post_id, 'comment_approved' => '1' ) );

		$result = $this->comments->process_comments();

		$this->assertSame( 1, $result['comments_closed'] );
	}
}
