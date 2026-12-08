<?php
require 'includes/init.php';
require_post();
require_login();

try {
    cancel_registration((int) $user['id'], (int) input('id'));
    flash('Registration cancelled. Your seat goes to the next student.', 'success');
} catch (RuleError $error) {
    flash($error->getMessage(), 'error');
}
redirect('my_registrations.php');
