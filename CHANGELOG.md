# Changelog

## [2026121006] - 2026-12-10

### Added

- Add a page listing core tables by the subsystem that owns them, with any left over.
- Improve implied link detection for qualified id columns such as useridfrom, and link to core tables outside the diagram.
- Assign tables with a plural subsystem name, such as messages, and tables named with the singular of a plural subsystem, such as grade_items for grades, to that subsystem, and the plural-named tables of a singular subsystem, such as groups_members for group.
- Assign the completion, event, groupings, scale, notification, inbound message, infected file, blog post and user key tables to their subsystems.
- Diagram a plugin by its component name using the plugin parameter, which replaces the plugin folder field. The pluginfolder parameter still works.
- Colour each plugin's diagram cluster with its own colours, and label it with the component name.
- Add a Plugins tab and admin page listing the core plugins by type, linking to their diagrams.
- List subsystems without tables in the subsystem browser, showing none.
- Draw tables linked to a focus or subsystem in the cluster of the subsystem that owns them, with their fields only if in a selected subsystem or folder.
- Add a table names field to focus on tables and the tables they link to or from, and make table names in the diagram click to focus or unfocus, switching to the subsystem that owns the table, and make subsystem titles link to the whole subsystem.
- Allow several subsystems, one per line, in the diagram form, each drawn in its own coloured group.
- Give each subsystem a colour theme used in the browser name cell and the diagram group.
- Label the table group of a subsystem diagram with the subsystem name.
- Add a subsystem field to the diagram form, accept an empty plugin folder, and link subsystems in the browser to their diagram.
- Add tabs to switch between the diagram and subsystem browser pages.
- Add an ER Diagrams category to the development admin menu containing the diagram and subsystem browser pages.

## [2026121005] - 2026-12-10

### Fixed

- Fix the README CI badge showing "no status" by using the workflow file badge URL.

## [2026121004] - 2026-12-10

### Changed

- Use smaller open arrowheads so converging edges read as one.

## [2026121003] - 2026-12-10

### Changed

- Skip the Moodle Marketplace release in CI.

## [2026121002] - 2026-12-10

### Fixed

- Fix `dot` failing on implied links when field names are hidden.

## [2026121001] - 2026-12-10

### Added

- Add a null privacy provider.
- Add PHPUnit tests for the diagram generator.

### Fixed

- Fix CodeSniffer errors and datetime fields being drawn as text.
- Fix the README CI badge branch.

### Changed

- Fork the MOODLE_405_STABLE branch supporting Moodle 4.5 and above.
