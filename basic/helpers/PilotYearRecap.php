<?php

namespace app\helpers;

use app\models\Flight;
use app\models\Image;
use Yii;
use yii\db\Query;

/**
 * Builds the yearly recap ("Your year in the air") of a pilot.
 *
 * A flight counts when it is finished (status F), has a flight report with flight time
 * and was created within the year: the same criteria used by the statistics job, so the
 * figures match the statistics pages. The arrival is the airport where the aircraft
 * actually landed (diversions included).
 */
class PilotYearRecap
{
    /** Earth circumference at the equator, in nautical miles. */
    public const EARTH_CIRCUMFERENCE_NM = 21600;

    /** Month (1-12) during which the recap page is available. */
    public const AVAILABLE_MONTH = 12;

    /**
     * Whether the recap page is available on the given date (only during December).
     */
    public static function isAvailable(\DateTimeInterface $date): bool
    {
        return (int)$date->format('n') === self::AVAILABLE_MONTH;
    }

    /**
     * Current date used by the recap page and the email command.
     * Tests can fix it through `Yii::$app->params['yearRecapToday']`.
     */
    public static function today(): \DateTimeImmutable
    {
        $forced = Yii::$app->params['yearRecapToday'] ?? null;
        return new \DateTimeImmutable($forced ?: 'now');
    }

    /**
     * Ids of the active pilots (with license) that have at least one counted flight in the year.
     *
     * @return int[]
     */
    public static function pilotIdsWithFlights(int $year): array
    {
        $ids = self::baseQuery($year)
            ->select('f.pilot_id')
            ->distinct()
            ->innerJoin(['p' => 'pilot'], 'p.id = f.pilot_id')
            ->andWhere(['not', ['p.license' => null]])
            ->orderBy(['f.pilot_id' => SORT_ASC])
            ->column();

        return array_map('intval', $ids);
    }

    /**
     * Builds the recap of a pilot for a year, ready to be rendered.
     * Returns null when the pilot has no counted flights in the year.
     */
    public static function build(int $pilotId, int $year): ?array
    {
        $rows = self::fetchFlights($pilotId, $year);
        if (empty($rows)) {
            return null;
        }

        $totals = [
            'flights' => count($rows),
            'minutes' => 0,
            'distanceNm' => 0,
            'earthLaps' => 0.0,
            'passengers' => 0,
            'cargoKg' => 0,
            'fuelKg' => 0,
            'airports' => 0,
            'countries' => 0,
        ];
        $aircraftTypes = [];
        $origins = [];
        $destinations = [];
        $routes = [];
        $airports = [];
        $typeMix = [
            Flight::TYPE_ROUTE => 0,
            Flight::TYPE_TOUR => 0,
            Flight::TYPE_CHARTER => 0,
            Flight::TYPE_ASSIGNMENT => 0,
        ];
        $monthly = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthly[$m] = ['month' => $m, 'flights' => 0, 'minutes' => 0];
        }
        $longest = null;
        $shortest = null;

        foreach ($rows as $row) {
            $minutes = (int)$row['flight_time_minutes'];

            $totals['minutes'] += $minutes;
            $totals['distanceNm'] += (int)$row['distance_nm'];
            $totals['passengers'] += (int)$row['pax_adults'] + (int)$row['pax_children'];
            $totals['cargoKg'] += (int)$row['cargo_paid_kg'];
            $totals['fuelKg'] += (int)$row['total_fuel_burn_kg'];

            if ($row['type_id'] !== null) {
                $typeId = (int)$row['type_id'];
                $aircraftTypes[$typeId] = $aircraftTypes[$typeId] ?? [
                    'id' => $typeId,
                    'icao' => $row['type_icao'],
                    'name' => $row['type_name'],
                    'flights' => 0,
                    'minutes' => 0,
                ];
                $aircraftTypes[$typeId]['flights']++;
                $aircraftTypes[$typeId]['minutes'] += $minutes;
            }

            $departure = self::airportFromRow($row, 'dep');
            $arrival = self::airportFromRow($row, 'arr');

            self::countAirport($origins, $departure, $minutes);
            self::countAirport($destinations, $arrival, $minutes);

            $routeKey = $departure['icao'] . '-' . $arrival['icao'];
            $routes[$routeKey] = $routes[$routeKey] ?? [
                'icao' => $routeKey,
                'departure' => $departure,
                'arrival' => $arrival,
                'count' => 0,
                'minutes' => 0,
            ];
            $routes[$routeKey]['count']++;
            $routes[$routeKey]['minutes'] += $minutes;

            foreach ([$departure, $arrival] as $airport) {
                $airports[$airport['icao']] = $airports[$airport['icao']] ?? $airport + ['visits' => 0];
                $airports[$airport['icao']]['visits']++;
            }

            if (isset($typeMix[$row['flight_type']])) {
                $typeMix[$row['flight_type']]++;
            }

            $month = (int)(new \DateTimeImmutable($row['creation_date']))->format('n');
            $monthly[$month]['flights']++;
            $monthly[$month]['minutes'] += $minutes;

            $flight = [
                'id' => (int)$row['id'],
                'departure' => $departure,
                'arrival' => $arrival,
                'minutes' => $minutes,
                'distanceNm' => $row['distance_nm'] !== null ? (int)$row['distance_nm'] : null,
                'date' => $row['start_time'] ?? $row['creation_date'],
                'aircraftType' => $row['type_icao'],
            ];
            // Rows come ordered by id, so ties keep the first flight of the year
            if ($longest === null || $minutes > $longest['minutes']) {
                $longest = $flight;
            }
            if ($shortest === null || $minutes < $shortest['minutes']) {
                $shortest = $flight;
            }
        }

