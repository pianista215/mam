<?php

use app\helpers\TimeHelper;
use app\models\Flight;
use app\models\Image;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $recap Built by app\helpers\PilotYearRecap::build() */
/** @var int $year */
/** @var app\models\Pilot $pilot */
/** @var string $airlineName */

$this->title = Yii::t('app', 'Your {year} in the air', ['year' => $year]);

$this->registerCssFile('@web/css/year-recap.css', ['depends' => [\app\assets\AppAsset::class]]);

$formatter = Yii::$app->formatter;
$hm = fn(int $minutes): string => TimeHelper::formatHoursMinutes($minutes / 60);
$monthName = fn(int $month, string $pattern): string => ucfirst($formatter->asDate(new DateTimeImmutable(sprintf('2000-%02d-01', $month)), $pattern));
$imageUrl = fn(string $type, int $relatedId): string => Url::to(['image/view', 'type' => $type, 'related_id' => $relatedId]);
$flightTypeLabels = [
    Flight::TYPE_ROUTE => [Yii::t('app', 'Routes'), 'fa-route'],
    Flight::TYPE_TOUR => [Yii::t('app', 'Tours'), 'fa-map-location-dot'],
    Flight::TYPE_CHARTER => [Yii::t('app', 'Charter'), 'fa-plane-departure'],
    Flight::TYPE_ASSIGNMENT => [Yii::t('app', 'Assignments'), 'fa-briefcase'],
];

