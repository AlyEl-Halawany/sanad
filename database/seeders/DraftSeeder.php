<?php

namespace Database\Seeders;

use App\Enums\DraftFeedback;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Drafting\DraftComposer;
use Illuminate\Database\Seeder;

/**
 * Runs the real drafting pipeline over a few seeded threads so the reports have
 * genuine acceptance numbers and the inbox opens with a draft to look at.
 */
class DraftSeeder extends Seeder
{
    public function run(DraftComposer $composer): void
    {
        $agent = User::query()->where('email', 'ahmed@sanad.test')->first();

        $targets = Conversation::query()
            ->whereIn('subject', [
                'استفسار عن موعد توصيل طلب رقم NS10234567',
                'تكييف ١.٥ حصان — استفسار عن التركيب',
                'Delivery to Marsa Matrouh?',
                'قطعة غيار فلتر تكييف',
                'سؤال عن التقسيط ١٢ شهر',
                'الضمان خلص ولا لسه؟',
            ])
            ->get();

        foreach ($targets as $index => $conversation) {
            $draft = $composer->compose($conversation, $agent);

            $draft->forceFill([
                'feedback' => match ($index % 3) {
                    0 => DraftFeedback::Accepted,
                    1 => DraftFeedback::Edited,
                    default => DraftFeedback::Rejected,
                },
                'feedback_at' => now(),
            ])->save();
        }
    }
}
