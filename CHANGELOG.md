# Changelog

## [1.18.1] - 2026-12-19

### Changed
- Year in review: the closing message is split into two lines ("Thank you for flying with us in {year}." / "See you in {nextYear}!"), so it no longer breaks in the middle of a sentence on mobile

## [1.18.0] - 2026-12-19

### Added
- Year in review ("Your {year} in the air", `pilot/recap`): a page for each pilot with a summary of their current year, designed for desktop and mobile and coloured with the site theme (`custom.css`), with the airline name. It shows flights, flight hours, nautical miles (and how many times around the world), passengers carried, airports and countries visited; a 3D globe that can be spun with every flight drawn as an animated arc (thicker the more times the route was flown) and the airports as points; the most flown aircraft type (with its image when one has been uploaded for the type, plus the 2nd and 3rd), favourite destination and origin (with flag and number of times) and favourite route; the longest and shortest flights by flight time (linked to the flight); the busiest month with its number of flights and a flights-per-month chart; and the flights by type (routes, tours, charter, assignments). Only finished flights with flight time created during the year count, the same criteria as the statistics, and the arrival is the airport where the aircraft actually landed.
- The year in review is only available during December and for pilots with at least one counted flight in the year; otherwise it answers with a 404 and a message explaining why. Each pilot can only see their own. It is not linked from the menu: pilots get it by email
- `php yii year-recap/send-emails` console command, meant to be scheduled with cron during December (e.g. `0 10 1 12 * php yii year-recap/send-emails`): sends every active pilot with flights this year an email with the link to their year in review, in the language of the statistics emails. Pilots without flights this year never get it. `--pilot=ID` sends it to a single pilot for testing (who must have flights too). Outside December, or without site URL, nothing is sent
- New "Site URL" setting (Admin → Site Settings): public address of the site, used to build the links of the emails sent from console commands, which don't know the domain. Requires `php yii migrate/up`
- `--mam-recap-accent` / `--mam-recap-accent-dark` CSS variables (`custom-template.css`) to choose the year in review colours; by default it uses the theme brand colour

## [1.17.0] - 2026-11-17

### Added
- Flight page: "Download KML (Google Earth)" button for flights with black box data. The KML shows the 3D track coloured by phase (one connected line per phase, extruded to the ground, so the elevation profile is continuous) and a small coloured dot for every black box event that can be clicked to see all its values (time, phase, position, altitude, speeds, VS, heading, flaps, gear, autopilot, fuel…). Events (flaps, gear, lift-off, touchdown, autopilot) are labelled with the same texts and colours as the flight map, and clicking them shows the same data as any other point plus the event description; lift-off and touchdown have a bigger white dot and label. Heights are written relative to Google's terrain using the simulator AGL, so nothing is hidden under the terrain or floats over it because of terrain differences with the simulator. Detected issues are marked with a caution icon (no text on the map, only the event label if the point has one) at the point where they were raised (or the nearest one in time); clicking them shows the issues and their penalty on top, then the event data. The departure/arrival airports are also shown. Only standard KML is used so it also opens in Google Earth web. While the file is generated the button shows a spinner and is disabled
- New `downloadFlightKml` permission (with `flightKmlDownloadRule`): only the flight pilot and the validators of its flight rules (VFR validators for VFR flights, IFR validators for IFR flights; admins inherit both) can download the KML; the button is hidden for everyone else. Requires `php yii migrate-custom-rbac`

## [1.16.1] - 2026-11-01

### Changed
- Flight pages are titled "Departure - Arrival - name" (route, tour stage, client or charter) instead of the flight id; the breadcrumb shows the same

### Fixed
- Client list: logos keep their 2:1 ratio on mobile instead of being stretched
- Flight map: the "Nav Points" and "Events" filters can be collapsed and start collapsed, so they no longer cover the map on small screens

## [1.16.0] - 2026-10-28

