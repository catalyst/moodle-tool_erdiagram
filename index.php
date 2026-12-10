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

$plugin = optional_param('plugin', null, PARAM_TEXT);
// The older pluginfolder parameter is still understood.
$pluginfolder = optional_param('pluginfolder', null, PARAM_TEXT);
$submitted = $plugin !== null || $pluginfolder !== null;
if ($plugin === null && $pluginfolder) {
    $plugin = tool_erdiagram\subsystems::get_plugin_component($pluginfolder);
}
$plugin ??= '';
$pluginfolder = $plugin === '' ? '' : tool_erdiagram\subsystems::get_plugin_folder($plugin);
if ($plugin !== '' && $pluginfolder === null) {
    \core\notification::add(get_string('pluginnotfound', 'tool_erdiagram', $plugin), \core\notification::WARNING);
    $plugin = '';
    $pluginfolder = '';
}
$subsystem = optional_param('subsystem', '', PARAM_TEXT);
$fieldnames = optional_param('fieldnames', 1, PARAM_BOOL);
$exclude = optional_param('exclude', '', PARAM_TEXT);
$tablenames = optional_param('tablenames', '', PARAM_TEXT);
$focus = preg_split('/[\\s,]+/', trim($tablenames), -1, PREG_SPLIT_NO_EMPTY);

$mform = new tool_erdiagram\form\component(new moodle_url('/admin/tool/erdiagram/'), null, 'get');
if ($submitted) {
    $mform->set_data([
        'plugin' => $plugin,
        'subsystem' => $subsystem,
        'fieldnames' => $fieldnames,
        'exclude' => $exclude,
        'tablenames' => $tablenames,
    ]);
}
$mform->display();

$options = ['fieldnames' => $fieldnames, 'exclude' => $exclude];
$installxml = null;
// Link for a subsystem's title which shows the whole subsystem with no focus.
$subsystemurl = fn(string $name) => (new moodle_url('/admin/tool/erdiagram/', [
    'plugin' => '', 'subsystem' => $name, 'fieldnames' => $options['fieldnames'], 'exclude' => $options['exclude'],
]))->out(false);

if ($plugin !== '') {
    $options['tables'] = $focus ?: null;
    $installxml = "$CFG->dirroot/$pluginfolder/db/install.xml";
    $options['cluster'] = [
        'label' => $plugin,
        'colours' => tool_erdiagram\subsystems::get_component_colours($plugin),
        'url' => (new moodle_url('/admin/tool/erdiagram/', [
            'plugin' => $plugin, 'fieldnames' => $options['fieldnames'], 'exclude' => $options['exclude'],
        ]))->out(false),
    ];
    // Tables of other plugins, such as one this plugin refers to, are drawn in a cluster for that plugin.
    $coretables = array_merge(...array_values(tool_erdiagram\subsystems::get_tables()));
    $options['ownerof'] = function (string $table) use ($plugin, $coretables, $options) {
        $owner = in_array($table, $coretables) ? null : tool_erdiagram\subsystems::get_table_component($table);
        if ($owner === null || $owner === $plugin) {
            return null;
        }
        return [
            'label' => $owner,
            'colours' => tool_erdiagram\subsystems::get_component_colours($owner),
            'url' => (new moodle_url('/admin/tool/erdiagram/', [
                'plugin' => $owner, 'fieldnames' => $options['fieldnames'], 'exclude' => $options['exclude'],
            ]))->out(false),
        ];
    };
} else if (($subsystems = preg_split('/\s+/', trim($subsystem), -1, PREG_SPLIT_NO_EMPTY))) {
    // With no plugin folder the diagram covers the core tables owned by the subsystems, one per line.
    $installxml = "$CFG->dirroot/lib/db/install.xml";
    $alltables = tool_erdiagram\subsystems::get_tables();
    if ($focus) {
        // Focused tables are shown wherever they are, the subsystems then only set which tables show their fields.
        $options['tables'] = $focus;
    } else {
        $options['tables'] = [];
        $options['groups'] = [];
        foreach ($subsystems as $name) {
            $names = $alltables[$name] ?? [];
            if (!$names) {
                continue;
            }
            $options['tables'] = array_merge($options['tables'], $names);
            $label = get_string('subsystemlabel', 'tool_erdiagram', $name);
            $options['groups'][$label] = [
                'tables' => $names,
                'colours' => tool_erdiagram\subsystems::get_colours($name),
                'url' => $subsystemurl($name),
            ];
        }
    }
} else if ($focus) {
    $installxml = "$CFG->dirroot/lib/db/install.xml";
    $options['tables'] = $focus;
}

