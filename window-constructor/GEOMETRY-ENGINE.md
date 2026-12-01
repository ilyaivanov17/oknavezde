# Geometry engine — Stage 3 / v2

## Purpose and boundaries

The module stores and renders a **preliminary geometric sketch** in millimetres and now supports optional generic parametric CAD-section snapshots. It is not a manufacturing specification. It contains no manufacturer profile catalogue, detailed insulating-glass build-up, hardware selection, machining operations, production allowances, pricing or technological validation.

## Model graph

- `frame` — independent outer rectangular frame entity (`id`, origin, width, height) with an optional `cadSection` snapshot.
- `mullions[]` — independent divider entities with stable IDs, orientation, coordinate and segment endpoints (`start`, `end`). Full-span and partial orthogonal segments are supported. Partial segment endpoints must attach to the outer frame or another divider; collinear overlaps are rejected. Orthogonal intersections are treated as graph junctions.
- `sections[]` — persistent cell entities derived from the orthogonal divider topology. Their IDs are retained by geometric overlap when rows/columns are re-indexed. A split lets the largest-overlap child inherit the prior ID; a merge retains the best-overlap prior ID.
- `openings[]` — independent opening rectangles linked to one section.
- `sashes[]` — independent leaves linked to an opening. A sash stores leaf index and hinge side.
- `connections[]` — abstract relationships between entities. A `stulp` connection references two leaves in one opening and records a shared meeting edge. It does not insert a central mullion.

## Derived planar regions

`deriveRegions(model)` builds a planar graph from the frame boundary and orthogonal divider segments, splits edges at intersections, and returns bounded polygon faces with bounds and area. This is a geometric topology result, not a production-ready section or glazing specification. Legacy `sections[]` remains a rectangular full-span grid so existing v2 editor controls, opening references, APIs and saved projects remain compatible. The new polygon faces are currently exposed separately and are not silently substituted for legacy sections.

`addSegment()` and `updateSegment()` create/edit partial dividers with validation. `segmentEndpoints()` exposes their endpoint coordinates. Resizing scales segment coordinates along their respective axes.

## Coordinates and editing

All model dimensions and positions are millimetres. Pointer movement previews a divider location; commit snaps to a 10 mm grid. Numeric coordinate fields use 1 mm precision. The drawing shows segment dimension chains between divider axes and overall dimensions.

## Compatibility

`WindowGeometry.normalize()` accepts v1 rectangular models and converts them in memory to v2. It carries divider IDs, section fill types and metadata where available. Imported v1 files are not rewritten; export and new local saves use v2. The old `oknavse.window-model.v1` local-storage key remains readable as a fallback.

## Validation

The structural validator checks positive frame and entity dimensions, unique IDs across entity types, divider orientation and segment bounds, duplicate divider coordinates, section references, opening-to-section geometry, sash-to-opening references, and the two-leaf/shared-edge requirements for stulp connections. It is not a production or safety certification.

## Known scope limits

- Rectangular outer frame only.
- Full-span vertical and horizontal dividers only.
- The topology editor still supports orthogonal divider segments only; it does not create curved or arbitrary angled mullions. CAD corner data is a miter reference, not a finished manufacturing joint. Materials remain unspecified labels. Polygon faces are derived topology regions, not a complete glazing/production specification.
- An opening must match its owning section. If a later edit changes that section boundary, validation rejects the edit until the opening relationship is resolved; this avoids silently moving stale sash geometry.
- Stulp is an abstract paired-leaf relation and shared meeting line, not a construction detail.


## Полигональная топология (инкремент 02)

Поле `regions` в модели v2 необязательно для старых файлов. Для новых моделей ядро строит независимые полигоны областей по графу рамы и импостов. ID областей сопоставляются по площади пересечения полигонов. `sections[]` остаётся совместимым прямоугольным слоем; полигональные области пока не являются владельцами произвольных створок. Серверный валидатор проверяет концы сегментов, наложения, полигональные границы, площадь, габариты и ссылки связанных объектов. Подробности и ограничения — в `TOPOLOGY-INCREMENT-02-REPORT.md`.


## Створочная геометрия v2 — инкремент 04

Для створок, принадлежащих полигональной области через `opening.regionId`, добавлен расчёт плановой геометрии профиля:

- монтажный зазор смещает исходный полигон области внутрь и формирует внешний контур створки;
- лицевая ширина профиля задаёт внутренний контур створочной рамы;
- ширина захода стеклопакета формирует полигон стеклопакета под штапиком;
- рассчитываются площади исходного проёма, наружного контура створки, лицевой зоны профиля, светового проёма и панели стеклопакета;
- рассчитываются периметры и длины отдельных прямолинейных сторон профиля;
- контуры с вырожденной геометрией, самопересечением, инверсией после смещения или недостаточной площадью отклоняются.

Необязательный объект `sash.profile` в модели v2 хранит `installationClearance`, `faceWidth`, `depth`, `glassThickness`, `glazingPocketDepth`, `glazingBite`. Старые створки без `profile` остаются допустимыми и используют значения по умолчанию только при запросе расчёта. Параметры профиля проверяются одинаковыми диапазонами в JavaScript и PHP.

Геометрия пока является 2D-плановой моделью. `depth`, `glassThickness` и `glazingPocketDepth` — параметры поперечного сечения, но фактическое CAD-сечение, экструзия профиля, соединения под углом, уплотнители, штапик как отдельная деталь и 3D-объём не моделируются. Длины сторон — геометрические длины по полигону; углы реза и производственные припуски не назначаются.


## CAD-сечения профилей — инкремент 05

Модель v2 может содержать необязательные snapshots поперечных сечений:
- `frame.cadSection` — reference-сечение рамы;
- `sash.profile.cadSection` — reference-сечение створки.

Сечение хранит замкнутый наружный контур тела, замкнутые контуры камер, отдельные компоненты армирования, стеклопакета как огибающей толщины, штапика и уплотнителей, а также геометрию посадочного фальца. Координаты локальные, мм: X — глубина профиля, Y — лицевая ширина. У профиля есть стабильный `profileId`, ревизия и поле источника. Snapshot находится в проекте и не зависит от будущего обновления каталога.

`deriveCadMemberGeometry()` и `deriveFrameCadMemberGeometry()` строят экструзионные пути, локальные базисы и углы reference-митров для каждого ребра. Углы учитывают вогнутые и выпуклые вершины.

Это параметрические reference-сечения, не профили конкретного производителя. Экструзионные пути подготовлены, но 3D-тела, Boolean-соединения, заводские резы и производственные припуски не создаются. Стеклопакет представлен общей огибающей толщины, без детализации отдельных стёкол и дистанционной рамки. PHP и JavaScript проверяют CAD-снимки одинаковыми структурными и геометрическими правилами.
