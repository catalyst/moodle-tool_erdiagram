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

namespace tool_erdiagram;

/**
 * Tests for the diagram generator.
 *
 * @package     tool_erdiagram
 * @copyright   Catalyst IT 2026
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \tool_erdiagram\diagram
 */
final class diagram_test extends \advanced_testcase {
    /**
     * Generate the diagram for the core label module.
     *
     * @param array $options Option overrides.
     * @return string
     */
    private function generate(array $options = []): string {
        global $CFG;
        $options += ['fieldnames' => true, 'exclude' => ''];
        return (new diagram())->process_file($CFG->dirroot . '/mod/label/db/install.xml', 'mod/label', $options);
    }

    /**
     * A dot graph containing the table and its fields is generated.
     */
    public function test_process_file(): void {
        $output = $this->generate();
        $this->assertStringContainsString('digraph component {', $output);
        $this->assertStringContainsString('label [', $output);
        $this->assertStringContainsString('port="outintro"', $output);
    }

    /**
     * Field rows are omitted when fieldnames is off.
     */
    public function test_process_file_without_fieldnames(): void {
        $output = $this->generate(['fieldnames' => false]);
        $this->assertStringContainsString('label [', $output);
        $this->assertStringNotContainsString('port="outintro"', $output);
    }

    /**
     * Implied links must not reference ports when field rows are omitted.
     */
    public function test_process_file_without_fieldnames_has_no_ports(): void {
        global $CFG;
        $options = ['fieldnames' => false, 'exclude' => ''];
        $output = (new diagram())->process_file($CFG->dirroot . '/mod/book/db/install.xml', 'mod/book', $options);
        $this->assertStringContainsString('book_chapters -> book[', $output);
        $this->assertDoesNotMatchRegularExpression('/:(in|out)\w+/', $output);
    }

    /**
     * The tables option limits the diagram to those tables.
     */
    public function test_process_file_tables_option(): void {
        global $CFG;
        $options = ['fieldnames' => true, 'exclude' => '', 'tables' => ['cohort']];
        $output = (new diagram())->process_file($CFG->dirroot . '/lib/db/install.xml', '', $options);
        $this->assertStringContainsString('cohort [', $output);
        $this->assertStringNotContainsString('cohort_members [', $output);
    }

    /**
     * Qualified id columns are implied links to core tables outside the diagram.
     */
    public function test_process_file_implied_links(): void {
        global $CFG;
        $options = ['fieldnames' => true, 'exclude' => '', 'tables' => ['message']];
        $output = (new diagram())->process_file($CFG->dirroot . '/lib/db/install.xml', '', $options);
        $this->assertStringContainsString('message:outuseridfrom -> user[', $output);
        $this->assertStringContainsString('message:outuseridto -> user[', $output);
    }

    /**
     * Plural tables in the namespace of the table are implied links, but flags with a table's name are not.
     */
    public function test_process_file_implied_namespace_links(): void {
        global $CFG;
        $options = ['fieldnames' => true, 'exclude' => '', 'tables' => ['course_request', 'course_modules']];
        $output = (new diagram())->process_file($CFG->dirroot . '/lib/db/install.xml', '', $options);
        $this->assertStringContainsString('course_request:outcategory -> course_categories[', $output);
        $this->assertStringContainsString('course_modules:outsection -> course_sections[', $output);
        $this->assertStringNotContainsString('course_modules:outcompletion ->', $output);
    }

    /**
     * Each group is drawn in its own cluster with its own colours.
     */
    public function test_process_file_groups(): void {
        global $CFG;
        $groups = [];
        foreach (['message', 'tag'] as $name) {
            $groups["Subsystem: $name"] = [
                'tables' => subsystems::get_tables()[$name],
                'colours' => subsystems::get_colours($name),
            ];
        }
        $options = ['fieldnames' => false, 'exclude' => '', 'tables' => array_merge(...array_column($groups, 'tables')),
            'groups' => $groups];
        $output = (new diagram())->process_file($CFG->dirroot . '/lib/db/install.xml', '', $options);
        $this->assertStringContainsString('label="Subsystem: message"', $output);
        $this->assertStringContainsString('label="Subsystem: tag"', $output);
        $this->assertStringNotContainsString('Component tables', $output);
        $this->assertStringContainsString('color="' . subsystems::get_colours('tag')['strong'] . '"', $output);
    }

    /**
     * Table names link to a focus url, and tables outside the file are reported as such.
     */
    public function test_process_file_focus_links(): void {
        global $CFG;
        $options = [
            'fieldnames' => false,
            'exclude' => '',
            'tables' => ['message'],
            'focusurl' => fn(string $table, bool $infile) => "http://example.com/?t=$table&in=" . (int) $infile,
        ];
        $output = (new diagram())->process_file($CFG->dirroot . '/lib/db/install.xml', '', $options);
        $this->assertStringContainsString('href="http://example.com/?t=message&amp;in=1"', $output);
        $this->assertStringContainsString('href="http://example.com/?t=user&amp;in=1"', $output);
    }

    /**
     * Tables which link to a focused table are drawn in full.
     */
    public function test_process_file_focus_incoming(): void {
        global $CFG;
        $options = ['fieldnames' => false, 'exclude' => '', 'tables' => ['course'], 'focus' => ['course']];
        $output = (new diagram())->process_file($CFG->dirroot . '/lib/db/install.xml', '', $options);
        $this->assertStringContainsString('course_modules -> course', $output);
        $this->assertStringContainsString('<td bgcolor="lightblue" colspan="2">course_modules</td>', $output);
    }

