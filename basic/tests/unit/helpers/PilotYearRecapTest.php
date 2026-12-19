<?php

namespace tests\unit\helpers;

use app\config\Config;
use app\helpers\PilotYearRecap;
use app\models\Aircraft;
use app\models\AircraftConfiguration;
use app\models\AircraftType;
use app\models\Airport;
use app\models\Country;
use app\models\Flight;
use app\models\FlightReport;
use app\models\Image;
use app\models\Pilot;
use tests\unit\BaseUnitTest;
use Yii;
use yii\helpers\FileHelper;

/**
 * Pilot 1, 2026 (counted):
 *   1. LEMD→LEBL  B738  2026-03-10   60 min  260 NM  pax 100+5  R
 *   2. LEBL→LEMD  B738  2026-03-20   70 min  260 NM  pax 90     R
 *   3. LEMD→LEBL  A320  2026-06-05   65 min  260 NM             T
 *   4. LEMD→LEBL  C172  2026-06-15  200 min  900 NM  landed at LEVC (diversion)  C
 *   5. LEVC→LFPG  A320  2026-06-25   30 min  600 NM             A
 * Not counted: pilot 1 status V and R in 2026, status F without flight time in 2026.
 * Pilot 1, 2025: one finished flight. Pilot 2 (licensed), 2026: one finished flight.
 * Pilot 3 (no license), 2026: one finished flight.
 */
class PilotYearRecapTest extends BaseUnitTest
{
    private array $pilots = [];
    private array $aircraft = [];
    private int $flightCounter = 0;

    protected function _before()
    {
        parent::_before();
        $this->clearDatabase();
        $this->createTestData();
    }

    protected function _after()
    {
        if (Yii::$app !== null) {
            unset(Yii::$app->params['yearRecapToday']);
        }
        parent::_after();
    }

    private function createTestData(): void
    {
        $spain = new Country(['name' => 'Spain', 'iso2_code' => 'ES']);
        $spain->save(false);
        $france = new Country(['name' => 'France', 'iso2_code' => 'FR']);
        $france->save(false);

        $airports = [
            'LEMD' => [40.47, -3.56, $spain->id, 'Madrid'],
            'LEBL' => [41.29, 2.08, $spain->id, 'Barcelona'],
            'LEVC' => [39.48, -0.48, $spain->id, 'Valencia'],
            'LFPG' => [49.00, 2.55, $france->id, 'Paris'],
        ];
        foreach ($airports as $icao => [$lat, $lon, $countryId, $city]) {
            (new Airport([
                'icao_code' => $icao,
                'name' => $icao . ' Airport',
                'latitude' => $lat,
                'longitude' => $lon,
                'city' => $city,
                'country_id' => $countryId,
            ]))->save(false);
        }

        foreach (['B738' => 'Boeing 737-800', 'A320' => 'Airbus A320', 'C172' => 'Cessna 172'] as $icao => $name) {
            $type = new AircraftType(['icao_type_code' => $icao, 'name' => $name, 'max_nm_range' => 3000]);
            $type->save(false);
            $config = new AircraftConfiguration([
                'aircraft_type_id' => $type->id,
                'name' => 'Standard',
                'pax_capacity' => 180,
                'cargo_capacity' => 2000,
                'crew' => 5,
                'mtow' => 79016,
                'oew' => 41413,
            ]);
            $config->save(false);
            $aircraft = new Aircraft([
                'aircraft_configuration_id' => $config->id,
                'registration' => 'EC-' . $icao,
                'name' => $name,
                'location' => 'LEMD',
                'hours_flown' => 0,
            ]);
            $aircraft->save(false);
            $this->aircraft[$icao] = $aircraft->id;
        }

        foreach ([1 => 'PIL001', 2 => 'PIL002', 3 => null] as $n => $license) {
            $pilot = new Pilot([
                'license' => $license,
                'name' => 'Pilot',
                'surname' => (string)$n,
                'email' => "pilot{$n}@test.com",
                'password' => 'x',
                'country_id' => $spain->id,
                'city' => 'Madrid',
                'location' => 'LEMD',
                'date_of_birth' => '1990-01-01',
            ]);
            $pilot->save(false);
            $this->pilots[$n] = $pilot->id;
        }

        // Counted flights of pilot 1 in 2026
        $this->createFlight(1, 'B738', 'LEMD', 'LEBL', '2026-03-10', 60, 260, ['pax_adults' => 100, 'pax_children' => 5]);
        $this->createFlight(1, 'B738', 'LEBL', 'LEMD', '2026-03-20', 70, 260, ['pax_adults' => 90]);
        $this->createFlight(1, 'A320', 'LEMD', 'LEBL', '2026-06-05', 65, 260, ['flight_type' => 'T']);
        $this->createFlight(1, 'C172', 'LEMD', 'LEBL', '2026-06-15', 200, 900, ['flight_type' => 'C'], 'LEVC');
        $this->createFlight(1, 'A320', 'LEVC', 'LFPG', '2026-06-25', 30, 600, ['flight_type' => 'A']);

        // Not counted
        $this->createFlight(1, 'B738', 'LEMD', 'LFPG', '2026-07-01', 500, 900, ['status' => 'V']);
        $this->createFlight(1, 'B738', 'LEMD', 'LFPG', '2026-07-02', 500, 900, ['status' => 'R']);
        $this->createFlight(1, 'B738', 'LEMD', 'LFPG', '2026-07-03', null, null);

        // Other years / pilots
        $this->createFlight(1, 'B738', 'LFPG', 'LEMD', '2025-12-31', 90, 600);
        $this->createFlight(2, 'B738', 'LEMD', 'LFPG', '2026-02-01', 120, 600);
        $this->createFlight(3, 'B738', 'LEMD', 'LFPG', '2026-02-02', 120, 600);
    }

