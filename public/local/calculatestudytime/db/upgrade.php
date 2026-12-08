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
 * Upgrade steps for local_calculatestudytime.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade local_calculatestudytime database schema.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_calculatestudytime_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026120402) {
        $table = new xmldb_table('local_calculatestudytime');

        // Drop all indexes that may reference studydate before altering the column.
        $indexesToDrop = [
            new xmldb_index('user_studydate', XMLDB_INDEX_UNIQUE, ['userid', 'studydate']),
            new xmldb_index('user_course_date', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'studydate']),
            new xmldb_index('user_date', XMLDB_INDEX_NOTUNIQUE, ['userid', 'studydate']),
        ];
        foreach ($indexesToDrop as $idx) {
            if ($dbman->index_exists($table, $idx)) {
                $dbman->drop_index($table, $idx);
            }
        }

        // Add courseid column if missing.
        $courseidfield = new xmldb_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'userid');
        if (!$dbman->field_exists($table, $courseidfield)) {
            $dbman->add_field($table, $courseidfield);
        }

        // Change studydate from int to char(10) YYYY-MM-DD.
        $studydatefield = new xmldb_field('studydate', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null, 'courseid');
        $dbman->change_field_type($table, $studydatefield);

        // Convert any existing integer timestamps in studydate to YYYY-MM-DD.
        $records = $DB->get_records('local_calculatestudytime');
        foreach ($records as $rec) {
            if (is_numeric($rec->studydate) && strlen((string) $rec->studydate) >= 8 && strpos((string) $rec->studydate, '-') === false) {
                $rec->studydate = date('Y-m-d', (int) $rec->studydate);
                $DB->update_record('local_calculatestudytime', $rec);
            }
        }

        // Re-create indexes on studydate.
        $newindex = new xmldb_index('user_course_date', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'studydate']);
        if (!$dbman->index_exists($table, $newindex)) {
            $dbman->add_index($table, $newindex);
        }

        $userdateindex = new xmldb_index('user_date', XMLDB_INDEX_NOTUNIQUE, ['userid', 'studydate']);
        if (!$dbman->index_exists($table, $userdateindex)) {
            $dbman->add_index($table, $userdateindex);
        }

        // Create local_calculatestudytime_goal table.
        $goaltable = new xmldb_table('local_calculatestudytime_goal');
        $goaltable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $goaltable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $goaltable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $goaltable->add_field('subjectkey', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $goaltable->add_field('subjectname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $goaltable->add_field('targetscore', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $goaltable->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $goaltable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $goaltable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $goaltable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $goaltable->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $goaltable->add_index('user_subject', XMLDB_INDEX_UNIQUE, ['userid', 'subjectkey']);
        if (!$dbman->table_exists($goaltable)) {
            $dbman->create_table($goaltable);
        }

        // Create local_calculatestudytime_exam table.
        $examtable = new xmldb_table('local_calculatestudytime_exam');
        $examtable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $examtable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $examtable->add_field('examdate', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $examtable->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $examtable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $examtable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $examtable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $examtable->add_key('userid', XMLDB_KEY_FOREIGN_UNIQUE, ['userid'], 'user', ['id']);
        if (!$dbman->table_exists($examtable)) {
            $dbman->create_table($examtable);
        }

        upgrade_plugin_savepoint(true, 2026120402, 'local', 'calculatestudytime');
    }


    if ($oldversion < 2026120405) {
        $hourlytable = new xmldb_table('local_calculatestudytime_hourly');
        $hourlytable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $hourlytable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $hourlytable->add_field('studydate', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $hourlytable->add_field('studyhour', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $hourlytable->add_field('duration', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $hourlytable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $hourlytable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $hourlytable->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $hourlytable->add_index('user_date_hour', XMLDB_INDEX_UNIQUE, ['userid', 'studydate', 'studyhour']);
        if (!$dbman->table_exists($hourlytable)) {
            $dbman->create_table($hourlytable);
        }

        upgrade_plugin_savepoint(true, 2026120405, 'local', 'calculatestudytime');
    }

    return true;
}
