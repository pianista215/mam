<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $airlineName */
/** @var string $message Why the recap cannot be shown */

$this->title = Yii::t('app', 'Year in review');

$this->registerCssFile('@web/css/year-recap.css', ['depends' => [\app\assets\AppAsset::class]]);
?>
<div class="year-recap">
    <section class="yr-hero yr-hero-compact">
        <div class="yr-hero-path" aria-hidden="true"></div>
        <div class="yr-brand"><i class="fa-solid fa-plane"></i> <?= Html::encode($airlineName) ?></div>
        <h1 class="yr-hero-title mt-4"><?= Html::encode($this->title) ?></h1>
        <p class="yr-hero-pilot"><?= Html::encode($message) ?></p>
    </section>
    <div class="text-center">
        <?= Html::a(Yii::t('app', 'Back to home'), Yii::$app->homeUrl, ['class' => 'btn btn-primary yr-btn']) ?>
    </div>
</div>