    private function createFlight(
        int $pilot,
        string $aircraft,
        string $departure,
        string $arrival,
        string $date,
        ?int $minutes,
        ?int $distance,
        array $extra = [],
        ?string $landingAirport = null
    ): int {
        $this->flightCounter++;
        $flight = new Flight(array_merge([
            'pilot_id' => $this->pilots[$pilot],
            'aircraft_id' => $this->aircraft[$aircraft],
            'code' => 'YR' . str_pad((string)$this->flightCounter, 3, '0', STR_PAD_LEFT),
            'departure' => $departure,
            'arrival' => $arrival,
            'alternative1_icao' => 'LEVC',
            'flight_rules' => 'I',
            'cruise_speed_unit' => 'N',
            'cruise_speed_value' => '350',
            'flight_level_unit' => 'F',
            'flight_level_value' => '320',
            'route' => 'DCT',
            'estimated_time' => '0130',
            'other_information' => 'Test',
            'endurance_time' => '0400',
            'report_tool' => 'Test',
            'status' => 'F',
            'creation_date' => $date . ' 10:00:00',
            'flight_type' => 'R',
        ], $extra));
        $flight->save(false);

        (new FlightReport([
            'flight_id' => $flight->id,
            'start_time' => $date . ' 10:30:00',
            'end_time' => $date . ' 12:00:00',
            'flight_time_minutes' => $minutes,
            'distance_nm' => $distance,
            'landing_airport' => $landingAirport,
            'sim_aircraft_name' => 'Test Aircraft',
        ]))->save(false);

        return $flight->id;
    }

    private function recap(): array
    {
        $recap = PilotYearRecap::build($this->pilots[1], 2026);
        $this->assertNotNull($recap);
        return $recap;
    }

    public function testTotalsOnlyCountFinishedFlightsOfThePilotAndYear()
    {
        $totals = $this->recap()['totals'];

        $this->assertSame(5, $totals['flights']);
        $this->assertSame(425, $totals['minutes']);
        $this->assertSame(2280, $totals['distanceNm']);
        $this->assertSame(0.1, $totals['earthLaps']);
        $this->assertSame(195, $totals['passengers']);
        $this->assertSame(4, $totals['airports']);
        $this->assertSame(2, $totals['countries']);
    }

    public function testReturnsNullWhenThereAreNoFlights()
    {
        $this->assertNull(PilotYearRecap::build($this->pilots[1], 2024));
        $this->assertNull(PilotYearRecap::build($this->pilots[2], 2025));
    }

    public function testLongestAndShortestFlightsByTime()
    {
        $recap = $this->recap();

        $this->assertSame(200, $recap['longestFlight']['minutes']);
        $this->assertSame('LEMD', $recap['longestFlight']['departure']['icao']);
        // Diverted flight: the arrival is the airport where it landed
        $this->assertSame('LEVC', $recap['longestFlight']['arrival']['icao']);
        $this->assertSame('C172', $recap['longestFlight']['aircraftType']);

        $this->assertSame(30, $recap['shortestFlight']['minutes']);
        $this->assertSame('LEVC', $recap['shortestFlight']['departure']['icao']);
        $this->assertSame('LFPG', $recap['shortestFlight']['arrival']['icao']);
    }

    public function testBusiestMonth()
    {
        $recap = $this->recap();

        $this->assertSame(6, $recap['busiestMonth']['month']);
        $this->assertSame(3, $recap['busiestMonth']['flights']);
        $this->assertSame(295, $recap['busiestMonth']['minutes']);

        $this->assertCount(12, $recap['monthly']);
        $this->assertSame(2, $recap['monthly'][2]['flights']); // March
        $this->assertSame(67, $recap['monthly'][2]['percent']);
        $this->assertSame(100, $recap['monthly'][5]['percent']); // June
        $this->assertTrue($recap['monthly'][5]['isBusiest']);
        $this->assertFalse($recap['monthly'][2]['isBusiest']);
    }

    public function testBusiestMonthTieIsBrokenByHours()
    {
        // March now has 3 flights too, but fewer minutes than June (140 vs 295)
        $this->createFlight(1, 'B738', 'LEMD', 'LEBL', '2026-03-25', 10, 50);

        $busiest = PilotYearRecap::build($this->pilots[1], 2026)['busiestMonth'];
        $this->assertSame(6, $busiest['month']);
        $this->assertSame(3, $busiest['flights']);
    }