### Added
- Clients: new catalog (Operations → Clients) with name, mandatory headquarters airport, hub airports and a fixed-ratio logo (300×150 px); the headquarters can't be stored as a hub. First step towards the upcoming assignments system
- Clients are visible to registered users only (list, detail and logos are hidden from guests)
- Client detail page puts the logo first: logo centered and shown large, with the name as a subtle caption below and the headquarters underneath; hubs shown as links to their airports. Client list shows logos at half size, keeping the 2:1 ratio
- New `businessManager` role (`clientCrud` permission) to create, update and delete clients and upload their logos; inherited by admin
- Assignments (encargos): `AssignmentGenerator` helper that proposes up to 5 assignments from the aircraft's current airport. Each client with headquarters or a hub there offers up to 3: its own airports first, and invented destinations on its behalf for the remaining slots (so headquarters-only clients also get work), preferably in the countries where the client has its headquarters or hubs. Destinations are kept distinct whenever possible; one only repeats (for another client) to complete the offer, and never more than twice. If no client is based at the airport, nearby client headquarters/hubs are offered instead (up to 3 per client). Assignments imitate the usual flights of the aircraft configuration: between 50% and 120% of the average distance of its finished flights, never shorter than 180 NM, with the maximum never below 20% nor above 80% of the range (so an aircraft only flown on short legs can still go somewhat further); aircraft whose usual flights are too short for that get none; configurations with fewer than 3 finished flights get none. Heliports are never offered, and military airports are only invented as a last resort. The origin must meet the same airport rules, otherwise no assignments are generated (e.g. a small aircraft parked at a big airport). Runway needs are learnt from real flights too: destinations (and the origin) must have a runway at least as long as the second shortest runway the configuration has taken off from (the shortest is ignored as a possible one-off; takeoffs rather than landings so the aircraft can always leave), and configurations with fewer than 2 known takeoff runways get none. General aviation (below 1000 NM range and fewer than 20 seats) gets no assignments. When regular routes up to the usual maximum distance depart from the airport, each proposal has a 70% chance of being offered; otherwise all of them are, so the pilot never gets stuck
- Image upload: for PNG image types with fixed size (logos, icons, badges) you can now zoom out and fit the whole image inside the frame; the uncovered area is saved as transparent. A checkerboard background shows it and there are zoom −/+ and "Fit whole image" buttons
- Assignments can be booked: Select flight shows a new "Assignments" section (after tour stages, before charter and routes) with the client logo and name, departure, arrival, distance and the aircraft. Assignments are flown with the aircraft stored in them (the last one the pilot flew), so there is no aircraft selection; the usual checks still apply (pilot and aircraft at the departure, aircraft not reserved, range, aircraft type and airport credentials). Only the pilot's own assignments departing from their current airport with the aircraft parked there are listed
- Assignment flight plans and flights show an "Assignment" header with the client name, route and logo
- ACARS: assignment flight plans are reported like any other flight; the flight keeps the client (`flight.client_id`, type `A`, code `ASSIGNMENT`). After any report, every assignment of the pilot is deleted, since new ones belong to the new airport
- ACARS: after any report, new assignments are generated for the pilot from the airport where the aircraft arrived. Generation runs after the flight is saved and in its own transaction (all assignments or none): if it fails, the error is logged, the pilot just gets no assignments and the report is still accepted. The time it takes is logged
- Assignment flights count as regular flights for the charter ratio, and a high charter ratio doesn't block booking assignments
- New `assignment` table (pilot, aircraft, client, departure, arrival, distance) and `assignment_id` in submitted flight plans; deleting a flight plan keeps its assignment available

### Changed
- Clients with flown or booked assignments can't be deleted; an error message explains why
- Client list can be sorted by name and headquarters (sorted by name by default), like the other lists; the headquarters is shown as its ICAO code only, and both the headquarters and the hubs can be filtered by ICAO code (full or partial)

### Fixed
- Preparing a flight plan only loads the flight plan fields from the form: route, tour stage, charter, assignment, pilot and aircraft can no longer be overridden with a crafted POST

## [1.15.0] - 2026-10-06

### Added
- Flight map now shows event markers where flaps, landing gear, lift-off, touchdown (with landing V/S) and autopilot ON/OFF happen; every flap selection gets its own marker, even quick successive ones
- Event markers use readable labels ("Flaps 49%", "Gear Down", "AP OFF", touchdown with V/S) with lift-off/landing icons, drawn as speech bubbles beside the track pointing to where each event happened
- Nearby event markers are grouped into a stacked label; clicking it zooms in to split it or lists its events, and clicking an event syncs the altitude chart and raw event viewer
- Clicking the flight track on the map jumps to the nearest recorded event, like clicking the altitude chart
- Map legend lets you show/hide each event type
- `FlightEventMarkers` helper detects the markers from the ACARS event stream

### Fixed
- Altitude chart: the selected event stays marked (dashed line + point) when hovering the chart, and the chart pans to it when zoomed in; clicking anywhere on the chart selects the nearest sample

## [1.14.0] - 2026-08-23

