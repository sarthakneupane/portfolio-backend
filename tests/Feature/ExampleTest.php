<?php

test('the root url sends visitors to the admin', function () {
    $this->get('/')->assertRedirect('/admin');
});
