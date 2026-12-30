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

namespace format_onetopic\local;

use core\output\local\dropdown\dialog as dropdown_dialog;
use format_onetopic;

/**
 * Class appearances
 *
 * @package    format_onetopic
 * @copyright  2026 David Herney @ BambuCo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class appearances {
    /** @var array CSS properties that require units */
    const PROPERTIES_WITH_UNITS = ['font-size', 'line-height', 'margin', 'padding', 'border-width', 'border-radius'];

    /** @var array Precedence order for tab style types */
    const STYLES_PRECEDENCE = ['default', 'childs', 'childindex', 'active', 'parent', 'highlighted', 'disabled', 'hover'];

    /** @var array Static cache for computed resource layouts keyed by section id. */
    private static $resourcelayoutcache = [];

    /** @var array Static cache for resolved appearance uniquecodes keyed by section id. */
    private static $appearancecodecache = [];

    /**
     * Get the list of available appearances for a specific section.
     *
     * @param ?int $courseid The course id. Null for site-level only.
     * @param ?bool $issubsection Whether the section is a subsection or not.
     * @return array List of available appearances.
     */
    public static function get_availables_appearances(?int $courseid, ?bool $issubsection = false): array {
        global $DB;

        $type = $issubsection ? 'subsection' : 'section';
        $sql = "SELECT uniquecode, name
                  FROM {format_onetopic_appearances}
                 WHERE type = :type AND (courseid = :siteid";

        $params = ['type' => $type, 'siteid' => SITEID];
        if ($courseid) {
            $sql .= " OR courseid = :courseid";
            $params['courseid'] = $courseid;
        }
        $sql .= ")";

        $records = $DB->get_records_sql($sql, $params);

        $appearances = [];
        foreach ($records as $record) {
            $appearances[$record->uniquecode] = $record->name;
        }

        return $appearances;
    }

    /**
     * Get the styles object from an appearance by its uniquecode.
     *
     * @param string $uniquecode The appearance unique code.
     * @return ?object The styles object from configdata, or null if not found.
     */
    public static function get_styles_by_uniquecode(string $uniquecode): ?object {
        global $DB;

        if (empty($uniquecode)) {
            return null;
        }

        $record = $DB->get_record('format_onetopic_appearances', ['uniquecode' => $uniquecode], 'configdata');

        if (!$record) {
            return null;
        }

        $configdata = json_decode($record->configdata);

        if (!is_object($configdata) || !property_exists($configdata, 'styles') || !is_object($configdata->styles)) {
            return null;
        }

        return $configdata->styles;
    }

    /**
     * Get the timemodified of an appearance by its uniquecode.
     *
     * @param string $uniquecode The appearance unique code.
     * @return int The timemodified value, or 0 if not found.
     */
    public static function get_timemodified_by_uniquecode(string $uniquecode): int {
        global $DB;

        if (empty($uniquecode)) {
            return 0;
        }

        $timemodified = $DB->get_field('format_onetopic_appearances', 'timemodified', ['uniquecode' => $uniquecode]);

        return $timemodified ? (int)$timemodified : 0;
    }

    /**
     * Get the styles object from an appearance by its uniquecode.
     *
     * @param string $uniquecode The appearance unique code.
     * @return ?string The current resourcelayout or null if not found.
     */
    public static function get_resourcelayout_by_uniquecode(string $uniquecode): ?string {
        global $DB;

        if (empty($uniquecode)) {
            return null;
        }

        $resourcelayout = $DB->get_field('format_onetopic_appearances', 'resourcelayout', ['uniquecode' => $uniquecode]);

        if (in_array($resourcelayout, format_onetopic::RESOURCESLAYOUTS)) {
            return $resourcelayout;
        }

        return null;
    }

    /**
     * Generate CSS from a styles object using generic selectors (site/course level).
     *
     * @param object $styles The styles object (with keys: default, active, parent, etc.).
     * @return string The generated CSS string.
     */
    public static function generate_generic_css(object $styles): string {
        $csscontent = '';

        $orderedstyles = self::order_styles($styles);

        foreach ($orderedstyles as $type => $properties) {
            $important = false;
            $selector = '';

            switch ($type) {
                case 'active':
                    $selector .= '#tabs-tree-start .verticaltabs .format_onetopic-tabs .nav-item a.nav-link.active, ';
                    $selector .= '#tabs-tree-start .nav-tabs a.nav-link.active, ';
                    $selector .= '#tabs-tree-start .onetopic-tab-body .nav-tabs a.nav-link.active, ';
                    $selector .= '#tabs-tree-start .onetopic-tab-body .nav-tabs .nav-item.subtopic a.nav-link.active';
                    $important = true;
                    break;
                case 'parent':
                    $selector .= '#tabs-tree-start .verticaltabs .format_onetopic-tabs .nav-item.haschilds a.nav-link, ';
                    $selector .= '#tabs-tree-start .nav-tabs .nav-item.haschilds a.nav-link';
                    break;
                case 'highlighted':
                    $selector .= '#tabs-tree-start .verticaltabs .format_onetopic-tabs .nav-item.marker a.nav-link, ';
                    $selector .= '#tabs-tree-start .nav-tabs .nav-item.marker a.nav-link, ';
                    $selector .= '#tabs-tree-start .onetopic-tab-body .nav-tabs .nav-item.marker a.nav-link, ';
                    $selector .= '#tabs-tree-start .onetopic-tab-body .nav-tabs .nav-item.subtopic.marker a.nav-link';
                    $important = true;
                    break;
                case 'disabled':
                    $selector .= '#tabs-tree-start .verticaltabs .format_onetopic-tabs .nav-item.disabled a.nav-link, ';
                    $selector .= '#tabs-tree-start .nav-tabs .nav-item.disabled a.nav-link, ';
                    $selector .= '#tabs-tree-start .onetopic-tab-body .nav-tabs .nav-item.disabled a.nav-link, ';
                    $selector .= '#tabs-tree-start .onetopic-tab-body .nav-tabs .nav-item.subtopic.disabled a.nav-link';
                    $important = true;
                    break;
                case 'hover':
                    $selector .= '#tabs-tree-start .verticaltabs .format_onetopic-tabs .nav-item a.nav-link:hover, ';
                    $selector .= '#tabs-tree-start .format_onetopic-tabs.nav-tabs .nav-item a.nav-link:hover, ';
                    $selector .= '#tabs-tree-start .onetopic-tab-body .format_onetopic-tabs.nav-tabs'
                                    . ' .nav-item a.nav-link:hover';
                    break;
                case 'childs':
                    $selector .= '#tabs-tree-start .onetopic-tab-body .nav-tabs .nav-item.subtopic a.nav-link';
                    break;
                case 'childindex':
                    $selector .= '#tabs-tree-start .onetopic-tab-body .nav-tabs'
                                    . ' .nav-item.subtopic.tab_initial a.nav-link';
                    break;
                default:
                    $selector .= '#tabs-tree-start .verticaltabs .format_onetopic-tabs .nav-item a.nav-link, ';
                    $selector .= '#tabs-tree-start .nav-tabs a.nav-link';
            }

            $csscontent .= $selector . '{' . self::build_declarations($properties, $important) . '} ';
        }

        return self::sanitize_css($csscontent);
    }

    /**
     * Generate CSS from a styles object using section-specific selectors (by section ID).
     *
     * @param object $styles The styles object (with keys: default, active, parent, etc.).
     * @param int $sectionid The section ID for specific selectors.
     * @param array $tabicons Reference array to collect tab icons by type.
     * @return string The generated CSS string.
     */
    public static function generate_section_css(object $styles, int $sectionid, array &$tabicons = []): string {
        $csscontent = '';
        $cssid = '#onetabid-' . $sectionid;
        $cssparentid = '[data-tabid="' . $sectionid . '"]';

        $orderedstyles = self::order_styles($styles);

        foreach ($orderedstyles as $type => $properties) {
            $important = false;
            $selector = '';

            switch ($type) {
                case 'active':
                    $selector .= '#tabs-tree-start .nav-item' . $cssid . ' a.nav-link.active';
                    $important = true;
                    break;
                case 'parent':
                    $selector .= '#tabs-tree-start .nav-item.haschilds' . $cssid . ' a.nav-link';
                    break;
                case 'highlighted':
                    $selector .= '#tabs-tree-start .nav-item.marker' . $cssid . ' a.nav-link';
                    $important = true;
                    break;
                case 'disabled':
                    $selector .= '#tabs-tree-start .nav-item.disabled' . $cssid . ' a.nav-link';
                    $important = true;
                    break;
                case 'hover':
                    $selector .= '#tabs-tree-start .nav-item' . $cssid . ' a.nav-link:hover,';
                    $selector .= '#tabs-tree-start .onetopic-tab-body' . $cssparentid
                                . ' .nav-item.subtopic a.nav-link:hover';
                    break;
                case 'childs':
                    $selector .= '#tabs-tree-start .onetopic-tab-body' . $cssparentid
                                . ' .nav-item.subtopic a.nav-link';
                    break;
                case 'childindex':
                    $selector .= '#tabs-tree-start .onetopic-tab-body' . $cssparentid . ' .nav-tabs'
                                    . ' .nav-item.subtopic.tab_initial a.nav-link';
                    break;
                default:
                    $selector .= '#tabs-tree-start .nav-item' . $cssid . ' a.nav-link,';
                    $selector .= '#tabs-tree-start .onetopic-tab-body' . $cssparentid . ' a.nav-link';
            }

            // Extract tab icons before building declarations.
            foreach ($properties as $key => $value) {
                if ($key == 'tabicon') {
                    $tabicons[$type] = $value;
                    unset($properties->$key);
                }
            }

            $csscontent .= $selector . '{' . self::build_declarations($properties, $important) . '} ';
        }

        return self::sanitize_css($csscontent);
    }

    /**
     * Generate CSS from a styles object for subsections using generic selectors (site/course level).
     *
     * The 'default' type styles the subsection container. The 'activityitem' type styles resource cards.
     *
     * @param object $styles The styles object.
     * @return string The generated CSS string.
     */
    public static function generate_subsection_generic_css(object $styles): string {
        $selector = '.format-onetopic .section.course-section.delegated-section .section-item';
        return self::build_subsection_css($styles, $selector);
    }

    /**
     * Generate CSS from a styles object for a specific subsection (by section ID).
     *
     * The 'default' type styles the subsection container. The 'activityitem' type styles resource cards.
     *
     * @param object $styles The styles object.
     * @param int $sectionid The section ID for specific selectors.
     * @return string The generated CSS string.
     */
    public static function generate_subsection_css(object $styles, int $sectionid): string {
        $selector = '.format-onetopic .section.course-section.delegated-section[data-id="' . $sectionid . '"] .section-item';
        return self::build_subsection_css($styles, $selector);
    }

    /**
     * Build CSS for a subsection given a base selector.
     *
     * Container styles apply to the section item. Resource card styles apply to activity items
     * and use !important so they override the cards and inline layout fills.
     *
     * @param object $styles The styles object.
     * @param string $selector The CSS selector to apply styles to.
     * @return string The generated CSS string.
     */
    private static function build_subsection_css(object $styles, string $selector): string {
        $css = '';

        if (property_exists($styles, 'default') && is_object($styles->default)) {
            $declarations = self::build_declarations(clone $styles->default);
            $css .= $selector . '{' . $declarations . '} ';

            if (property_exists($styles->default, 'color')) {
                $css .= $selector . ' .sectionname a{color:' . $styles->default->color . ';} ';
            }

            // The theme paints .section-content-inner with an opaque fill that would hide the card background.
            if (!empty($styles->default->{'background-color'})) {
                $css .= $selector . ' .section-content-inner{background-color:transparent;} ';
            }
        }

        if (property_exists($styles, 'activityitem') && is_object($styles->activityitem)) {
            $cardselector = $selector . ' .activity-item';
            $declarations = self::build_declarations(clone $styles->activityitem, true);
            $css .= $cardselector . '{' . $declarations . '} ';

            if (property_exists($styles->activityitem, 'color')) {
                $css .= $cardselector . ' .activityname a{color:' . $styles->activityitem->color . '!important;} ';
            }
        }

        if ($css === '') {
            return '';
        }

        return self::sanitize_css($css);
    }

    /**
     * Order styles according to the precedence order.
     *
     * @param object $styles The styles object.
     * @return object Ordered styles object.
     */
    private static function order_styles(object $styles): object {
        $ordered = new \stdClass();
        foreach (self::STYLES_PRECEDENCE as $type) {
            if (property_exists($styles, $type)) {
                $ordered->$type = $styles->$type;
            }
        }
        return $ordered;
    }

    /**
     * Build CSS declarations from a properties object, resolving units.
     *
     * @param object $properties The CSS properties object.
     * @param bool $important Whether to add !important to declarations.
     * @return string The CSS declarations string.
     */
    private static function build_declarations(object $properties, bool $important = false): string {
        $declarations = '';
        $units = [];

        // First pass: extract units.
        foreach ($properties as $key => $value) {
            if (strpos($key, 'unit-') === 0) {
                $ownerkey = str_replace('unit-', '', $key);
                $units[$ownerkey] = $value;
                unset($properties->$key);
            }
        }

        // Second pass: build declarations.
        foreach ($properties as $key => $value) {
            if (isset($units[$key])) {
                $value = $value . $units[$key];
            } else if (in_array($key, self::PROPERTIES_WITH_UNITS)) {
                $value = $value . 'px';
            }

            if ($key == 'others') {
                $declarations .= $value . ';';
            } else {
                $declarations .= $key . ':' . $value . ($important ? '!important' : '') . ';';
            }
        }

        return $declarations;
    }

    /**
     * Get sample activities data for style preview templates.
     *
     * @param \renderer_base $output The renderer to use for generating icons.
     * @return array The sample activities data.
     */
    public static function get_sampleactivities(\renderer_base $output): array {
        $activities = [];
        foreach (self::get_sample_definitions() as $definition) {
            $activities[] = [
                'modname' => $definition['modname'],
                'iconclass' => $definition['purpose'],
                'icon' => $output->pix_icon('monologo', '', 'mod_' . $definition['modname']),
                'label' => $definition['label'],
            ];
        }
        return $activities;
    }

    /**
     * Resource layout shown when an appearance preview is first rendered.
     *
     * @return string One of the resource layout keys.
     */
    public static function get_preview_layout(): string {
        global $DB;

        $layout = optional_param('resourcelayout', '', PARAM_ALPHANUMEXT);
        if ($layout === '') {
            $id = optional_param('id', 0, PARAM_INT);
            if ($id) {
                $layout = (string) $DB->get_field('format_onetopic_appearances', 'resourcelayout', ['id' => $id]);
            }
        }
        if (!in_array($layout, format_onetopic::RESOURCESLAYOUTS, true)) {
            $layout = 'default';
        }
        return $layout;
    }

    /**
     * Render the three sample activity lists used by appearance previews.
     *
     * Each list uses the same course templates as that resource layout. The active
     * list stays visible; the others are marked hidden so JavaScript can swap them.
     *
     * @param \renderer_base $output The renderer.
     * @param string $layout The layout that should be visible.
     * @param string $idprefix Prefix used to keep element ids unique across previews.
     * @return array[] Lists with layout, html and visible.
     */
    public static function get_sample_preview_lists(
        \renderer_base $output,
        string $layout = 'default',
        string $idprefix = 'sample'
    ): array {
        if (!in_array($layout, format_onetopic::RESOURCESLAYOUTS, true)) {
            $layout = 'default';
        }

        $lists = [];
        foreach (format_onetopic::RESOURCESLAYOUTS as $current) {
            $html = $output->render_from_template(
                self::get_resourcelayout_template($current),
                self::get_sample_cmlist_context($output, $idprefix . $current)
            );
            $attributes = ' data-preview-layout="' . $current . '"';
            if ($current !== $layout) {
                $attributes .= ' hidden';
            }
            $html = preg_replace('/<ul\b/', '<ul' . $attributes, $html, 1);
            $lists[] = [
                'layout' => $current,
                'html' => $html,
                'visible' => $current === $layout,
            ];
        }
        return $lists;
    }

    /**
     * Definitions of the invented preview activities.
     *
     * @return array[]
     */
    private static function get_sample_definitions(): array {
        return [
            [
                'modname' => 'forum',
                'purpose' => 'collaboration',
                'label' => get_string('sampleforum', 'format_onetopic'),
                'availability' => true,
                'completion' => false,
            ],
            [
                'modname' => 'page',
                'purpose' => 'content',
                'label' => get_string('samplepage', 'format_onetopic'),
                'availability' => false,
                'completion' => true,
            ],
            [
                'modname' => 'quiz',
                'purpose' => 'assessment',
                'label' => get_string('samplequiz', 'format_onetopic'),
                'availability' => true,
                'completion' => true,
            ],
        ];
    }

    /**
     * Context for a sample cm list template.
     *
     * @param \renderer_base $output The renderer.
     * @param string $idprefix Prefix for generated element ids.
     * @return \stdClass
     */
    private static function get_sample_cmlist_context(\renderer_base $output, string $idprefix): \stdClass {
        static $sequence = 0;

        $cms = [];
        foreach (self::get_sample_definitions() as $definition) {
            $sequence++;
            $id = $idprefix . $sequence;
            $cms[] = (object) [
                'cmitem' => (object) [
                    'id' => $id,
                    'anchor' => 'module-' . $id,
                    'module' => $definition['modname'],
                    'extraclasses' => '',
                    'hasinfo' => $definition['availability'] || $definition['completion'],
                    'cmformat' => self::get_sample_cm_context($output, $definition, $id),
                ],
            ];
        }

        return (object) [
            'hascms' => true,
            'cms' => $cms,
        ];
    }

    /**
     * Context shared by the default, card and inline activity templates.
     *
     * @param \renderer_base $output The renderer.
     * @param array $definition Activity definition.
     * @param string $id Unique id for this rendered copy.
     * @return \stdClass
     */
    private static function get_sample_cm_context(\renderer_base $output, array $definition, string $id): \stdClass {
        $label = $definition['label'];
        $name = \html_writer::link('#', \html_writer::span($label, 'instancename'), [
            'class' => 'aalink',
            'onclick' => 'return false;',
        ]);
        $context = (object) [
            'hasname' => true,
            'activityname' => $label,
            'cmname' => (object) [
                'url' => '#',
                'modname' => $definition['modname'],
                'textclasses' => '',
                'pluginname' => $label,
                'activityicon' => (object) [
                    'icon' => $output->image_url('monologo', 'mod_' . $definition['modname'])->out(false),
                    'purpose' => $definition['purpose'],
                    'modname' => $definition['modname'],
                    'pluginname' => $label,
                    'showtooltip' => false,
                    'cmid' => $id,
                ],
                'activityname' => (object) [
                    'displayvalue' => $name,
                ],
            ],
        ];

        if ($definition['availability']) {
            $context->modavailability = (object) [
                'hasmodavailability' => true,
                'info' => [
                    (object) [
                        'classes' => '',
                        'text' => get_string('sampleavailability', 'format_onetopic'),
                        'isrestricted' => true,
                    ],
                ],
            ];
        }

        if ($definition['completion']) {
            $context->completion = self::get_sample_completion_context($output, $label);
        }

        return $context;
    }

    /**
     * Invented completion data rendered with the same templates as the course page.
     *
     * @param \renderer_base $output The renderer.
     * @param string $label Activity name shown in the preview.
     * @return \stdClass Completion context for the activity templates.
     */
    private static function get_sample_completion_context(\renderer_base $output, string $label): \stdClass {
        $completion = (object) [
            'hascompletion' => true,
            'uservisible' => true,
            'activityname' => $label,
            'isautomatic' => true,
            'ismanual' => false,
            'istrackeduser' => true,
            'hasconditions' => true,
            'showmanualcompletion' => false,
            'editing' => false,
            'completiondetails' => [
                (object) [
                    'statusincomplete' => true,
                    'description' => get_string('samplecompletioncondition', 'format_onetopic'),
                ],
            ],
        ];

        $dialogcontent = $output->render_from_template(
            'core_courseformat/local/content/cm/completion_dialog',
            $completion
        );
        $completiondialog = new dropdown_dialog(get_string('todo', 'completion'), $dialogcontent, [
            'classes' => 'completion-dropdown',
            'buttonclasses' => 'btn dropdown-toggle icon-no-margin btn-subtle-body btn-sm',
            'dropdownposition' => dropdown_dialog::POSITION['end'],
        ]);
        $completion->completiondialog = $completiondialog->export_for_template($output);

        return $completion;
    }

    /**
     * Get the resource layout for a given section, resolving the full precedence chain.
     *
     * For sections: site (defaultsectionsappearance) → course (customappearancesection)
     *   → course resourcelayout → section (customappearancebysections) → section resourcelayout.
     * For subsections: site (defaultsubsectionsappearance) → course (customappearancesubsection)
     *   → course resourcelayout → subsection (customappearancebysubsections) → subsection resourcelayout.
     * An empty resourcelayout inherits the previous value.
     *
     * @param \format_onetopic $format The course format instance.
     * @param \section_info $section The section to resolve the layout for.
     * @return string The resolved resource layout key, or 'default'.
     */
    public static function get_resourcelayout(\format_onetopic $format, \section_info $section): string {
        $sectionid = $section->id;

        if (isset(self::$resourcelayoutcache[$sectionid])) {
            return self::$resourcelayoutcache[$sectionid];
        }

        $issubsection = !empty($section->component);
        $course = $format->get_course();
        $resourcelayout = 'default';

        // 1. Site level.
        $siteappearancekey = $issubsection ? 'defaultsubsectionsappearance' : 'defaultsectionsappearance';
        $siteuniquecode = get_config('format_onetopic', $siteappearancekey);
        if (!empty($siteuniquecode)) {
            $sitelayout = self::get_resourcelayout_by_uniquecode($siteuniquecode);
            if ($sitelayout !== null) {
                $resourcelayout = $sitelayout;
            }
        }

        // 2. Course level.
        $courseappearanceprop = $issubsection ? 'customappearancesubsection' : 'customappearancesection';
        if (!empty($course->$courseappearanceprop)) {
            $courselayout = self::get_resourcelayout_by_uniquecode($course->$courseappearanceprop);
            if ($courselayout !== null) {
                $resourcelayout = $courselayout;
            }
        }
        if (!empty($course->resourcelayout)) {
            $resourcelayout = $course->resourcelayout;
        }

        // 3. Section/subsection level appearance.
        $formatoptions = $format->get_format_options($section);
        $sectionappearancekey = $issubsection ? 'customappearancebysubsections' : 'customappearancebysections';
        if (!empty($formatoptions[$sectionappearancekey])) {
            $sectionlayout = self::get_resourcelayout_by_uniquecode($formatoptions[$sectionappearancekey]);
            if ($sectionlayout !== null) {
                $resourcelayout = $sectionlayout;
            }
        }

        if (!empty($formatoptions['resourcelayout'])) {
            $resourcelayout = $formatoptions['resourcelayout'];
        }

        if (!in_array($resourcelayout, format_onetopic::RESOURCESLAYOUTS)) {
            $resourcelayout = 'default';
        }

        self::$resourcelayoutcache[$sectionid] = $resourcelayout;

        return $resourcelayout;
    }

    /**
     * Get the resolved appearance uniquecode for a section, following the cascade:
     * section > course > site.
     *
     * @param \format_onetopic $format The course format instance.
     * @param \section_info $section The section to resolve the appearance for.
     * @return string The resolved uniquecode, or empty string if none.
     */
    public static function get_appearance_uniquecode(\format_onetopic $format, \section_info $section): string {
        $sectionid = $section->id;

        if (isset(self::$appearancecodecache[$sectionid])) {
            return self::$appearancecodecache[$sectionid];
        }

        $issubsection = !empty($section->component);
        $course = $format->get_course();
        $uniquecode = '';

        // 1. Site level.
        $siteappearancekey = $issubsection ? 'defaultsubsectionsappearance' : 'defaultsectionsappearance';
        $siteuniquecode = get_config('format_onetopic', $siteappearancekey);
        if (!empty($siteuniquecode)) {
            $uniquecode = $siteuniquecode;
        }

        // 2. Course level.
        $courseappearanceprop = $issubsection ? 'customappearancesubsection' : 'customappearancesection';
        if (!empty($course->$courseappearanceprop)) {
            $uniquecode = $course->$courseappearanceprop;
        }

        // 3. Section/subsection level appearance.
        $formatoptions = $format->get_format_options($section);
        $sectionappearancekey = $issubsection ? 'customappearancebysubsections' : 'customappearancebysections';
        if (!empty($formatoptions[$sectionappearancekey])) {
            $uniquecode = $formatoptions[$sectionappearancekey];
        }

        self::$appearancecodecache[$sectionid] = $uniquecode;

        return $uniquecode;
    }

    /**
     * Get the mustache template used to render a resource layout list.
     *
     * @param string $resourcelayout The resource layout key.
     * @return string The mustache template name.
     */
    public static function get_resourcelayout_template(string $resourcelayout): string {
        if (!in_array($resourcelayout, format_onetopic::RESOURCESLAYOUTS)) {
            $resourcelayout = 'default';
        }

        return 'format_onetopic/local/content/section/cmlist_' . $resourcelayout;
    }

    /**
     * Sanitize CSS content by removing HTML tags.
     *
     * @param string $css The CSS string to sanitize.
     * @return string Sanitized CSS.
     */
    private static function sanitize_css(string $css): string {
        // A raw "<" would end the style element. The CSS escape keeps the character for content.
        $css = str_replace('<', '\\3C ', $css);

        $dangerwords = [
            'expression',
            'javascript:',
            'vbscript:',
            'behavior:',
            '@import',
        ];

        $css = str_ireplace($dangerwords, '', $css);

        return $css;
    }
}
