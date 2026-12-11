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

namespace local_calculatestudytime\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy Subsystem implementation for local_calculatestudytime.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe stored personal data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'local_calculatestudytime',
            [
                'userid' => 'privacy:metadata:local_calculatestudytime:userid',
                'courseid' => 'privacy:metadata:local_calculatestudytime:courseid',
                'studydate' => 'privacy:metadata:local_calculatestudytime:studydate',
                'duration' => 'privacy:metadata:local_calculatestudytime:duration',
                'timecreated' => 'privacy:metadata:local_calculatestudytime:timecreated',
                'timemodified' => 'privacy:metadata:local_calculatestudytime:timemodified',
            ],
            'privacy:metadata:local_calculatestudytime'
        );

        $collection->add_database_table(
            'local_calculatestudytime_goal',
            [
                'userid' => 'privacy:metadata:local_calculatestudytime:userid',
                'subjectname' => 'privacy:metadata:local_calculatestudytime_goal:subjectname',
                'targetscore' => 'privacy:metadata:local_calculatestudytime_goal:targetscore',
            ],
            'privacy:metadata:local_calculatestudytime_goal'
        );

        $collection->add_database_table(
            'local_calculatestudytime_exam',
            [
                'userid' => 'privacy:metadata:local_calculatestudytime:userid',
                'examdate' => 'privacy:metadata:local_calculatestudytime_exam:examdate',
            ],
            'privacy:metadata:local_calculatestudytime_exam'
        );

        return $collection;
    }

    /**
     * Get the list of contexts containing user data.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $params = [
            'contextlevel' => CONTEXT_USER,
            'userid1' => $userid,
            'userid2' => $userid,
            'userid3' => $userid,
        ];
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :contextlevel
                   AND (
                       EXISTS (SELECT 1 FROM {local_calculatestudytime} st WHERE st.userid = ctx.instanceid AND st.userid = :userid1)
                    OR EXISTS (SELECT 1 FROM {local_calculatestudytime_goal} gl WHERE gl.userid = ctx.instanceid AND gl.userid = :userid2)
                    OR EXISTS (SELECT 1 FROM {local_calculatestudytime_exam} ex WHERE ex.userid = ctx.instanceid AND ex.userid = :userid3)
                   )";
        $contextlist->add_from_sql($sql, $params);
        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_USER) {
            return;
        }
        $params = ['userid' => $context->instanceid];
        $userlist->add_from_sql('userid', "SELECT userid FROM {local_calculatestudytime} WHERE userid = :userid", $params);
        $userlist->add_from_sql('userid', "SELECT userid FROM {local_calculatestudytime_goal} WHERE userid = :userid", $params);
        $userlist->add_from_sql('userid', "SELECT userid FROM {local_calculatestudytime_exam} WHERE userid = :userid", $params);
    }

    /**
     * Export all user data for the specified approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_USER || (int) $context->instanceid !== (int) $userid) {
                continue;
            }
            $studyrecords = $DB->get_records('local_calculatestudytime', ['userid' => $userid], 'studydate ASC');
            $goals = $DB->get_records('local_calculatestudytime_goal', ['userid' => $userid], 'sortorder ASC, id ASC');
            $exam = $DB->get_records('local_calculatestudytime_exam', ['userid' => $userid]);
            if ($studyrecords || $goals || $exam) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_calculatestudytime')],
                    (object) [
                        'study_records' => array_values($studyrecords),
                        'goals' => array_values($goals),
                        'exam' => array_values($exam),
                    ]
                );
            }
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel === CONTEXT_USER) {
            $userid = $context->instanceid;
            $DB->delete_records('local_calculatestudytime', ['userid' => $userid]);
            $DB->delete_records('local_calculatestudytime_goal', ['userid' => $userid]);
            $DB->delete_records('local_calculatestudytime_exam', ['userid' => $userid]);
        }
    }

    /**
     * Delete all user data for the specified user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_USER && (int) $context->instanceid === (int) $userid) {
                $DB->delete_records('local_calculatestudytime', ['userid' => $userid]);
                $DB->delete_records('local_calculatestudytime_goal', ['userid' => $userid]);
                $DB->delete_records('local_calculatestudytime_exam', ['userid' => $userid]);
            }
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_USER) {
            return;
        }
        $userids = array_map('intval', $userlist->get_userids());
        if (in_array((int) $context->instanceid, $userids, true)) {
            $userid = $context->instanceid;
            $DB->delete_records('local_calculatestudytime', ['userid' => $userid]);
            $DB->delete_records('local_calculatestudytime_goal', ['userid' => $userid]);
            $DB->delete_records('local_calculatestudytime_exam', ['userid' => $userid]);
        }
    }
}
