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
 * Subsection styles editor.
 *
 * @module    format_onetopic/subsectionstyles
 * @copyright 2026 David Herney Bernal - cirano
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import $ from 'jquery';
import Modal from 'core/modal';
import Notification from 'core/notification';

var $container = null;
var $styleswindow = null;
var currenttype = 'default';
var globalstyles = {};
var $inputtosave = null;

/**
 * Component initialization.
 *
 * @method init
 */
export const init = () => {

    $container = $('#onetopic-subsectionstyles');
    $inputtosave = $container.find('textarea.savecontrol');
    $styleswindow = $('#onetopic-subsectionstyles-window');

    if ($inputtosave.val().trim() !== '') {
        try {
            globalstyles = JSON.parse($inputtosave.val());

            if (globalstyles === null) {
                globalstyles = {};
            }
        } catch (e) {
            // eslint-disable-next-line no-console
            console.error(e);
            globalstyles = {};
        }

        applyStyles();
    }

    var $colorpicker = $styleswindow.find('.colorpicker');
    var $setcolor = $colorpicker.find('[data-action="setcolor"]');
    var $colorpickerinput = $colorpicker.find('input');

    // Color picker control.
    $styleswindow.find('[data-control="colorpicker"]').on('click', function() {
        var $node = $(this);

        $colorpicker.show();
        $colorpickerinput.val($node.val());
        $setcolor.data('target', $node);
    }).on('change', function() {
        var $node = $(this);
        var color = $node.val().trim();

        $node.css('background-color', color);
    });

    $setcolor.on('click', function(e) {
        e.preventDefault();

        $colorpicker.hide();
        $setcolor.data('target').val($colorpickerinput.val()).trigger('change');
    });

    $colorpicker.find('[data-action="cancel"]').on('click', function() {
        $colorpicker.hide();
    });

    var title = $styleswindow.data('title');

    // Initialize the modal window.
    Modal.create({
        'title': title,
        'body': ''
    }).then(function(modal) {
        var $modalBody = modal.getBody();
        $styleswindow.show();
        $modalBody.append($styleswindow);
        $styleswindow.data('modal', modal);
        return modal;
    }).catch(Notification.exception);

    // Cancel the styles.
    $styleswindow.find('[data-action="cancelstyles"]').on('click', function() {
        $styleswindow.data('modal').hide();
    });

    // Save the styles.
    $styleswindow.find('[data-action="setstyles"]').on('click', function() {
        var modal = $styleswindow.data('modal');
        var newstyles = {};

        $styleswindow.find('[data-style]').each(function() {
            var $node = $(this);
            var key = $node.data('style');
            var value = $node.val();

            if (value !== '') {
                newstyles[key] = value;
            }
        });

        globalstyles[currenttype] = newstyles;
        $inputtosave.val(JSON.stringify(globalstyles));
        applyStyles();

        modal.hide();
    });

    var types = ['default', 'activityitem'];
    types.forEach(type => {
        $('#onetopic-subsectionstyles #subsectionstyleset' + type).on('click', function(e) {
            e.preventDefault();
            showStylesWindow(type);
        });
    });

    // Clear all styles.
    $('#onetopic-subsectionstyles #subsectionstyleclear').on('click', function(e) {
        e.preventDefault();
        globalstyles = {};
        $inputtosave.val('');
        applyStyles();
    });

    // Nav pills for switching subsection view previews.
    $('#subsectionstyles-viewpills a[data-toggle="pill"]').on('click', function(e) {
        e.preventDefault();
        var $pill = $(this);
        var target = $pill.attr('href');

        $('#subsectionstyles-viewpills .nav-link').removeClass('active').attr('aria-selected', 'false');
        $('#subsectionstyles-viewcontent .tab-pane').removeClass('show active');

        $pill.addClass('active').attr('aria-selected', 'true');
        $(target).addClass('show active');
    });

    // Toggle the sample content in the collapsible preview.
    $container.find('[data-for="sectiontoggler"]').on('click', function(e) {
        e.preventDefault();
        var $toggler = $(this);
        var $content = $('#' + $toggler.attr('aria-controls'));
        var expanded = !$content.hasClass('show');

        $content.toggleClass('show', expanded);
        $toggler.toggleClass('collapsed', !expanded).attr('aria-expanded', expanded ? 'true' : 'false');
    });

};

