<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tests wipe their database (RefreshDatabase). Refuse to run against anything
     * that is not an in-memory or clearly named test database, so a stray
     * DB_DATABASE / DB_URL in the shell can never point the suite at real data.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");
        $url = (string) $app['config']->get("database.connections.{$connection}.url");
        $target = $url !== '' ? (string) parse_url($url, PHP_URL_PATH) : $database;

        if ($database !== ':memory:' && ! str_contains(strtolower(basename($target)), 'test')) {
            throw new \RuntimeException("Refusing to run tests against database '{$target}'. Use :memory: or a database whose name contains 'test' (unset DB_DATABASE / DB_URL in your shell).");
        }

        return $app;
    }

    protected function staff(Role $role = Role::Officer, array $attributes = []): User
    {
        return User::factory()->role($role)->create($attributes);
    }

    protected function signInAs(Role $role, array $attributes = []): User
    {
        $user = $this->staff($role, $attributes);
        $this->actingAs($user);

        return $user;
    }

    /** A minimal valid PDF upload. */
    protected function pdf(string $name = 'document.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }
}
