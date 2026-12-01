<?php

use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use App\Notifications\MessengerNotification;
use App\Services\Messenger\SiteNotifier;
use Database\Factories\ContactFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Messenger;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;
use function Pest\Laravel\put;

/*
| اینجا فقط «کدوم اتفاق به کی اعلان میده» تست میشه (Notification::fake)؛ ارسال واقعی به
| API ربات‌ها توی MessengerDeliveryTest تست میشه. هر پیامی هم که تولید میشه باید هیچ
| جای‌نگهدار جایگزین‌نشده‌ای (مثل {url}) نداشته باشه.
*/

beforeEach(function () {
    $this->withoutVite();
    Messenger::configure();
    Notification::fake();

    $this->recipe = Recipe::factory()->published()->create(['title' => 'Chocolate cake recipe']);
    $this->recipeUrl = route('recipes.show', $this->recipe->slug);
});

/** @param  list<string>  $contains */
function assertMessengerSent(User $user, string $template, array $contains = []): void
{
    Notification::assertSentTo($user, MessengerNotification::class, function (MessengerNotification $notification) use ($user, $template, $contains) {
        if ($notification->template !== $template) {
            return false;
        }

        $text = $notification->toMessenger($user);

        foreach ($contains as $needle) {
            if (! str_contains($text, $needle)) {
                return false;
            }
        }

        return ! str_contains($text, '{');
    });
}

function messengerAdmin(bool $linked = true): User
{
    $admin = User::factory()->admin()->create();

    if ($linked) {
        Messenger::link($admin, 'telegram');
    }

    return $admin;
}

// ------------------------------------------------------------------
// پاسخ به نظر
// ------------------------------------------------------------------

test('replying to a comment notifies its author on every messenger he connected', function () {
    $author = User::factory()->create();
    Messenger::link($author, 'telegram');
    Messenger::link($author, 'bale');
    $comment = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $author->id]);
    $replier = User::factory()->create(['name' => 'علی رضایی']);

    actingAs($replier)->postJson(route('comment.store'), ['comment_id' => $comment->id, 'body' => 'پاسخ من'])->assertOk();

    Notification::assertSentTo($author, MessengerNotification::class, function ($notification, array $channels) {
        sort($channels);

        return $notification->template === 'comment.reply_received' && $channels === ['bale', 'telegram'];
    });

    assertMessengerSent($author, 'comment.reply_received', [
        'علی رضایی',
        'Chocolate cake recipe',
        $this->recipeUrl . '#comment-box-' . $comment->id,
    ]);

    Notification::assertNotSentTo($replier, MessengerNotification::class);
});

test('only the messengers that are really connected receive the message', function () {
    $author = User::factory()->create();
    Messenger::link($author, 'bale');
    $comment = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $author->id]);

    actingAs(User::factory()->create())->postJson(route('comment.store'), ['comment_id' => $comment->id, 'body' => 'پاسخ'])->assertOk();

    Notification::assertSentTo($author, MessengerNotification::class, fn ($n, array $channels) => $channels === ['bale']);
});

test('a user with no connected messenger gets nothing and the reply still works', function () {
    $author = User::factory()->create();
    $comment = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $author->id]);

    actingAs(User::factory()->create())->postJson(route('comment.store'), ['comment_id' => $comment->id, 'body' => 'پاسخ'])->assertOk();

    Notification::assertNothingSent();
    expect(Comment::where('parent_id', $comment->id)->count())->toBe(1);
});

test('replying to a reply notifies the author of that reply, not the author of the top comment', function () {
    $rootAuthor = User::factory()->create();
    $replyAuthor = User::factory()->create();
    Messenger::link($rootAuthor, 'telegram');
    Messenger::link($replyAuthor, 'telegram');

    $root = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $rootAuthor->id, 'reply_count' => 1]);
    $firstReply = Comment::factory()->replyTo($root)->create(['user_id' => $replyAuthor->id]);

    actingAs(User::factory()->create())->postJson(route('comment.store'), ['comment_id' => $firstReply->id, 'body' => 'من هم موافقم'])->assertOk();

    assertMessengerSent($replyAuthor, 'comment.reply_received', [$this->recipeUrl . '#comment-box-' . $root->id]);
    Notification::assertNotSentTo($rootAuthor, MessengerNotification::class);
});

test('answering your own comment notifies nobody', function () {
    $author = User::factory()->create();
    Messenger::link($author, 'telegram');
    $comment = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $author->id]);

    actingAs($author)->postJson(route('comment.store'), ['comment_id' => $comment->id, 'body' => 'پاسخ به خودم'])->assertOk();

    Notification::assertNothingSent();
});

// ------------------------------------------------------------------
// اعلان نظر جدید به ادمین‌ها
// ------------------------------------------------------------------

