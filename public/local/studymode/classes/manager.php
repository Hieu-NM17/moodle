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

use context;
use context_system;

/**
 * Manages the Study Mode role, capabilities, and per-user activation state.
 *
 * @package   local_studymode
 * @copyright 2026 Hieu-NM17
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var string Frankenstyle component name used for self-managed role assignments. */
    public const COMPONENT = 'local_studymode';

    /** @var string Shortname of the Moodle role representing Study Mode. */
    public const ROLE_SHORTNAME = 'studymode';

    /** @var string[] Capabilities granted exclusively to the Study Mode role. */
    public const STUDY_CAPABILITIES = [
        'local/studytimer:use',
        'local/quizretry:use',
        'local/studymode:usespace',
    ];

    /** @var string[] Role archetypes allowed to switch into Study Mode via Moodle's native "Switch role to...". */
    public const SWITCH_FROM_ARCHETYPES = [
        'manager',
        'coursecreator',
        'editingteacher',
        'teacher',
    ];

    /** @var int|false|null Cached role ID for the current request (false = checked and missing, null = unchecked). */
    private static $cachedroleid = null;

    /** @var array<string, bool> Per-request cache of is_active() results keyed by "{userid}:{contextid}". */
    private static array $activecache = [];

    /**
     * Clear in-memory request caches.
     */
    public static function reset_cache(): void {
        self::$cachedroleid = null;
        self::$activecache = [];
    }

    /**
     * Return the role ID of the Study Mode role, or null if not yet created.
     *
     * @param bool $reset Whether to bypass the static cache.
     * @return int|null
     */
    public static function get_role_id(bool $reset = false): ?int {
        global $DB;

        if ($reset || self::$cachedroleid === null) {
            $roleid = $DB->get_field('role', 'id', ['shortname' => self::ROLE_SHORTNAME]);
            self::$cachedroleid = $roleid ? (int) $roleid : false;
        }

        return self::$cachedroleid === false ? null : self::$cachedroleid;
    }

    /**
     * Create (if missing) and configure the Study Mode role, context levels, switch rules, and capabilities.
     *
     * Safe to call multiple times (idempotent).
     *
     * @return int The Study Mode role ID.
     */
    public static function ensure_role_configured(): int {
        global $DB;

        $roleid = self::get_role_id(true);
        $isnew = false;

        if ($roleid === null) {
            $roleid = (int) create_role(
                get_string('rolename', self::COMPONENT),
                self::ROLE_SHORTNAME,
                get_string('roledescription', self::COMPONENT),
                'student'
            );
            $isnew = true;
            self::$cachedroleid = $roleid;
        }

        // Allow assigning the role at both System level (self-toggle / site-wide study) and Course level.
        set_role_contextlevels($roleid, [CONTEXT_SYSTEM, CONTEXT_COURSE]);

        if ($isnew) {
            // Seed baseline student permissions so course enrolment / "Switch role to..." behaves like a learner.
            reset_role_capabilities($roleid);
        }

        // Allow staff roles to preview Study Mode via Moodle's native "Switch role to..." in courses.
        foreach (self::SWITCH_FROM_ARCHETYPES as $archetype) {
            $fromroles = get_archetype_roles($archetype);
            foreach ($fromroles as $fromrole) {
                if (!$DB->record_exists('role_allow_switch', ['roleid' => $fromrole->id, 'allowswitch' => $roleid])) {
                    core_role_set_switch_allowed($fromrole->id, $roleid);
                }
            }
        }

        self::sync_study_capabilities($roleid);
        space_manager::ensure_owner_role_configured();

        return $roleid;
    }

    /**
     * Ensure all Study Mode capabilities that currently exist in the database are allowed for the Study Mode role.
     *
     * @param int|null $roleid Optional role ID; looked up automatically if omitted.
     */
    public static function sync_study_capabilities(?int $roleid = null): void {
        global $DB;

        $roleid = $roleid ?? self::get_role_id();
        if (!$roleid) {
            return;
        }

        $syscontext = context_system::instance();
        $caps = array_merge(self::STUDY_CAPABILITIES, ['local/studymode:toggle']);

        foreach ($caps as $cap) {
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
    }

    /**
     * Check whether the given user is currently in Study Mode in the given context.
     *
     * Deliberately checks actual Study Mode role activation (either via Moodle's native "Switch role to..."
     * or an active role assignment at system/course/parent context) rather than relying solely on
     * has_capability(), so Site Administrators also stay in normal mode unless they activate Study Mode.
     *
     * @param int|null $userid User ID; defaults to the current logged-in user.
     * @param context|null $context Context to evaluate; defaults to $PAGE->context or system context.
     * @return bool
     */
    public static function is_active(?int $userid = null, ?context $context = null): bool {
        global $DB, $PAGE, $USER;

        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return false;
        }

        $userid = $userid ?? (int) $USER->id;
        if ($userid <= 0) {
            return false;
        }

        $roleid = self::get_role_id();
        if (!$roleid) {
            return false;
        }

        if ($context === null) {
            $context = (!empty($PAGE) && $PAGE->context instanceof context)
                ? $PAGE->context
                : context_system::instance();
        }

        // Check Moodle's native "Switch role to..." in the current course context first.
        if ($userid === (int) $USER->id) {
            $coursecontext = $context->get_course_context(false);
            if ($coursecontext && !empty($USER->access['rsw'][$coursecontext->path])) {
                return (int) $USER->access['rsw'][$coursecontext->path] === $roleid;
            }
        }

        $cachekey = $userid . ':' . $context->id;
        if (array_key_exists($cachekey, self::$activecache)) {
            return self::$activecache[$cachekey];
        }

        $contextids = $context->get_parent_context_ids(true);
        if (empty($contextids)) {
            $contextids = [context_system::instance()->id];
        }

        [$insql, $params] = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED, 'ctx');
        $params['roleid'] = $roleid;
        $params['userid'] = $userid;

        $active = $DB->record_exists_select(
            'role_assignments',
            "roleid = :roleid AND userid = :userid AND contextid $insql",
            $params
        );

        self::$activecache[$cachekey] = $active;
        return $active;
    }

    /**
     * Check whether the user currently has a self-toggled Study Mode role assignment at system context.
     *
     * @param int|null $userid User ID; defaults to the current logged-in user.
     * @return bool
     */
    public static function is_self_assigned(?int $userid = null): bool {
        global $DB, $USER;

        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return false;
        }

        $userid = $userid ?? (int) $USER->id;
        $roleid = self::get_role_id();
        if (!$roleid || $userid <= 0) {
            return false;
        }

        return $DB->record_exists('role_assignments', [
            'roleid' => $roleid,
            'userid' => $userid,
            'contextid' => context_system::instance()->id,
            'component' => self::COMPONENT,
        ]);
    }

    /**
     * Check whether the user is allowed to toggle Study Mode via the navbar control.
     *
     * @param int|null $userid User ID; defaults to the current logged-in user.
     * @return bool
     */
    public static function can_toggle(?int $userid = null): bool {
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return false;
        }

        if (self::get_role_id() === null || !get_capability_info('local/studymode:toggle')) {
            return false;
        }

        return has_capability('local/studymode:toggle', context_system::instance(), $userid);
    }

    /**
     * Enable or disable self-assigned Study Mode for a user at system context.
     *
     * Also synchronizes any active course-level "Switch role to..." (rsw) state for the current user:
     * when a user has switched to another role (e.g. Student) in a course and turns Study Mode ON,
     * Moodle's rsw otherwise overrides system-level role assignments and blocks Study Mode capabilities.
     * We switch the active rsw to the Study Mode role (remembering the previous switched role in session)
     * and restore the previous switched role when Study Mode is turned OFF.
     *
     * @param int $userid Target user ID.
     * @param bool $enable True to enter Study Mode, false to leave it.
     * @return bool The resulting enabled state.
     */
    public static function set_active(int $userid, bool $enable): bool {
        global $DB, $SESSION, $USER;

        $roleid = self::get_role_id() ?? self::ensure_role_configured();
        $syscontext = context_system::instance();

        if ($enable) {
            self::sync_study_capabilities($roleid);
            role_assign($roleid, $userid, $syscontext->id, self::COMPONENT);
            space_manager::sync_user_access($userid, true);
        } else {
            role_unassign($roleid, $userid, $syscontext->id, self::COMPONENT);
            space_manager::sync_user_access($userid, false);
        }

        self::reset_cache();

        if ($userid === (int) $USER->id) {
            reload_all_capabilities();

            if ($enable) {
                if (!empty($USER->access['rsw']) && is_array($USER->access['rsw'])) {
                    if (empty($SESSION->local_studymode_prev_rsw) || !is_array($SESSION->local_studymode_prev_rsw)) {
                        $SESSION->local_studymode_prev_rsw = [];
                    }
                    foreach ($USER->access['rsw'] as $path => $switchedroleid) {
                        if ((int) $switchedroleid !== $roleid) {
                            $ctxrecord = $DB->get_record('context', ['path' => $path]);
                            if ($ctxrecord) {
                                $rswcontext = context::instance_by_id($ctxrecord->id);
                                if (!isset($SESSION->local_studymode_prev_rsw[$path])) {
                                    $SESSION->local_studymode_prev_rsw[$path] = (int) $switchedroleid;
                                }
                                role_switch($roleid, $rswcontext);
                            }
                        }
                    }
                }
            } else if (!empty($SESSION->local_studymode_prev_rsw) && is_array($SESSION->local_studymode_prev_rsw)) {
                foreach ($SESSION->local_studymode_prev_rsw as $path => $prevroleid) {
                    if (!empty($USER->access['rsw'][$path]) && (int) $USER->access['rsw'][$path] === $roleid) {
                        $ctxrecord = $DB->get_record('context', ['path' => $path]);
                        if ($ctxrecord) {
                            $rswcontext = context::instance_by_id($ctxrecord->id);
                            role_switch((int) $prevroleid, $rswcontext);
                        }
                    }
                }
                unset($SESSION->local_studymode_prev_rsw);
            }
        }

        return $enable;
    }
}