### Added
- Pilot detail view: "Recent flights" table now shows a status icon (with tooltip) for each flight, matching the flight list view
- `FlightStatusIconHelper::renderIcon()` centralizes the status icon markup, now shared by the flight list and pilot detail views
- Admin settings → Occupancy Ratios: configurable checked-baggage ratio (default 20–35%), replacing the previously hardcoded range; validates min ≤ max, integers 0–100
- Load sheet now shows an estimated ZFW (OEW + payload) in a single muted row below the payload total, labeled as approximate; hidden when the aircraft has no OEW configured

### Changed

### Fixed
- Malformed `<i>` tag in the pending-validation status icon (missing closing `>`)

## [1.13.0] - 2026-07-12

### Added
- Email notification sent to pilot when a flight is rejected or validated with comments (no email on silent approvals to avoid spam); subject and body identify the flight by code and date; reply-to goes to the configurable operations email
- New "Operations email" setting in admin → Site Settings, configurable alongside noreply and support emails
- Admin settings → new "Occupancy Ratios" section: configurable fill range for cargo-only flights (default 60–90 %) and occupancy ranges for pax flights on low-traffic days (default 40–80 %) and high-traffic days (Mon/Fri/Sat/Sun, default 50–85 %); each pair validates that min ≤ max and both values are integers in 0–100
- `context.json` sent to mam-analyzer now includes `expected_payload_kg` (total load sheet payload in kg — crew + pax + cargo; `null` for flights created before the pax/cargo feature) and `oew_kg` (aircraft configuration's OEW), enabling the analyzer to detect ZFW/payload mismatches
- New `TakeoffWithBadPayload` issue type (penalty 20): reported by mam-analyzer when the payload derived from `zfw_kg - oew_kg` doesn't match the expected payload
- Monthly and yearly statistics summaries can now also be posted to a Discord channel via a configurable webhook URL (admin → Site Settings → Discord), reusing the same aggregates/rankings/records already sent by email; notification is skipped silently if no webhook URL is configured, and a delivery failure never affects the email send or the command's exit code

### Changed
- Aircraft type resources (view page) are now ordered by original filename ascending instead of upload date
- Load sheet total payload calculation moved from the view into `PayloadEstimator::calculateLoadSheet()`, now shared by the flight/flight-plan views and the ACARS analysis context generator

### Fixed

## [1.12.0] - 2026-06-22

### Added
- Aircraft configuration: new `crew` field (minimum crew count, integer ≥ 1), `mtow` field (Maximum Takeoff Weight in kg, integer ≥ 1) and `oew` field (Basic Empty Weight in kg, integer ≥ 1) on every configuration
- Fuel regression: nightly job (`fuel-regression/calculate`) computes per-configuration linear regression (fuel = a + b·distance) from completed historical flights, with hard-floor and 2σ outlier filtering. `FuelEstimator` helper (`basic/helpers/FuelEstimator.php`) provides fuel breakdowns (trip, alternate, contingency, reserve) for flight generation, returning `null` when insufficient data (< 5 valid flights) so the generator falls back to a static safe payload allocation. Regression fields in `aircraft_configuration` are write-protected against mass-assignment via `SCENARIO_ADMIN_FORM`
- Passenger and cargo load generation on FPL submission: `PayloadEstimator` helper computes a randomised but realistic load (adults, children, checked bags, paid cargo) using MTOW/OEW/fuel estimate and configurable weight constants; occupancy varies by day of week (higher on Mon/Fri/Sat/Sun). Results are stored on `submitted_flight_plan` and copied to `flight` when ACARS submits
- Aviation-style load sheet displayed in the FPL view and flight view: sectioned table (Crew / Passengers / Hold+Cargo) with unit weights, subtotals per section, and a highlighted Payload row showing total weight and POB; hidden on flights created before this feature (legacy flights without payload data show no load sheet)
- "People on board" field now shows the actual count (pax + crew) instead of 'X' in both the FPL and flight views
- Payload regenerated automatically when the alternate airport is changed during FPL update
- Admin settings → new "Pesos de Carga" section: configurable adult weight (default 84 Kg), child weight (default 35 Kg), and checked baggage weight (default 13 Kg)

### Changed
- Test suite performance: replaced dynamic `generatePasswordHash()` calls in fixture and unit test files with pre-computed static bcrypt hashes, and removed redundant `clearDatabase()` calls in unit tests (Codeception's transaction rollback already handles cleanup). Functional tests went from ~1 hour to ~56 seconds.
- Test: `FlightReportSubmissionCest` — `testValidWithRequest` now asserts that `pax_adults`, `pax_children`, `cargo_bags` and `cargo_paid_kg` are copied from the submitted FPL to the created flight; fixture entry id=1 updated with representative load data to enable the assertion. New test `testValidFlightReportSubmissionTourFlight` covers tour-type submissions, verifying `flight_type='T'`, `tour_stage_id` and pax/cargo propagation
- Test: `SubmittedFlightPlanUpdateCest.updateAlternateToCloserDoesNotRegeneratePayload` — setup now seeds `cargo_bags` and `cargo_paid_kg` alongside pax to reflect the real invariant (all four fields are populated together); assertions extended to include cargo fields
- Test: `PilotIndexViewCest` — expected flight count for pilot 5 updated to 7 (flight id=108 was added to the fixture for statistics testing)

### Fixed
- Console `flight-report/assemble-pending-acars` and `flight-report/import-pending-reports-analysis` — new unit test suite (`FlightReportControllerTest`, 15 tests) covering: gzip assembly and decompression, context.json generation, full happy-path import (phases, metrics, issues, events, pilot/aircraft hours, flight status), transaction rollback on unknown phase/issue/metric, null-issue timestamp, empty-array and null metric skipping, pipe-separated issue values, and comma-to-dot coordinate conversion
- Aircraft configuration index: aircraft type column is now sortable; default order is aircraft type ascending then name ascending

## [1.11.1] - 2026-05-12

### Fixed
- Aircraft index search by name no longer throws an integrity constraint violation when aircraft type and configuration tables are joined (ambiguous `name` column now qualified as `aircraft.name`)
- Renewing a license no longer sets an expiry date on descendant ratings that had none (null expiry is now preserved in cascade)
- Renewing a credential with the "Does not expire" checkbox now correctly removes the expiry date instead of rejecting the form with a validation error

## [1.11.0] - 2026-05-04

### Added
- Aircraft type resource management: upload, download and delete documentation/configuration files (PDF, images, compressed archives) per aircraft type
- New role `aircraftTypeResourceManager` with permissions to upload and delete aircraft type resources
- File access gated by RBAC rule: only pilots holding the credentials to fly the aircraft type can view and download its resources
- Admin settings: configurable storage path and maximum total size for aircraft type resources

## [1.10.0] - 2026-04-27

### Added
- Credential type catalogue: create, view, update and delete credential types (licenses, ratings, certifications) with a prerequisite DAG and aircraft-type/airport-restriction mappings
- Pilot credentials: issue, activate (student → active), renew, and revoke credentials per pilot, with full access-control enforcement (ISSUE_CREDENTIAL permission)
- Credential cascade on renew: renewing a license auto-renews all active descendant rating credentials to the same expiry date
- Credential cascade on revoke: revoking a license deletes all descendant credentials the pilot holds; revoking a license restores the revoked credential's expiry date to ancestor licenses
- Ancestor expiry clearing: issuing or activating a higher-level license sets the expiry date of all lower ancestor licenses to null, so only the highest license carries an active expiry
- Student-only issue enforcement: if a prerequisite is held only as Student, the new credential can only be issued as Student; the form disables the Active option dynamically and the server validates the rule
- Renew blocked by higher license: a license can only be renewed if the pilot holds no higher (descendant) license; the Renew button is hidden and the endpoint returns 403 otherwise
- Credential status badges (Active, Expired, Student) in pilot view and credential-type view
- "Does not expire" checkbox in the issue/renew/activate forms with correct default state
- RBAC roles CREDENTIAL_MANAGER and CREDENTIAL_AUTHORITY with corresponding permissions
- FPL aircraft selection filtered by pilot credentials: aircraft types requiring credentials are hidden from the select-aircraft step; aircraft restricted to specific airports by certification are also hidden when the pilot lacks the required credential
- Credential bypass prevention: all three FPL preparation endpoints (route, tour, charter) validate server-side that the pilot holds the required credentials for the chosen aircraft type and destination airport, returning 403 if not

## [1.9.0] - 2026-04-06

### Added
- Issues `AppHighVsBelow500AGL` and `AppHighVsAvgBelow500AGL`: detect high descent rate below 500 AGL, mirroring the existing 1000 AGL variants with dynamic `{limit}` placeholder support

## [1.8.0] - 2026-03-24

### Changed
- Issues `AppHighVsBelow1000AGL`, `AppHighVsAvgBelow1000AGL` and `AppHighVsBelow2000AGL`: descriptions now use a dynamic limit placeholder. When the flight analysis sends a third parameter in the issue value (e.g. `-1900|1500|-1800`), that value replaces the default threshold in the displayed message

### Fixed
- Issues `AppHighVsBelow1000AGL` and `AppHighVsAvgBelow1000AGL`: the `{limit}` placeholder was applied to the database but no migration existed for it, causing other environments to display the placeholder literally instead of the threshold value

## [1.7.0] - 2026-03-21

### Added
- Runway end: new optional `glideslope_deg` field to store the glideslope angle (in degrees) for each runway end

## [1.6.0] - 2026-03-20

### Added
- Navdata support: new database tables `nav_point`, `navaid`, and `airway_segment` with migrations and ActiveRecord models (`NavPoint`, `Navaid`, `AirwaySegment`)
- Flight map: nav points (VOR, NDB, DME, ILS-LOC, LOC, FIX) near the flight route are displayed with ICAO-inspired SVG symbols, identifier labels, and frequencies
- Flight map: airway segments between nav points within 10 km of the flight route are drawn as thin lines with airway identifiers
- Flight map: checkboxes to toggle visibility of each nav point type (VOR, NDB, DME, ILS-LOC/LOC, FIX) and airways independently
- Flight map: VFR/IFR base map toggle — switches between OpenStreetMap and ESRI Light Gray Canvas for better navaid readability
- Airport view: navaid table listing type, identifier, frequency, and associated runway for each navaid at the airport
- Airport view: nav points for the airport are displayed on the map with the same SVG symbols
- Shared `NavaidMapAsset` (Yii2 AssetBundle) with `navaid-map.js` containing reusable SVG symbols and `makeNavStyle()` to avoid code duplication between flight and airport maps
- Nav point proximity filtering: two-stage filter (SQL bounding box pre-filter + PHP point-to-segment distance ≤ 10 km) to avoid loading irrelevant navaids for long or curved routes

## [1.5.1] - 2026-03-18

### Fixed
- Pilot profile: tour badges now display ordered by completion date

## [1.5.0] - 2026-03-18

### Added
- Tour badges: each tour now has a 150×150px badge (medal image) visible on the tour page and on pilot profile pages to showcase completed tours
- Navigation: logged-in pilots now have a user dropdown in the header (showing their license) with quick access to their profile and logout

## [1.4.0] - 2026-03-17

### Changed
- TaxiOverspeed issue description updated from >25 knots to >30 knots

## [1.3.1] - 2026-03-02

### Fixed
- Statistics: Daily cron on the 1st of the month now recalculates all open periods before closing the previous month, preventing stale statistics when flights are finalised after the last daily run

## [1.3.0] - 2026-02-20

### Changed
- Pilot list: rank column now shows the rank image with the rank name as tooltip instead of plain text

### Added
- Generate `context.json` with flight context (departure/destination/alternatives/landing airports and runway data) for mam-analyzer
- New phase metrics: `TakeoffRunway` and `TakeoffRunwayRemainingPct` for the takeoff phase, `LandingRunway` and `LandingRunwayTouchdownPct` for the final landing phase

## [1.2.0] - 2026-02-06

### Added
- Runway and runway end support for airports (database tables, models, migration)
- Airport view: display runway ends table with designator and heading when runways exist
- Airport view: draw runway polygons on OpenLayers map (main surface, displaced thresholds, stopways, threshold markers)
- Flight view: draw departure and landing airport runways on the flight map
- Flight view: startup and shutdown phases now show a colored circle marker at their first position on the map
- Aircraft type ICAO code now accepts 2 to 4 characters instead of exactly 4
- Flight list: `creation_date` filter now supports partial searches (e.g., "2025-02" for all February flights)
- Flight list: Removed filter input for `status` column (sorting still available)
- Tour list: `start` and `end` filters now support partial searches
- Statistics: Rankings by flight count now use total flight hours as tiebreaker

### Fixed
- Tour view: Tables now scroll horizontally on mobile instead of breaking layout

## [1.1.0] - 2026-02-04

### Added
- New event attribute `VSLast3Avg` (Sampled VS) for stabilized vertical speed tracking
- New issue type `AppHighVsAvgBelow1000AGL` for high sampled descent rate (<-1150 fpm) below 1000 AGL

### Changed
- Updated `AppHighVsBelow1000AGL` threshold from -1000 fpm to -1500 fpm

## [1.0.0] - 2026-01-31

- Initial version