/**
 * Show the styles window with the current styles for the given type.
 *
 * @param {string} type
 */
var showStylesWindow = function(type) {

    currenttype = type;
    $styleswindow.find('[data-style]').each(function() {
        var $node = $(this);

        if ($node.is('input[type="text"]') || $node.is('input[type="hidden"]')) {
            $node.val('');
            $node.trigger('change');
        } else if ($node.is('select')) {
            $node.find('option').first().prop('selected', true);
        }
    });

    if (globalstyles[type] !== undefined) {
        var currentstyles = globalstyles[type];

        Object.entries(currentstyles).forEach(([key, value]) => {
            $styleswindow.find('[data-style="' + key + '"]').val(value);

            // Apply the color.
            $styleswindow.find('[data-control="colorpicker"]').trigger('change');
        });
    }

    $styleswindow.data('modal').show();

};

/**
 * Build CSS declarations from a styles object, resolving units.
 *
 * @param {Object} styles
 * @param {boolean} important
 * @return {string}
 */
var buildDeclarations = function(styles, important) {

    var withunits = ['font-size', 'line-height', 'margin', 'padding', 'border-width', 'border-radius'];
    var declarations = '';
    var units = [];
    var stylesarray = Object.entries(styles);
    var suffix = important ? '!important' : '';

    // Check if exist units for some rules.
    stylesarray.forEach(([key, value]) => {
        if (key.indexOf('unit-') === 0) {
            key = key.replace('unit-', '');
            units[key] = value;
        }
    });

    stylesarray.forEach(([key, value]) => {
        // Exclude units rules.
        if (key.indexOf('unit-') === 0) {
            return;
        }

        // If exist a unit for the rule, apply it.
        if (units[key] !== undefined) {
            value = value + units[key];
        } else if (withunits.indexOf(key) !== -1) {
            value = value + 'px';
        }

        if (key == 'others') {
            declarations += value + ';';
        } else {
            declarations += key + ':' + value + suffix + ';';
        }
    });

    return declarations;
};

/**
 * Apply the styles to the subsection preview.
 */
var applyStyles = function() {

    var csscontent = '';
    var containerselector = '#onetopic-subsectionstyles .subsection-preview-container';

    if (globalstyles['default'] !== undefined) {
        var styles = globalstyles['default'];

        csscontent += containerselector + '{' + buildDeclarations(styles, false) + '}';

        if (styles['color'] !== undefined) {
            csscontent += containerselector + ' .sectionname a';
            csscontent += '{color:' + styles['color'] + ';}';
        }

        if (styles['background-color']) {
            csscontent += containerselector + ' .section-content-inner';
            csscontent += '{background-color:transparent;}';
        }
    }

    if (globalstyles['activityitem'] !== undefined) {
        var cardstyles = globalstyles['activityitem'];
        var cardselector = containerselector + ' .activity-item';

        csscontent += cardselector + '{' + buildDeclarations(cardstyles, true) + '}';

        if (cardstyles['color'] !== undefined) {
            csscontent += cardselector + ' .activityname a';
            csscontent += '{color:' + cardstyles['color'] + '!important;}';
        }
    }

    var $stylecontainer = $container.find('style');

    if ($stylecontainer.length > 0) {
        $stylecontainer.remove();
    }

    // Clean the CSS for html tags and use a text node so payloads cannot break out of the element.
    csscontent = csscontent.replace(/<[^>]*>/g, '');

    var styleel = document.createElement('style');
    styleel.appendChild(document.createTextNode(csscontent));
    $container.append(styleel);
};
