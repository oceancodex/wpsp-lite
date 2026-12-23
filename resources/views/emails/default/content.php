<?php $this->extends('emails.default.layouts.litmus'); ?>

<?php $this->section('content'); ?>

    <p>
        <?php echo esc_html($messageBody); ?>
    </p>

<?php $this->endSection(); ?>
