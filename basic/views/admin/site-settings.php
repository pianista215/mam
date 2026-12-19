<?php
use yii\widgets\ActiveForm;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Site Settings');
?>

<h1><?= Html::encode($this->title) ?></h1>

<div class="alert alert-info">
    <strong><?= Yii::t('app', 'MAM Version') ?>:</strong> <?= Html::encode(Yii::$app->version) ?>
</div>

<?php $form = ActiveForm::begin(); ?>

<?php if ($model->hasErrors()): ?>
    <div class="alert alert-danger">
        <strong><?= Yii::t('app', 'Please fix the following errors:') ?></strong>
        <ul>
            <?php foreach ($model->getErrors() as $attrErrors): ?>
                <?php foreach ($attrErrors as $error): ?>
                    <li><?= Html::encode($error) ?></li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<h3><?= Yii::t('app', 'Global') ?></h3>
<?= $form->field($model, 'airline_name') ?>
<?= $form->field($model, 'no_reply_mail') ?>
<?= $form->field($model, 'support_mail') ?>
<?= $form->field($model, 'operations_mail') ?>
<?= $form->field($model, 'site_url')->hint(Yii::t('app', 'Public address of the site (e.g. https://www.example.com). Used for the links of the emails sent by scheduled commands.')) ?>

<h3><?= Yii::t('app', 'Registration Settings') ?></h3>
<?= $form->field($model, 'registration_start')->input('date') ?>
<?= $form->field($model, 'registration_end')->input('date') ?>
<?= $form->field($model, 'registration_start_location')->textInput(['maxlength' => true]) ?>

<h3><?= Yii::t('app', 'RRSS') ?></h3>
<?= $form->field($model, 'x_url') ?>
<?= $form->field($model, 'instagram_url') ?>
<?= $form->field($model, 'facebook_url') ?>

<h3><?= Yii::t('app', 'Statistics') ?></h3>
<?= $form->field($model, 'statistics_email_list') ?>
<?= $form->field($model, 'statistics_email_language')->dropDownList(['en' => 'English', 'es' => 'Español']) ?>

<h3><?= Yii::t('app', 'Discord') ?></h3>
<?= $form->field($model, 'discord_webhook_url') ?>

<h3><?= Yii::t('app', 'Payload Weights') ?></h3>
<?= $form->field($model, 'pax_adult_weight_kg')->input('number', ['min' => 1]) ?>
<?= $form->field($model, 'pax_child_weight_kg')->input('number', ['min' => 1]) ?>
<?= $form->field($model, 'pax_checked_baggage_kg')->input('number', ['min' => 1]) ?>

<h3><?= Yii::t('app', 'Occupancy Ratios') ?></h3>
<?= $form->field($model, 'pax_occ_cargo_min')->input('number', ['min' => 0, 'max' => 100]) ?>
<?= $form->field($model, 'pax_occ_cargo_max')->input('number', ['min' => 0, 'max' => 100]) ?>
<?= $form->field($model, 'pax_occ_low_min')->input('number', ['min' => 0, 'max' => 100]) ?>
<?= $form->field($model, 'pax_occ_low_max')->input('number', ['min' => 0, 'max' => 100]) ?>
<?= $form->field($model, 'pax_occ_high_min')->input('number', ['min' => 0, 'max' => 100]) ?>
<?= $form->field($model, 'pax_occ_high_max')->input('number', ['min' => 0, 'max' => 100]) ?>
<?= $form->field($model, 'pax_bags_ratio_min')->input('number', ['min' => 0, 'max' => 100]) ?>
<?= $form->field($model, 'pax_bags_ratio_max')->input('number', ['min' => 0, 'max' => 100]) ?>

<h3><?= Yii::t('app', 'Other') ?></h3>
<?= $form->field($model, 'chunks_storage_path') ?>
<?= $form->field($model, 'images_storage_path') ?>
<?= $form->field($model, 'acars_releases_path') ?>
<?= $form->field($model, 'acars_installer_name') ?>
<?= $form->field($model, 'token_life_h')->input('number') ?>
<?= $form->field($model, 'charter_ratio')->input('number', ['step' => '0.01']) ?>
<?= $form->field($model, 'aircraft_type_resources_storage_path') ?>
<?= $form->field($model, 'aircraft_type_resources_limit_mb')->input('number')
        ->hint(Yii::t('app', 'In MB. Example: 10240 = 10 GB')) ?>

<div class="form-group">
    <?= Html::submitButton(Yii::t('app','Save'), ['class' => 'btn btn-primary']) ?>
</div>

<?php ActiveForm::end(); ?>