test('a new top-level comment notifies connected admins only, never regular users', function () {
    $admin = messengerAdmin();
    $adminWithoutMessenger = messengerAdmin(linked: false);
    $user = User::factory()->create(['name' => 'سارا احمدی']);
    Messenger::link($user, 'telegram');

    actingAs($user)->postJson(route('comment.store'), [
        'object_page' => 'recipe',
        'object_id' => $this->recipe->id,
        'body' => 'نظر تازه من درباره این کیک',
    ])->assertOk();

    assertMessengerSent($admin, 'comment.admin_new', [
        'سارا احمدی',
        'نظر تازه من درباره این کیک',
        'Chocolate cake recipe',
        route('admin.comments.edit', Comment::sole()->id),
    ]);

    Notification::assertNotSentTo($adminWithoutMessenger, MessengerNotification::class);
    Notification::assertNotSentTo($user, MessengerNotification::class);
});

test('an admin is never notified about his own comment', function () {
    $admin = messengerAdmin();

    actingAs($admin)->postJson(route('comment.store'), [
        'object_page' => 'recipe',
        'object_id' => $this->recipe->id,
        'body' => 'نظر خودِ ادمین',
    ])->assertOk();

    Notification::assertNothingSent();
});

test('a reply notifies the other admins, and an admin who owns the answered comment gets just one message', function () {
    $owner = messengerAdmin();
    $otherAdmin = messengerAdmin();
    $comment = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $owner->id]);

    actingAs(User::factory()->create(['name' => 'علی رضایی']))
        ->postJson(route('comment.store'), ['comment_id' => $comment->id, 'body' => 'یه پاسخ تازه'])
        ->assertOk();

    Notification::assertSentToTimes($owner, MessengerNotification::class, 1);
    assertMessengerSent($owner, 'comment.reply_received');

    assertMessengerSent($otherAdmin, 'comment.admin_new_reply', [
        'علی رضایی',
        'یه پاسخ تازه',
        route('admin.comments.edit', Comment::where('body', 'یه پاسخ تازه')->sole()->id),
    ]);
});

// ------------------------------------------------------------------
// ادمین نظر کاربر رو ویرایش یا حذف می‌کنه
// ------------------------------------------------------------------

test('when an admin edits a comment its author is told, but only if the text really changed', function () {
    $author = User::factory()->create();
    Messenger::link($author, 'telegram');
    $comment = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $author->id, 'body' => 'متن قدیمی']);
    actingAs(User::factory()->admin()->create());

    // همون متن قبلی: هیچ‌چیز عوض نشده
    put(route('admin.comments.update', $comment->id), ['body' => 'متن قدیمی'])->assertSessionHas('success');
    Notification::assertNothingSent();

    put(route('admin.comments.update', $comment->id), ['body' => 'متن اصلاح‌شده'])->assertSessionHas('success');

    assertMessengerSent($author, 'comment.edited_by_admin', [
        'Chocolate cake recipe',
        $this->recipeUrl . '#comment-box-' . $comment->id,
    ]);
});

test('an admin editing his own comment tells nobody', function () {
    $admin = messengerAdmin();
    $comment = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $admin->id]);
    actingAs($admin);

    put(route('admin.comments.update', $comment->id), ['body' => 'متن جدید ادمین'])->assertSessionHas('success');

    Notification::assertNothingSent();
});

test('when an admin deletes a comment its author is told and pointed to the recipe page', function () {
    $author = User::factory()->create();
    Messenger::link($author, 'bale');
    $comment = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $author->id]);
    actingAs(User::factory()->admin()->create());

    delete(route('admin.comments.destroy', $comment->id))->assertSessionHas('success');

    assertMessengerSent($author, 'comment.deleted_by_admin', ['Chocolate cake recipe', $this->recipeUrl]);
    Notification::assertSentTo($author, MessengerNotification::class, fn ($n) => ! str_contains($n->toMessenger($author), '#comment-box'));
});

test('deleting a reply notifies the reply author', function () {
    $root = Comment::factory()->onRecipe($this->recipe)->create(['reply_count' => 1]);
    $replyAuthor = User::factory()->create();
    Messenger::link($replyAuthor, 'telegram');
    $reply = Comment::factory()->replyTo($root)->create(['user_id' => $replyAuthor->id]);
    actingAs(User::factory()->admin()->create());

    delete(route('admin.comments.destroy', $reply->id))->assertSessionHas('success');

    assertMessengerSent($replyAuthor, 'comment.deleted_by_admin', ['Chocolate cake recipe']);
});

// ------------------------------------------------------------------
// تماس با ما و کاربران
// ------------------------------------------------------------------

test('a contact message notifies connected admins with a link to the messages page', function () {
    $admin = messengerAdmin();
    $adminWithoutMessenger = messengerAdmin(linked: false);

    post(route('contact.store'), [
        'name' => 'علی محمدی',
        'body' => 'سلام، یه پیشنهاد برای رسپی‌های سایت دارم.',
    ])->assertSessionHas('success');

    assertMessengerSent($admin, 'contact.admin_new', [
        'علی محمدی',
        'یه پیشنهاد برای',
        route('admin.messages.index'),
    ]);
    Notification::assertNotSentTo($adminWithoutMessenger, MessengerNotification::class);
});

