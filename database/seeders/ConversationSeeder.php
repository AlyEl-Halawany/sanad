<?php

namespace Database\Seeders;

use App\Enums\Channel;
use App\Enums\ConversationStatus;
use App\Enums\MessageAuthor;
use App\Enums\MessageDirection;
use App\Enums\Priority;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tag;
use App\Models\User;
use App\Services\Sla\SlaCalculator;
use App\Support\ReferenceNumber;
use Illuminate\Database\Seeder;

/**
 * Two weeks of a working desk: a mix of channels, priorities, a few breached
 * clocks, some resolved threads and the usual Egyptian governorates.
 */
class ConversationSeeder extends Seeder
{
    public function run(SlaCalculator $sla): void
    {
        $agents = User::query()->get()->keyBy('email');
        $tags = Tag::query()->pluck('id', 'name');

        foreach ($this->threads() as $index => $thread) {
            $contact = Contact::query()->updateOrCreate(
                ['email' => $thread['email']],
                [
                    'name' => $thread['contact'],
                    'phone' => $thread['phone'],
                    'company' => $thread['company'] ?? null,
                    'locale' => $thread['locale'] ?? 'ar',
                    'first_seen_at' => now()->subDays(14),
                    'last_seen_at' => now()->subHours($thread['hours_ago']),
                ],
            );

            $conversation = Conversation::create([
                'reference' => ReferenceNumber::next(),
                'subject' => $thread['subject'],
                'contact_id' => $contact->id,
                'channel' => $thread['channel'],
                'status' => $thread['status'],
                'priority' => $thread['priority'],
                'assignee_id' => isset($thread['agent']) ? $agents[$thread['agent']]?->id : null,
                'locale' => $thread['locale'] ?? 'ar',
                'first_message_at' => now()->subHours($thread['hours_ago'] + 6),
                'last_message_at' => now()->subHours($thread['hours_ago']),
                'last_inbound_at' => now()->subHours($thread['hours_ago']),
                'resolved_at' => $thread['status'] === ConversationStatus::Resolved ? now()->subHours(max(1, $thread['hours_ago'] - 2)) : null,
                'snoozed_until' => $thread['status'] === ConversationStatus::Snoozed ? now()->addDays(2) : null,
                'created_at' => now()->subHours($thread['hours_ago'] + 6),
                'updated_at' => now()->subHours($thread['hours_ago']),
            ]);

            $sla->apply($conversation);

            foreach ($thread['messages'] as $offset => $message) {
                Message::create([
                    'conversation_id' => $conversation->id,
                    'direction' => $message['direction'],
                    'author_type' => $message['direction'] === MessageDirection::Inbound ? MessageAuthor::Contact : MessageAuthor::Agent,
                    'user_id' => $message['direction'] === MessageDirection::Inbound ? null : ($agents[$message['agent'] ?? 'ahmed@sanad.test']?->id),
                    'contact_id' => $message['direction'] === MessageDirection::Inbound ? $contact->id : null,
                    'body' => $message['body'],
                    'channel' => $thread['channel']->value,
                    'external_id' => 'seed-'.$index.'-'.$offset,
                    'sent_at' => now()->subHours($thread['hours_ago'] + (count($thread['messages']) - $offset - 1) * 2),
                ]);
            }

            if (isset($thread['replied_at_hours'])) {
                $conversation->forceFill([
                    'first_response_at' => now()->subHours($thread['replied_at_hours']),
                ])->save();
            }

            foreach ($thread['tags'] ?? [] as $tagName) {
                if (isset($tags[$tagName])) {
                    $conversation->tags()->syncWithoutDetaching([$tags[$tagName]]);
                }
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function threads(): array
    {
        return [
            [
                'contact' => 'عبير محمد', 'email' => 'abeer.mohamed@example.com', 'phone' => '01001234567',
                'subject' => 'استفسار عن موعد توصيل طلب رقم NS10234567',
                'channel' => Channel::Email, 'status' => ConversationStatus::Open, 'priority' => Priority::Normal,
                'agent' => null, 'hours_ago' => 30, 'tags' => ['دفع عند الاستلام'],
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "مساء الخير،\nعملت طلب غسالة يوم الأحد ورقمه NS10234567 ومكتوب إن التوصيل من يوم ليومين. أنا في سموحة بالإسكندرية ومحتاج أعرف الشحنة فين بالظبط لأني مسافر الخميس.\nشكراً."],
                ],
            ],
            [
                'contact' => 'مصطفى كامل', 'email' => 'mostafa.kamel@example.com', 'phone' => '01122334455',
                'subject' => 'الغسالة وصلت مكسورة',
                'channel' => Channel::WebForm, 'status' => ConversationStatus::Open, 'priority' => Priority::Urgent,
                'agent' => null, 'hours_ago' => 20, 'tags' => ['شكوى'],
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "الغسالة وصلت امبارح والزجاج الأمامي مكسور. المندوب مشي بسرعة وأنا دفعت. معايا صور للكرتونة من برة ومن جوة.\nمحتاج استبدال فوري."],
                ],
            ],
            [
                'contact' => 'هشام الشاذلي', 'email' => 'h.shazly@nile-supplies.com', 'phone' => '01233445566',
                'company' => 'شركة النيل للتوريدات',
                'subject' => 'مطلوب فاتورة ضريبية للطلب 4412',
                'channel' => Channel::Email, 'status' => ConversationStatus::Pending, 'priority' => Priority::Normal,
                'agent' => 'mariam@sanad.test', 'hours_ago' => 52, 'replied_at_hours' => 49, 'tags' => ['فاتورة'],
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "من فضلكم فاتورة ضريبية للطلب 4412 باسم الشركة، الرقم الضريبي ٥٤٢-١٢٣-٤٥٦. محتاجينها قبل نهاية الشهر للإقرار."],
                    ['direction' => MessageDirection::Outbound, 'agent' => 'mariam@sanad.test', 'body' => "أهلاً أستاذ هشام،\n\nسجلت طلب الفاتورة بالبيانات اللي بعتّها. الفاتورة الضريبية بتصدر خلال يوم عمل وتوصل على بريد الشركة المسجل في الطلب.\n\nلو محتاج نسخة ورقية مختومة، أقدر أجهزها للاستلام من الفرع."],
                ],
            ],
            [
                'contact' => 'هبة سعيد', 'email' => 'heba.saeed@example.com', 'phone' => '01099887766',
                'subject' => 'سؤال عن التقسيط ١٢ شهر',
                'channel' => Channel::Email, 'status' => ConversationStatus::Resolved, 'priority' => Priority::Normal,
                'agent' => 'ahmed@sanad.test', 'hours_ago' => 96, 'replied_at_hours' => 94,
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "الثلاجة سعرها ٣٢ ألف. ينفع أقسطها ١٢ شهر بدون فوائد على بطاقة بنك مصر؟"],
                    ['direction' => MessageDirection::Outbound, 'agent' => 'ahmed@sanad.test', 'body' => "أهلاً هبة،\n\nالتقسيط بدون فوائد متاح على البطاقات الائتمانية من بنوك مختارة لمدة ٦ أو ١٢ شهر للطلبات من ٥٬٠٠٠ جنيه وأكثر، والخيار بيظهر في صفحة الدفع بعد إدخال البطاقة.\n\nلو البنك رفض العملية، جرّبي مبلغ أقل أو بطاقة تانية، لأن الرفض بيتم من البنك وليس من المتجر."],
                ],
            ],
            [
                'contact' => 'كريم عبد العزيز', 'email' => 'karim.abdelaziz@example.com', 'phone' => '01277889900',
                'subject' => 'تكييف ١.٥ حصان — استفسار عن التركيب',
                'channel' => Channel::WebForm, 'status' => ConversationStatus::Open, 'priority' => Priority::High,
                'agent' => 'ahmed@sanad.test', 'hours_ago' => 8, 'tags' => ['تركيب'],
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "هشتري تكييف ١.٥ حصان. التركيب مجاني ولا بفلوس؟ والمواسير القديمة اللي عندي ينفع تستخدم؟"],
                ],
            ],
            [
                'contact' => 'نورهان علي', 'email' => 'nourhan.ali@example.com', 'phone' => '01555667788',
                'subject' => 'استبدال مكنسة كهربائية',
                'channel' => Channel::Email, 'status' => ConversationStatus::Snoozed, 'priority' => Priority::Normal,
                'agent' => 'mariam@sanad.test', 'hours_ago' => 120, 'replied_at_hours' => 118, 'tags' => ['استبدال'],
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "المكنسة اشتريتها يوم ٢٨ ومش عاجبني قوة الشفط. ينفع أستبدلها بموديل أعلى وأدفع الفرق؟"],
                    ['direction' => MessageDirection::Outbound, 'agent' => 'mariam@sanad.test', 'body' => "أهلاً نورهان،\n\nالاستبدال متاح خلال ١٤ يوم من الاستلام بشرط أن الجهاز بحالته الأصلية وبكامل ملحقاته والتغليف. لو الموديل الأعلى متوفر، ينفع تدفعي الفرق.\n\nهجهز لك طلب الاستبدال وأرجع لك برقم المتابعة."],
                ],
            ],
            [
                'contact' => 'سيد إبراهيم', 'email' => 'sayyed.ibrahim@example.com', 'phone' => '01066554433',
                'subject' => 'قطعة غيار فلتر تكييف',
                'channel' => Channel::Email, 'status' => ConversationStatus::Open, 'priority' => Priority::Low,
                'agent' => null, 'hours_ago' => 60, 'tags' => ['ضمان'],
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "محتاج فلتر لتكييف موديل AS-18 اللي اشتريته من سنة. متوفر ولا لازم طلب؟"],
                ],
            ],
            [
                'contact' => 'منى رشدي', 'email' => 'mona.roshdy@example.com', 'phone' => '01144332211',
                'subject' => 'تأخير شحنة ٥ أيام',
                'channel' => Channel::Email, 'status' => ConversationStatus::Open, 'priority' => Priority::High,
                'agent' => 'ahmed@sanad.test', 'hours_ago' => 44, 'replied_at_hours' => 40, 'tags' => ['شكوى'],
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "الشحنة متأخرة ٥ أيام عن الميعاد المكتوب. آخر تحديث من ٣ أيام. أنا في طنطا والطلب دفعته بالبطاقة."],
                    ['direction' => MessageDirection::Outbound, 'agent' => 'ahmed@sanad.test', 'body' => "أهلاً منى،\n\nفتحت تحقيق مع شركة الشحن على الشحنة وهرد عليك خلال ٢٤ ساعة بالنتيجة. لو الشحنة اتأخرت أكتر من كده، عندك الحق تطلبي إلغاء واسترداد كامل."],
                    ['direction' => MessageDirection::Inbound, 'body' => "تمام، بس محتاجة رد النهاردة لأني مسافرة بكرة."],
                ],
            ],
            [
                'contact' => 'Omar Sherif', 'email' => 'omar.sherif@example.com', 'phone' => '01211223344', 'locale' => 'en',
                'subject' => 'Delivery to Marsa Matrouh?',
                'channel' => Channel::WebForm, 'status' => ConversationStatus::Open, 'priority' => Priority::Normal,
                'agent' => null, 'hours_ago' => 6, 'locale' => 'en',
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "Hi, do you deliver a 16kg washing machine to Marsa Matrouh? And how long would it take? I need it before the weekend."],
                ],
            ],
            [
                'contact' => 'شركة الدلتا للمقاولات', 'email' => 'procurement@delta-contracting.com', 'phone' => '0225556677',
                'company' => 'شركة الدلتا للمقاولات',
                'subject' => 'طلب عرض سعر ٢٠ تكييف لمشروع',
                'channel' => Channel::Email, 'status' => ConversationStatus::Open, 'priority' => Priority::High,
                'agent' => 'youssef@sanad.test', 'hours_ago' => 14, 'replied_at_hours' => 12,
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "محتاجين عرض سعر لـ ٢٠ تكييف ١.٥ حصان لمشروع في العاصمة الإدارية، مع التركيب. عندنا سجل تجاري وبطاقة ضريبية."],
                    ['direction' => MessageDirection::Outbound, 'agent' => 'youssef@sanad.test', 'body' => "Good morning,\n\nThank you for the request. Orders of this size fall under our corporate terms: 10 units or more, with a discount between 5% and 12% depending on the model, quoted formally and valid for 14 days. Delivery is to one agreed address and installation is handled by a dedicated team.\n\nPlease send the commercial register and tax card so I can issue the quotation."],
                ],
            ],
            [
                'contact' => 'إيمان فؤاد', 'email' => 'iman.fouad@example.com', 'phone' => '01000112233',
                'subject' => 'الضمان خلص ولا لسه؟',
                'channel' => Channel::Email, 'status' => ConversationStatus::Resolved, 'priority' => Priority::Normal,
                'agent' => 'mariam@sanad.test', 'hours_ago' => 150, 'replied_at_hours' => 147, 'tags' => ['ضمان'],
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "اشتريت غسالة من سنة و٨ شهور. الضمان لسه ساري؟ والموتور؟"],
                    ['direction' => MessageDirection::Outbound, 'agent' => 'mariam@sanad.test', 'body' => "أهلاً إيمان،\n\nالأجهزة الكبيرة عندنا بضمان سنتين على الجهاز وخمس سنوات على الموتور، والضمان يبدأ من تاريخ الفاتورة. يعني غسالتك لسه في الضمان.\n\nلو الفاتورة مش موجودة، رقم الموبايل المسجل في الطلب يكفي للبحث."],
                ],
            ],
            [
                'contact' => 'طارق منير', 'email' => 'tarek.mounir@example.com', 'phone' => '01566778899',
                'subject' => 'البطاقة اترفضت مرتين',
                'channel' => Channel::WebForm, 'status' => ConversationStatus::Pending, 'priority' => Priority::Normal,
                'agent' => 'ahmed@sanad.test', 'hours_ago' => 26, 'replied_at_hours' => 25,
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "حاولت أدفع بالبطاقة مرتين والبنك رفض. الفلوس اتخصمت ولا لأ؟"],
                    ['direction' => MessageDirection::Outbound, 'agent' => 'ahmed@sanad.test', 'body' => "أهلاً طارق،\n\nالرفض بيتم من البنك وليس من المتجر. المبلغ المحتجز بيرجع حسب سياسة البنك، وعادة من ٣ إلى ٧ أيام عمل. لو المبلغ مش رجع بعد المدة دي، ابعت لنا كشف بالعمليتين وهنساعدك في المتابعة مع البنك."],
                ],
            ],
            [
                'contact' => 'داليا حسن', 'email' => 'dalia.hassan@example.com', 'phone' => '01288990011',
                'subject' => 'استلام من فرع سموحة',
                'channel' => Channel::WebForm, 'status' => ConversationStatus::Resolved, 'priority' => Priority::Low,
                'agent' => 'ahmed@sanad.test', 'hours_ago' => 200, 'replied_at_hours' => 198,
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "ممكن أستلم الطلب من فرع سموحة النهاردة؟"],
                    ['direction' => MessageDirection::Outbound, 'agent' => 'ahmed@sanad.test', 'body' => "أهلاً داليا،\n\nالاستلام من الفرع متاح، والطلب بيكون جاهز خلال ٣ ساعات عمل. محتاجين رقم الطلب وبطاقة الرقم القومي وقت الاستلام. فرع سموحة مفتوح من ١٠ صباحاً إلى ٩ مساءً."],
                ],
            ],
            [
                'contact' => 'أحمد سمير', 'email' => 'ahmed.samir@example.com', 'phone' => '01077665544',
                'subject' => 'شكوى من تأخر الرد على رسالتي',
                'channel' => Channel::Email, 'status' => ConversationStatus::Open, 'priority' => Priority::High,
                'agent' => null, 'hours_ago' => 3, 'tags' => ['شكوى'],
                'messages' => [
                    ['direction' => MessageDirection::Inbound, 'body' => "بعت رسالة يوم السبت ومحدش رد عليّ لحد النهاردة. ده مش أول مرة. محتاج أعرف فيه إيه."],
                ],
            ],
        ];
    }
}