if ($installxml === "$CFG->dirroot/lib/db/install.xml") {
    // Core tables owned by a subsystem are drawn in a cluster with that subsystem's colours.
    $alltables ??= tool_erdiagram\subsystems::get_tables();
    $owners = [];
    foreach ($alltables as $name => $names) {
        $owners += array_fill_keys($names, $name);
    }
    $clusterfor = function (string $name) use ($subsystemurl) {
        $label = $name === tool_erdiagram\subsystems::LEFTOVERS
            ? get_string('leftovers', 'tool_erdiagram')
            : get_string('subsystemlabel', 'tool_erdiagram', $name);
        return ['label' => $label, 'colours' => tool_erdiagram\subsystems::get_colours($name), 'url' => $subsystemurl($name)];
    };
    $options['ownerof'] = function (string $table) use ($owners, $clusterfor) {
        $name = $owners[$table] ?? tool_erdiagram\subsystems::LEFTOVERS;
        return $name === tool_erdiagram\subsystems::LEFTOVERS ? null : $clusterfor($name);
    };
    // Only tables in a selected subsystem, or in the subsystem of a focused table, are drawn with their fields.
    $selected = isset($subsystems) ? $subsystems : [];
    foreach ($focus as $table) {
        $selected[] = $owners[$table] ?? '';
    }
    if ($focus) {
        $options['component'] = array_merge(...array_map(fn($name) => $alltables[$name] ?? [], $selected));
    }
    if (!isset($options['groups']) && $focus) {
        $options['groups'] = [];
        foreach ($focus as $table) {
            if (isset($owners[$table])) {
                $cluster = $clusterfor($owners[$table]);
                $group = &$options['groups'][$cluster['label']];
                $group['colours'] = $cluster['colours'];
                $group['url'] = $cluster['url'];
                $group['tables'][] = $table;
                unset($group);
            }
        }
        $options['tables'] = array_merge(...array_column($options['groups'], 'tables') ?: [[]]);
    }
}

if ($focus) {
    // Also show the tables which link to the focused tables.
    $options['focus'] = $options['tables'] ?? [];
}

// Clicking a table focuses on it, and clicking the focused table again clears the focus.
$options['focusurl'] = function (string $table, bool $infile) use ($plugin, $options, $focus) {
    static $owners = null;
    $params = ['plugin' => $plugin, 'subsystem' => '',
        'fieldnames' => $options['fieldnames'], 'exclude' => $options['exclude']];
    if (!$infile) {
        // A table from outside this file is a core table.
        $params['plugin'] = '';
    }
    if ($params['plugin'] === '') {
        // Core tables are shown in the subsystem which owns them.
        if ($owners === null) {
            $owners = [];
            foreach (tool_erdiagram\subsystems::get_tables() as $name => $names) {
                $owners += array_fill_keys($names, $name);
            }
        }
        $owner = $owners[$table] ?? '';
        $params['subsystem'] = $owner === tool_erdiagram\subsystems::LEFTOVERS ? '' : $owner;
    }
    if ($focus !== [$table]) {
        $params['tablenames'] = $table;
    }
    return (new moodle_url('/admin/tool/erdiagram/', $params))->out(false);
};

if ($installxml !== null) {
    if (file_exists($installxml)) {
        $diagram = new tool_erdiagram\diagram();
        $output = $diagram->process_file($installxml, $pluginfolder, $options);
        echo tool_erdiagram\dot::generate($output);
    } else {
        $msg = 'File not found';
        \core\notification::add($msg, \core\notification::WARNING);
    }
}

echo $OUTPUT->footer();
