<?php

// Cette route est interrogée par le HEALTHCHECK de l'image de production.
test('the health check endpoint answers', function () {
    $this->get('/up')->assertOk();
});
