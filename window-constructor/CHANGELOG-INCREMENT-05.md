# CHANGELOG — Increment 05

- Added parametric CAD cross-sections for frame and sash in local millimetre coordinates.
- Added closed outer contours, two chamber voids, reinforcement, glazing pocket, glazing-unit thickness envelope, bead and separate gasket contours.
- Added section snapshots to optional `frame.cadSection` and `sash.profile.cadSection`, preserving model v2 compatibility.
- Added JS/PHP structural and geometry validation for profile loops, chambers, wall thickness, component placement and glazing seat.
- Added extrusion-ready member paths, local bases and convex/concave miter reference angles.
- Added section previews and frame section generation control to the editor.
- Added JS and PHP smoke tests plus cross-runtime fixture files.
- No production, database, migration or deployment changes.
