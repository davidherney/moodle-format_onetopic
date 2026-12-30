<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace format_onetopic;

use format_onetopic\local\hooks\output\before_http_headers;

/**
 * Tests for styles.php caching functionality.
 *
 * @package   format_onetopic
 * @author    Jonathan Archer <jonathanarcher@catalyst-au.net>
 * @copyright Catalyst IT
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversMethod(before_http_headers::class, 'get_appearance_revision')]
final class styles_caching_test extends \advanced_testcase {
    /**
     * Test revision is '0' when no default appearances configured.
     */
    public function test_revision_empty_when_no_styles(): void {
        $this->resetAfterTest(true);

        set_config('defaultsectionsappearance', '', 'format_onetopic');
        set_config('defaultsubsectionsappearance', '', 'format_onetopic');

        $revision = before_http_headers::get_appearance_revision();
        $this->assertEquals('0', $revision);
    }

    /**
     * Test revision is valid hash when a default appearance exists.
     */
    public function test_revision_is_hash_when_styles_exist(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $now = time();
        $record = (object) [
            'userid' => get_admin()->id,
            'courseid' => SITEID,
            'uniquecode' => 'test_appearance',
            'name' => 'Test appearance',
            'type' => 'section',
            'configdata' => json_encode(['styles' => ['default' => ['color' => 'red']]]),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        global $DB;
        $DB->insert_record('format_onetopic_appearances', $record);
        set_config('defaultsectionsappearance', 'test_appearance', 'format_onetopic');
        set_config('defaultsubsectionsappearance', '', 'format_onetopic');

        $revision = before_http_headers::get_appearance_revision();

        $this->assertIsString($revision);
        $this->assertEquals(8, strlen($revision));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{8}$/', $revision);
    }

    /**
     * Test revision changes when the appearance is updated.
     */
    public function test_revision_changes_when_styles_change(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();
        global $DB;

        $now = time();
        $record = (object) [
            'userid' => get_admin()->id,
            'courseid' => SITEID,
            'uniquecode' => 'test_appearance',
            'name' => 'Test appearance',
            'type' => 'section',
            'configdata' => json_encode(['styles' => ['default' => ['color' => 'red']]]),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $id = $DB->insert_record('format_onetopic_appearances', $record);
        set_config('defaultsectionsappearance', 'test_appearance', 'format_onetopic');
        set_config('defaultsubsectionsappearance', '', 'format_onetopic');

        $revision1 = before_http_headers::get_appearance_revision();

        $DB->set_field('format_onetopic_appearances', 'timemodified', $now + 10, ['id' => $id]);
        $revision2 = before_http_headers::get_appearance_revision();

        $this->assertNotEquals($revision1, $revision2);
    }

    /**
     * Test revision stays same for identical appearances.
     */
    public function test_revision_consistent_for_same_styles(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();
        global $DB;

        $now = time();
        $record = (object) [
            'userid' => get_admin()->id,
            'courseid' => SITEID,
            'uniquecode' => 'test_appearance',
            'name' => 'Test appearance',
            'type' => 'section',
            'configdata' => json_encode(['styles' => ['default' => ['color' => 'red']]]),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $DB->insert_record('format_onetopic_appearances', $record);
        set_config('defaultsectionsappearance', 'test_appearance', 'format_onetopic');
        set_config('defaultsubsectionsappearance', '', 'format_onetopic');

        $revision1 = before_http_headers::get_appearance_revision();
        $revision2 = before_http_headers::get_appearance_revision();

        $this->assertEquals($revision1, $revision2);
    }
}
