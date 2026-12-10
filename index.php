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
 * Create ER diagram Mermaid file
 *
 * @package    tool_erdiagram
 * @author     Marcus Green
 * @copyright  Catalyst IT 2023
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('toolerdiagram');

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/admin/tool/erdiagram');

echo $OUTPUT->header();
echo tool_erdiagram\tabs::render('diagram');

$pluginfolder = optional_param('pluginfolder', null, PARAM_TEXT);
$subsystem = optional_param('subsystem', '', PARAM_TEXT);
$fieldnames = optional_param('fieldnames', 0, PARAM_BOOL);
$exclude = optional_param('exclude', '', PARAM_TEXT);

$mform = new tool_erdiagram\form\component(new moodle_url('/admin/tool/erdiagram/'), null, 'get');
if ($pluginfolder !== null) {
    $mform->set_data([
        'pluginfolder' => $pluginfolder,
        'subsystem' => $subsystem,
        'fieldnames' => $fieldnames,
        'exclude' => $exclude,
    ]);
}
$mform->display();

$options = ['fieldnames' => $fieldnames, 'exclude' => $exclude];
$installxml = null;
if ($pluginfolder) {
    $installxml = "$CFG->dirroot/$pluginfolder/db/install.xml";
} else if (($subsystems = preg_split('/\s+/', trim($subsystem), -1, PREG_SPLIT_NO_EMPTY))) {
    // With no plugin folder the diagram covers the core tables owned by the subsystems, one per line.
    $installxml = "$CFG->dirroot/lib/db/install.xml";
    $alltables = tool_erdiagram\subsystems::get_tables();
    $options['tables'] = [];
    $options['groups'] = [];
    foreach ($subsystems as $name) {
        $names = $alltables[$name] ?? [];
        $options['tables'] = array_merge($options['tables'], $names);
        $label = get_string('subsystemlabel', 'tool_erdiagram', $name);
        $options['groups'][$label] = ['tables' => $names, 'colours' => tool_erdiagram\subsystems::get_colours($name)];
    }
}

if ($installxml !== null) {
    if (file_exists($installxml)) {
        $diagram = new tool_erdiagram\diagram();
        $output = $diagram->process_file($installxml, $pluginfolder ?? '', $options);

        $data = new stdClass();
        $data->source = $output;
        $data->html = tool_erdiagram\dot::generate($output);
        echo $OUTPUT->render_from_template('tool_erdiagram/tabs', $data);
    } else {
        $msg = 'File not found';
        \core\notification::add($msg, \core\notification::WARNING);
    }
}

echo $OUTPUT->footer();
