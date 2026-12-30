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
 * Contains the delegated section course format output class.
 *
 * @package   format_onetopic
 * @copyright 2025 David Herney - cirano. https://bambuco.co
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_onetopic\output\courseformat\content;

use core\output\renderer_base;
use core_courseformat\output\local\content\delegatedsection as delegatedsection_base;
use format_onetopic\local\appearances;
use stdClass;

/**
 * Class to render a delegated section.
 *
 * @package   format_onetopic
 * @copyright 2025 David Herney - cirano. https://bambuco.co
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delegatedsection extends delegatedsection_base {
    /**
     * Get the display mode of the delegated section.
     *
     * @return string
     */
    public function get_displaymode(): string {
        // Prefer the section_info property so rendering matches get_view_url() after displaymode is cached.
        $mode = $this->section->displaymode;

        if (empty($mode)) {
            $mode = get_config('format_onetopic', 'defaultsubsectionsdisplay');
        }

        return $mode ?? \format_onetopic::SUBSECTIONSDISPLAY_LIST;
    }

    /**
     * Get the resource layout for this delegated section.
     *
     * @return string The resolved resource layout key, or 'default'.
     */
    public function get_resourcelayout(): string {
        return \format_onetopic\local\appearances::get_resourcelayout($this->format, $this->section);
    }

    /**
     * Get the resolved appearance uniquecode for this delegated section.
     *
     * @return string The resolved uniquecode, or empty string if none.
     */
    public function get_appearance_uniquecode(): string {
        return \format_onetopic\local\appearances::get_appearance_uniquecode($this->format, $this->section);
    }

    /**
     * Get the CSS for a specific subsection based on its appearance configuration.
     *
     * @return string The CSS string, or empty if no appearance is configured.
     */
    public function get_appearance_css(): string {
        $options = $this->format->get_format_options($this->section);
        $css = '';

        if (!empty($options['customappearancebysubsections'])) {
            $styles = \format_onetopic\local\appearances::get_styles_by_uniquecode(
                $options['customappearancebysubsections']
            );
            if ($styles) {
                $css .= \format_onetopic\local\appearances::generate_subsection_css($styles, $this->section->id);
            }
        }

        // Subsection content styles go after the appearance so they take precedence.
        if (!empty($options['sectionstyles']) && get_config('format_onetopic', 'enablecustomstyles')) {
            $sectionstyles = json_decode($options['sectionstyles']);
            if (is_object($sectionstyles)) {
                $css .= \format_onetopic\local\appearances::generate_subsection_css($sectionstyles, $this->section->id);
            }
        }

        return $css;
    }

    /**
     * Export this data so it can be used as the context for a mustache template.
     *
     * Uses the core delegated-section export and adds Onetopic layout, appearance and mode data.
     *
     * @param renderer_base $output The renderer calling this function.
     * @return stdClass Data context for a mustache template.
     */
    public function export_for_template(renderer_base $output): stdClass {
        $data = parent::export_for_template($output);

        $displaymode = $this->get_displaymode();
        $data->displaymode = $displaymode;
        $data->displaymodeclass = 'subsection-display-' . $displaymode;

        $resourcelayout = $this->get_resourcelayout();
        if ($resourcelayout !== 'default') {
            $data->resourcelayout = $resourcelayout;
        }

        $appearancecode = $this->get_appearance_uniquecode();
        if (!empty($appearancecode)) {
            $data->appearancecode = $appearancecode;
        }

        if (isset($data->cmlist) && is_object($data->cmlist)) {
            $data->cmlisthtml = $output->render_from_template(
                appearances::get_resourcelayout_template($resourcelayout),
                $data->cmlist
            );
        } else {
            $data->cmlisthtml = '';
        }

        return $data;
    }

    /**
     * Export the activity summary or the activity list for a delegated section.
     *
     * Summary mode shows the activity counter on the parent tab when the page is not being edited or moved.
     * List and collapsible modes always export the activity list, matching core delegated sections.
     *
     * @param stdClass $data The current section data reference.
     * @param renderer_base $output The renderer calling this function.
     * @return bool True when activity data was added.
     */
    protected function add_cm_data(stdClass &$data, renderer_base $output): bool {
        if ($this->get_displaymode() !== \format_onetopic::SUBSECTIONSDISPLAY_SUMMARY) {
            return parent::add_cm_data($data, $output);
        }

        global $destsection, $move;

        $result = false;
        $section = $this->section;
        $format = $this->format;
        $movingsection = !empty($destsection) && !empty($move);

        $showsummary = ($section->section != 0 &&
            $section->section != $format->get_sectionnum() &&
            !$movingsection &&
            !$format->show_editor()
        );

        $showcmlist = $section->uservisible;

        if ($showsummary) {
            $cmsummary = new $this->cmsummaryclass($format, $section);
            $data->cmsummary = $cmsummary->export_for_template($output);
            $data->onlysummary = true;
            $result = true;

            if (!$format->is_section_current($section)) {
                $showcmlist = false;
            }
        }
        if ($showcmlist) {
            $cmlist = new $this->cmlistclass($format, $section);
            $data->cmlist = $cmlist->export_for_template($output);
            $result = true;
        }
        return $result;
    }
}
