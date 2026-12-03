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

/**
 * Unit tests for the block_townsquare.
 *
 * @package   block_townsquare
 * @copyright 2023 Tamaro Walter
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_townsquare;

use block_townsquare\item\post_item;
use block_townsquare\local\service\items;
use coding_exception;
use dml_exception;
use stdClass;

/**
 * PHPUnit tests for testing the process of collecting post events.
 *
 * @package   block_townsquare
 * @copyright 2023 Tamaro Walter
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \block_townsquare\local\source\forum_posts
 * @covers \block_townsquare\output\letter\post_letter
 */
final class postevents_test extends \advanced_testcase {
    // Attributes.

    /** @var stdClass The data that will be used for testing.
     * This Class contains the test data:
     * - course1, course2
     * - forum1, forum2 (with one post each)
     * - moodleoverflow1, moodleoverflow2 (With two post each)
     * - teacher (write one post in each forum and moodleoverflow)
     * - student1, student2 (write one post in their moodleoverflow)
     */
    private stdClass $testdata;

    // Construct functions.
    public function setUp(): void {
        parent::setUp();
        $this->testdata = new stdClass();
        $this->resetAfterTest();
        $this->helper_course_set_up();
    }

    // Tests.

    /**
     * Test, if post events are sorted correctly.
     * Post should be sorted by the time they were created in descending order (newest post first).
     * @return void
     */
    public function test_sortorder(): void {
        $this->create_forum_posts();
        // Get the current post events from the teacher.
        $posts = $this->get_postevents_from_user($this->testdata->teacher);

        // Iterate trough all posts and check if the sort order is correct.
        $timestamp = 9999999999;
        $result = true;
        foreach ($posts as $post) {
            if ($timestamp < $post->time) {
                $result = false;
                break;
            }
            $timestamp = $post->time;
        }

        $this->assertTrue($result);
    }

    /**
     * Test, if the post events are processed correctly if the forum module is not installed.
     * @return void
     * @throws dml_exception
     */
    public function test_module_forum(): void {
        global $DB;
        $this->create_forum_posts();

        // Test case: disable forum.
        $DB->delete_records('modules', ['name' => 'forum']);

        // Get the post events from the teacher. There should be no more forum posts.
        $posts = $this->get_postevents_from_user($this->testdata->teacher);
        $this->assertEquals(0, count($posts));
    }

    /**
     * Test, if the post events are processed correctly if the forum post has a private reply.
     * @return void
     */
    public function test_forum_privatereply(): void {
        $this->create_forum_posts();

        // Test case: there is a private reply from the second student in the forum.
        $this->create_forum_privatereply();

        // The teacher (and second student) can see the post. The first student should not see the post.
        // Get the post events from the first student.
        $posts = $this->get_postevents_from_user($this->testdata->teacher);

        // There should be 3 forum posts and the private reply should among them.
        $this->assertEquals(3, count($posts));
        $result = false;
        foreach ($posts as $post) {
            if (str_contains($post->message, 'This is a private reply.')) {
                $result = true;
            }
        }
        $this->assertTrue($result);

        // Get the post events from the first student.
        $posts = $this->get_postevents_from_user($this->testdata->student1);

        // There should be 1 forum posts and the private reply should not be among them.
        $this->assertEquals(1, count($posts));
        $result = true;
        foreach ($posts as $post) {
            if (str_contains($post->message, 'This is a private reply.')) {
                $result = false;
            }
        }
        $this->assertTrue($result);
    }

