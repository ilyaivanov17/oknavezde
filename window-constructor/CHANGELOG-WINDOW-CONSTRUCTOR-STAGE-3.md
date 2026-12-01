# Changelog — Window Constructor Stage 3

## Added
- v2 entity model: frame, mullions, sections, openings, sashes and abstract connections.
- v1-to-v2 in-memory compatibility adapter and JSON import.
- Stable section identity matching based on geometric overlap.
- Drag preview with 10 mm snapping and chained dimensions.
- Abstract two-leaf stulp relation with shared meeting edge and no central mullion.
- v2 local save/export and expanded structural validation.

## Fixed
- Largest-gap mullion insertion no longer compares candidate gaps against the full frame dimension.
- Duplicate divider coordinates, invalid orientations and stale opening geometry are rejected.
- Entity IDs are validated across entity types.

## Not included
Manufacturing logic, production dimensions, material/profile catalogue, glass/hardware selection, pricing, database/SQL, CMS or legacy calculator changes.
