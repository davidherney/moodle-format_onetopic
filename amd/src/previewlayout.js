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
 * Switch the pre-rendered resource layout shown in appearance previews.
 *
 * @module     format_onetopic/previewlayout
 * @copyright  2026 David Herney @ BambuCo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {init as initInlineTruncate} from 'format_onetopic/inlinetruncate';

const LAYOUT_CLASSES = ['resourcelayout_cards', 'resourcelayout_inline'];

let bound = false;

/**
 * Show the sample list for a layout and update the class the course CSS expects.
 *
 * @param {string} layout Resource layout key.
 */
const applyLayout = (layout) => {
    const current = layout || 'default';

    document.querySelectorAll('[data-preview-layout-target]').forEach((target) => {
        LAYOUT_CLASSES.forEach((classname) => target.classList.remove(classname));
        if (current !== 'default') {
            target.classList.add('resourcelayout_' + current);
        }
        target.querySelectorAll('[data-preview-layout]').forEach((list) => {
            list.hidden = list.dataset.previewLayout !== current;
        });
    });

    if (current === 'inline') {
        initInlineTruncate();
    }
};

/**
 * Apply the layout after the inline module has finished its first setup.
 *
 * @param {string} layout Resource layout key.
 * @returns {Promise<void>}
 */
const applyLayoutWhenReady = async(layout) => {
    applyLayout(layout);
    if ((layout || 'default') === 'inline') {
        await initInlineTruncate();
    }
};

/**
 * Bind the resource layout selector to the appearance previews.
 */
export const init = () => {
    const select = document.getElementById('id_resourcelayout');
    if (!select || bound) {
        return;
    }
    bound = true;

    const update = () => {
        applyLayoutWhenReady(select.value);
    };
    select.addEventListener('change', update);
    update();
};
