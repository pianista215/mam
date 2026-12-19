<?php

namespace tests\functional\pilot;

use app\models\Flight;
use app\models\FlightReport;
use tests\fixtures\ConfigFixture;
use tests\fixtures\FlightReportFixture;
use Yii;

/**
 * Year in review page (pilot/recap).
 *
 * Pilot 6 flights created in _before() (2026):
 *   LEMD→LEBL B738 March 75 min · LEBL→LEMD B738 March 50 min · LEMD→GCLP B738 March 175 min
 *   LEMD→LEVC C172 July 35 min
 * Pilot 7 has a 2026 flight to LEZG that must not appear. Pilot 4 has no flights in 2026.
 */
class PilotRecapCest
{
    private const PILOT = 6;
    private const OTHER_PILOT = 7;
    private const PILOT_WITHOUT_FLIGHTS = 4;

    public function _fixtures()
    {
        return [
            'config' => ConfigFixture::class,
            'flightReport' => FlightReportFixture::class,
        ];
    }

    public function _before(\FunctionalTester $I)
    {
        Yii::$app->params['yearRecapToday'] = '2026-12-15 12:00:00';

        $this->createFlight(self::PILOT, 6, 'LEMD', 'LEBL', '2026-03-10', 75);
        $this->createFlight(self::PILOT, 6, 'LEBL', 'LEMD', '2026-03-12', 50);
        $this->createFlight(self::PILOT, 6, 'LEMD', 'GCLP', '2026-03-20', 175);
        $this->createFlight(self::PILOT, 5, 'LEMD', 'LEVC', '2026-07-01', 35);
        $this->createFlight(self::OTHER_PILOT, 6, 'LEMD', 'LEZG', '2026-04-01', 60);
    }

    public function _after(\FunctionalTester $I)
    {
        if (Yii::$app !== null) {
            unset(Yii::$app->params['yearRecapToday']);
        }
    }

    private function createFlight(int $pilotId, int $aircraftId, string $departure, string $arrival, string $date, int $minutes, string $status = Flight::STATUS_FINISHED): void
    {
        $flight = new Flight([
            'pilot_id' => $pilotId,
            'aircraft_id' => $aircraftId,
            'code' => 'YR' . substr(md5($pilotId . $date), 0, 4),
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
            'status' => $status,
            'creation_date' => $date . ' 10:00:00',
            'flight_type' => Flight::TYPE_ROUTE,
        ]);
        $flight->save(false);

        (new FlightReport([
            'flight_id' => $flight->id,
            'start_time' => $date . ' 10:30:00',
            'end_time' => $date . ' 13:00:00',
            'flight_time_minutes' => $minutes,
            'distance_nm' => $minutes * 4,
            'sim_aircraft_name' => 'Test',
        ]))->save(false);
    }

    public function guestIsRedirectedToLogin(\FunctionalTester $I)
    {
        $I->amOnRoute('pilot/recap');
        $I->seeCurrentUrlMatches('~login~');
    }

    public function pilotSeesTheirYearInReview(\FunctionalTester $I)
    {
        $I->amLoggedInAs(self::PILOT);
        $I->amOnRoute('pilot/recap');

        $I->seeResponseCodeIs(200);
        $I->see('TestAirlines', '.yr-hero');
        $I->see('Your 2026 in the air', 'h1');
        $I->see('4', '.yr-kpi-value');
        $I->see('5:35', '.yr-kpi-value');

        // Favourites
        $I->see('B738', '.yr-aircraft');
        $I->see('3 flights', '.yr-aircraft');
        $I->see('GCLP', '.yr-place');
        $I->see('LEMD', '.yr-place');

        // Longest and shortest flights by time
        $I->see('2:55', '.yr-record-long');
        $I->see('LEMD', '.yr-record-long');
        $I->see('GCLP', '.yr-record-long');
        $I->see('0:35', '.yr-record-short');
        $I->see('LEVC', '.yr-record-short');

        // Busiest month
        $I->see('March', '.yr-months-highlight');
        $I->see('3 flights', '.yr-months-highlight');

        // The globe gets the pilot's flights only
        $I->seeElement('#yr-globe');
        $I->dontSee('LEZG');
        $I->dontSeeInSource('LEZG');
    }

    public function pilotWithoutFlightsCannotAccess(\FunctionalTester $I)
    {
        $I->amLoggedInAs(self::PILOT_WITHOUT_FLIGHTS);
        $I->amOnRoute('pilot/recap');

        $this->seeNoFlightsMessage($I);
    }

    public function pilotWithoutFlightsThisYearCannotAccess(\FunctionalTester $I)
    {
        // Flew last year, and this year only has a rejected flight
        $this->createFlight(self::PILOT_WITHOUT_FLIGHTS, 6, 'LEMD', 'LEBL', '2025-12-31', 60);
        $this->createFlight(self::PILOT_WITHOUT_FLIGHTS, 6, 'LEMD', 'LEBL', '2026-05-01', 60, Flight::STATUS_REJECTED);

        $I->amLoggedInAs(self::PILOT_WITHOUT_FLIGHTS);
        $I->amOnRoute('pilot/recap');

        $this->seeNoFlightsMessage($I);
    }

    private function seeNoFlightsMessage(\FunctionalTester $I): void
    {
        $I->seeResponseCodeIs(404);
        $I->see('You have not flown any flights this year, so the year in review cannot be generated');
        $I->dontSeeElement('#yr-globe');
        $I->dontSeeElement('.yr-kpis');
    }

    public function notAvailableOutsideDecember(\FunctionalTester $I)
    {
        Yii::$app->params['yearRecapToday'] = '2026-11-30 12:00:00';

        $I->amLoggedInAs(self::PILOT);
        $I->amOnRoute('pilot/recap');

        $I->seeResponseCodeIs(404);
        $I->see('The year in review is only available during the last month of the year');
        $I->dontSeeElement('#yr-globe');
    }

    public function recapIsNotLinkedFromTheMenuNorTheProfile(\FunctionalTester $I)
    {
        $I->amLoggedInAs(self::PILOT);

        $I->amOnRoute('pilot/index');
        $I->seeResponseCodeIs(200);
        $I->dontSeeElement('a[href*="recap"]');

        $I->amOnRoute('pilot/view', ['id' => self::PILOT]);
        $I->seeResponseCodeIs(200);
        $I->dontSeeElement('a[href*="recap"]');
    }
}