    /**
     * Test, if the private reply hints are only set on private replies and point in the right direction.
     * The flags are checked on the exported post letters, as the database drivers return different types for them.
     * @return void
     */
    public function test_forum_privatereply_flags(): void {
        $this->create_forum_posts();
        $this->create_forum_privatereply();

        // The teacher is the recipient of the private reply.
        $letters = $this->get_postletters_from_user($this->testdata->teacher);
        $this->assertCount(3, $letters);
        foreach ($letters as $letter) {
            $isprivatereply = str_ends_with($letter['linktopost'], '#p' . $this->testdata->fprivatereply->id);
            $this->assertSame($isprivatereply, $letter['privatereplyto']);
            $this->assertFalse($letter['privatereplyfrom']);
        }

        // The second student is the author of the private reply.
        $letters = $this->get_postletters_from_user($this->testdata->student2);
        $this->assertCount(3, $letters);
        foreach ($letters as $letter) {
            $isprivatereply = str_ends_with($letter['linktopost'], '#p' . $this->testdata->fprivatereply->id);
            $this->assertSame($isprivatereply, $letter['privatereplyfrom']);
            $this->assertFalse($letter['privatereplyto']);
        }

        // The first student sees neither the private reply nor any private reply hint.
        $letters = $this->get_postletters_from_user($this->testdata->student1);
        $this->assertCount(1, $letters);
        $this->assertFalse($letters[0]['privatereplyfrom']);
        $this->assertFalse($letters[0]['privatereplyto']);
    }

    /**
     * Test, if the post events are processed correctly if the course disappears.
     * @return void
     * @throws dml_exception
     */
    public function test_course_deleted(): void {
        global $DB;
        $this->create_forum_posts();
        // Delete the course from the database.
        $DB->delete_records('course', ['id' => $this->testdata->course1->id]);

        // Get the post events from the teacher.
        $posts = $this->get_postevents_from_user($this->testdata->teacher);

        // There should be no posts from the first course.
        $result = true;
        foreach ($posts as $post) {
            if ($post->courseid == $this->testdata->course1->id) {
                $result = false;
            }
        }
        $this->assertTrue($result);
    }

    /**
     * Test, if the users see only posts of courses they're enrolled in.
     * @return void
     * @throws coding_exception
     */
    public function test_user_views(): void {
        $this->create_forum_posts();

        // Test case 1: Post for the teacher.
        $posts = $this->get_postevents_from_user($this->testdata->teacher);
        ;

        // Check if the teacher sees only posts of his courses.
        $result = $this->check_postcourses($posts, enrol_get_all_users_courses($this->testdata->teacher->id, true));

        // Two Checks: Is the number of posts correct (no post is missing) and is every post in the course of the teacher.
        $this->assertEquals(2, count($posts));
        $this->assertTrue($result);

        // Test case 2: Post for the first student.
        $posts = $this->get_postevents_from_user($this->testdata->student1);
        $result = $this->check_postcourses($posts, enrol_get_all_users_courses($this->testdata->student1->id, true));
        $this->assertEquals(1, count($posts));
        $this->assertTrue($result);

        // Test case 3: Post for the second student.
        $posts = $this->get_postevents_from_user($this->testdata->student2);

        $result = $this->check_postcourses($posts, enrol_get_all_users_courses($this->testdata->student2->id, true));
        $this->assertEquals(1, count($posts));
        $this->assertTrue($result);
    }

    /**
     * Test, if posts are not shown in townsquare when the forum/moodleoverflow is hidden.
     * @return void
     * @throws dml_exception
     * @throws coding_exception
     */
    public function test_hidden(): void {
        global $DB;
        $this->create_forum_posts();

        // Test case: Hide the first forum.
        $cmid = get_coursemodule_from_instance('forum', $this->testdata->forum1->id)->id;
        $DB->update_record('course_modules', ['id' => $cmid, 'visible' => 0]);

        // Get the current post events from the teacher.
        $posts = $this->get_postevents_from_user($this->testdata->teacher);

        // Check if the first forum post is not in the post events.
        $result = true;
        foreach ($posts as $post) {
            if ($post->cmid == $cmid) {
                $result = false;
            }
        }
        $this->assertTrue($result);
    }

