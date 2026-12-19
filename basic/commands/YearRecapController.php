<?php

namespace app\commands;

use app\config\ConfigHelper;
use app\helpers\LoggerTrait;
use app\helpers\PilotYearRecap;
use app\models\Pilot;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\web\UrlManager;

/**
 * Year in review emails.
 *
 * Usage (schedule it with cron during December, e.g. `0 10 1 12 * php yii year-recap/send-emails`):
 *   php yii year-recap/send-emails            Sends the email to every active pilot with flights this year
 *   php yii year-recap/send-emails --pilot=5  Sends the email only to pilot 5 (must have flights this year)
 */
class YearRecapController extends Controller
{
    use LoggerTrait;

    /** @var int|null Only send the email to this pilot id. */
    public $pilot;

    public function options($actionID)
    {
        return array_merge(parent::options($actionID), $actionID === 'send-emails' ? ['pilot'] : []);
    }

    /**
     * Sends the "Your year in the air" email with the link to the recap page.
     * Only runs during December, when the recap page is available.
     */
    public function actionSendEmails(): int
    {
        $today = PilotYearRecap::today();
        if (!PilotYearRecap::isAvailable($today)) {
            $this->stderr("The year in review is only available in December. No emails sent.\n");
            return ExitCode::UNAVAILABLE;
        }

        $siteUrl = ConfigHelper::getSiteUrl();
        if ($siteUrl === null) {
            $this->stderr("Site URL is not configured (Admin > Site Settings). No emails sent.\n");
            return ExitCode::CONFIG;
        }

        $year = (int)$today->format('Y');

        // Pilots without flights this year have no recap, so they never get the email
        $pilotIds = PilotYearRecap::pilotIdsWithFlights($year);
        if ($this->pilot !== null) {
            if (!in_array((int)$this->pilot, $pilotIds, true)) {
                $this->stderr("Pilot {$this->pilot} is not an active pilot with flights in {$year}. No emails sent.\n");
                return ExitCode::DATAERR;
            }
            $pilotIds = [(int)$this->pilot];
        }
        $pilots = Pilot::find()->where(['id' => $pilotIds])->orderBy(['id' => SORT_ASC])->all();

        $recapUrl = $this->buildRecapUrl($siteUrl);

        $originalLanguage = Yii::$app->language;
        Yii::$app->language = ConfigHelper::getStatisticsEmailLanguage() === 'es' ? 'es-ES' : 'en-US';

        $sent = 0;
        $failed = 0;
        try {
            foreach ($pilots as $pilot) {
                if ($this->sendEmail($pilot, $year, $recapUrl)) {
                    $sent++;
                } else {
                    $failed++;
                }
            }
        } finally {
            Yii::$app->language = $originalLanguage;
        }

        $this->stdout("Year in review {$year}: {$sent} email(s) sent, {$failed} failed.\n");
        $this->logInfo('Year in review emails sent', ['year' => $year, 'sent' => $sent, 'failed' => $failed]);

        return $failed > 0 ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    /**
     * Absolute URL of the recap page. Console requests don't know the host, so it is
     * built from the site URL setting with the same pretty URL format as the web app.
     */
    private function buildRecapUrl(string $siteUrl): string
    {
        $urlManager = new UrlManager([
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'baseUrl' => '',
            'hostInfo' => $siteUrl,
        ]);

        return $urlManager->createAbsoluteUrl(['pilot/recap']);
    }

    private function sendEmail(Pilot $pilot, int $year, string $recapUrl): bool
    {
        $airline = ConfigHelper::getAirlineName();

        try {
            $result = Yii::$app->mailer
                ->compose('yearRecap', [
                    'name' => $pilot->fullname,
                    'year' => $year,
                    'airlineName' => $airline,
                    'recapUrl' => $recapUrl,
                ])
                ->setFrom([ConfigHelper::getNoReplyMail() => $airline])
                ->setReplyTo([ConfigHelper::getSupportMail() => 'Support ' . $airline])
                ->setTo($pilot->email)
                ->setSubject($airline . ': ' . Yii::t('app', 'Your {year} in the air', ['year' => $year]))
                ->send();
        } catch (\Throwable $e) {
            $this->logError('Year in review email failed', ['pilot' => $pilot->id, 'error' => $e->getMessage()]);
            $this->stderr("Pilot {$pilot->id}: {$e->getMessage()}\n");
            return false;
        }

        if (!$result) {
            $this->logError('Year in review email failed', ['pilot' => $pilot->id]);
            $this->stderr("Pilot {$pilot->id}: email could not be sent.\n");
        }

        return (bool)$result;
    }
}
