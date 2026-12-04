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
 * English language strings for local_calculatestudytime.
 *
 * @package   local_calculatestudytime
 * @copyright 2026 Khoa
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Calculate Study Time';
$string['period_day'] = '1 Day (Today)';
$string['period_week'] = '1 Week';
$string['period_month'] = '1 Month';
$string['period_year'] = '1 Year';
$string['goalstitle'] = 'Your Goals';
$string['overallscore'] = 'Overall score';
$string['addsubject'] = '+ Add subject';
$string['examtitle'] = 'Exam Schedule';
$string['examdatelabel'] = 'Exam Date';
$string['daysleftlabel'] = 'Days Remaining';
$string['daysleftvalue'] = '{$a} days';
$string['daysleftunset'] = '_ days';
$string['streaktitle'] = 'Your "Diligence" Chart';
$string['streaksubtitle'] = 'Click a day to view total study time';
$string['hasstudybadge'] = 'Studied';
$string['streakdays'] = '🔥 {$a} day streak';
$string['weeknum'] = 'Week {$a}';
$string['monthyearlabel'] = 'Month {$a->month} / {$a->year}';
$string['weeklytitle'] = 'Weekly Study Time Statistics';
$string['col_date'] = 'Date';
$string['col_total'] = 'Study Time';
$string['row_total'] = 'Total';
$string['generalstudy'] = 'General Study';
$string['totalstudytime'] = 'Total Study Time';
$string['chart7days'] = '7 days';
$string['chart30days'] = '30 days';
$string['closechart'] = 'Close';
$string['save'] = 'Save';
$string['cancel'] = 'Cancel';
$string['subjectnameplaceholder'] = 'Subject name';
$string['targetscoreplaceholder'] = 'Target score';
$string['privacy:metadata:local_calculatestudytime'] = 'Stores daily accumulated active study time for each user and course.';
$string['privacy:metadata:local_calculatestudytime:userid'] = 'The ID of the user.';
$string['privacy:metadata:local_calculatestudytime:studydate'] = 'The study date (YYYY-MM-DD).';
$string['privacy:metadata:local_calculatestudytime:duration'] = 'Total active study time in seconds.';
$string['privacy:metadata:local_calculatestudytime:timecreated'] = 'Timestamp when the record was created.';
$string['privacy:metadata:local_calculatestudytime:timemodified'] = 'Timestamp when the record was last updated.';
$string['privacy:metadata:local_calculatestudytime:courseid'] = 'The course ID (0 for general self-study).';
$string['privacy:metadata:local_calculatestudytime_goal'] = 'Stores user target scores per subject.';
$string['privacy:metadata:local_calculatestudytime_goal:subjectname'] = 'Subject name.';
$string['privacy:metadata:local_calculatestudytime_goal:targetscore'] = 'Target score.';
$string['privacy:metadata:local_calculatestudytime_exam'] = 'Stores user target exam date.';
$string['privacy:metadata:local_calculatestudytime_exam:examdate'] = 'Exam date (YYYY-MM-DD).';
$string['summarytitle'] = 'Study Time Summary & Statistics Chart';
$string['totalaccumulated'] = 'Total Accumulated Study Time';
$string['filter_day'] = 'Day';
$string['filter_week'] = 'Week';
$string['filter_month'] = 'Month';
