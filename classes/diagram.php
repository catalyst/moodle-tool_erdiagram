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
 * ER Diagram generator
 *
 * @package     tool_erdiagram
 * @author      Marcus Green
 * @copyright   Catalyst IT 2023
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class diagram {
    /** @var string[] Table name searches to exclude. */
    private $excludes = [];

    /**
     * Convert the tables in an install.xml file to a Graphviz DOT diagram.
     *
     * @param string $installxml Path to the xmldb file, i.e. mod/label/db/install.xml
     * @param string $path Folder of the plugin relative to the Moodle root, i.e. mod/label, or empty for core.
     * @param array $options fieldnames, exclude and optionally tables, focus, ownerof, component, focusurl, groups, cluster
     * @return string The DOT source.
     */
    public function process_file(string $installxml, string $path, array $options) {
        $this->excludes = array_filter(array_map('trim', preg_split('/[,\r\n]+/', $options['exclude'] ?? '')), 'strlen');

        // Tables of a module are prefixed with its name, those of other plugins with the whole component name.
        $prefix = '';
        $component = $path === '' ? null : subsystems::get_plugin_component($path);
        if ($component !== null) {
            $prefix = (strpos($component, 'mod_') === 0 ? substr($component, 4) : $component) . '_';
        }

        $output = <<<EOF
digraph component {

    fontname="Helvetica,Arial,sans-serif"
    nodesep=0.4
    node [
        shape=record,
        fontsize=9,
        fontname="Helvetica",
    ];
    edge [
        fontname="Helvetica,Arial,sans-serif",
        arrowsize=0.6,
        arrowhead=vee,
        minlen=3
    ]
    graph [
        rankdir=LR,
        overlap=false,
        splines=true,
    ];

    comment="Now all of the component tables"

EOF;

        $xmldbfile = new \xmldb_file($installxml);
        $xmldbfile->loadXMLStructure();

        $xmldbstructure = $xmldbfile->getStructure();
        $focus = $options['focus'] ?? [];
        $knowntables = array_flip(array_merge(
            array_map(fn($table) => $table->getName(), $xmldbstructure->getTables()),
            $this->get_core_tablenames()
        ));
        $only = $options['tables'] ?? null;
        if ($focus) {
            // Show the focused tables with the tables which link to them or which they link to.
            $linked = $this->get_linked_tables($xmldbstructure, $focus, $prefix, $knowntables);
            if (isset($options['component'])) {
                // Linked tables outside the selected component are only drawn as names.
                $linked = array_intersect($linked, $options['component']);
                $linked = array_unique(array_merge($linked, $focus));
            }
            $only = array_unique(array_merge($only ?? [], $linked));
        }
        $tables = array_filter($xmldbstructure->getTables(), fn($table) => !$this->is_excluded($table->getName())
            && ($only === null || in_array($table->getName(), $only)));

        $tablelinks = []; // Which fields in tables have explicit references?
        $externaltables = [];
        $componenttables = [];
        foreach ($tables as $table) {
            $componenttables[] = $table->getName();
        }
        // Tables are drawn in clusters, by default a single one for the whole component.
        $main = $options['cluster'] ?? [];
        $clusters = [[
            'label' => $main['label'] ?? 'Component tables',
            'fill' => $main['colours']['pastel'] ?? '#eeeeee',
            'border' => $main['colours']['strong'] ?? '#eeeeee',
            'url' => $main['url'] ?? '',
            'nodes' => '',
        ]];
        $clusterof = [];
        foreach ($options['groups'] ?? [] as $label => $group) {
            $clusters[] = [
                'label' => $label,
                'fill' => $group['colours']['pastel'],
                'border' => $group['colours']['strong'],
                'url' => $group['url'] ?? '',
                'nodes' => '',
            ];
            foreach ($group['tables'] as $name) {
                $clusterof[$name] ??= count($clusters) - 1;
            }
        }
        // The cluster for a table, which is that of the subsystem owning it if there is one.
        $clusterindex = function (string $table) use (&$clusters, &$clusterof, $options): int {
            if (!isset($clusterof[$table])) {
                $owner = isset($options['ownerof']) ? ($options['ownerof'])($table) : null;
                if ($owner) {
                    $found = array_search($owner['label'], array_column($clusters, 'label'));
                    if ($found === false) {
                        $clusters[] = [
                            'label' => $owner['label'],
                            'fill' => $owner['colours']['pastel'],
                            'border' => $owner['colours']['strong'],
                            'url' => $owner['url'] ?? '',
                            'nodes' => '',
                        ];
                        $found = array_key_last($clusters);
                    }
                    $clusterof[$table] = $found;
                }
            }
            return $clusterof[$table] ?? 0;
        };

        foreach ($tables as $table) {
            $tablename = $table->getName();
            $clusters[$clusterindex($tablename)]['nodes'] .= "        \"$tablename\";\n";
            // Tables linked to the focus are drawn without their own links to other tables.
            $peripheral = $focus && !in_array($tablename, $focus);

            // Chunk for each table.
            $fields = '';
            $primaryfields = [];
            $uniquefields = [];
            foreach ($table->getKeys() as $key) {
                if ($key->getName() === 'primary') {
                    $primaryfields = array_merge($primaryfields, $key->getFields());
                } else if ($key->getType() == XMLDB_KEY_UNIQUE) {
                    $uniquefields = array_merge($uniquefields, $key->getFields());
                }
            }
            foreach ($table->getIndexes() as $index) {
                if ($index->getUnique()) {
                    $uniquefields = array_merge($uniquefields, $index->getFields());
                }
            }
            foreach ($table->getFields() as $field) {
                if ($options['fieldnames']) {
                    $fieldtype = $this->get_field_type($field->getType());
                    $fieldname = $field->getName();
                    $namebg = '';
                    if (in_array($fieldname, $primaryfields)) {
                        $namebg = 'bgcolor="#d6ebff" ';
                    } else if (in_array($fieldname, $uniquefields)) {
                        $namebg = 'bgcolor="#fff8cc" ';
                    }
                    $fields .=
                        sprintf(
                            "            <tr><td %-30s align=\"left\">%-10s<td %s%-31s align=\"left\">%-26s</tr>\n",
                            "port=\"in$fieldname\"",
                            $fieldtype . '</td>',
                            $namebg,
                            "port=\"out$fieldname\"",
                            $fieldname . '</td>'
                        );
                }
            }
            $output .= <<<EOF

    $tablename [
        shape=none,
        margin=0,
        style=filled,
        color="#333333",
        fillcolor=white,
        label=<
        <table border="0" cellborder="1" cellspacing="0" cellpadding="2">
            <tr><td bgcolor="lightblue" colspan="2"{$this->focus_link($options, $tablename, true)}>$tablename</td></tr>
$fields
        </table>>
    ];

EOF;
            // Show references between tables.
            $foreignkeys = $this->get_foreign_keys($table);
            foreach ($foreignkeys as $fkey) {
                $reftable = $fkey->getReftable();
                if ($this->is_excluded($reftable) || ($peripheral && !in_array($reftable, $componenttables))) {
                    continue;
                }
                $fields = $fkey->getFields();
                $reffields = $fkey->getReffields();
                if (!empty($reffields) && count($reffields) > 0) {
                    $tablelinks[] = "$tablename:{$fields[0]}";

                    if (in_array($reftable, $componenttables)) {
                        // Show a column link if the referenced table is also in the diagram.
                        if ($options['fieldnames']) {
                            if ($tablename == $reftable) {
                                // Tune the rendering of self referencing links.
                                $output .= "    $tablename:in{$fields[0]}:w -> $reftable:in{$reffields[0]}:w [minlen=1];\n";
                            } else {
                                $output .= "    $tablename:out{$fields[0]} -> $reftable:in{$reffields[0]};\n";
                            }
                        } else {
                            $output .= "    $tablename -> $reftable;\n";
                        }
                    } else {
                        // Otherwise just link to an external table with no columns.
                        $externaltables[$reftable] = 1;
                        if ($options['fieldnames']) {
                            $output .= "    $tablename:out{$fields[0]} -> $reftable;\n";
                        } else {
                            $output .= "    $tablename -> $reftable;\n";
                        }
                    }
                }
            }

            // Now lets detect fields which look like they should have links but do not.
            // These columns must:
            // * Be an int column
            // * Have a name which looks like a reference to a plugin or core table, see guess_reference().
            foreach ($table->getFields() as $field) {
                $fieldname = $field->getName();
                $reftable = '';

                if (in_array("$tablename:$fieldname", $tablelinks)) {
                    // This column has an explicit reference already.
                    continue;
                }

                if ($field->getType() == XMLDB_TYPE_INTEGER) {
                    $reftable = $this->guess_reference($field, $prefix, $knowntables, $tablename);
                }

                $skip = $peripheral && !in_array($reftable, $componenttables);
                if ($reftable === $tablename || $this->is_excluded($reftable) || $skip) {
                    continue;
                }

                if ($reftable) {
                    $style = 'label="implied", style="dashed", color="#666666" fontsize=9';
                    $source = $options['fieldnames'] ? "$tablename:out$fieldname" : $tablename;
                    if (in_array($reftable, $componenttables)) {
                        $target = $options['fieldnames'] ? "$reftable:inid" : $reftable;
                    } else {
                        // The table is not in the diagram so show it as an external table.
                        $externaltables[$reftable] = 1;
                        $target = $reftable;
                    }
                    $output .= "    $source -> {$target}[$style];\n";
                }
            }
        }

        if ($focus) {
            $output .= $this->get_incoming_links(
                $xmldbstructure,
                $focus,
                $componenttables,
                $prefix,
                $knowntables,
                $externaltables
            );
        }

        // External tables owned by a subsystem are drawn in that subsystem's cluster, the rest as core tables.
        $coretables = [];
        foreach ($externaltables as $table => $val) {
            $index = $clusterindex($table);
            if ($index === 0 && !isset($clusterof[$table])) {
                $coretables[$table] = 1;
            } else {
                $clusters[$index]['nodes'] .= "        \"$table\";\n";
            }
        }

        foreach ($clusters as $index => $cluster) {
            if ($cluster['nodes'] === '') {
                continue;
            }
            $grouplabel = addslashes($cluster['label']);
            $clusterurl = $cluster['url'] ? 'URL="' . addslashes($cluster['url']) . "\";\n        tooltip=\"$grouplabel\";" : '';
            $output .= <<<EOF

    subgraph cluster_component$index {
        label="$grouplabel";
        style=filled;
        fillcolor="{$cluster['fill']}";
        color="{$cluster['border']}";
        penwidth=2;
        $clusterurl
{$cluster['nodes']}
    }

EOF;
        }

        // Show external tables we discovered while linking.
        if ($externaltables) {
            $output .= <<<EOF

    comment="Now all of the external tables"

EOF;

            foreach ($externaltables as $table => $val) {
                $link = $this->focus_link($options, $table, (bool) $xmldbstructure->getTable($table));
                $output .= <<<EOF
    $table [
        shape=none,
        margin=0,
        style=filled,
        color="#333333",
        fillcolor=white,

        label=<
        <table border="0" cellborder="1" cellspacing="0" cellpadding="3">
            <tr><td port="$table" bgcolor="orange" colspan="2"$link>$table</td></tr>
        </table>>
    ]

EOF;
            }
            $exttables = '';
            foreach ($coretables as $table => $val) {
                $exttables .= "        \"$table\";\n";
            }
            if ($coretables) {
                $output .= <<<EOF
    subgraph cluster_core_tables {
        label="Core tables";
        style=filled;
        color="#ffdd00";
$exttables
    }

EOF;
            }
        }

        $output .= "}\n";
        return $output;
    }

    /**
     * Attributes making a table name a link which focuses the diagram on that table.
     *
     * @param array $options Diagram options, 'focusurl' is a callable taking the table name and whether it is in the file.
     * @param string $table
     * @param bool $infile Whether the table is defined in the file being diagrammed.
     * @return string Attributes for a td tag, or an empty string.
     */
    private function focus_link(array $options, string $table, bool $infile): string {
        if (empty($options['focusurl'])) {
            return '';
        }
        $url = htmlspecialchars(($options['focusurl'])($table, $infile));
        return " href=\"$url\" tooltip=\"$table\"";
    }

    /**
     * Edges from the tables outside the diagram which link to the focused tables, adding those tables as external tables.
     *
     * @param \xmldb_structure $structure
     * @param string[] $focus The focused tables.
     * @param string[] $componenttables Tables drawn in full.
     * @param string $prefix Table name prefix of the plugin.
     * @param array $knowntables Table names which can be referred to, as keys.
     * @param array $externaltables Tables drawn as names only, added to by reference.
     * @return string Edges in DOT format.
     */
    private function get_incoming_links(
        \xmldb_structure $structure,
        array $focus,
        array $componenttables,
        string $prefix,
        array $knowntables,
        array &$externaltables
    ): string {
        $output = '';
        $implied = 'label="implied", style="dashed", color="#666666" fontsize=9';
        foreach ($structure->getTables() as $table) {
            $source = $table->getName();
            if (in_array($source, $componenttables) || $this->is_excluded($source)) {
                continue;
            }
            $explicit = [];
            foreach ($this->get_foreign_keys($table) as $key) {
                if (in_array($key->getReftable(), $focus)) {
                    $explicit[] = $key->getFields()[0];
                    $output .= "    $source -> {$key->getReftable()};\n";
                    $externaltables[$source] = 1;
                }
            }
            foreach ($table->getFields() as $field) {
                if ($field->getType() != XMLDB_TYPE_INTEGER || in_array($field->getName(), $explicit)) {
                    continue;
                }
                $target = $this->guess_reference($field, $prefix, $knowntables, $source);
                if ($target !== $source && in_array($target, $focus)) {
                    $output .= "    $source -> $target [$implied];\n";
                    $externaltables[$source] = 1;
                }
            }
        }
        return $output;
    }

    /**
     * Names of the tables in a file which link to, or are linked to by, any of the given tables.
     *
     * @param \xmldb_structure $structure
     * @param string[] $focus Table names.
     * @param string $prefix Table name prefix of the plugin.
     * @param array $knowntables Table names which can be referred to, as keys.
     * @return string[] Table names including the given ones that are in the file.
     */
    private function get_linked_tables(\xmldb_structure $structure, array $focus, string $prefix, array $knowntables): array {
        $linked = [];
        foreach ($structure->getTables() as $table) {
            $name = $table->getName();
            $references = [];
            foreach ($this->get_foreign_keys($table) as $key) {
                $references[] = $key->getReftable();
            }
            foreach ($table->getFields() as $field) {
                if ($field->getType() == XMLDB_TYPE_INTEGER) {
                    $references[] = $this->guess_reference($field, $prefix, $knowntables, $name);
                }
            }
            if (in_array($name, $focus)) {
                // Tables the focused table links to.
                $linked = array_merge($linked, array_filter($references, fn($ref) => $ref !== $name));
                $linked[] = $name;
            } else if (array_intersect($references, $focus)) {
                // Tables linking to the focused table.
                $linked[] = $name;
            }
        }
        return array_unique($linked);
    }

    /** @var string[] Integer columns which are never references even if a table has that name. */
    private const NOT_REFERENCES = ['version'];

    /** @var string[] Column names that always refer to a particular table. */
    private const KNOWN_COLUMNS = ['usermodified' => 'user', 'createdby' => 'user', 'modifiedby' => 'user'];

    /**
     * Names of all the core tables, which any plugin table may refer to.
     *
     * @return string[]
     */
    private function get_core_tablenames(): array {
        global $CFG;
        static $names = null;
        if ($names === null) {
            $xmldbfile = new \xmldb_file($CFG->dirroot . '/lib/db/install.xml');
            $xmldbfile->loadXMLStructure();
            $names = array_map(fn($table) => $table->getName(), $xmldbfile->getStructure()->getTables());
        }
        return $names;
    }

    /**
     * Guess which table an integer column refers to from its name.
     *
     * Matches a well known column like 'usermodified', the table name itself ('course'), or a 'bookid' style column
     * with an optional qualifier such as 'relateduserid' or 'useridfrom'. The table may be plural ('books' or
     * 'categories'), and tables in the same namespace as the table holding the column are preferred, so 'category' in
     * 'course_request' refers to 'course_categories'.
     *
     * @param \xmldb_field $field The integer column.
     * @param string $prefix Table name prefix of the plugin, e.g. 'book_'.
     * @param array $knowntables Table names which can be referred to, as keys.
     * @param string $tablename The table holding the column.
     * @return string The referred table or an empty string if there is no match.
     */
    private function guess_reference(\xmldb_field $field, string $prefix, array $knowntables, string $tablename): string {
        $fieldname = $field->getName();
        if ($fieldname === 'id' || in_array($fieldname, self::NOT_REFERENCES)) {
            return '';
        }

        // A column named after a table without an id suffix must be as wide as an id, to skip flags like 'completion'.
        $stems = $field->getLength() >= 9 ? [$fieldname] : [];
        $qualifiers = 'related|real|original|target|source|owner|from|to';
        $suffixes = 'from|to|other|owner|old|new|original|source|target';
        if (preg_match("/^(?:(?:$qualifiers))?(.+?)id(?:$suffixes)?$/", $fieldname, $matches)) {
            $stems[] = $matches[1];
        }

        // Namespaces to look in, most specific first: the plugin prefix, the leading parts of the table name, then none.
        $namespaces = [$prefix];
        $parts = explode('_', $tablename);
        for ($i = count($parts) - 1; $i >= 1; $i--) {
            $namespaces[] = implode('_', array_slice($parts, 0, $i)) . '_';
        }
        $namespaces[] = '';
        $namespaces = array_unique($namespaces);

        $candidates = [];
        if (isset(self::KNOWN_COLUMNS[$fieldname])) {
            $candidates[] = self::KNOWN_COLUMNS[$fieldname];
        }
        foreach ($stems as $stem) {
            $plurals = [$stem, $stem . 's', $stem . 'es'];
            if (substr($stem, -1) === 'y') {
                $plurals[] = substr($stem, 0, -1) . 'ies';
            }
            foreach ($namespaces as $namespace) {
                foreach ($plurals as $name) {
                    $candidates[] = $namespace . $name;
                }
            }
        }

        foreach ($candidates as $candidate) {
            if (isset($knowntables[$candidate])) {
                return $candidate;
            }
        }
        return '';
    }

    /**
     * Whether a table name contains any of the configured exclusion searches.
     *
     * @param string $tablename
     * @return bool
     */
    private function is_excluded(?string $tablename): bool {
        if ($tablename === null) {
            return false;
        }
        foreach ($this->excludes as $search) {
            if (stripos($tablename, $search) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Any key that is not a primary key is assumed to be
     * a PK/FK relationship.
     *
     * @param xmldb_table $table
     * @return array
     */
    private function get_foreign_keys(\xmldb_table $table) {
        $keys = $table->getKeys();
        $foreignkeys = [];
        foreach ($keys as $key) {
            if ($key->getName() !== "primary") {
                $foreignkeys[] = $key;
            }
        }
        return $foreignkeys;
    }

    /**
     * Inspired by the function getTypeSQL found at
     * lib/ddl/sqlite_sql_generator.php
     * The "correct" datatypes may depend on what database
     * you are familiar with
     *
     * @param int $fieldtype Constant of field types
     * @return string type
     */
    private function get_field_type($fieldtype) {

        switch ($fieldtype) {
            case XMLDB_TYPE_INTEGER:
                $typename = 'int';
                break;
            case XMLDB_TYPE_NUMBER:
                $typename = 'number';
                break;
            case XMLDB_TYPE_FLOAT:
                $typename = 'float';
                break;
            case XMLDB_TYPE_CHAR:
                $typename = 'varchar';
                break;
            case XMLDB_TYPE_BINARY:
                $typename = 'blob';
                break;
            case XMLDB_TYPE_DATETIME:
                $typename = 'datetime';
                break;
            default:
            case XMLDB_TYPE_TEXT:
                $typename = 'text';
                break;
        }
        return $typename;
    }
}
