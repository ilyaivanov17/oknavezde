# Geometry core increment 01 — v2-compatible partial divider topology

## Scope

- Preserved `modelVersion: 2`, the `oknavse.window-model` schema identifier, entity IDs and all legacy arrays.
- Enabled partial orthogonal mullion segments using the existing `start` / `end` fields.
- Added `addSegment`, `updateSegment`, `segmentEndpoints` and `deriveRegions` to `WindowGeometry`.
- Added endpoint attachment and collinear-overlap validation.
- Added planar face derivation for the outer frame and divider graph.
- Resizing now scales partial-segment endpoints proportionally.
- Updated the 2D editor renderer to draw actual segment extents rather than extending every mullion across the full frame.
- Added regression coverage for T-junctions, region counts, endpoint constraints and resize.

## Compatibility

- Existing v1 imports still normalize to v2.
- Existing v2 projects keep the same model version and JSON shape.
- `sections[]` remains the legacy rectangular full-span grid. Polygon faces are exposed separately and are not substituted for legacy sections or openings.
- Existing APIs and database migrations are unchanged.

## Verification

- `node window-constructor/tests/geometry-smoke.js` — passed.
- `node --check` for geometry and editor JavaScript — passed.
- PHP constructor smoke tests — passed.
- `php tests/php/run_tests.php` — 77 tests, 0 failures.

## Explicit limitations

- No independent polygon-section editing/sash placement yet.
- No angled or curved elements.
- No production joints, profile widths, glass deductions or manufacturing certification.
- The current API still needs authoritative server-side geometric graph validation before these new primitives are accepted for any production-sensitive workflow.
