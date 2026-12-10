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
 * Quiz attempt time heartbeat tracker (counts continuously during attempt, including tab switches).
 *
 * @module     local_calculatestudytime/tracker
 * @copyright  2026 Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

let initialized = false;

/**
 * Update cumulative display if present on the page.
 *
 * @param {Object} stats
 */
const updateKpiCards = (stats) => {
    if (!stats) {
        return;
    }
    const colonEl = document.getElementById('local-cst-total-colon');
    if (colonEl && stats.totalallcolon) {
        colonEl.textContent = stats.totalallcolon;
    }
    const hmEl = document.getElementById('local-cst-total-hm');
    if (hmEl && stats.totalallformatted) {
        hmEl.textContent = '(' + stats.totalallformatted + ')';
    }
};

/**
 * Initialize the quiz attempt time tracker.
 *
 * @param {Object} config
 */
export const init = (config = {}) => {
    if (initialized) {
        return;
    }
    initialized = true;

    const heartbeatInterval = Math.max(5, Number(config.heartbeatInterval) || 30);
    const courseId = Number(config.courseid) || 0;

    let lastTick = Date.now();
    let accumulatedSeconds = 0;
    let inFlight = false;

    const flush = () => {
        const secondsToSend = Math.min(120, Math.floor(accumulatedSeconds));
        if (secondsToSend < 1 || inFlight) {
            return;
        }
        accumulatedSeconds -= secondsToSend;
        inFlight = true;

        Ajax.call([{
            methodname: 'local_calculatestudytime_record_study_time',
            args: {seconds: secondsToSend, courseid: courseId},
        }])[0].then((stats) => {
            updateKpiCards(stats);
            inFlight = false;
            return stats;
        }).catch(() => {
            accumulatedSeconds += secondsToSend;
            inFlight = false;
        });
    };

    // Count elapsed wall-clock time continuously while the quiz attempt is open,
    // including when the user switches to another tab.
    window.setInterval(() => {
        const now = Date.now();
        const deltaSeconds = Math.min(120, Math.max(0, (now - lastTick) / 1000));
        lastTick = now;

        accumulatedSeconds += deltaSeconds;

        if (accumulatedSeconds >= heartbeatInterval) {
            flush();
        }
    }, 1000);

    document.addEventListener('visibilitychange', () => {
        const now = Date.now();
        const deltaSeconds = Math.min(120, Math.max(0, (now - lastTick) / 1000));
        lastTick = now;
        accumulatedSeconds += deltaSeconds;

        if (document.visibilityState === 'hidden' || accumulatedSeconds >= heartbeatInterval) {
            flush();
        }
    });

    window.addEventListener('pagehide', () => {
        const now = Date.now();
        const deltaSeconds = Math.min(120, Math.max(0, (now - lastTick) / 1000));
        lastTick = now;
        accumulatedSeconds += deltaSeconds;
        flush();
    });
};