    public function testFavouriteAirportsAndRouteUseTheLandingAirport()
    {
        $recap = $this->recap();

        $this->assertSame('LEMD', $recap['topOrigin']['icao']);
        $this->assertSame(3, $recap['topOrigin']['count']);
        $this->assertSame('Madrid', $recap['topOrigin']['city']);

        // Without the diversion LEBL would have 3 arrivals
        $this->assertSame('LEBL', $recap['topDestination']['icao']);
        $this->assertSame(2, $recap['topDestination']['count']);

        $this->assertSame('LEMD', $recap['topRoute']['departure']['icao']);
        $this->assertSame('LEBL', $recap['topRoute']['arrival']['icao']);
        $this->assertSame(2, $recap['topRoute']['count']);
    }

    public function testTopAircraftTypesTieIsBrokenByHours()
    {
        $types = $this->recap()['topAircraftTypes'];

        // B738 and A320 have 2 flights each; B738 has more minutes (130 vs 95)
        $this->assertSame(['B738', 'A320', 'C172'], array_column($types, 'icao'));
        $this->assertSame(2, $types[0]['flights']);
        $this->assertSame(130, $types[0]['minutes']);
        $this->assertSame('Boeing 737-800', $types[0]['name']);
    }

    public function testTopAircraftTypesOnlyHaveImageWhenTheFileExists()
    {
        $storage = sys_get_temp_dir() . '/mam_recap_' . uniqid();
        $dir = $storage . '/' . Image::TYPE_AIRCRAFT_TYPE_IMAGE;
        FileHelper::createDirectory($dir);
        Config::set('images_storage_path', $storage);

        // A320: record and file. C172: record whose file is missing. B738: no record
        foreach (['A320', 'C172'] as $icao) {
            Yii::$app->db->createCommand()->insert('image', [
                'type' => Image::TYPE_AIRCRAFT_TYPE_IMAGE,
                'related_id' => AircraftType::findOne(['icao_type_code' => $icao])->id,
                'element' => 0,
                'filename' => $icao . '.jpg',
                'created_at' => '2026-01-01 00:00:00',
                'updated_at' => '2026-01-01 00:00:00',
            ])->execute();
        }
        file_put_contents($dir . '/A320.jpg', 'image');

        try {
            $hasImage = array_column($this->recap()['topAircraftTypes'], 'hasImage', 'icao');
        } finally {
            FileHelper::removeDirectory($storage);
        }

        $this->assertSame(['B738' => false, 'A320' => true, 'C172' => false], $hasImage);
    }

    public function testFlightTypeMix()
    {
        $this->assertSame(
            [Flight::TYPE_ROUTE => 2, Flight::TYPE_TOUR => 1, Flight::TYPE_CHARTER => 1, Flight::TYPE_ASSIGNMENT => 1],
            $this->recap()['typeMix']
        );
    }

    public function testGlobeArcsAreAggregatedByPair()
    {
        $globe = $this->recap()['globe'];

        $arcs = [];
        foreach ($globe['arcs'] as $arc) {
            $arcs[$arc['from'] . '-' . $arc['to']] = $arc['count'];
        }
        ksort($arcs);
        $this->assertSame(['LEBL-LEMD' => 1, 'LEMD-LEBL' => 2, 'LEMD-LEVC' => 1, 'LEVC-LFPG' => 1], $arcs);

        $this->assertCount(4, $globe['airports']);
        // Most visited first: LEMD has 3 departures + 1 arrival
        $this->assertSame('LEMD', $globe['airports'][0]['icao']);
        $this->assertSame(4, $globe['airports'][0]['visits']);
        $this->assertEqualsWithDelta(40.47, $globe['airports'][0]['lat'], 0.001);
    }

    public function testPilotIdsWithFlightsOnlyIncludesActivePilots()
    {
        $this->assertSame([$this->pilots[1], $this->pilots[2]], PilotYearRecap::pilotIdsWithFlights(2026));
        $this->assertSame([$this->pilots[1]], PilotYearRecap::pilotIdsWithFlights(2025));
        $this->assertSame([], PilotYearRecap::pilotIdsWithFlights(2024));
    }

    public function testIsAvailableOnlyInDecember()
    {
        $this->assertTrue(PilotYearRecap::isAvailable(new \DateTimeImmutable('2026-12-01 00:00:00')));
        $this->assertTrue(PilotYearRecap::isAvailable(new \DateTimeImmutable('2026-12-31 23:59:59')));
        $this->assertFalse(PilotYearRecap::isAvailable(new \DateTimeImmutable('2026-11-30 23:59:59')));
        $this->assertFalse(PilotYearRecap::isAvailable(new \DateTimeImmutable('2027-01-01 00:00:00')));
    }

    public function testTodayCanBeFixedThroughParams()
    {
        Yii::$app->params['yearRecapToday'] = '2026-12-15';
        $this->assertSame('2026-12-15', PilotYearRecap::today()->format('Y-m-d'));
    }
}
