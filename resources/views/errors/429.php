<?php $this->extends('errors.minimal'); ?>

<?php $this->section('title', __('Too Many Requests')); ?>
<?php $this->section('code', '429'); ?>
<?php $this->section('message', __('Too Many Requests')); ?>