    /**
     * Test, if the posts of a forum with separate groups are only shown to the members of the group.
     * @return void
     */
    public function test_forum_separategroups(): void {
        $datagenerator = $this->getDataGenerator();
        $course = $this->testdata->course1->id;
        $groupa = $datagenerator->create_group(['courseid' => $course]);
        $groupb = $datagenerator->create_group(['courseid' => $course]);
        $datagenerator->enrol_user($this->testdata->student2->id, $course, 'student');
        $datagenerator->create_group_member(['groupid' => $groupa->id, 'userid' => $this->testdata->student1->id]);
        $datagenerator->create_group_member(['groupid' => $groupb->id, 'userid' => $this->testdata->student2->id]);

        $forum = $datagenerator->create_module('forum', ['course' => $course, 'groupmode' => SEPARATEGROUPS]);
        $datagenerator->get_plugin_generator('mod_forum')->create_discussion(['course' => $course, 'forum' => $forum->id,
            'userid' => $this->testdata->teacher->id, 'groupid' => $groupb->id, 'message' => 'Only for group B', ]);

        $this->assertEquals([], $this->get_postmessages_from_user($this->testdata->student1));
        $this->assertEquals(['Only for group B'], $this->get_postmessages_from_user($this->testdata->student2));
    }

    /**
     * Test, if the replies in a Q&A forum are only shown to users who posted in the discussion.
     * @return void
     */
    public function test_forum_qanda(): void {
        $datagenerator = $this->getDataGenerator();
        $forumgenerator = $datagenerator->get_plugin_generator('mod_forum');
        $course = $this->testdata->course1->id;
        $datagenerator->enrol_user($this->testdata->student2->id, $course, 'student');

        $forum = $datagenerator->create_module('forum', ['course' => $course, 'type' => 'qanda']);
        $discussion = $forumgenerator->create_discussion(['course' => $course, 'forum' => $forum->id,
            'userid' => $this->testdata->teacher->id, 'message' => 'Question', ]);
        $forumgenerator->create_post(['discussion' => $discussion->id, 'parent' => $discussion->firstpost,
            'userid' => $this->testdata->student2->id, 'message' => 'Answer of student 2', 'created' => time() - 60, ]);

        // The first student only sees the question until they answered it themselves. The forum shows the other answers
        // once the editing time of the own answer is over.
        $this->assertEquals(['Question'], $this->get_postmessages_from_user($this->testdata->student1));
        $forumgenerator->create_post(['discussion' => $discussion->id, 'parent' => $discussion->firstpost,
            'userid' => $this->testdata->student1->id, 'message' => 'Answer of student 1', 'created' => time() - HOURSECS, ]);
        $this->assertEqualsCanonicalizing(
            ['Question', 'Answer of student 1', 'Answer of student 2'],
            $this->get_postmessages_from_user($this->testdata->student1)
        );
    }

    /**
     * Test, if deleted posts are not shown.
     * @return void
     */
    public function test_forum_deleted(): void {
        global $DB;
        $this->create_forum_posts();
        $DB->set_field('forum_posts', 'deleted', 1, ['id' => $this->testdata->fdiscussion1->firstpost]);

        $this->assertEquals([], $this->get_postevents_from_user($this->testdata->student1));
    }

    // Helper functions.

    /**
     * Helper function that creates:
     * - two courses with a forum and a moodleoverflow
     * - a teacher, who creates a post in each forum and moodleoverflow.
     * - a student in each course
     *
     */
    private function helper_course_set_up(): void {
        $datagenerator = $this->getDataGenerator();
        // Create two new courses.
        $this->testdata->course1 = $datagenerator->create_course();
        $this->testdata->course2 = $datagenerator->create_course();

        // Create a teacher and enroll the teacher in both courses.
        $this->testdata->teacher = $datagenerator->create_user();
        $datagenerator->enrol_user($this->testdata->teacher->id, $this->testdata->course1->id, 'teacher');
        $datagenerator->enrol_user($this->testdata->teacher->id, $this->testdata->course2->id, 'teacher');

        // Create two students.
        $this->testdata->student1 = $datagenerator->create_user();
        $this->getDataGenerator()->enrol_user($this->testdata->student1->id, $this->testdata->course1->id, 'student');
        $this->testdata->student2 = $datagenerator->create_user();
        $this->getDataGenerator()->enrol_user($this->testdata->student2->id, $this->testdata->course2->id, 'student');
    }

