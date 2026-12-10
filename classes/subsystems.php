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
 * Maps the core tables to the core subsystem that owns them.
 *
 * @package     tool_erdiagram
 * @copyright   Catalyst IT 2026
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subsystems {
    /** @var string Key used for core tables that no subsystem claims. */
    public const LEFTOVERS = '_leftovers';

    /** @var string[] Table name prefix => subsystem, for tables whose names don't follow the subsystem name. */
    private const ALIASES = [
        'course_completion' => 'completion',
        'course_completions' => 'completion',
        'course_modules_completion' => 'completion',
        'event' => 'calendar',
        'groupings' => 'group',
        'infected_files' => 'antivirus',
        'messageinbound' => 'message',
        'notifications' => 'message',
        'post' => 'blog',
        'scale' => 'grades',
        'user_private_key' => 'userkey',
    ];

    /**
     * Get the core tables grouped by subsystem.
     *
     * @return string[][] Sorted subsystem => sorted table names, empty for a subsystem without tables,
     *      with the unclaimed tables last under LEFTOVERS.
     */
    public static function get_tables(): array {
        global $CFG;
        require_once($CFG->libdir . '/xmldb/xmldb_file.php');

        $xmldbfile = new \xmldb_file($CFG->dirroot . '/lib/db/install.xml');
        $xmldbfile->loadXMLStructure();
        $tables = array_map(fn($table) => $table->getName(), $xmldbfile->getStructure()->getTables());

        // The longest subsystem name wins when several match a table.
        $subsystems = array_keys(array_filter(\core_component::get_core_subsystems()));
        usort($subsystems, fn($a, $b) => strlen($b) <=> strlen($a));

        $mapped = array_fill_keys($subsystems, []);
        $leftovers = [];
        foreach ($tables as $tablename) {
            $owner = null;
            foreach (self::ALIASES as $prefix => $subsystem) {
                if ($tablename === $prefix || strpos($tablename, $prefix . '_') === 0) {
                    $owner = $subsystem;
                }
            }
            foreach ($owner !== null ? [] : $subsystems as $subsystem) {
                // A subsystem name may be plural while its tables use the singular, e.g. 'grades' and 'grade_items'.
                $singular = substr($subsystem, -1) === 's' ? substr($subsystem, 0, -1) : $subsystem;
                if (
                    in_array($tablename, [$subsystem, $subsystem . 's', $singular])
                    || strpos($tablename, $subsystem . '_') === 0
                    || strpos($tablename, $singular . '_') === 0
                    || strpos($tablename, $subsystem . 's_') === 0
                ) {
                    $owner = $subsystem;
                    break;
                }
            }
            if ($owner === null) {
                $leftovers[] = $tablename;
            } else {
                $mapped[$owner][] = $tablename;
            }
        }

        ksort($mapped);
        $mapped[self::LEFTOVERS] = $leftovers;
        return array_map(function (array $names) {
            sort($names);
            return $names;
        }, $mapped);
    }

    /**
     * Colour theme of a subsystem, unique to each subsystem, based on its position in the sorted list.
     *
     * @param string $subsystem Subsystem name or LEFTOVERS.
     * @return string[] Hex colours: 'strong' for borders and 'pastel' for backgrounds.
     */
    public static function get_colours(string $subsystem): array {
        if ($subsystem === self::LEFTOVERS) {
            return ['strong' => self::hsl_to_hex(0, 0, 0.45), 'pastel' => self::hsl_to_hex(0, 0, 0.94)];
        }
        static $order = null;
        $order ??= array_flip(array_keys(self::get_tables()));
        return self::colours_for_index($order[$subsystem] ?? count($order));
    }

    /**
     * Colour theme of a plugin, unique to each plugin, based on its position in the sorted list of plugins.
     *
     * @param string $component Frankenstyle component name, e.g. 'mod_book'.
     * @return string[] Hex colours: 'strong' for borders and 'pastel' for backgrounds.
     */
    public static function get_component_colours(string $component): array {
        static $order = null;
        if ($order === null) {
            $components = [];
            foreach (\core_component::get_plugin_types() as $type => $unused) {
                foreach (array_keys(\core_component::get_plugin_list($type)) as $name) {
                    $components[] = $type . '_' . $name;
                }
            }
            sort($components);
            $order = array_flip($components);
        }
        return self::colours_for_index($order[$component] ?? count($order));
    }

    /**
     * The plugin whose tables a table name belongs to, found from the table name prefixes.
     *
     * Modules omit their type, so 'assign_grades' belongs to 'mod_assign', while other plugins use the full
     * component name, such as 'assignfeedback_editpdf_quick' for 'assignfeedback_editpdf'.
     *
     * @param string $table Table name.
     * @return string|null Component name, or null if no plugin matches.
     */
    public static function get_table_component(string $table): ?string {
        static $prefixes = null;
        if ($prefixes === null) {
            $prefixes = [];
            foreach (\core_component::get_plugin_types() as $type => $unused) {
                foreach (array_keys(\core_component::get_plugin_list($type)) as $name) {
                    $prefixes[($type === 'mod' ? $name : $type . '_' . $name) . '_'] = $type . '_' . $name;
                }
            }
            uksort($prefixes, fn($a, $b) => strlen($b) <=> strlen($a));
        }
        foreach ($prefixes as $prefix => $component) {
            if (strpos($table, $prefix) === 0 || $table . '_' === $prefix) {
                return $component;
            }
        }
        return null;
    }

    /**
     * The folder of a plugin relative to the Moodle root.
     *
     * @param string $component Frankenstyle component name, e.g. 'mod_book'.
     * @return string|null e.g. 'mod/book', or null if there is no such plugin.
     */
    public static function get_plugin_folder(string $component): ?string {
        global $CFG;
        $dir = \core_component::get_component_directory($component);
        if (!$dir || strpos($component, 'core_') === 0) {
            return null;
        }
        return substr($dir, strlen($CFG->dirroot) + 1);
    }

    /**
     * The component name of the plugin in a folder.
     *
     * @param string $folder Folder relative to the Moodle root, e.g. 'mod/book'.
     * @return string|null e.g. 'mod_book', or null if no plugin is there.
     */
    public static function get_plugin_component(string $folder): ?string {
        global $CFG;
        $folder = trim($folder, '/');
        foreach (\core_component::get_plugin_types() as $type => $unused) {
            foreach (\core_component::get_plugin_list($type) as $name => $dir) {
                if (substr($dir, strlen($CFG->dirroot) + 1) === $folder) {
                    return $type . '_' . $name;
                }
            }
        }
        return null;
    }

    /**
     * Colour theme of a plugin type, unique to each type, based on its position in the sorted list.
     *
     * @param string $type Plugin type, e.g. 'mod'.
     * @return string[] Hex colours: 'strong' for borders and 'pastel' for backgrounds.
     */
    public static function get_type_colours(string $type): array {
        static $order = null;
        $types = array_keys(\core_component::get_plugin_types());
        sort($types);
        $order ??= array_flip($types);
        return self::colours_for_index($order[$type] ?? count($order));
    }

    /**
     * Colour theme for a position in a sorted list.
     *
     * @param int $index Position in the list.
     * @return string[] Hex colours: 'strong' for borders and 'pastel' for backgrounds.
     */
    private static function colours_for_index(int $index): array {
        // The golden angle spreads consecutive indexes around the colour wheel, and cycling the lightness
        // keeps hues that end up close together distinguishable. Each item has its own index so none share.
        // Hues 0-19 and 340-359 are avoided as saturated reds look harsh.
        $hue = 20 + (int) round(fmod($index * 137.508, 320));
        $lightness = [0.24, 0.2, 0.28][$index % 3];
        return ['strong' => self::hsl_to_hex($hue, 0.5, $lightness), 'pastel' => self::hsl_to_hex($hue, 0.55, 0.94)];
    }

    /**
     * Convert HSL to a hex colour.
     *
     * @param int $h Hue 0-359.
     * @param float $s Saturation 0-1.
     * @param float $l Lightness 0-1.
     * @return string e.g. #aabbcc
     */
    private static function hsl_to_hex(int $h, float $s, float $l): string {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        $sector = intdiv($h, 60);
        [$r, $g, $b] = [[$c, $x, 0], [$x, $c, 0], [0, $c, $x], [0, $x, $c], [$x, 0, $c], [$c, 0, $x]][$sector];
        return sprintf('#%02x%02x%02x', round(($r + $m) * 255), round(($g + $m) * 255), round(($b + $m) * 255));
    }
}
