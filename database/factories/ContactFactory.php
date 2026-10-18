<?php

namespace Database\Factories;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * مدل Contact فعلاً HasFactory نداره (کد اصلی رو دست نزدم)، پس توی تست‌ها
 * با ContactFactory::new() صدا زده میشه، نه Contact::factory().
 * اگه بعداً `use HasFactory;` به مدل اضافه کنی، Contact::factory() هم کار می‌کنه.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Contact>
 */
class ContactFactory extends Factory
{
    protected $model = Contact::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'body' => $this->faker->paragraph(),
            'is_read' => false,
        ];
    }

    public function read(): static
    {
        return $this->state(fn() => ['is_read' => true]);
    }
}
