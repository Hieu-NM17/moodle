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
 * Active study time heartbeat tracker (course-aware).
 *
 * @module     local_calculatestudytime/tracker
 * @copyright  2026 Khoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

let initialized = false;

/**
 * Update top KPI cards on Dashboard if present.
 *
 * @param {Object} stats
 */
const updateKpiCards = (stats) => {
    const dashboard = document.getElementById('local-calculatestudytime-dashboard');
    if (!dashboard || !stats) {
        return;
    }
    ['today', 'week', 'month', 'year'].forEach((key) => {
        const formatted = stats[key + 'formatted'];
        if (!formatted) {
            return;
        }
        const valueEl = dashboard.querySelector('[data-studytime-key="' + key + '"] .local-cst-kpi-value');
        if (valueEl) {
            valueEl.textContent = formatted;
        }
    });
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
 * Initialize the active study time tracker.
 *
 * @param {Object} config
 */
export const init = (config = {}) => {
    if (initialized) {
        return;
    }
    initialized = true;

    const heartbeatInterval = Math.max(5, Number(config.heartbeatInterval) || 30);
    const idleTimeoutMs = Math.max(30, Number(config.idleTimeout) || 150) * 1000;
    const courseId = Number(config.courseid) || 0;

    let lastActivity = Date.now();
    let lastTick = Date.now();
    let accumulatedSeconds = 0;
    let inFlight = false;

    const markActive = () => {
        lastActivity = Date.now();
    };

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach((evt) => {
        window.addEventListener(evt, markActive, {passive: true});
    });

    const flush = () => {
        const secondsToSend = Math.floor(accumulatedSeconds);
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
            inFlight = false;
        });
    };

    window.setInterval(() => {
        const now = Date.now();
        const deltaSeconds = Math.min(5, Math.max(0, (now - lastTick) / 1000));
        lastTick = now;

        const isVisible = document.visibilityState === 'visible';
        const isActive = (now - lastActivity) < idleTimeoutMs;

        if (isVisible && isActive) {
            accumulatedSeconds += deltaSeconds;
        }

        if (accumulatedSeconds >= heartbeatInterval) {
            flush();
        }
    }, 1000);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            flush();
        } else {
            lastTick = Date.now();
            markActive();
        }
    });

    window.addEventListener('pagehide', flush);
};
