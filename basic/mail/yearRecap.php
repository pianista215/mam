<?php
use yii\helpers\Html;

/** @var string $name */
/** @var int $year */
/** @var string $airlineName */
/** @var string $recapUrl Absolute URL of the recap page */
?>
<p><?= Yii::t('app', 'Hello {name},', ['name' => Html::encode($name)]) ?></p>

<p><?= Yii::t('app', 'Your {year} in the air with {airline} is ready: hours, flights, your favourite aircraft and destinations, and every route you flew drawn on a globe.', [
    'year' => $year,
    'airline' => Html::encode($airlineName),
]) ?></p>

<p style="margin: 24px 0;">
    <?= Html::a(
        Html::tag('strong', Yii::t('app', 'Visit here to see your year in review')),
        $recapUrl,
        ['style' => 'display:inline-block;padding:12px 24px;border-radius:24px;background:#212529;color:#ffffff;text-decoration:none;']
    ) ?>
</p>

<p><?= Yii::t('app', 'Or copy and paste this URL into your browser:') ?></p>

<p><code><?= Html::encode($recapUrl) ?></code></p>

<p><?= Yii::t('app', 'Available until December 31.') ?></p>
