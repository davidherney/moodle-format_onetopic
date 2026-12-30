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

namespace format_onetopic;

use format_onetopic\local\appearances;
use format_onetopic\output\courseformat\content\delegatedsection;

/**
 * Tests for the appearances cascade.
 *
 * @package   format_onetopic
 * @copyright 2026 David Herney - cirano. https://bambuco.co
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(appearances::class)]
#[\PHPUnit\Framework\Attributes\CoversMethod(delegatedsection::class, 'get_appearance_css')]
final class appearances_test extends \advanced_testcase {
    /**
     * Create a site appearance.
     *
     * @param string $code Unique code.
     * @param string $type Appearance type.
     * @param string $layout Resource layout.
     * @param string $color Text color.
     */
    private function create_appearance(string $code, string $type, string $layout, string $color = '#111111'): void {
        global $DB;

        $DB->insert_record('format_onetopic_appearances', (object) [
            'userid' => get_admin()->id,
            'courseid' => SITEID,
            'uniquecode' => $code,
            'name' => $code,
            'type' => $type,
            'configdata' => json_encode(['styles' => ['default' => ['color' => $color]]]),
            'resourcelayout' => $layout,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Resolve the layout for a section with fresh caches.
     *
     * @param int $courseid Course id.
     * @param int $sectionid Section id.
     * @return string
     */
    private function resolve_layout(int $courseid, int $sectionid): string {
        $cache = new \ReflectionProperty(appearances::class, 'resourcelayoutcache');
        $cache->setAccessible(true);
        $cache->setValue(null, []);

        rebuild_course_cache($courseid, true);
        $format = course_get_format($courseid);
        $section = get_fast_modinfo($courseid)->get_section_info_by_id($sectionid, MUST_EXIST);

        return appearances::get_resourcelayout($format, $section);
    }

    /**
     * Resource layout follows the cascade and empty values inherit.
     */
    public function test_resourcelayout_cascade(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->create_appearance('site', 'section', 'inline');
        $this->create_appearance('course', 'section', 'cards');
        $this->create_appearance('section', 'section', 'cards');

        $course = $this->getDataGenerator()->create_course(['format' => 'onetopic', 'numsections' => 1]);
        course_create_sections_if_missing($course, [0, 1]);
        $sectionid = get_fast_modinfo($course)->get_section_info(1, MUST_EXIST)->id;

        $this->assertSame('default', $this->resolve_layout($course->id, $sectionid));

        set_config('defaultsectionsappearance', 'site', 'format_onetopic');
        $this->assertSame('inline', $this->resolve_layout($course->id, $sectionid));

        course_get_format($course->id)->update_course_format_options(['customappearancesection' => 'course']);
        $this->assertSame('cards', $this->resolve_layout($course->id, $sectionid));

        course_get_format($course->id)->update_course_format_options(['resourcelayout' => 'inline']);
        $this->assertSame('inline', $this->resolve_layout($course->id, $sectionid));

        course_get_format($course->id)->update_section_format_options([
            'id' => $sectionid,
            'customappearancebysections' => 'section',
        ]);
        $this->assertSame('cards', $this->resolve_layout($course->id, $sectionid));

        course_get_format($course->id)->update_section_format_options([
            'id' => $sectionid,
            'resourcelayout' => 'default',
        ]);
        $this->assertSame('default', $this->resolve_layout($course->id, $sectionid));
    }

    /**
     * Subsection content styles are emitted after the appearance styles.
     */
    public function test_subsection_content_styles_override_appearance(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enablecustomstyles', 1, 'format_onetopic');
        set_config('useoldstylescontrol', 0, 'format_onetopic');

        $manager = \core_plugin_manager::resolve_plugininfo_class('mod');
        $manager::enable_plugin('subsection', 1);

        $this->create_appearance('sub', 'subsection', 'inline', '#111111');

        $course = $this->getDataGenerator()->create_course(['format' => 'onetopic', 'numsections' => 1]);
        course_create_sections_if_missing($course, [0, 1]);
        $subsection = $this->getDataGenerator()->create_module('subsection', ['course' => $course, 'section' => 1]);
        // Function section_format_options(true) only exposes subsection options when $section is a subsection.
        global $section;
        $section = get_fast_modinfo($course)->get_section_info_by_component('mod_subsection', $subsection->id);
        $sectionid = $section->id;

        course_get_format($course->id)->update_section_format_options([
            'id' => $sectionid,
            'customappearancebysubsections' => 'sub',
            'sectionstyles' => json_encode(['default' => ['color' => '#222222']]),
        ]);
        $section = null;
        rebuild_course_cache($course->id, true);

        $format = course_get_format($course->id);
        $widget = new delegatedsection($format, get_fast_modinfo($course->id)->get_section_info_by_id($sectionid));
        $css = $widget->get_appearance_css();

        $appearancepos = strpos($css, '#111111');
        $contentpos = strpos($css, '#222222');
        $this->assertNotFalse($appearancepos);
        $this->assertNotFalse($contentpos);
        $this->assertGreaterThan($appearancepos, $contentpos);
        $this->assertSame('inline', $this->resolve_layout($course->id, $sectionid));

        set_config('enablecustomstyles', 0, 'format_onetopic');
        $this->assertStringNotContainsString('#222222', $widget->get_appearance_css());
    }

    /**
     * Every subsection display mode renders the inherited resource layout.
     */
    public function test_subsection_modes_render_resource_layout(): void {
        global $PAGE, $USER, $section;

        $this->resetAfterTest();
        $this->setAdminUser();

        $manager = \core_plugin_manager::resolve_plugininfo_class('mod');
        $manager::enable_plugin('subsection', 1);
        $this->create_appearance('subcards', 'subsection', 'cards');
        $this->create_appearance('subinline', 'subsection', 'inline');

        $course = $this->getDataGenerator()->create_course(['format' => 'onetopic', 'numsections' => 1]);
        course_create_sections_if_missing($course, [0, 1]);
        $subsection = $this->getDataGenerator()->create_module('subsection', ['course' => $course, 'section' => 1]);
        $subsectioninfo = get_fast_modinfo($course)->get_section_info_by_component('mod_subsection', $subsection->id);
        $this->getDataGenerator()->create_module('page', [
            'course' => $course,
            'section' => $subsectioninfo->section,
            'name' => 'Inside page',
        ]);

        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $PAGE->set_pagetype('course-view-onetopic');
        $PAGE->set_course($course);
        $renderer = $PAGE->get_renderer('format_onetopic');
        $cache = new \ReflectionProperty(appearances::class, 'resourcelayoutcache');
        $cache->setAccessible(true);

        $modes = [
            [\format_onetopic::SUBSECTIONSDISPLAY_LIST, false],
            [\format_onetopic::SUBSECTIONSDISPLAY_COLLAPSIBLE, false],
            [\format_onetopic::SUBSECTIONSDISPLAY_SUMMARY, false],
            [\format_onetopic::SUBSECTIONSDISPLAY_LIST, true],
        ];
        foreach (['cards' => 'subcards', 'inline' => 'subinline'] as $layout => $code) {
            foreach ($modes as [$mode, $editing]) {
                $section = $subsectioninfo;
                course_get_format($course->id)->update_section_format_options([
                    'id' => $subsectioninfo->id,
                    'displaymode' => $mode,
                    'customappearancebysubsections' => $code,
                ]);
                $section = null;
                rebuild_course_cache($course->id, true);
                $cache->setValue(null, []);

                $format = course_get_format($course->id);
                $format->currentscope = \format_onetopic::SCOPE_COURSE;
                $info = get_fast_modinfo($course->id)->get_section_info_by_id($subsectioninfo->id, MUST_EXIST);
                $USER->editing = $editing ? 1 : 0;
                $format->set_sectionnum($info->section);

                $html = $renderer->render(new delegatedsection($format, $info));
                $this->assertStringContainsString('resourcelayout_' . $layout, $html);
                $this->assertStringContainsString('onetopic-cmlist-' . $layout, $html);
                $this->assertStringContainsString('section-content-inner', $html);
                $this->assertStringContainsString('Inside page', $html);
                $this->assertStringContainsString('#111111', $html);
                if ($mode === \format_onetopic::SUBSECTIONSDISPLAY_COLLAPSIBLE) {
                    $this->assertStringContainsString('sectiontoggler', $html);
                    $this->assertStringContainsString('course-content-item-content', $html);
                }
            }
        }
        $USER->editing = 0;
    }

    /**
     * Sample preview lists use the course templates and invented availability data.
     */
    public function test_sample_preview_lists(): void {
        global $PAGE;

        $this->resetAfterTest();
        $PAGE->set_context(\context_system::instance());
        $output = $PAGE->get_renderer('core');

        $lists = appearances::get_sample_preview_lists($output, 'cards', 'testpreview');
        $this->assertCount(3, $lists);

        $bylayout = [];
        foreach ($lists as $list) {
            $bylayout[$list['layout']] = $list;
            $this->assertStringContainsString('data-for="cmlist"', $list['html']);
            $this->assertStringContainsString('data-preview-layout="' . $list['layout'] . '"', $list['html']);
            $this->assertStringContainsString('activity-availability', $list['html']);
            $this->assertStringContainsString('completion-dropdown', $list['html']);
            $this->assertStringContainsString('completion-dialog', $list['html']);
            $this->assertStringNotContainsString('sample-completion-detail', $list['html']);
            $this->assertStringContainsString(get_string('sampleforum', 'format_onetopic'), $list['html']);
            $this->assertStringContainsString(get_string('samplecompletioncondition', 'format_onetopic'), $list['html']);
        }

        $this->assertFalse($bylayout['default']['visible']);
        $this->assertTrue($bylayout['cards']['visible']);
        $this->assertStringNotContainsString(' hidden', $bylayout['cards']['html']);
        $this->assertStringContainsString(' hidden', $bylayout['default']['html']);
        $this->assertStringContainsString('onetopic-card-activity', $bylayout['cards']['html']);
        $this->assertStringContainsString('onetopic-cmlist-cards', $bylayout['cards']['html']);
        $this->assertStringContainsString('onetopic-cmlist-inline', $bylayout['inline']['html']);
    }

    /**
     * A subsection background colour reveals the card fill through the inner panel.
     */
    public function test_subsection_background_makes_inner_transparent(): void {
        $withbg = appearances::generate_subsection_css((object) [
            'default' => (object) ['background-color' => '#abcdef'],
        ], 42);
        $this->assertStringContainsString('background-color:#abcdef', $withbg);
        $this->assertStringContainsString('.section-content-inner{background-color:transparent;}', $withbg);

        $withoutbg = appearances::generate_subsection_css((object) [
            'default' => (object) ['color' => '#111111'],
        ], 42);
        $this->assertStringNotContainsString('section-content-inner', $withoutbg);

        $emptybg = appearances::generate_subsection_css((object) [
            'default' => (object) ['background-color' => ''],
        ], 42);
        $this->assertStringNotContainsString('section-content-inner', $emptybg);
    }

    /**
     * Container colour styles the subsection title and leaves resource links unchanged.
     */
    public function test_subsection_container_colour_does_not_style_resource_links(): void {
        $css = appearances::generate_subsection_css((object) [
            'default' => (object) ['color' => '#111111'],
        ], 42);

        $this->assertStringContainsString('.sectionname a{color:#111111;}', $css);
        $this->assertStringContainsString('.delegated-section[data-id="42"]', $css);
        $this->assertStringNotContainsString('.activity.subsection', $css);
        $this->assertStringNotContainsString('.activityname a', $css);
        $this->assertStringNotContainsString('.activity-item', $css);
    }

    /**
     * Resource card styles target activity items and their name links.
     */
    public function test_subsection_activityitem_styles_target_resource_cards(): void {
        $css = appearances::generate_subsection_css((object) [
            'activityitem' => (object) [
                'background-color' => '#abcdef',
                'color' => '#222222',
                'border-radius' => '8',
            ],
        ], 42);

        $this->assertStringContainsString('.activity-item{', $css);
        $this->assertStringContainsString('background-color:#abcdef!important', $css);
        $this->assertStringContainsString('border-radius:8px!important', $css);
        $this->assertStringContainsString('.activity-item .activityname a{color:#222222!important;}', $css);
        $this->assertStringContainsString('.delegated-section[data-id="42"]', $css);
        $this->assertStringNotContainsString('.activity.subsection', $css);
        $this->assertStringNotContainsString('.sectionname a', $css);
    }

    /**
     * The subsection page renders delegated-section markup and injects container and card styles.
     */
    public function test_subsection_page_renders_container_and_card_styles(): void {
        global $PAGE, $section;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enablecustomstyles', 1, 'format_onetopic');
        set_config('useoldstylescontrol', 0, 'format_onetopic');

        $manager = \core_plugin_manager::resolve_plugininfo_class('mod');
        $manager::enable_plugin('subsection', 1);

        $course = $this->getDataGenerator()->create_course(['format' => 'onetopic', 'numsections' => 1]);
        course_create_sections_if_missing($course, [0, 1]);
        $subsection = $this->getDataGenerator()->create_module('subsection', ['course' => $course, 'section' => 1]);
        $section = get_fast_modinfo($course)->get_section_info_by_component('mod_subsection', $subsection->id);
        $sectionid = $section->id;

        course_get_format($course->id)->update_section_format_options([
            'id' => $sectionid,
            'displaymode' => \format_onetopic::SUBSECTIONSDISPLAY_SUMMARY,
            'sectionstyles' => json_encode([
                'default' => [
                    'background-color' => '#cce5ff',
                    'color' => '#112233',
                ],
                'activityitem' => [
                    'background-color' => '#abcdef',
                    'color' => '#222222',
                ],
            ]),
        ]);
        $this->getDataGenerator()->create_module('page', [
            'course' => $course,
            'section' => $section->section,
            'name' => 'Inside page',
        ]);
        $section = null;
        rebuild_course_cache($course->id, true);

        $subsectioninfo = get_fast_modinfo($course->id)->get_section_info_by_id($sectionid, MUST_EXIST);
        $format = course_get_format($course->id);
        $format->currentscope = \format_onetopic::SCOPE_COURSE;
        $format->set_sectionnum($subsectioninfo->section);

        $PAGE->set_url('/course/view.php', ['id' => $course->id, 'section' => $subsectioninfo->section]);
        $PAGE->set_pagetype('course-view-onetopic');
        $PAGE->set_course($course);

        $renderer = $PAGE->get_renderer('format_onetopic');
        $outputclass = $format->get_output_classname('content');
        $html = $renderer->render(new $outputclass($format));

        $this->assertStringContainsString('delegated-section', $html);
        $this->assertStringContainsString('section-item', $html);
        $this->assertStringContainsString('Inside page', $html);
        $this->assertStringContainsString('<style type="text/css">', $html);
        $this->assertStringContainsString('background-color:#cce5ff', $html);
        $this->assertStringContainsString('.section-item .activity-item{', $html);
        $this->assertStringContainsString('background-color:#abcdef!important', $html);
        $this->assertStringContainsString('.delegated-section[data-id="' . $sectionid . '"]', $html);
        $this->assertStringNotContainsString('section_goto', $html);
    }
}