$brand = Html::tag(
    'div',
    Html::tag('i', '', ['class' => 'fa-solid fa-plane']) . ' ' . Html::encode($airlineName),
    ['class' => 'yr-brand']
);
?>
<div class="year-recap" id="year-recap">

    <section class="yr-hero">
        <div class="yr-hero-path" aria-hidden="true"></div>
        <?= $brand ?>
        <p class="yr-kicker"><?= Yii::t('app', 'Year in review') ?></p>
        <h1 class="yr-hero-title"><?= Html::encode($this->title) ?></h1>
        <p class="yr-hero-pilot">
            <?= Html::encode($pilot->fullName) ?>
            <?php if ($pilot->license): ?>
                <span class="yr-hero-license"><?= Html::encode($pilot->license) ?></span>
            <?php endif; ?>
        </p>
    </section>

    <?php
    $totals = $recap['totals'];
    $topType = $recap['topAircraftTypes'][0] ?? null;
    $otherTypes = array_slice($recap['topAircraftTypes'], 1);
    $busiest = $recap['busiestMonth'];
    ?>

    <!-- Key figures -->
    <section class="yr-kpis">
        <?php
        $kpis = [
            ['icon' => 'fa-plane-up', 'value' => $formatter->asInteger($totals['flights']), 'count' => $totals['flights'], 'format' => 'int', 'label' => Yii::t('app', 'Flights')],
            ['icon' => 'fa-clock', 'value' => $hm($totals['minutes']), 'count' => $totals['minutes'], 'format' => 'hm', 'label' => Yii::t('app', 'Flight hours')],
            [
                'icon' => 'fa-route', 'value' => $formatter->asInteger($totals['distanceNm']), 'count' => $totals['distanceNm'], 'format' => 'int',
                'label' => Yii::t('app', 'Nautical miles'),
                'note' => $totals['earthLaps'] >= 0.1
                    ? Yii::t('app', '≈ {laps} times around the world', ['laps' => $formatter->asDecimal($totals['earthLaps'], 1)])
                    : null,
            ],
            ['icon' => 'fa-users', 'value' => $formatter->asInteger($totals['passengers']), 'count' => $totals['passengers'], 'format' => 'int', 'label' => Yii::t('app', 'Passengers carried')],
            ['icon' => 'fa-location-dot', 'value' => $formatter->asInteger($totals['airports']), 'count' => $totals['airports'], 'format' => 'int', 'label' => Yii::t('app', 'Airports')],
            ['icon' => 'fa-earth-europe', 'value' => $formatter->asInteger($totals['countries']), 'count' => $totals['countries'], 'format' => 'int', 'label' => Yii::t('app', 'Countries')],
        ];
        ?>
        <?php foreach ($kpis as $i => $kpi): ?>
            <div class="yr-kpi yr-reveal" style="--yr-delay: <?= $i * 70 ?>ms">
                <i class="fa-solid <?= $kpi['icon'] ?> yr-kpi-icon" aria-hidden="true"></i>
                <div class="yr-kpi-value" data-count-to="<?= (int)$kpi['count'] ?>" data-format="<?= $kpi['format'] ?>"><?= Html::encode($kpi['value']) ?></div>
                <div class="yr-kpi-label"><?= Html::encode($kpi['label']) ?></div>
                <?php if (!empty($kpi['note'])): ?>
                    <div class="yr-kpi-note"><?= Html::encode($kpi['note']) ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Globe -->
    <section class="yr-globe-card yr-reveal">
        <div class="yr-globe-header">
            <div>
                <h2><?= Yii::t('app', 'Every flight of your year') ?></h2>
                <p class="yr-muted-light"><?= Yii::t('app', 'Drag to spin the globe') ?></p>
            </div>
            <div class="yr-globe-zoom">
                <button type="button" class="yr-globe-btn" data-globe-zoom="in" aria-label="<?= Yii::t('app', 'Zoom in') ?>"><i class="fa-solid fa-plus"></i></button>
                <button type="button" class="yr-globe-btn" data-globe-zoom="out" aria-label="<?= Yii::t('app', 'Zoom out') ?>"><i class="fa-solid fa-minus"></i></button>
            </div>
        </div>
        <?= Html::tag('div', '', [
            'id' => 'yr-globe',
            'class' => 'yr-globe',
            'data' => [
                'globe' => $recap['globe'],
                'labels' => [
                    'flight' => Yii::t('app', 'flight'),
                    'flights' => Yii::t('app', 'flights'),
                    'visit' => Yii::t('app', 'visit'),
                    'visits' => Yii::t('app', 'visits'),
                    'noWebgl' => Yii::t('app', 'Your browser cannot display the 3D globe.'),
                ],
            ],
        ]) ?>
        <div class="yr-globe-legend">
            <span><i class="fa-solid fa-circle yr-dot-accent"></i> <?= Yii::t('app', '{n, plural, =1{# route} other{# routes}}', ['n' => count($recap['globe']['arcs'])]) ?></span>
            <span><i class="fa-solid fa-circle yr-dot-light"></i> <?= Yii::t('app', '{n, plural, =1{# airport} other{# airports}}', ['n' => count($recap['globe']['airports'])]) ?></span>
        </div>
    </section>

    <!-- Favourites -->
    <h2 class="yr-section-title yr-reveal"><?= Yii::t('app', 'Your favourites') ?></h2>
    <section class="yr-grid yr-grid-favs">
        <?php if ($topType !== null): ?>
            <div class="yr-card yr-aircraft yr-reveal<?= $topType['hasImage'] ? '' : ' yr-aircraft-no-image' ?>">
                <?php if ($topType['hasImage']): ?>
                    <div class="yr-aircraft-image" style="background-image: url('<?= Html::encode($imageUrl(Image::TYPE_AIRCRAFT_TYPE_IMAGE, $topType['id'])) ?>')"></div>
                <?php endif; ?>
                <div class="yr-card-body">
                    <div class="yr-label"><i class="fa-solid fa-plane"></i> <?= Yii::t('app', 'Most flown aircraft') ?></div>
                    <div class="yr-big"><?= Html::encode($topType['icao']) ?></div>
                    <div class="yr-sub"><?= Html::encode($topType['name']) ?></div>
                    <div class="yr-stat-line">
                        <?= Yii::t('app', '{n, plural, =1{# flight} other{# flights}}', ['n' => $topType['flights']]) ?>
                        · <?= $hm($topType['minutes']) ?> h
                    </div>
                    <?php if (!empty($otherTypes)): ?>
                        <ol class="yr-runners-up" start="2">
                            <?php foreach ($otherTypes as $type): ?>
                                <li>
                                    <strong><?= Html::encode($type['icao']) ?></strong>
                                    <span><?= Html::encode($type['name']) ?></span>
                                    <em><?= Yii::t('app', '{n, plural, =1{# flight} other{# flights}}', ['n' => $type['flights']]) ?></em>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php
        $places = [
            ['data' => $recap['topDestination'], 'icon' => 'fa-plane-arrival', 'label' => Yii::t('app', 'Favourite destination')],
            ['data' => $recap['topOrigin'], 'icon' => 'fa-plane-departure', 'label' => Yii::t('app', 'Favourite origin')],
        ];
        ?>
        <?php foreach ($places as $place): ?>
            <?php $airport = $place['data']; ?>
            <div class="yr-card yr-place yr-reveal">
                <div class="yr-card-body">
                    <div class="yr-label"><i class="fa-solid <?= $place['icon'] ?>"></i> <?= Html::encode($place['label']) ?></div>
                    <div class="yr-big">
                        <?php if ($airport['id'] !== null): ?>
                            <?= Html::a(Html::encode($airport['icao']), ['/airport/view', 'id' => $airport['id']], ['class' => 'yr-link']) ?>
                        <?php else: ?>
                            <?= Html::encode($airport['icao']) ?>
                        <?php endif; ?>
                        <?php if ($airport['countryId'] !== null): ?>
                            <?= Html::img($imageUrl(Image::TYPE_COUNTRY_ICON, $airport['countryId']), ['class' => 'yr-flag', 'alt' => '']) ?>
                        <?php endif; ?>
                    </div>
                    <div class="yr-sub"><?= Html::encode($airport['name'] ?? '') ?></div>
                    <?php if (!empty($airport['city'])): ?>
                        <div class="yr-muted"><?= Html::encode($airport['city']) ?></div>
                    <?php endif; ?>
                    <div class="yr-stat-line"><?= Yii::t('app', '{n, plural, =1{# time} other{# times}}', ['n' => $airport['count']]) ?></div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php $route = $recap['topRoute']; ?>
        <div class="yr-card yr-route yr-reveal">
            <div class="yr-card-body">
                <div class="yr-label"><i class="fa-solid fa-repeat"></i> <?= Yii::t('app', 'Favourite route') ?></div>
                <div class="yr-route-line">
                    <span class="yr-big"><?= Html::encode($route['departure']['icao']) ?></span>
                    <span class="yr-route-plane" aria-hidden="true"><i class="fa-solid fa-plane"></i></span>
                    <span class="yr-big"><?= Html::encode($route['arrival']['icao']) ?></span>
                </div>
                <div class="yr-sub"><?= Html::encode(($route['departure']['city'] ?: $route['departure']['name']) . ' → ' . ($route['arrival']['city'] ?: $route['arrival']['name'])) ?></div>
                <div class="yr-stat-line"><?= Yii::t('app', '{n, plural, =1{# time} other{# times}}', ['n' => $route['count']]) ?></div>
            </div>
        </div>
    </section>

    <!-- Records -->
    <h2 class="yr-section-title yr-reveal"><?= Yii::t('app', 'Your records') ?></h2>
    <section class="yr-grid yr-grid-records">
        <?php
        $records = [
            ['flight' => $recap['longestFlight'], 'icon' => 'fa-hourglass-end', 'label' => Yii::t('app', 'Longest flight'), 'class' => 'yr-record-long'],
            ['flight' => $recap['shortestFlight'], 'icon' => 'fa-bolt', 'label' => Yii::t('app', 'Shortest flight'), 'class' => 'yr-record-short'],
        ];
        ?>
        <?php foreach ($records as $record): ?>
            <?php $f = $record['flight']; ?>
            <?= Html::beginTag('a', ['href' => Url::to(['/flight/view', 'id' => $f['id']]), 'class' => 'yr-card yr-record yr-reveal ' . $record['class']]) ?>
                <div class="yr-card-body">
                    <div class="yr-label"><i class="fa-solid <?= $record['icon'] ?>"></i> <?= Html::encode($record['label']) ?></div>
                    <div class="yr-record-time"><?= $hm($f['minutes']) ?><small>h</small></div>
                    <div class="yr-route-line yr-route-line-sm">
                        <span><?= Html::encode($f['departure']['icao']) ?></span>
                        <span class="yr-route-plane" aria-hidden="true"><i class="fa-solid fa-plane"></i></span>
                        <span><?= Html::encode($f['arrival']['icao']) ?></span>
                    </div>
                    <div class="yr-muted">
                        <?= $formatter->asDate($f['date'], 'medium') ?>
                        <?php if ($f['aircraftType']): ?> · <?= Html::encode($f['aircraftType']) ?><?php endif; ?>
                        <?php if ($f['distanceNm'] !== null): ?> · <?= $formatter->asInteger($f['distanceNm']) ?> NM<?php endif; ?>
                    </div>
                </div>
            <?= Html::endTag('a') ?>
        <?php endforeach; ?>
    </section>

    <!-- Busiest month -->
    <h2 class="yr-section-title yr-reveal"><?= Yii::t('app', 'Your busiest month') ?></h2>
    <section class="yr-card yr-months yr-reveal">
        <div class="yr-card-body">
            <?php if ($busiest !== null): ?>
                <div class="yr-months-highlight">
                    <div class="yr-big"><?= Html::encode($monthName($busiest['month'], 'LLLL')) ?></div>
                    <div class="yr-stat-line">
                        <?= Yii::t('app', '{n, plural, =1{# flight} other{# flights}}', ['n' => $busiest['flights']]) ?>
                        · <?= $hm($busiest['minutes']) ?> h
                    </div>
                </div>
            <?php endif; ?>
            <div class="yr-bars" role="img" aria-label="<?= Yii::t('app', 'Flights per month') ?>">
                <?php foreach ($recap['monthly'] as $entry): ?>
                    <div class="yr-bar<?= $entry['isBusiest'] ? ' is-busiest' : '' ?>" title="<?= Html::encode($monthName($entry['month'], 'LLLL') . ': ' . $entry['flights']) ?>">
                        <span class="yr-bar-count"><?= $entry['flights'] ?: '' ?></span>
                        <span class="yr-bar-fill" style="--yr-bar: <?= $entry['percent'] ?>%"></span>
                        <?php $shortMonth = mb_substr($monthName($entry['month'], 'LLL'), 0, 3); ?>
                        <span class="yr-bar-label" data-initial="<?= Html::encode(mb_substr($shortMonth, 0, 1)) ?>"><?= Html::encode($shortMonth) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Flight types -->
    <h2 class="yr-section-title yr-reveal"><?= Yii::t('app', 'How you flew') ?></h2>
    <section class="yr-chips yr-reveal">
        <?php foreach ($recap['typeMix'] as $type => $count): ?>
            <div class="yr-chip<?= $count === 0 ? ' is-empty' : '' ?>">
                <i class="fa-solid <?= $flightTypeLabels[$type][1] ?>"></i>
                <span class="yr-chip-count"><?= $formatter->asInteger($count) ?></span>
                <span class="yr-chip-label"><?= Html::encode($flightTypeLabels[$type][0]) ?></span>
            </div>
        <?php endforeach; ?>
    </section>

    <?php
    $this->registerJsFile('https://cdn.jsdelivr.net/npm/topojson-client@3.1.0/dist/topojson-client.min.js', ['position' => \yii\web\View::POS_END]);
    $this->registerJsFile('https://cdn.jsdelivr.net/npm/globe.gl@2.46.2/dist/globe.gl.min.js', ['position' => \yii\web\View::POS_END]);
    ?>

    <section class="yr-outro yr-reveal">
        <?= $brand ?>
        <p>
            <?= Yii::t('app', 'Thank you for flying with us in {year}.', ['year' => $year]) ?><br>
            <?= Yii::t('app', 'See you in {nextYear}!', ['nextYear' => $year + 1]) ?>
        </p>
    </section>
</div>
<?php
$this->registerJsFile('@web/js/year-recap.js', ['position' => \yii\web\View::POS_END]);
