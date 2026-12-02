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
use stdClass;

/**
 * The saved settings of a user: the time filter and the course filter.
 *
 * @package   block_townsquare
 * @copyright 2026 Tamaro Walter
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class usersettings {
    /** @var string The table of the settings, one record per user */
    private const DB_TABLE = 'block_townsquare_preferences';

    /**
     * Returns the saved settings of a user.
     *
     * @param int $userid
     * @return stdClass|null The record, null if the user did not save settings
     */
    public static function get(int $userid): ?stdClass {
        global $DB;
        return $DB->get_record(self::DB_TABLE, ['userid' => $userid]) ?: null;
    }

    /**
     * Saves the settings of a user, existing settings are replaced.
     *
     * @param int $userid
     * @param int $timefilterpast Seconds before now that the time filter shows
     * @param int $timefilterfuture Seconds after now that the time filter shows
     * @param string $courses The course filter as JSON object: course id => if the course is shown, e.g. {"2":true}
     * @throws invalid_parameter_exception If a setting is invalid
     */
    public static function save(int $userid, int $timefilterpast, int $timefilterfuture, string $courses): void {
        global $DB;
        if ($timefilterpast < 0 || $timefilterfuture < 0) {
            throw new invalid_parameter_exception('The time filter must not be negative.');
        }
        if (!self::is_valid_coursefilter($courses)) {
            throw new invalid_parameter_exception('The course filter must map course ids to true or false.');
        }

        $record = (object) [
            'userid' => $userid,
            'timefilterpast' => $timefilterpast,
            'timefilterfuture' => $timefilterfuture,
            'courses' => $courses,
        ];
        if ($id = $DB->get_field(self::DB_TABLE, 'id', ['userid' => $userid])) {
            $record->id = $id;
            $DB->update_record(self::DB_TABLE, $record);
        } else {
            $DB->insert_record(self::DB_TABLE, $record);
        }
    }

    /**
     * Deletes the settings of a user, so the default filters are shown again.
     *
     * @param int $userid
     */
    public static function reset(int $userid): void {
        global $DB;
        $DB->delete_records(self::DB_TABLE, ['userid' => $userid]);
    }

    /**
     * Removes a course from the course filter of all users, e.g. after the course was deleted.
     *
     * @param int $courseid
     */
    public static function remove_course(int $courseid): void {
        global $DB;
        // Only load records that may contain the course id (JSON key "<courseid>":).
        $records = $DB->get_records_select(
            table: self::DB_TABLE,
            select: $DB->sql_like('courses', ':pattern'),
            params: ['pattern' => '%"' . $courseid . '":%'],
            fields: 'id, courses'
        );

        foreach ($records as $record) {
            $json = json_decode($record->courses ?? '');
            if (is_object($json) && property_exists($json, (string) $courseid)) {
                unset($json->{$courseid});
                $record->courses = json_encode($json);
                $DB->update_record(self::DB_TABLE, $record);
            }
        }
    }

    /**
     * Checks that the course filter is a JSON object that maps course ids to true or false.
     *
     * @param string $courses
     * @return bool
     */
    private static function is_valid_coursefilter(string $courses): bool {
        $json = json_decode($courses);
        if (!is_object($json)) {
            return false;
        }
        foreach (get_object_vars($json) as $courseid => $shown) {
            if (!ctype_digit((string) $courseid) || !is_bool($shown)) {
                return false;
            }
        }
        return true;
    }
}
