<?php
use yii\helpers\Html;

/** @var string $name First name of the pilot */
/** @var int $year */
/** @var string $recapUrl Absolute URL of the recap page */
?>
<p><?= Yii::t('app', 'Hello {name},', ['name' => Html::encode($name)]) ?></p>

<p><?= Yii::t('app', 'The summary of your year in our airline is now available.') ?></p>

<p><?= Yii::t('app', 'You can {link} or copy this URL into your browser:', [
    'link' => Html::a(Yii::t('app', 'click here'), $recapUrl),
]) ?></p>

<p><?= Html::encode($recapUrl) ?></p>

<p><?= Yii::t('app', 'We hope you have enjoyed your flights this year and that you can make many more with us in {nextYear}.', ['nextYear' => $year + 1]) ?></p>

<p><?= Yii::t('app', 'Thank you very much.') ?></p>

<p><?= Yii::t('app', 'Best regards') ?></p>
