<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Conversation;
use App\Models\DirectMessage;
use App\Models\Post;
use App\Models\PostEscalation;
use App\Models\PostLike;
use App\Models\PostVote;
use App\Models\PriceAlert;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $password = 'Password123!';

        $admin = User::updateOrCreate(
            ['email' => 'admin@priceshare.test'],
            [
                'name' => 'PriceShare Admin',
                'username' => 'priceshare_admin',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'state' => 'FCT',
                'bio' => 'Platform administrator for testing moderation and analytics.',
                'role' => 'admin',
                'visibility' => 'public',
            ]
        );

        $users = collect([
            ['Amina Bello', 'amina', 'amina@priceshare.test', 'Lagos', 'public', 'Market researcher'],
            ['Chinedu Okafor', 'chinedu', 'chinedu@priceshare.test', 'Anambra', 'public', 'Grocer'],
            ['Halima Yusuf', 'halima', 'halima@priceshare.test', 'Kano', 'private', 'Community reporter'],
            ['Tunde Adeyemi', 'tunde', 'tunde@priceshare.test', 'Oyo', 'public', 'Transport operator'],
            ['Ngozi Eze', 'ngozi', 'ngozi@priceshare.test', 'Enugu', 'public', 'Small business owner'],
            ['Ibrahim Musa', 'ibrahim', 'ibrahim@priceshare.test', 'Kaduna', 'public', 'Healthcare worker'],
            ['Bola Ogunleye', 'bola', 'bola@priceshare.test', 'Ogun', 'public', 'Food trader'],
            ['David John', 'david', 'david@priceshare.test', 'Rivers', 'public', 'Fuel attendant'],
            ['Maryam Sani', 'maryam', 'maryam@priceshare.test', 'FCT', 'public', 'Student'],
            ['Grace Udoh', 'grace', 'grace@priceshare.test', 'Akwa Ibom', 'public', 'Fashion retailer'],
        ])->map(function (array $data) use ($password) {
            [$name, $username, $email, $state, $visibility, $occupation] = $data;

            return User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'username' => $username,
                    'password' => Hash::make($password),
                    'email_verified_at' => now()->subDays(rand(1, 30)),
                    'state' => $state,
                    'bio' => "Community price reporter in {$state}.",
                    'occupation' => $occupation,
                    'visibility' => $visibility,
                    'role' => 'user',
                    'is_banned' => false,
                    'is_shadow_banned' => false,
                    'notification_settings' => ['email' => true, 'alerts' => true],
                    'privacy_settings' => ['allow_direct_messages' => true],
                    'language' => 'en',
                ]
            );
        });

        $banned = User::updateOrCreate(
            ['email' => 'banned@priceshare.test'],
            [
                'name' => 'Banned Test User',
                'username' => 'banned_test',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'state' => 'Osun',
                'role' => 'user',
                'is_banned' => true,
                'ban_reason' => 'Test account: repeated misleading reports.',
            ]
        );

        $shadow = User::updateOrCreate(
            ['email' => 'shadow@priceshare.test'],
            [
                'name' => 'Shadow-Banned Test User',
                'username' => 'shadow_test',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'state' => 'Delta',
                'role' => 'user',
                'is_shadow_banned' => true,
            ]
        );

        $reports = [
            ['Rice (50kg bag)', 78500, 'Food & Groceries', 'Lagos', 'Mile 12 Market', 'Ketu', 6.6018, 3.3515],
            ['Rice (50kg bag)', 79000, 'Food & Groceries', 'FCT', 'Wuse Market', 'Wuse Zone 5', 9.0742, 7.4889],
            ['Rice (50kg bag)', 77200, 'Food & Groceries', 'Kano', 'Dawanau Market', 'Dawanau', 12.0058, 8.5172],
            ['Cooking gas (12.5kg)', 18500, 'Fuel & Energy', 'Anambra', 'Onitsha Main Market', 'Main Market Road', 6.1449, 6.7885],
            ['Cooking gas (12.5kg)', 19200, 'Fuel & Energy', 'Lagos', 'Ikeja Gas Depot', 'Ikeja', 6.6018, 3.3515],
            ['Petrol (1 litre)', 1040, 'Fuel & Energy', 'Rivers', 'Mile 1 Filling Station', 'Diobu', 4.8156, 7.0498],
            ['Diesel (1 litre)', 1210, 'Fuel & Energy', 'FCT', 'Gwarinpa Filling Station', 'Gwarinpa', 9.1108, 7.4247],
            ['Eggs (crate)', 6200, 'Food & Groceries', 'Oyo', 'Bodija Market', 'Bodija', 7.4048, 3.9132],
            ['Eggs (crate)', 6500, 'Food & Groceries', 'Ogun', 'Kuto Market', 'Kuto', 7.1475, 3.3619],
            ['Garri (paint bucket)', 1750, 'Food & Groceries', 'Enugu', 'Ogbete Market', 'Ogbete', 6.4523, 7.5104],
            ['Garri (paint bucket)', 1600, 'Food & Groceries', 'Akwa Ibom', 'Itam Market', 'Itam', 5.0307, 7.9099],
            ['Tomatoes (basket)', 42000, 'Vegetables & Fruits', 'Kaduna', 'Central Market', 'Kaduna South', 10.5105, 7.4165],
            ['Fresh pepper (basket)', 24000, 'Vegetables & Fruits', 'Oyo', 'Ojoo Market', 'Ojoo', 7.4583, 3.8921],
            ['Chicken (dressed, 1kg)', 5800, 'Meat & Poultry', 'Lagos', 'Oyingbo Market', 'Ebute Metta', 6.4791, 3.3834],
            ['Chicken (dressed, 1kg)', 5500, 'Meat & Poultry', 'Anambra', 'Eke Awka Market', 'Awka', 6.2101, 7.0741],
            ['Paracetamol (500mg, pack)', 850, 'Medications & Healthcare', 'FCT', 'Garki Pharmacy', 'Garki', 9.0321, 7.4908],
            ['Cement (50kg bag)', 9100, 'Building Materials', 'Ogun', 'Mowe Building Depot', 'Mowe', 6.7991, 3.4285],
            ['Cement (50kg bag)', 9500, 'Building Materials', 'Rivers', 'Mile 3 Building Market', 'Mile 3', 4.8071, 6.9988],
            ['Ankara fabric (6 yards)', 18500, 'Clothing & Fashion', 'Kano', 'Kantin Kwari', 'Fagge', 12.0074, 8.5216],
            ['Smartphone (Android, budget)', 145000, 'Electronics', 'Lagos', 'Computer Village', 'Ikeja', 6.5962, 3.3381],
            ['Bus fare (Lagos mainland)', 600, 'Transport', 'Lagos', 'Ojota Bus Terminal', 'Ojota', 6.5855, 3.3671],
            ['Laundry detergent (1kg)', 3300, 'Household Items', 'FCT', 'Utako Market', 'Utako', 9.0699, 7.4395],
            ['Cooking oil (1 litre)', 2450, 'Food & Groceries', 'Delta', 'Effurun Market', 'Effurun', 5.5566, 5.7786],
        ];

        $tagNames = ['Price Surge', 'Price Drop', 'Shortage', 'New Arrival', 'Bulk Discount', 'Seasonal', 'Imported', 'Locally Made'];
        $tags = collect($tagNames)->mapWithKeys(fn ($name) => [$name => Tag::where('name', $name)->first()]);

        foreach ($reports as $index => $data) {
            [$product, $price, $category, $state, $market, $location, $lat, $lng] = $data;
            $author = $index % 10 === 0 ? $shadow : $users[$index % $users->count()];

            $post = Post::updateOrCreate(
                [
                    'user_id' => $author->id,
                    'product' => $product,
                    'market' => $market,
                ],
                [
                    'price' => $price,
                    'category' => $category,
                    'state' => $state,
                    'location' => $location,
                    'lat' => $lat,
                    'lng' => $lng,
                    'gps_accuracy' => 8 + ($index % 12),
                    'description' => "Seen at {$market} in {$state}. Price was checked by the reporter on a recent market visit.",
                    'is_flagged' => in_array($index, [7, 18], true),
                    'is_hidden' => $index === 21,
                    'hide_reason' => $index === 21 ? 'Test moderation record: pending verification.' : null,
                    'created_at' => now()->subHours($index * 7 + 2),
                    'updated_at' => now()->subHours($index * 7 + 1),
                ]
            );

            $postTags = collect($tagNames)->shuffle()->take(1 + ($index % 3));
            $post->tags()->sync($postTags->map(fn ($name) => optional($tags->get($name))->id)->filter()->all());

            foreach ($users->take(1 + ($index % 5)) as $likerIndex => $liker) {
                if (($index + $likerIndex) % 3 !== 0) {
                    PostLike::updateOrCreate(['post_id' => $post->id, 'user_id' => $liker->id]);
                }

                if (($index + $likerIndex) % 2 === 0) {
                    PostVote::updateOrCreate(
                        ['post_id' => $post->id, 'user_id' => $liker->id],
                        ['type' => (($index + $likerIndex) % 5 === 0) ? 'deny' : 'confirm']
                    );
                }
            }

            $commentBodies = [
                'I saw a similar price here yesterday.',
                'Thanks for sharing. This is useful for comparison.',
                'Please note that the price may vary by quantity.',
                'The product and location are correct based on my latest visit.',
                'This is helpful, especially for people travelling to the market.',
            ];
            if ($index % 2 === 0) {
                Comment::updateOrCreate(
                    ['post_id' => $post->id, 'user_id' => $users[($index + 2) % $users->count()]->id],
                    ['body' => $commentBodies[$index % count($commentBodies)], 'created_at' => now()->subHours($index), 'updated_at' => now()->subHours($index)]
                );
            }
        }

        $visiblePosts = Post::where('is_hidden', false)->orderBy('id')->get();

        PriceAlert::updateOrCreate(
            ['product' => 'Rice (50kg bag)', 'state' => 'Lagos'],
            ['message' => 'Rice prices in Lagos are above the recent market average. Compare nearby markets before purchasing.', 'spike_pct' => 12.50, 'is_active' => true]
        );
        PriceAlert::updateOrCreate(
            ['product' => 'Cooking gas (12.5kg)', 'state' => 'Anambra'],
            ['message' => 'Cooking gas prices have increased sharply in Anambra. Check multiple suppliers.', 'spike_pct' => 18.75, 'is_active' => true]
        );
        PriceAlert::updateOrCreate(
            ['product' => 'Petrol (1 litre)', 'state' => 'Rivers'],
            ['message' => 'Test inactive alert for Rivers petrol pricing.', 'spike_pct' => 8.00, 'is_active' => false]
        );

        $pairs = [
            [$users[0], $users[1]],
            [$users[2], $users[3]],
            [$users[4], $users[5]],
        ];

        foreach ($pairs as $pairIndex => [$first, $second]) {
            $firstId = min($first->id, $second->id);
            $secondId = max($first->id, $second->id);

            $conversation = Conversation::updateOrCreate(
                ['user_one_id' => $firstId, 'user_two_id' => $secondId],
                ['last_message_at' => now()->subMinutes(20 - $pairIndex * 5)]
            );

            DirectMessage::updateOrCreate(
                ['conversation_id' => $conversation->id, 'sender_id' => $first->id, 'body' => 'Hello, can you confirm the latest price in your market?'],
                ['read_at' => now()->subMinutes(18), 'created_at' => now()->subMinutes(20), 'updated_at' => now()->subMinutes(20)]
            );
            DirectMessage::updateOrCreate(
                ['conversation_id' => $conversation->id, 'sender_id' => $second->id, 'body' => 'Yes. I checked yesterday and the price is close to the report.'],
                ['read_at' => $pairIndex === 0 ? now()->subMinutes(12) : null, 'created_at' => now()->subMinutes(15), 'updated_at' => now()->subMinutes(15)]
            );
        }

        if ($visiblePosts->isNotEmpty()) {
            PostEscalation::updateOrCreate(
                ['reported_by' => $users[3]->id, 'post_id' => $visiblePosts->get(2)?->id],
                [
                    'agency' => 'Federal Competition and Consumer Protection Commission',
                    'reason' => 'Possible price gouging',
                    'details' => 'Test escalation: the reported price appears unusually high compared with nearby markets.',
                    'status' => 'under_review',
                    'reviewed_by' => $admin->id,
                ]
            );
        }

        DB::table('notifications')->where('notifiable_id', $users[0]->id)->delete();
        foreach ([1, 2] as $notificationIndex) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\PriceAlertNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $users[0]->id,
                'data' => json_encode([
                    'title' => $notificationIndex === 1 ? 'New price surge alert' : 'Report activity',
                    'message' => $notificationIndex === 1 ? 'A Rice (50kg bag) alert is active in Lagos.' : 'Your report received a confirmation.',
                ]),
                'read_at' => $notificationIndex === 2 ? now()->subHour() : null,
                'created_at' => now()->subHours($notificationIndex),
                'updated_at' => now()->subHours($notificationIndex),
            ]);
        }

        $this->command->info('Dummy test data seeded successfully.');
        $this->command->table(
            ['Account', 'Email', 'Password', 'Role'],
            [
                ['Admin', 'admin@priceshare.test', $password, 'admin'],
                ['Demo user', 'amina@priceshare.test', $password, 'user'],
                ['Private profile', 'halima@priceshare.test', $password, 'user'],
                ['Banned test user', 'banned@priceshare.test', $password, 'banned'],
                ['Shadow-banned test user', 'shadow@priceshare.test', $password, 'shadow-banned'],
            ]
        );
    }
}