    /**
     * Linked tables outside the component are drawn as names only.
     */
    public function test_process_file_focus_outside_component(): void {
        global $CFG;
        $options = [
            'fieldnames' => true,
            'exclude' => '',
            'tables' => ['course'],
            'focus' => ['course'],
            'component' => ['course', 'course_modules'],
        ];
        $output = (new diagram())->process_file($CFG->dirroot . '/lib/db/install.xml', '', $options);
        $this->assertStringContainsString('<td bgcolor="lightblue" colspan="2">course_modules</td>', $output);
        $this->assertStringContainsString('<td port="enrol" bgcolor="orange" colspan="2">', $output);
        $this->assertStringContainsString('enrol -> course', $output);
    }

    /**
     * Tables linked to the focus go in the cluster of the subsystem owning them, not the core tables.
     */
    public function test_process_file_external_owner_cluster(): void {
        global $CFG;
        $colours = subsystems::get_colours('competency');
        $options = [
            'fieldnames' => false,
            'exclude' => '',
            'tables' => ['competency_template'],
            'focus' => ['competency_template'],
            'groups' => ['Subsystem: competency' => ['tables' => ['competency_template'], 'colours' => $colours]],
            'ownerof' => fn(string $table) => str_starts_with($table, 'competency')
                ? ['label' => 'Subsystem: competency', 'colours' => $colours] : null,
        ];
        $output = (new diagram())->process_file($CFG->dirroot . '/lib/db/install.xml', '', $options);
        $this->assertMatchesRegularExpression('/cluster_component1 \{[^}]*"competency_templatecomp";/', $output);
        $this->assertDoesNotMatchRegularExpression('/cluster_core_tables \{[^}]*competency_templatecomp/', $output);
    }

    /**
     * A group with a url makes its cluster title a link.
     */
    public function test_process_file_group_url(): void {
        global $CFG;
        $colours = subsystems::get_colours('tag');
        $groups = ['Subsystem: tag' => ['tables' => ['tag'], 'colours' => $colours, 'url' => 'http://example.com/?s=tag&x=1']];
        $options = ['fieldnames' => false, 'exclude' => '', 'tables' => ['tag'], 'groups' => $groups];
        $output = (new diagram())->process_file($CFG->dirroot . '/lib/db/install.xml', '', $options);
        $this->assertStringContainsString('URL="http://example.com/?s=tag&x=1";', $output);
    }

    /**
     * No two subsystems share a colour theme.
     */
    public function test_subsystem_colours_unique(): void {
        $seen = [];
        foreach (array_keys(subsystems::get_tables()) as $subsystem) {
            $colours = subsystems::get_colours($subsystem);
            $seen[$colours['strong']] = 1;
        }
        $this->assertCount(count(subsystems::get_tables()), $seen);
    }

    /**
     * Plugins are found by component name or folder, and the main cluster takes the given label and colours.
     */
    public function test_plugin_component(): void {
        $this->assertSame('mod/book', subsystems::get_plugin_folder('mod_book'));
        $this->assertSame('mod_book', subsystems::get_plugin_component('mod/book'));
        $this->assertNull(subsystems::get_plugin_folder('mod_doesnotexist'));
        $this->assertNotSame(subsystems::get_component_colours('mod_book'), subsystems::get_component_colours('mod_page'));

        $this->assertSame('mod_assign', subsystems::get_table_component('assign_grades'));
        $this->assertSame('mod_assign', subsystems::get_table_component('assign'));
        $this->assertSame('assignfeedback_editpdf', subsystems::get_table_component('assignfeedback_editpdf_quick'));

        $colours = subsystems::get_component_colours('mod_book');
        $diagram = new diagram();
        $output = $diagram->process_file(
            __DIR__ . '/../../../../mod/book/db/install.xml',
            'mod/book',
            ['fieldnames' => 0, 'exclude' => '', 'cluster' => ['label' => 'mod_book', 'colours' => $colours]]
        );
        $this->assertStringContainsString('label="mod_book"', $output);
        $this->assertStringContainsString($colours['pastel'], $output);

        // Tables of another plugin which are referred to are drawn in a cluster for that plugin.
        $options = [
            'fieldnames' => 0,
            'exclude' => '',
            'ownerof' => fn($table) => strpos($table, 'assign_') === 0
                ? ['label' => 'mod_assign', 'colours' => subsystems::get_component_colours('mod_assign')]
                : null,
        ];
        $output = $diagram->process_file(
            __DIR__ . '/../../../../mod/assign/feedback/editpdf/db/install.xml',
            'mod/assign/feedback/editpdf',
            $options
        );
        $this->assertMatchesRegularExpression('/label="mod_assign";[^}]*"assign_grades"/s', $output);
    }

    /**
     * Every core table is assigned to exactly one group.
     */
    public function test_subsystems_get_tables(): void {
        $map = subsystems::get_tables();
        $this->assertContains('cohort_members', $map['cohort']);
        $this->assertContains('user_enrolments', $map['user']);
        $this->assertContains('config', $map[subsystems::LEFTOVERS]);
        $this->assertContains('messages', $map['message']);
        $this->assertContains('grade_items', $map['grades']);
        $this->assertContains('grading_areas', $map['grading']);
        $this->assertContains('groups_members', $map['group']);
        $this->assertContains('groupings_groups', $map['group']);
        $this->assertContains('event_subscriptions', $map['calendar']);
        $this->assertContains('events_queue', $map[subsystems::LEFTOVERS]);
        $this->assertContains('course_modules_completion', $map['completion']);
        $this->assertContains('course_completion_criteria', $map['completion']);
        $this->assertContains('user_private_key', $map['userkey']);
        $all = array_merge(...array_values($map));
        $this->assertSame(count($all), count(array_unique($all)));
    }

    /**
     * Excluded tables are not drawn.
     */
    public function test_process_file_exclude(): void {
        $output = $this->generate(['exclude' => 'label']);
        $this->assertStringNotContainsString('label [', $output);
    }
}
