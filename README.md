# COURSE FORMAT Onetopic

Package tested in: moodle 5.3+.

## QUICK INSTALL
Download zip package, extract the onetopic folder and upload this folder into course/format/.

## ABOUT
* **Developed by:** David Herney - davidherney at gmail dot com
* **GIT:** https://github.com/davidherney/moodle-format_onetopic
* **Powered by:** [BambuCo](https://bambuco.co/)
* **Documentation:** [En](https://bambuco.co/onetopic-en/) - [Es](https://bambuco.co/onetopic/)

## COMING SOON
* Fix: the topics bar is not refresh when change (move a section in boost sections bar) or delete a section.

## IN VERSION

### 2026122900:
* Apply subsection content styles after the selected appearance.
* Resource layout inheritance for courses and sections; layout applied in summary mode.

### 2026112601:
* New Appearances system: reusable named style packs (site → course → section cascade).
* Resource layouts: `default`, `inline`, `cards`.
* Section/subsection content style editors.
* Migrate site-level tabstyles JSON into a default appearance on upgrade.

### 2026112600:
* Compatibility with Moodle 5.3.
* Support course linear navigation (activity previous/next footer) with site setting `enablelinearnav`.
* Remove unused section collapsemenu markup (not applicable to single-section multipage view).

### 2026102700:
* "Summary" subsection type view compatible with Moodle 5.2.

### 2026040501:
* New defaultsubsectionsdisplay setting in site level.
* Compatibility with moodle 5.2

### 2026040500:
* Compatibility with moodle 5.1

### 2025021903:
* New feature: Subsection display mode.

### 2025021902:
* Compatibility with changes in 5.0

### 2025021901:
* Tool for migrating styles from old controls.

### 2025021900:
* Compatibility with moodle 5.0

### 2024050909:
* New responsive tab display: switch to collapsed menu
* The icon in the tabs with children was hidden. It may be removed in the future.
* New tabs view: Vertically including childs

### 2024050906:
* Option to remove icon in tab style editor.

### 2024050905:
* New tab styles editor when editing each section.
  * ![Tabs styles editor](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/3.1.tab_settings.png)
* Select icon by tab and tab state.
* New background option by section.
  * ![Tabs background color](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/1.ejemplo_simple.png)
* Compatibility with moodle 4.5
* Do not show new subsections in tabs (Moodle 4.5). In the future these subsections become second-level tabs.

### 2024050904:
* New "sectionname" parameter to navigate to a tab directly using its name.
* New default course settings in site level.
* The courseindex option has been removed from the tab view option. Courses that had it set will continue to work until the option is overridden. It is being removed because there is no way to customize its behavior from the course format and some serious UX bugs are occurring.

### 2024050903:
* Fixed Load previously browsed section when section is not specified in URL.

### 2024050901:
* Compatibility with moodle 4.4

### 2024050303:
* Update section control menu for Moodle 4.2 and stabilization improvements.

### 2024050301:
* Support bulk edit tools.

### 2022081610:
* New scope to show tabs: modules. Included admin setting to enable it. Funded by [Ecole hôtelière de Lausanne](https://www.ehl.edu/)
  * ![Scope modules](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tabs_scopemodules.png)

### 2022081609:
* New tabs style editor in site settings. Funded by [Ecole hôtelière de Lausanne](https://www.ehl.edu/)
  * ![Editor preview](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tabs_styles_editor.png)
* Show "Availability information" in tabs and in the template mode.
  1. ![Availability_information](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tpl_availability_information.png)
  2. ![Availability_information window](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tpl_availability_information_window.png)

### 2022081608:
* Navigation options: Next/previous section, with different display options.
* A site setting option to define if use an anchor to navigate to the top of tabs when click in a tab.
* New course setting to hide the course index bar.

### 2022081607:
* Duplicate section feature.

### 2022081606:
* Enable/disable custom styles in site level
* Chevron icon for tabs with child's
* New CSS class for tabs with child's: haschilds

### 2022081605:
* Check compatibility with moodle 4.1
* Add section move controls
* Notice in the tab bar when a course is being edited and the tabs are hidden from students

### 2022081604:
* Stabilization

### 2022081602:
* Compatibility with moodle 4.0
