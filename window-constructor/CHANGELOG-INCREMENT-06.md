# CHANGELOG — Increment 06

- Added closed triangle-mesh generation from frame and sash CAD section snapshots.
- Added section triangulation with internal chamber voids and watertight side walls.
- Added per-member miter-cut end planes and mitered extrusion geometry.
- Added separate solids for reinforcement, glazing bead, glazing unit and gaskets.
- Added JS mesh topology checks and mirrored PHP mesh validation.
- Added derived assembly metadata and OBJ export.
- Replaced schematic 3D editor rendering with actual generated mesh assembly rendering.
- Disabled opening controls until physical kinematics are implemented.
- Model v2 remains unchanged; no database, migration, production or deployment changes.
- Added separate glazing plates for operable sashes and fixed polygonal regions; glass is no longer extruded as a profile rail.
- Added fixed-region glass generation for concave polygon cells when an inset glazing polygon is valid.
