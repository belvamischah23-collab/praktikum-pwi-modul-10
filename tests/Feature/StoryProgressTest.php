<?php

namespace Tests\Feature;

use App\Models\GameAdmin;
use App\Models\Player;
use App\Models\StoryProgress;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class StoryProgressTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite is required.');
        }
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.foreign_key_constraints' => true,
            'session.driver' => 'array', 'cache.default' => 'array', 'hashing.bcrypt.rounds' => 4,
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->app->instance('env', 'local');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    }

    private function player(string $name = 'story_player'): Player
    {
        return Player::create(['username' => $name, 'password' => 'TestPassword123!', 'status' => 'active']);
    }

    private function headers(Player $player): array
    {
        return ['Authorization' => 'Bearer '.$player->createToken('test', ['player'], now()->addDay())->plainTextToken];
    }

    private function data(int $stage = 1, int $done = 0): array
    {
        return [
            'current_chapter' => $stage, 'current_stage' => $stage, 'stage_code' => 'babak_'.$stage,
            'phase' => 'story', 'unlocked_stages' => array_slice(StoryProgress::STAGES, 0, min(4, $done + 1)),
            'completed_stages' => array_slice(StoryProgress::STAGES, 0, $done),
            'autosave_data' => ['babak_terbuka' => min(4, $done + 1), 'tamat' => $done === 4],
        ];
    }

    public function test_guest_cannot_read_or_write(): void
    {
        $this->getJson('/api/v1/story/progress')->assertUnauthorized();
        $this->postJson('/api/v1/story/autosave', $this->data())->assertUnauthorized();
        $this->get(route('game.story.index'))->assertRedirect(route('game.admin.login'));
    }

    public function test_initial_read_does_not_create_row_and_save_is_persistent(): void
    {
        $player = $this->player();
        $headers = $this->headers($player);
        $this->getJson('/api/v1/story/progress', $headers)->assertOk()
            ->assertJsonPath('data.stage_code', 'babak_1')->assertJsonPath('data.last_saved_at', null);
        $this->assertDatabaseCount('story_progresses', 0);
        $response = $this->postJson('/api/v1/story/autosave', $this->data(2, 1), $headers)->assertOk()
            ->assertJsonPath('data.current_stage', 2)->assertJsonPath('data.completed_stages.0', 'babak_1');
        $this->getJson('/api/v1/story/progress', $headers)->assertOk()->assertJsonPath('data.stage_code', 'babak_2');
        $this->putJson('/api/v1/story/progress', $this->data(2, 1), $headers)->assertOk()
            ->assertJsonPath('data.last_saved_at', $response->json('data.last_saved_at'));
        $this->assertDatabaseCount('story_progresses', 1);
    }

    public function test_invalid_sequences_and_foreign_player_id_rejected(): void
    {
        $headers = $this->headers($this->player());
        $this->postJson('/api/v1/story/autosave', $this->data(4, 0), $headers)->assertUnprocessable();
        $this->postJson('/api/v1/story/autosave', array_replace($this->data(), ['completed_stages' => ['babak_4']]), $headers)->assertUnprocessable();
        $this->postJson('/api/v1/story/autosave', array_replace($this->data(), ['autosave_data' => []]), $headers)->assertUnprocessable();
        $this->postJson('/api/v1/story/autosave', $this->data() + ['player_id' => 999], $headers)->assertUnprocessable();
        $this->assertDatabaseCount('story_progresses', 0);
    }

    public function test_replay_and_older_saves_cannot_erase_completed_stages(): void
    {
        $headers = $this->headers($this->player());
        $this->postJson('/api/v1/story/autosave', $this->data(4, 4), $headers)->assertOk();
        $this->postJson('/api/v1/story/autosave', $this->data(1, 0), $headers)->assertOk()
            ->assertJsonPath('data.current_stage', 1)->assertJsonCount(4, 'data.completed_stages')
            ->assertJsonCount(4, 'data.unlocked_stages');
    }

    public function test_players_are_isolated_and_blocked_token_is_rejected(): void
    {
        $one = $this->player();
        $two = $this->player('other_story');
        $a = $this->headers($one);
        $b = $this->headers($two);
        $this->postJson('/api/v1/story/autosave', $this->data(2, 1), $a)->assertOk();
        // Different requests with real tokens must not reuse the previous authenticated guard.
        auth()->forgetGuards();
        $this->getJson('/api/v1/story/progress', $b)->assertOk()->assertJsonPath('data.current_stage', 1);
        $two->update(['status' => 'banned', 'banned_at' => now()]);
        auth()->forgetGuards();
        $this->postJson('/api/v1/story/autosave', $this->data(), $b)->assertForbidden();
        $this->assertDatabaseCount('story_progresses', 1);
    }

    public function test_admin_directory_is_read_only_and_account_deletion_removes_save(): void
    {
        $p = $this->player();
        $progress = new StoryProgress(array_replace(StoryProgress::defaults(), ['last_saved_at' => now()]));
        $progress->player_id = $p->id;
        $progress->save();
        $this->actingAs(GameAdmin::create(['username' => 'story_admin', 'password' => 'AdminTestPassword123!']), 'game_admin');
        $this->get(route('game.story.index', ['q' => 'story_player', 'phase' => 'story']))->assertOk()->assertSee('story_player');
        $this->get(route('game.story.index', ['q' => 'storyXplayer']))->assertOk()->assertSee('Belum ada progres');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])->get(route('game.story.index'))->assertOk();
        $p->delete();
        $this->assertDatabaseCount('story_progresses', 0);
    }

    public function test_player_can_delete_own_story_progress_via_api(): void
    {
        $this->deleteJson('/api/v1/story/progress')->assertUnauthorized();

        $one = $this->player('delete_story_one');
        $two = $this->player('delete_story_two');
        $headersOne = $this->headers($one);
        $headersTwo = $this->headers($two);

        $this->postJson('/api/v1/story/autosave', $this->data(2, 1), $headersOne)->assertOk();
        auth()->forgetGuards();
        $this->postJson('/api/v1/story/autosave', $this->data(3, 2), $headersTwo)->assertOk();

        auth()->forgetGuards();
        $this->deleteJson('/api/v1/story/progress', [], $headersOne)->assertOk()
            ->assertJsonPath('data.stage_code', 'babak_1');

        $this->assertDatabaseMissing('story_progresses', ['player_id' => $one->id]);
        $this->assertDatabaseHas('story_progresses', ['player_id' => $two->id, 'stage_code' => 'babak_3']);
    }
}
