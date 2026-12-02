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

namespace block_townsquare\local\service;

use core\exception\invalid_parameter_exception;

/**
 * Tests for the service of the user settings.
 *
 * @package   block_townsquare
 * @copyright 2026 Tamaro Walter
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(usersettings::class)]
final class usersettings_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Saving creates the settings of a user once and updates them afterwards.
     */
    public function test_save(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->assertNull(usersettings::get($user->id));

        $courses = json_encode((object) ['2' => true, '4' => false]);
        usersettings::save($user->id, 5 * DAYSECS, 30 * DAYSECS, $courses);
        $settings = usersettings::get($user->id);
        $this->assertEquals(5 * DAYSECS, $settings->timefilterpast);
        $this->assertEquals(30 * DAYSECS, $settings->timefilterfuture);
        $this->assertEquals($courses, $settings->courses);

        $courses = json_encode((object) ['4' => false]);
        usersettings::save($user->id, 30 * DAYSECS, 0, $courses);
        $this->assertEquals(1, $DB->count_records('block_townsquare_preferences', ['userid' => $user->id]));
        $settings = usersettings::get($user->id);
        $this->assertEquals(30 * DAYSECS, $settings->timefilterpast);
        $this->assertEquals(0, $settings->timefilterfuture);
        $this->assertEquals($courses, $settings->courses);
    }

    /**
     * Saving an empty course filter is allowed.
     */
    public function test_save_empty_coursefilter(): void {
        $user = $this->getDataGenerator()->create_user();
        usersettings::save($user->id, WEEKSECS, WEEKSECS, '{}');
        $this->assertEquals('{}', usersettings::get($user->id)->courses);
    }

    /**
     * Invalid settings are not saved.
     *
     * @param int $timefilterpast
     * @param int $timefilterfuture
     * @param string $courses
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_settings_provider')]
    public function test_save_invalid(int $timefilterpast, int $timefilterfuture, string $courses): void {
        $user = $this->getDataGenerator()->create_user();
        try {
            usersettings::save($user->id, $timefilterpast, $timefilterfuture, $courses);
            $this->fail('Invalid settings must not be saved.');
        } catch (invalid_parameter_exception) {
            $this->assertNull(usersettings::get($user->id));
        }
    }

    /**
     * Invalid settings.
     *
     * @return array
     */
    public static function invalid_settings_provider(): array {
        return [
            'negative past' => [-1, WEEKSECS, '{"2":true}'],
            'negative future' => [WEEKSECS, -1, '{"2":true}'],
            'no json' => [WEEKSECS, WEEKSECS, 'courses'],
            'json array' => [WEEKSECS, WEEKSECS, '[true]'],
            'no course id' => [WEEKSECS, WEEKSECS, '{"course":true}'],
            'no boolean' => [WEEKSECS, WEEKSECS, '{"2":"yes"}'],
        ];
    }

    /**
     * Resetting deletes only the settings of the given user and does not fail without settings.
     */
    public function test_reset(): void {
        $user = $this->getDataGenerator()->create_user();
        $otheruser = $this->getDataGenerator()->create_user();
        usersettings::save($user->id, WEEKSECS, WEEKSECS, '{"2":true}');
        usersettings::save($otheruser->id, WEEKSECS, WEEKSECS, '{"2":true}');

        usersettings::reset($user->id);
        $this->assertNull(usersettings::get($user->id));
        $this->assertNotNull(usersettings::get($otheruser->id));

        usersettings::reset($user->id);
        $this->assertNull(usersettings::get($user->id));
    }

    /**
     * Removing a course keeps the other courses, also the ones with a similar id.
     */
    public function test_remove_course(): void {
        $user = $this->getDataGenerator()->create_user();
        $otheruser = $this->getDataGenerator()->create_user();
        usersettings::save($user->id, WEEKSECS, WEEKSECS, json_encode((object) ['2' => true, '3' => false, '21' => true]));
        usersettings::save($otheruser->id, WEEKSECS, WEEKSECS, json_encode((object) ['21' => false]));

        usersettings::remove_course(2);
        $this->assertEquals(json_encode((object) ['3' => false, '21' => true]), usersettings::get($user->id)->courses);
        $this->assertEquals(json_encode((object) ['21' => false]), usersettings::get($otheruser->id)->courses);
    }
}