        $totals['earthLaps'] = round($totals['distanceNm'] / self::EARTH_CIRCUMFERENCE_NM, 1);
        $totals['airports'] = count($airports);
        $totals['countries'] = count(array_unique(array_filter(
            array_column($airports, 'countryId'),
            fn($id) => $id !== null
        )));

        $byCountThenMinutes = function (string $countKey, string $nameKey) {
            return function (array $a, array $b) use ($countKey, $nameKey): int {
                return [$b[$countKey], $b['minutes'], $a[$nameKey]] <=> [$a[$countKey], $a['minutes'], $b[$nameKey]];
            };
        };

        $aircraftTypes = array_values($aircraftTypes);
        usort($aircraftTypes, $byCountThenMinutes('flights', 'icao'));
        $origins = array_values($origins);
        usort($origins, $byCountThenMinutes('count', 'icao'));
        $destinations = array_values($destinations);
        usort($destinations, $byCountThenMinutes('count', 'icao'));
        $routes = array_values($routes);
        usort($routes, $byCountThenMinutes('count', 'icao'));

        $busiestMonth = null;
        foreach ($monthly as $entry) {
            if ($entry['flights'] === 0) {
                continue;
            }
            if ($busiestMonth === null
                || $entry['flights'] > $busiestMonth['flights']
                || ($entry['flights'] === $busiestMonth['flights'] && $entry['minutes'] > $busiestMonth['minutes'])
            ) {
                $busiestMonth = $entry;
            }
        }

        $maxMonthlyFlights = max(array_column($monthly, 'flights'));
        foreach ($monthly as &$entry) {
            $entry['percent'] = (int)round($entry['flights'] * 100 / $maxMonthlyFlights);
            $entry['isBusiest'] = $busiestMonth !== null && $entry['month'] === $busiestMonth['month'];
        }
        unset($entry);

