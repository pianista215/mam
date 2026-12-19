<?php

namespace tests\unit\commands;

use app\commands\YearRecapController;
use app\config\Config;
use app\models\Aircraft;
use app\models\AircraftConfiguration;
use app\models\AircraftType;
use app\models\Airport;
use app\models\Country;
use app\models\Flight;
use app\models\FlightReport;
use app\models\Pilot;
use tests\unit\BaseUnitTest;
use Yii;
use yii\console\ExitCode;

/**
 * Pilots 1 and 2 (licensed) have finished flights in 2026; pilot 3 is licensed without flights.
 */
class YearRecapControllerTest extends BaseUnitTest
{
    /** @var \UnitTester */
    protected $tester;

    private array $pilots = [];
    private int $aircraftId;
    private int $flightCounter = 0;

    protected function _before()
    {
        parent::_before();
        $this->clearDatabase();
        $this->createTestData();
        Config::set('airline_name', 'TestAirlines');
        Config::set('site_url', 'https://www.testairlines.com/');
        Yii::$app->params['yearRecapToday'] = '2026-12-01 10:00:00';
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
        $country = new Country(['name' => 'Spain', 'iso2_code' => 'ES']);
        $country->save(false);
        foreach (['LEMD', 'LEBL'] as $icao) {
            (new Airport([
                'icao_code' => $icao,
                'name' => $icao,
                'latitude' => 40.0,
                'longitude' => -3.0,
                'city' => 'City',
                'country_id' => $country->id,
            ]))->save(false);
        }
        $type = new AircraftType(['icao_type_code' => 'B738', 'name' => 'Boeing 737-800', 'max_nm_range' => 3000]);
        $type->save(false);
        $config = new AircraftConfiguration([
            'aircraft_type_id' => $type->id, 'name' => 'Standard', 'pax_capacity' => 180,
            'cargo_capacity' => 2000, 'crew' => 5, 'mtow' => 79016, 'oew' => 41413,
        ]);
        $config->save(false);
        $aircraft = new Aircraft([
            'aircraft_configuration_id' => $config->id, 'registration' => 'EC-AAA',
            'name' => 'Aircraft', 'location' => 'LEMD', 'hours_flown' => 0,
        ]);
        $aircraft->save(false);

        foreach ([1, 2, 3] as $n) {
            $pilot = new Pilot([
                'license' => 'PIL00' . $n,
                'name' => 'Pilot',
                'surname' => (string)$n,
                'email' => "pilot{$n}@test.com",
                'password' => 'x',
                'country_id' => $country->id,
                'city' => 'Madrid',
                'location' => 'LEMD',
                'date_of_birth' => '1990-01-01',
            ]);
            $pilot->save(false);
            $this->pilots[$n] = $pilot->id;
        }

        $this->aircraftId = $aircraft->id;
        $this->createFlight(1, '2026-05-10');
        $this->createFlight(2, '2026-05-10');
    }

    private function createFlight(int $pilot, string $date, string $status = Flight::STATUS_FINISHED): void
    {
        $this->flightCounter++;
        $flight = new Flight([
            'pilot_id' => $this->pilots[$pilot], 'aircraft_id' => $this->aircraftId, 'code' => 'YR00' . $this->flightCounter,
            'departure' => 'LEMD', 'arrival' => 'LEBL', 'alternative1_icao' => 'LEBL',
            'flight_rules' => 'I', 'cruise_speed_unit' => 'N', 'cruise_speed_value' => '350',
            'flight_level_unit' => 'F', 'flight_level_value' => '320', 'route' => 'DCT',
            'estimated_time' => '0100', 'other_information' => 'Test', 'endurance_time' => '0300',
            'report_tool' => 'Test', 'status' => $status, 'creation_date' => $date . ' 10:00:00',
            'flight_type' => 'R',
        ]);
        $flight->save(false);
        (new FlightReport([
            'flight_id' => $flight->id, 'flight_time_minutes' => 60, 'distance_nm' => 260,
            'sim_aircraft_name' => 'Test',
        ]))->save(false);
    }

    private function runCommand(?int $pilot = null): int
    {
        $controller = new YearRecapController('year-recap', Yii::$app);
        $controller->pilot = $pilot;
        return $controller->actionSendEmails();
    }

    public function testSendsOneEmailPerPilotWithFlights()
    {
        $this->assertSame(ExitCode::OK, $this->runCommand());

        $this->tester->seeEmailIsSent(2);
        $emails = $this->tester->grabSentEmails();

        $recipients = array_map(fn($email) => array_key_first($email->getTo()), $emails);
        sort($recipients);
        $this->assertSame(['pilot1@test.com', 'pilot2@test.com'], $recipients);

        $email = $emails[0];
        $this->assertSame('TestAirlines: Your 2026 in the air', $email->getSubject());
        $html = $email->getSymfonyEmail()->getHtmlBody();
        $this->assertStringContainsString('Hello Pilot,', $html); // first name only
        $this->assertStringContainsString('<a href="https://www.testairlines.com/pilot/recap">click here</a>', $html);
        $this->assertStringContainsString('<p>https://www.testairlines.com/pilot/recap</p>', $html);
        $this->assertStringContainsString('many more with us in 2027', $html);
    }

    public function testPilotOptionSendsASingleEmail()
    {
        $this->assertSame(ExitCode::OK, $this->runCommand($this->pilots[1]));

        $this->tester->seeEmailIsSent(1);
        $this->assertSame('pilot1@test.com', array_key_first($this->tester->grabLastSentEmail()->getTo()));
    }

    public function testPilotOptionDoesNotSendToAPilotWithoutFlights()
    {
        $this->assertSame(ExitCode::DATAERR, $this->runCommand($this->pilots[3]));
        $this->tester->dontSeeEmailIsSent();
    }

    public function testPilotsWithoutFlightsThisYearDoNotGetTheEmail()
    {
        // Pilot 3 flew last year, and this year only has a rejected flight
        $this->createFlight(3, '2025-12-31');
        $this->createFlight(3, '2026-05-10', Flight::STATUS_REJECTED);

        $this->assertSame(ExitCode::OK, $this->runCommand());

        $recipients = array_map(fn($email) => array_key_first($email->getTo()), $this->tester->grabSentEmails());
        $this->assertCount(2, $recipients);
        $this->assertNotContains('pilot3@test.com', $recipients);
    }

    public function testUnknownPilotSendsNothing()
    {
        $this->assertSame(ExitCode::DATAERR, $this->runCommand(999999));
        $this->tester->dontSeeEmailIsSent();
    }

    public function testDoesNotSendOutsideDecember()
    {
        Yii::$app->params['yearRecapToday'] = '2026-11-30 10:00:00';

        $this->assertSame(ExitCode::UNAVAILABLE, $this->runCommand());
        $this->tester->dontSeeEmailIsSent();
    }

    public function testDoesNotSendWithoutSiteUrl()
    {
        Config::set('site_url', '');

        $this->assertSame(ExitCode::CONFIG, $this->runCommand());
        $this->tester->dontSeeEmailIsSent();
    }
}
