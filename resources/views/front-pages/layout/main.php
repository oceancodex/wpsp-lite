<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?php echo $this->yield('title'); ?></title>
    <?php echo $this->yield('head'); ?>
    <?php echo $this->stack('head'); ?>
</head>
<body>
<?php echo $this->yield('content'); ?>
<?php echo $this->stack('content'); ?>

<?php echo $this->yield('footer'); ?>
<?php echo $this->stack('footer'); ?>
</body>
</html>