        return [
            'year' => $year,
            'totals' => $totals,
            'topAircraftTypes' => self::withImageFlag(array_slice($aircraftTypes, 0, 3)),
            'topOrigin' => $origins[0],
            'topDestination' => $destinations[0],
            'topRoute' => $routes[0],
            'longestFlight' => $longest,
            'shortestFlight' => $shortest,
            'busiestMonth' => $busiestMonth,
            'monthly' => array_values($monthly),
            'typeMix' => $typeMix,
            'globe' => self::buildGlobeData($routes, $airports),
        ];
    }

    /**
     * Adds `hasImage` to each aircraft type: whether its image can really be shown.
     * The record alone is not enough: if the file is missing from the storage, the image
     * URL serves the generic grey placeholder.
     */
    private static function withImageFlag(array $aircraftTypes): array
    {
        $images = Image::find()
            ->where([
                'type' => Image::TYPE_AIRCRAFT_TYPE_IMAGE,
                'related_id' => array_column($aircraftTypes, 'id'),
                'element' => 0,
            ])
            ->indexBy('related_id')
            ->all();

        foreach ($aircraftTypes as &$type) {
            $image = $images[$type['id']] ?? null;
            $type['hasImage'] = $image !== null && is_file($image->getPath());
        }
        unset($type);

        return $aircraftTypes;
    }

    /**
     * Base query of the flights that count for the recap of a year.
     */
    private static function baseQuery(int $year): Query
    {
        return (new Query())
            ->from(['f' => 'flight'])
            ->innerJoin(['fr' => 'flight_report'], 'fr.flight_id = f.id')
            ->where(['f.status' => Flight::STATUS_FINISHED])
            ->andWhere(['not', ['fr.flight_time_minutes' => null]])
            ->andWhere(['>=', 'f.creation_date', sprintf('%04d-01-01 00:00:00', $year)])
            ->andWhere(['<', 'f.creation_date', sprintf('%04d-01-01 00:00:00', $year + 1)]);
    }

    /**
     * All the counted flights of the pilot in the year, with their aircraft type and airports.
     */
    private static function fetchFlights(int $pilotId, int $year): array
    {
        return self::baseQuery($year)
            ->select([
                'f.id',
                'f.flight_type',
                'f.creation_date',
                'f.pax_adults',
                'f.pax_children',
                'f.cargo_paid_kg',
                'fr.flight_time_minutes',
                'fr.distance_nm',
                'fr.total_fuel_burn_kg',
                'fr.start_time',
                'type_id' => 'at.id',
                'type_icao' => 'at.icao_type_code',
                'type_name' => 'at.name',
                'dep_id' => 'dep.id',
                'dep_icao' => 'f.departure',
                'dep_name' => 'dep.name',
                'dep_city' => 'dep.city',
                'dep_lat' => 'dep.latitude',
                'dep_lon' => 'dep.longitude',
                'dep_country' => 'dep.country_id',
                'arr_id' => 'arr.id',
                'arr_icao' => new \yii\db\Expression('COALESCE(fr.landing_airport, f.arrival)'),
                'arr_name' => 'arr.name',
                'arr_city' => 'arr.city',
                'arr_lat' => 'arr.latitude',
                'arr_lon' => 'arr.longitude',
                'arr_country' => 'arr.country_id',
            ])
            ->leftJoin(['a' => 'aircraft'], 'a.id = f.aircraft_id')
            ->leftJoin(['ac' => 'aircraft_configuration'], 'ac.id = a.aircraft_configuration_id')
            ->leftJoin(['at' => 'aircraft_type'], 'at.id = ac.aircraft_type_id')
            ->leftJoin(['dep' => 'airport'], 'dep.icao_code = f.departure')
            ->leftJoin(['arr' => 'airport'], 'arr.icao_code = COALESCE(fr.landing_airport, f.arrival)')
            ->andWhere(['f.pilot_id' => $pilotId])
            ->orderBy(['f.id' => SORT_ASC])
            ->all();
    }

    private static function airportFromRow(array $row, string $prefix): array
    {
        return [
            'id' => $row[$prefix . '_id'] !== null ? (int)$row[$prefix . '_id'] : null,
            'icao' => $row[$prefix . '_icao'],
            'name' => $row[$prefix . '_name'],
            'city' => $row[$prefix . '_city'],
            'lat' => $row[$prefix . '_lat'] !== null ? (float)$row[$prefix . '_lat'] : null,
            'lon' => $row[$prefix . '_lon'] !== null ? (float)$row[$prefix . '_lon'] : null,
            'countryId' => $row[$prefix . '_country'] !== null ? (int)$row[$prefix . '_country'] : null,
        ];
    }

    private static function countAirport(array &$list, array $airport, int $minutes): void
    {
        $list[$airport['icao']] = $list[$airport['icao']] ?? $airport + ['count' => 0, 'minutes' => 0];
        $list[$airport['icao']]['count']++;
        $list[$airport['icao']]['minutes'] += $minutes;
    }

    /**
     * Arcs (one per departure/arrival pair) and airport points for the globe.
     * Airports without coordinates are left out.
     */
    private static function buildGlobeData(array $routes, array $airports): array
    {
        $arcs = [];
        foreach ($routes as $route) {
            $dep = $route['departure'];
            $arr = $route['arrival'];
            if ($dep['lat'] === null || $dep['lon'] === null || $arr['lat'] === null || $arr['lon'] === null) {
                continue;
            }
            $arcs[] = [
                'from' => $dep['icao'],
                'to' => $arr['icao'],
                'startLat' => $dep['lat'],
                'startLng' => $dep['lon'],
                'endLat' => $arr['lat'],
                'endLng' => $arr['lon'],
                'count' => $route['count'],
            ];
        }

        $points = [];
        foreach ($airports as $airport) {
            if ($airport['lat'] === null || $airport['lon'] === null) {
                continue;
            }
            $points[] = [
                'icao' => $airport['icao'],
                'name' => $airport['name'],
                'lat' => $airport['lat'],
                'lng' => $airport['lon'],
                'visits' => $airport['visits'],
            ];
        }
        usort($points, fn($a, $b) => [$b['visits'], $a['icao']] <=> [$a['visits'], $b['icao']]);

        return ['arcs' => $arcs, 'airports' => $points];
    }
}
