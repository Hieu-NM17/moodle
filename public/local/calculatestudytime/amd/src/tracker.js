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
 * Quiz attempt time heartbeat tracker.
 *
 * Pauses counting when:
 * - User is on a studytimer break
 * - Browser tab is hidden / switched away
 * - User is idle for more than idleTimeoutSeconds (default 60s)
 *
 * @module     local_calculatestudytime/tracker
 * @copyright  2026 Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

let initialized = false;

/**
 * Check whether the user is currently on a break in local_studytimer.
 *
 * @return {boolean}
 */
const isOnBreak = () => {
    const breakOverlay = document.getElementById('local-studytimer-break-overlay');
    if (breakOverlay && !breakOverlay.classList.contains('d-none')) {
        return true;
    }
    const statusPill = document.getElementById('local-studytimer-status-pill');
    if (statusPill && statusPill.classList.contains('is-break')) {
        return true;
    }
    return false;
};

/**
 * Check whether the browser tab is currently hidden.
 *
 * @return {boolean}
 */
const isTabHidden = () => document.visibilityState !== 'visible' || Boolean(document.hidden);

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
    const idleTimeoutMs = Math.max(5, Number(config.idleTimeoutSeconds) || 60) * 1000;
    const courseId = Number(config.courseid) || 0;

    let lastTick = Date.now();
    let lastActivity = Date.now();
    let accumulatedSeconds = 0;
    let inFlight = false;

    const isIdle = (now) => (now - lastActivity) > idleTimeoutMs;
    const shouldTrack = (now) => !isTabHidden() && !isOnBreak() && !isIdle(now);

    const markActivity = () => {
        const now = Date.now();
        if (isIdle(now)) {
            lastTick = now;
        }
        lastActivity = now;
    };

    ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll', 'wheel', 'click'].forEach((eventName) => {
        document.addEventListener(eventName, markActivity, {passive: true});
    });
    window.addEventListener('focus', markActivity);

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

    // Count elapsed time only while tab is visible, not on break, and user is not idle (> 60s).
    window.setInterval(() => {
        const now = Date.now();
        if (!shouldTrack(now)) {
            lastTick = now;
            if (accumulatedSeconds >= 1) {
                flush();
            }
            return;
        }

        const deltaSeconds = Math.min(120, Math.max(0, (now - lastTick) / 1000));
        lastTick = now;

        accumulatedSeconds += deltaSeconds;

        if (accumulatedSeconds >= heartbeatInterval) {
            flush();
        }
    }, 1000);

    document.addEventListener('visibilitychange', () => {
        const now = Date.now();
        if (isTabHidden()) {
            if (!isOnBreak() && !isIdle(now)) {
                const deltaSeconds = Math.min(120, Math.max(0, (now - lastTick) / 1000));
                accumulatedSeconds += deltaSeconds;
            }
            lastTick = now;
            flush();
        } else {
            // Returning to tab: discard any time spent while tab was hidden.
            lastTick = now;
            lastActivity = now;
        }
    });

    window.addEventListener('pagehide', () => {
        const now = Date.now();
        if (shouldTrack(now)) {
            const deltaSeconds = Math.min(120, Math.max(0, (now - lastTick) / 1000));
            accumulatedSeconds += deltaSeconds;
        }
        lastTick = now;
        flush();
    });
};
