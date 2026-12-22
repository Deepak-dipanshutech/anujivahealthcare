<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class AuthPagesTest extends ShopTestCase
{
    public function test_every_account_form_keeps_its_fields(): void
    {
        $pages = [
            '/login' => ['email', 'password', 'remember'],
            '/register' => ['name', 'email', 'phone', 'password', 'password_confirmation'],
            '/forgot-password' => ['email'],
            '/reset-password/abc?email=a@example.test' => ['token', 'email', 'password', 'password_confirmation'],
        ];

        foreach ($pages as $url => $fields) {
            $response = $this->get($url)->assertOk()->assertSee('auth-card', false);
            foreach ($fields as $field) {
                $response->assertSee('name="'.$field.'"', false);
            }
        }
    }
}
