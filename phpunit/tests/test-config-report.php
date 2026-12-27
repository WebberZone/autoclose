<?php
/**
 * Tests for the on-demand configuration report.
 *
 * @package AutoClose
 */

use WebberZone\AutoClose\Maintenance\Config_Report;
use WebberZone\AutoClose\Options_API;

/**
 * Configuration report tests.
 */
class ConfigReportTest extends WP_UnitTestCase {

	/**
	 * Tear down each test.
	 */
	public function tear_down() {
		delete_option( Options_API::SETTINGS_OPTION );
		Options_API::flush_cache();

		parent::tear_down();
	}

	/**
	 * The report exposes bounded counts, not individual post IDs or content.
	 */
	public function test_report_reports_counts_not_ids_or_content() {
		update_option(
			Options_API::SETTINGS_OPTION,
			array(
				'comment_pids'             => '1,2,3',
				'comment_exclude_term_ids' => '4,5',
				'email_notify_address'     => 'private@example.com',
			)
		);
		Options_API::flush_cache();

		$report = Config_Report::build();

		$this->assertSame( 3, $report['comments']['keep_open_post_id_count'] );
		$this->assertSame( 2, $report['comments']['exclude_term_id_count'] );
		$this->assertArrayNotHasKey( 'keep_open_post_ids', $report['comments'] );
		$this->assertArrayNotHasKey( 'address', $report['notifications'] );
		$this->assertStringNotContainsString( 'private@example.com', wp_json_encode( $report ) );
	}

}
