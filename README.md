<a href="https://github.com/catalyst/moodle-tool_erdiagram/actions/workflows/ci.yml?query=branch%3AMOODLE_405_STABLE">
<img src="https://github.com/catalyst/moodle-tool_erdiagram/actions/workflows/ci.yml/badge.svg?branch=MOODLE_405_STABLE">
</a>

### Moodle ER Diagram Generator

Draws entity relationship diagrams of the Moodle database from the `db/install.xml` files of core and plugins.
Created as a proof of concept at the "Catathon" day at Catalyst EU (https://www.catalyst-eu.net/), 2nd November 2023.

## Requirements

* Moodle 4.5 or later.
* [Graphviz](https://graphviz.org/) installed on the server. The `dot` command is used to draw the diagrams, or set the
  Moodle `pathtodot` setting to its location.

## Usage

The plugin adds an **ER Diagrams** category to Site administration > Development, with three pages.

### Diagram

Example for `mod_choice`, with its implied links to the core `course` and `user` tables:

![mod_choice diagram](docs/mod_choice.png)

Choose what to draw:

* **Plugin** - a component name such as `mod_book`. Its `db/install.xml` is drawn in a cluster coloured for that plugin.
* **Subsystem** - leave the plugin empty and give one or more core subsystems, one per line. Each is drawn in its own
  coloured cluster, with links to tables in other subsystems. Use `_leftovers` for the core tables in no subsystem.
* **Table names** - show only these tables, one per line, along with the tables that link to them or from them.

Other options are **Field names**, on by default, which shows the fields, and **Exclude tables**, a list of searches where any table whose
name contains one is left out along with the links to it.

In the diagram, click a table name to focus on that table, and click it again to remove the focus. Clicking a core table
switches to the subsystem that owns it. Clicking a subsystem title shows the whole subsystem.

Relationships come from the foreign keys in the XMLDB files. Id columns with no foreign key, such as `userid` or
`useridfrom`, are linked to the table they most likely refer to.

### Subsystems

Lists the core tables by the core subsystem that owns them. Tables are matched to a subsystem by name, so `message_*`
belongs to `message`, with a few exceptions and plural forms such as `grade_*` for `grades`. Tables that match no
subsystem are listed as left overs. Each subsystem links to its diagram, for example `h5p`:

![h5p subsystem diagram](docs/subsystem_h5p.png)

### Plugins

Lists the core plugins by plugin type with their number of tables, each linking to its diagram.

## Links

A full documentation of the Moodle database can be found at https://www.examulator.com/er/output/index.html
