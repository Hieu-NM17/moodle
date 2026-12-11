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

namespace local_studymode;

use context_course;
use context_system;
use core_course_category;
use core_question\local\bank\question_bank_helper;
use core_question\local\bank\question_version_status;
use moodle_url;
use stdClass;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages each learner's private Personal Study Space (question bank + self-study quizzes)
 * available in Study Mode so self-study does not depend on teachers creating review questions.
 *
 * Each user's space is backed by a hidden private Moodle course in a dedicated hidden category.
 * Inside that personal course ONLY, the owner is granted a tightly-scoped course-level role
 * (studymodeowner) while Study Mode is active, giving full native Question Bank and Quiz
 * authoring + real (non-preview) Quiz attempt capabilities without exposing any permissions
 * on teachers' courses.
 *
 * @package   local_studymode
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class space_manager {
    /** @var string Shortname of the course-level role granted to a user inside their own personal study course. */
    public const OWNER_ROLE_SHORTNAME = 'studymodeowner';

    /** @var string Idnumber of the hidden course category that holds personal study courses. */
    public const CATEGORY_IDNUMBER = 'local_studymode_spaces';

    /** @var string Table name storing user-to-personal-course mappings. */
    public const TABLE = 'local_studymode_space';

    /**
     * Capabilities granted to the studymodeowner role (ONLY inside the user's own private personal course).
     *
     * Deliberately excludes mod/quiz:preview so quiz attempts count as real attempts
     * (enabling scores, review, pie-chart analytics, and local_quizretry), and excludes
     * moodle/course:update so the private course cannot be made public.
     *
     * @var string[]
     */
    public const OWNER_CAPABILITIES = [
        // Course access & activity management in own private space.
        'moodle/course:view',
        'moodle/course:viewhiddencourses',
        'moodle/course:viewhiddenactivities',
        'moodle/course:viewhiddensections',
        'moodle/course:manageactivities',
        'moodle/course:activityvisibility',
        'moodle/course:sectionvisibility',
        'moodle/course:movesections',

        // Native Moodle 5.x Question Bank (mod_qbank) & question authoring.
        'mod/qbank:view',
        'mod/qbank:addinstance',
        'moodle/question:add',
        'moodle/question:editmine',
        'moodle/question:editall',
        'moodle/question:viewmine',
        'moodle/question:viewall',
        'moodle/question:usemine',
        'moodle/question:useall',
        'moodle/question:movemine',
        'moodle/question:moveall',
        'moodle/question:managecategory',
        'moodle/question:tagmine',
        'moodle/question:tagall',
        'moodle/question:commentmine',
        'moodle/question:commentall',
        'moodle/question:flag',

        // Native Quiz authoring + real learner attempts (without preview).
        'mod/quiz:view',
        'mod/quiz:addinstance',
        'mod/quiz:manage',
        'mod/quiz:attempt',
        'mod/quiz:reviewmyattempts',
        'mod/quiz:customisequestionnumbers',
    ];

    /** @var int|false|null Cached owner role ID. */
    private static $cachedownerroleid = null;

    /**
     * Clear in-memory static caches.
     */
    public static function reset_cache(): void {
        self::$cachedownerroleid = null;
    }

    /**
     * Return the role ID of the studymodeowner role, or null if not yet created.
     *
     * @param bool $reset Whether to bypass the static cache.
     * @return int|null
     */
    public static function get_owner_role_id(bool $reset = false): ?int {
        global $DB;

        if ($reset || self::$cachedownerroleid === null) {
            $roleid = $DB->get_field('role', 'id', ['shortname' => self::OWNER_ROLE_SHORTNAME]);
            self::$cachedownerroleid = $roleid ? (int) $roleid : false;
        }

        return self::$cachedownerroleid === false ? null : self::$cachedownerroleid;
    }

    /**
     * Create (if missing) and configure the studymodeowner course-level role and its capabilities.
     *
     * Safe to call multiple times (idempotent).
     *
     * @return int The owner role ID.
     */
    public static function ensure_owner_role_configured(): int {
        global $DB;

        $roleid = self::get_owner_role_id(true);
        if ($roleid === null) {
            $roleid = (int) create_role(
                get_string('ownerrolename', manager::COMPONENT),
                self::OWNER_ROLE_SHORTNAME,
                get_string('ownerroledescription', manager::COMPONENT),
                ''
            );
            self::$cachedownerroleid = $roleid;
        }

        // Only assignable at course level (never system-wide).
        set_role_contextlevels($roleid, [CONTEXT_COURSE]);

        $syscontext = context_system::instance();
        foreach (self::OWNER_CAPABILITIES as $cap) {
            if ($DB->record_exists('capabilities', ['name' => $cap]) && get_capability_info($cap)) {
                $existing = $DB->get_record('role_capabilities', [
                    'roleid' => $roleid,
                    'capability' => $cap,
                    'contextid' => $syscontext->id,
                ]);
                if (!$existing || (int) $existing->permission !== CAP_ALLOW) {
                    assign_capability($cap, CAP_ALLOW, $roleid, $syscontext->id, true);
                }
            }
        }

        return $roleid;
    }

    /**
     * Check whether the local_studymode_space table exists (guards against pre-upgrade calls).
     *
     * @return bool
     */
    public static function is_table_ready(): bool {
        global $DB;
        return $DB->get_manager()->table_exists(self::TABLE);
    }

    /**
     * Check whether the current user can access their Personal Study Space.
     *
     * @param int|null $userid User ID; defaults to current user.
     * @return bool
     */
    public static function can_use_space(?int $userid = null): bool {
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return false;
        }
        if (!self::is_table_ready()) {
            return false;
        }
        $syscontext = context_system::instance();
        if (!manager::is_active($userid, $syscontext)) {
            return false;
        }
        if (get_capability_info('local/studymode:usespace') && !has_capability('local/studymode:usespace', $syscontext, $userid)) {
            return false;
        }
        return true;
    }

    /**
     * Ensure the hidden course category for personal study spaces exists and return its ID.
     *
     * @return int Category ID.
     */
    public static function ensure_category(): int {
        global $DB;

        $catid = $DB->get_field('course_categories', 'id', ['idnumber' => self::CATEGORY_IDNUMBER]);
        if ($catid) {
            return (int) $catid;
        }

        $category = core_course_category::create([
            'name' => get_string('spacecategoryname', manager::COMPONENT),
            'idnumber' => self::CATEGORY_IDNUMBER,
            'description' => get_string('spacecategorydesc', manager::COMPONENT),
            'descriptionformat' => FORMAT_PLAIN,
            'visible' => 0,
            'parent' => 0,
        ]);

        return (int) $category->id;
    }

    /**
     * Return the user's space record if it exists and its backing course still exists.
     *
     * @param int $userid User ID.
     * @return stdClass|null
     */
    public static function get_user_space(int $userid): ?stdClass {
        global $DB;

        if (!self::is_table_ready()) {
            return null;
        }

        $space = $DB->get_record(self::TABLE, ['userid' => $userid]);
        if (!$space) {
            return null;
        }

        if (!$DB->record_exists('course', ['id' => $space->courseid])) {
            $DB->delete_records(self::TABLE, ['id' => $space->id]);
            return null;
        }

        return $space;
    }

    /**
     * Grant or revoke the studymodeowner role on the user's personal course (if one exists)
     * when Study Mode is toggled on or off.
     *
     * @param int $userid User ID.
     * @param bool $enable True to grant access, false to revoke.
     */
    public static function sync_user_access(int $userid, bool $enable): void {
        $space = self::get_user_space($userid);
        if (!$space) {
            return;
        }

        $ownerroleid = self::get_owner_role_id();
        if (!$ownerroleid) {
            if (!$enable) {
                return;
            }
            $ownerroleid = self::ensure_owner_role_configured();
        }

        $coursecontext = context_course::instance($space->courseid, IGNORE_MISSING);
        if (!$coursecontext) {
            return;
        }

        if ($enable) {
            role_assign($ownerroleid, $userid, $coursecontext->id, manager::COMPONENT);
        } else {
            role_unassign($ownerroleid, $userid, $coursecontext->id, manager::COMPONENT);
        }
    }

    /**
     * Lazily provision (or validate and repair) the user's private Personal Study Space:
     * a hidden personal course + owner role assignment + default personal Question Bank.
     *
     * @param int $userid User ID.
     * @return stdClass The local_studymode_space record.
     */
    public static function ensure_user_space(int $userid): stdClass {
        global $CFG, $DB, $USER;

        require_once($CFG->dirroot . '/course/lib.php');

        $ownerroleid = self::ensure_owner_role_configured();
        $space = self::get_user_space($userid);
        $now = time();

        if (!$space) {
            $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
            $idnumber = 'local_studymode_u' . $userid;
            $course = $DB->get_record('course', ['idnumber' => $idnumber]);

            if (!$course) {
                $categoryid = self::ensure_category();

                $shortname = 'studymode-u' . $userid;
                if ($DB->record_exists('course', ['shortname' => $shortname])) {
                    $shortname .= '-' . $now;
                }

                $coursedata = (object) [
                    'category' => $categoryid,
                    'fullname' => get_string('spacecoursefullname', manager::COMPONENT, fullname($user)),
                    'shortname' => $shortname,
                    'idnumber' => $idnumber,
                    'summary' => get_string('spacecoursesummary', manager::COMPONENT),
                    'summaryformat' => FORMAT_PLAIN,
                    'format' => 'topics',
                    'numsections' => 1,
                    'visible' => 0,
                    'newsitems' => 0,
                    'showgrades' => 1,
                    'showreports' => 0,
                    'enablecompletion' => 0,
                ];

                $course = create_course($coursedata);
            }

            $space = (object) [
                'userid' => $userid,
                'courseid' => (int) $course->id,
                'qbankcmid' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $space->id = $DB->insert_record(self::TABLE, $space);
        } else {
            $course = get_course($space->courseid);
        }

        // Ensure the user currently holds the studymodeowner role in their personal course.
        $coursecontext = context_course::instance($course->id);
        role_assign($ownerroleid, $userid, $coursecontext->id, manager::COMPONENT);

        if ($userid === (int) $USER->id) {
            reload_all_capabilities();
        }

        // Ensure the default personal Question Bank (mod_qbank) exists.
        $qbankcm = null;
        if (!empty($space->qbankcmid)) {
            $modinfo = get_fast_modinfo($course);
            if (isset($modinfo->cms[$space->qbankcmid]) && !$modinfo->cms[$space->qbankcmid]->deletioninprogress) {
                $qbankcm = $modinfo->cms[$space->qbankcmid];
            }
        }

        if (!$qbankcm) {
            // Check if any mod_qbank already exists in this personal course.
            $modinfo = get_fast_modinfo($course);
            $qbanks = $modinfo->get_instances_of('qbank');
            foreach ($qbanks as $existingcm) {
                if (!$existingcm->deletioninprogress) {
                    $qbankcm = $existingcm;
                    break;
                }
            }
        }

        if (!$qbankcm) {
            $bankname = question_bank_helper::get_bank_name_string(
                'defaultqbankname',
                manager::COMPONENT
            );
            $qbankcm = question_bank_helper::create_default_open_instance(
                $course,
                $bankname,
                question_bank_helper::TYPE_STANDARD
            );
        }

        if ((int) $space->qbankcmid !== (int) $qbankcm->id) {
            $space->qbankcmid = (int) $qbankcm->id;
            $space->timemodified = time();
            $DB->update_record(self::TABLE, $space);
        }

        return $space;
    }

    /**
     * Check whether a given return URL points into the user's personal study course or one of its modules.
     *
     * @param moodle_url $url URL to inspect.
     * @param int $userid User ID.
     * @return bool
     */
    public static function is_user_space_url(moodle_url $url, int $userid): bool {
        global $DB;

        $space = self::get_user_space($userid);
        if (!$space) {
            return false;
        }

        $courseid = (int) $space->courseid;
        $path = $url->get_path();

        // Direct course URLs (e.g. /course/view.php?id=X, /question/banks.php?courseid=X, /course/modedit.php?course=X).
        foreach (['courseid', 'course'] as $param) {
            $val = $url->get_param($param);
            if ($val !== null && (int) $val === $courseid) {
                return true;
            }
        }
        if (strpos($path, '/course/view.php') !== false && (int) $url->get_param('id') === $courseid) {
            return true;
        }

        // Course module URLs (e.g. /question/edit.php?cmid=X, /mod/quiz/view.php?id=X, /mod/quiz/edit.php?cmid=X).
        $cmid = (int) ($url->get_param('cmid') ?? 0);
        if (!$cmid && (strpos($path, '/mod/quiz/') !== false || strpos($path, '/mod/qbank/') !== false)) {
            $cmid = (int) ($url->get_param('id') ?? 0);
        }
        if (!$cmid && strpos($path, '/course/modedit.php') !== false) {
            $cmid = (int) ($url->get_param('update') ?? 0);
        }
        if ($cmid > 0) {
            $cmcourse = $DB->get_field('course_modules', 'course', ['id' => $cmid]);
            if ($cmcourse && (int) $cmcourse === $courseid) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build template context data summarizing the user's personal Question Banks and Quizzes.
     *
     * @param stdClass $space The local_studymode_space record.
     * @return array
     */
    public static function get_space_summary(stdClass $space): array {
        global $DB;

        $course = get_course($space->courseid);
        $modinfo = get_fast_modinfo($course);

        // Gather personal Question Banks (mod_qbank instances) and count active questions.
        $qbankcontextids = [];
        $qbanks = [];
        foreach ($modinfo->get_instances_of('qbank') as $cm) {
            if ($cm->deletioninprogress) {
                continue;
            }
            $qbankcontextids[] = $cm->context->id;
            $qbanks[] = [
                'cmid' => (int) $cm->id,
                'name' => $cm->get_formatted_name(),
                'url' => (new moodle_url('/question/edit.php', ['cmid' => $cm->id]))->out(false),
            ];
        }

        $questioncount = 0;
        if (!empty($qbankcontextids)) {
            [$insql, $params] = $DB->get_in_or_equal($qbankcontextids, SQL_PARAMS_NAMED, 'ctx');
            $params['hidden'] = question_version_status::QUESTION_STATUS_HIDDEN;
            $sql = "SELECT COUNT(DISTINCT qbe.id)
                      FROM {question_categories} qc
                      JOIN {question_bank_entries} qbe ON qbe.questioncategoryid = qc.id
                      JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                     WHERE qc.contextid $insql
                       AND qv.status <> :hidden";
            $questioncount = (int) $DB->count_records_sql($sql, $params);
        }

        // Gather personal Quizzes (mod_quiz instances) and their question slot counts.
        $quizcms = [];
        $quizids = [];
        foreach ($modinfo->get_instances_of('quiz') as $cm) {
            if ($cm->deletioninprogress) {
                continue;
            }
            $quizcms[] = $cm;
            $quizids[] = (int) $cm->instance;
        }

        $slotcounts = [];
        if (!empty($quizids)) {
            [$insql, $params] = $DB->get_in_or_equal($quizids, SQL_PARAMS_NAMED, 'qid');
            $records = $DB->get_records_sql(
                "SELECT quizid, COUNT(id) AS cnt FROM {quiz_slots} WHERE quizid $insql GROUP BY quizid",
                $params
            );
            foreach ($records as $rec) {
                $slotcounts[(int) $rec->quizid] = (int) $rec->cnt;
            }
        }

        $quizzes = [];
        foreach ($quizcms as $cm) {
            $qcount = $slotcounts[(int) $cm->instance] ?? 0;
            $quizzes[] = [
                'cmid' => (int) $cm->id,
                'name' => $cm->get_formatted_name(),
                'questioncount' => $qcount,
                'hasquestions' => $qcount > 0,
                'viewurl' => (new moodle_url('/mod/quiz/view.php', ['id' => $cm->id]))->out(false),
                'editquestionsurl' => (new moodle_url('/mod/quiz/edit.php', ['cmid' => $cm->id]))->out(false),
                'settingsurl' => (new moodle_url('/course/modedit.php', ['update' => $cm->id, 'return' => 1]))->out(false),
            ];
        }

        return [
            'courseid' => (int) $course->id,
            'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'defaultqbankurl' => (new moodle_url('/question/edit.php', ['cmid' => $space->qbankcmid]))->out(false),
            'managebanksurl' => (new moodle_url('/question/banks.php', ['courseid' => $course->id]))->out(false),
            'createquizurl' => (new moodle_url('/course/modedit.php', [
                'add' => 'quiz',
                'course' => $course->id,
                'section' => 0,
                'return' => 0,
            ]))->out(false),
            'questioncount' => $questioncount,
            'qbanks' => $qbanks,
            'hasmultiplebanks' => count($qbanks) > 1,
            'quizzes' => $quizzes,
            'hasquizzes' => !empty($quizzes),
            'quizcount' => count($quizzes),
        ];
    }
}
