<?php

namespace ErnestDefoe\Mural\Tests\integration\api;

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * The painters have the picture the rest of the forum shows, with and without
 * Gravatar. Member 2 has none, member 3 uploaded one.
 */
class GravatarTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->extension('ernestdefoe-mural');
        $this->prepareDatabase([User::class => [
            $this->normalUser(),
            ['id' => 3, 'username' => 'rival', 'email' => 'rival@machine.local', 'is_email_confirmed' => 1],
        ]]);
    }

    /** @return array<string, array<int, string|null>> the pictures by member id, for each place that shows them */
    private function pictures(): array
    {
        foreach ([2, 3] as $id) {
            $this->forum('POST', '/api/mural/tiles', $id, ['x' => $id, 'y' => 1, 'color' => 4]);
        }
        $tile = fn (int $id) => $this->forum('GET', "/api/mural/tiles?x=$id&y=1", 2)['data']['user'];

        return ['the tiles' => [2 => $tile(2)['avatarUrl'], 3 => $tile(3)['avatarUrl']]];
    }

    /**
     * @param array<string, mixed>|null $json
     * @return array<string, mixed>
     */
    private function forum(string $method, string $path, int $as, ?array $json = null): array
    {
        [$path, $query] = explode('?', $path) + [1 => ''];
        parse_str($query, $params);
        $response = $this->send($this->request($method, $path, ['authenticatedAs' => $as] + ($json ? ['json' => $json] : []))->withQueryParams($params));
        $this->assertContains($response->getStatusCode(), [200, 201], $path.' '.substr((string) $response->getBody(), 0, 1000));

        return json_decode((string) $response->getBody(), true);
    }

    /** @param list<string>|null $gravatar the settings to switch on, null without the extension */
    #[Test]
    #[DataProvider('forums')]
    public function pictures_are_the_ones_the_rest_of_the_forum_shows(?array $gravatar, ?string $address): void
    {
        if ($gravatar !== null) {
            $this->extension('ianm-gravatar');
            foreach ($gravatar as $setting) {
                $this->setting("ianm-gravatar.$setting", true);
            }
        }
        $this->app();
        User::query()->whereKey(2)->update(['avatar_url' => null]); // the test factory invents one
        User::query()->whereKey(3)->update(['avatar_url' => 'own.png']);

        $forum = [];
        foreach ([2, 3] as $id) {
            $forum[$id] = $this->forum('GET', "/api/users/$id", 1)['data']['attributes']['avatarUrl'];
        }
        $address === null ? $this->assertNull($forum[2]) : $this->assertStringContainsString($address, $forum[2]);

        foreach ($this->pictures() as $place => $pictures) {
            foreach ($forum as $id => $picture) {
                $this->assertArrayHasKey($id, $pictures, $place);
                $this->assertSame($picture, $pictures[$id], "$place, member $id");
            }
        }
    }

    /** @return array<string, array{list<string>|null, string|null}> */
    public static function forums(): array
    {
        $hash = 'gravatar.com/avatar/'.md5('normal@machine.local');

        return [
            'without Gravatar' => [null, null],
            'Gravatar as installed' => [[], $hash],
            'Gravatar instead of uploads' => [['replace-flarum-custom'], $hash],
            'Gravatar through the forum' => [['proxy'], '/api/users/2/gravatar.jpg'],
        ];
    }
}