    /**
     * Helper function that creates a forum and posts.
     * @return void
     */
    private function create_forum_posts(): void {
        $datagenerator = $this->getDataGenerator();
        $course1location = ['course' => $this->testdata->course1->id];
        $course2location = ['course' => $this->testdata->course2->id];
        // Create a forum with 1 post in each course.
        $forumgenerator = $datagenerator->get_plugin_generator('mod_forum');

        $this->testdata->forum1 = $datagenerator->create_module('forum', $course1location);
        $record = (array)$this->testdata->forum1 + ['forum' => $this->testdata->forum1->id,
                'userid' => $this->testdata->teacher->id, ];
        $this->testdata->fdiscussion1 = (object)$forumgenerator->create_discussion($record);

        $this->testdata->forum2 = $datagenerator->create_module('forum', $course2location);
        $record = (array)$this->testdata->forum2 + ['forum' => $this->testdata->forum2->id,
                'userid' => $this->testdata->teacher->id, ];
        $this->testdata->fdiscussion2 = (object)$forumgenerator->create_discussion($record);
    }

    /**
     * Helper function that adds a private reply post to the first forum.
     * A private reply is a message, that only the discussion author and reply author can see
     * @return void
     */
    private function create_forum_privatereply(): void {
        $forumgenerator = $this->getDataGenerator()->get_plugin_generator('mod_forum');

        // Enrol the second student in the first course.
        $this->getDataGenerator()->enrol_user($this->testdata->student2->id, $this->testdata->course1->id, 'student');

        // The second student replies privately to the forum post of the teacher.
        $record = (array)$this->testdata->forum1 + ['discussion' => $this->testdata->fdiscussion1->id,
                'userid' => $this->testdata->student2->id, 'parent' => $this->testdata->fdiscussion1->firstpost,
                'message' => 'This is a private reply.', 'privatereplyto' => $this->testdata->teacher->id, ];
        $this->testdata->fprivatereply = (object)$forumgenerator->create_post($record);
    }

    /**
     * Helper function to get the post events from a certain user.
     * @param object $user The user for whom the posts should be collected (the service uses $USER).
     * @return post_item[]
     */
    private function get_postevents_from_user(object $user): array {
        $this->setUser($user);
        items::purge_cache();
        return array_values(array_filter((new items())->get(), fn($item) => $item instanceof post_item));
    }

    /**
     * Helper function to get the messages of the posts of a certain user, without HTML.
     * @param object $user
     * @return string[]
     */
    private function get_postmessages_from_user(object $user): array {
        return array_map(fn($post) => trim(strip_tags($post->message)), $this->get_postevents_from_user($user));
    }

    /**
     * Helper function to get the exported post letters of a certain user.
     * @param object $user The user for whom the letters should be built.
     * @return array
     */
    private function get_postletters_from_user(object $user): array {
        global $PAGE;
        $letters = [];
        foreach ($this->get_postevents_from_user($user) as $index => $postevent) {
            $letter = new output\letter\post_letter($index, $postevent);
            $letters[] = $letter->export_for_template($PAGE->get_renderer('core'));
        }
        return $letters;
    }

    /**
     * Helper function to check if all posts are in the courses of the user.
     * @param array $posts
     * @param array $enrolledcourses
     * @return bool
     */
    private function check_postcourses(array $posts, array $enrolledcourses): bool {
        foreach ($posts as $post) {
            $postcourseid = $post->courseid;

            $enrolledcoursesid = [];
            foreach ($enrolledcourses as $enrolledcourse) {
                $enrolledcoursesid[] = $enrolledcourse->id;
            }

            if (!in_array($postcourseid, $enrolledcoursesid)) {
                return false;
            }
        }
        return true;
    }
}