test('a rejected contact message (honeypot) notifies nobody', function () {
    messengerAdmin();

    post(route('contact.store'), [
        'name' => 'ربات اسپمر',
        'body' => 'این یک پیام اسپم است که نباید ارسال شود.',
        'website' => 'http://spam.example',
    ])->assertSessionHasErrors('website');

    Notification::assertNothingSent();
});

test('a new registration notifies connected admins', function () {
    $admin = messengerAdmin();

    postJson(route('register'), [
        'name' => 'بابک رستمی',
        'username' => 'babak',
        'email' => 'babak@example.com',
        'password' => 'secret123',
    ])->assertOk();

    $newUser = User::where('username', 'babak')->sole();

    assertMessengerSent($admin, 'user.admin_registered', ['بابک رستمی', '@babak', route('admin.users.show', $newUser->id)]);
    Notification::assertNotSentTo($newUser, MessengerNotification::class);
});

// ------------------------------------------------------------------
// پروفایل
// ------------------------------------------------------------------

test('a user entering the review queue notifies admins once, not on every further edit', function () {
    $admin = messengerAdmin();
    $user = User::factory()->create();
    $payload = ['name' => 'علی رضایی', 'phone' => '09123456789', 'about' => 'آشپزی رو دوست دارم'];

    actingAs($user)->put(route('dashboard.profile.update'), $payload)->assertSessionHas('success');

    assertMessengerSent($admin, 'profile.admin_pending', ['علی رضایی', route('admin.users.show', $user->id)]);

    // هنوز توی صف بررسیه: ویرایش دوم اعلان تازه‌ای نمیده
    actingAs($user)->put(route('dashboard.profile.update'), ['name' => 'علی رضایی‌نژاد'] + $payload)->assertSessionHas('success');

    Notification::assertSentToTimes($admin, MessengerNotification::class, 1);
});

test('submitting unchanged profile data notifies nobody', function () {
    messengerAdmin();
    $user = User::factory()->create(['name' => 'علی رضایی', 'phone' => '09123456789', 'about' => 'آشپزی رو دوست دارم']);

    actingAs($user)->put(route('dashboard.profile.update'), [
        'name' => 'علی رضایی', 'phone' => '09123456789', 'about' => 'آشپزی رو دوست دارم',
    ])->assertSessionHas('info');

    Notification::assertNothingSent();
});

test('uploading a new avatar notifies admins when the user enters the review queue', function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('GD بدون پشتیبانی WebP؛ تست آپلود تصویر اجرا نمی‌شه.');
    }

    Storage::fake('ftp');
    $admin = messengerAdmin();
    $user = User::factory()->create(['username' => 'babak']);

    actingAs($user)->post(
        route('dashboard.avatar.update'),
        ['avatar' => UploadedFile::fake()->image('me.jpg', 600, 400)],
        ['Accept' => 'application/json']
    )->assertOk();

    assertMessengerSent($admin, 'profile.admin_pending', [route('admin.users.show', $user->id)]);
});

test('approving a profile tells the user', function () {
    $target = User::factory()->create(['profile_review_status' => User::PROFILE_REVIEW_PENDING]);
    Messenger::link($target, 'telegram');
    actingAs(User::factory()->admin()->create());

    post(route('admin.users.approve', $target->id))->assertSessionHas('success');

    assertMessengerSent($target, 'profile.approved', [route('dashboard.index')]);
});

test('approving a user who was not in the queue notifies nobody', function () {
    $target = User::factory()->create();
    Messenger::link($target, 'telegram');
    actingAs(User::factory()->admin()->create());

    post(route('admin.users.approve', $target->id))->assertSessionHas('info');

    Notification::assertNothingSent();
});

test('removing a profile picture tells the user', function () {
    Storage::fake('ftp');
    $target = User::factory()->create(['image' => 'user/images/2026/01/a.webp']);
    Messenger::link($target, 'bale');
    actingAs(User::factory()->admin()->create());

    delete(route('admin.users.avatar.destroy', $target->id))->assertSessionHas('success');

    assertMessengerSent($target, 'profile.avatar_removed', [route('dashboard.index')]);
});

// ------------------------------------------------------------------
// جلوگیری از اعلان تکراری
// ------------------------------------------------------------------

test('the same event can never be queued twice for the same recipient', function () {
    $admin = messengerAdmin();
    $contact = ContactFactory::new()->create();
    $notifier = app(SiteNotifier::class);

    $notifier->contactReceived($contact);
    $notifier->contactReceived($contact);

    Notification::assertSentToTimes($admin, MessengerNotification::class, 1);
});

test('different events are not mistaken for duplicates', function () {
    $admin = messengerAdmin();
    $notifier = app(SiteNotifier::class);

    $notifier->contactReceived(ContactFactory::new()->create());
    $notifier->contactReceived(ContactFactory::new()->create());

    Notification::assertSentToTimes($admin, MessengerNotification::class, 2);
});
