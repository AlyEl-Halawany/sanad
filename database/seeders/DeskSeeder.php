<?php

namespace Database\Seeders;

use App\Models\CannedReply;
use App\Models\SlaPolicy;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DeskSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make((string) config('sanad.demo.password'));

        $team = [
            ['name' => 'سارة منصور', 'email' => 'sara@sanad.test', 'role' => 'admin', 'job_title' => 'مديرة خدمة العملاء', 'avatar_color' => '#8a5a3b', 'locale' => 'ar'],
            ['name' => 'أحمد فتحي', 'email' => 'ahmed@sanad.test', 'role' => 'agent', 'job_title' => 'أخصائي دعم', 'avatar_color' => '#4f6b52', 'locale' => 'ar'],
            ['name' => 'مريم عبد الله', 'email' => 'mariam@sanad.test', 'role' => 'agent', 'job_title' => 'أخصائية دعم', 'avatar_color' => '#7b5c86', 'locale' => 'ar'],
            ['name' => 'Youssef Hassan', 'email' => 'youssef@sanad.test', 'role' => 'supervisor', 'job_title' => 'Team lead', 'avatar_color' => '#3f5f7a', 'locale' => 'en'],
        ];

        foreach ($team as $member) {
            User::query()->updateOrCreate(
                ['email' => $member['email']],
                $member + ['password' => $password, 'is_active' => true],
            );
        }

        $policies = [
            [
                'name' => 'عاجلة',
                'description' => 'شكاوى ومنتجات تالفة — أول رد نصف ساعة',
                'first_response_minutes' => 30,
                'resolution_minutes' => 240,
                'priority' => 'urgent',
                'is_default' => false,
            ],
            [
                'name' => 'قياسية',
                'description' => 'استفسارات الطلبات والضمان — أول رد ساعتان',
                'first_response_minutes' => 120,
                'resolution_minutes' => 1440,
                'priority' => null,
                'is_default' => true,
            ],
            [
                'name' => 'منخفضة',
                'description' => 'طلبات غير عاجلة وقطع غيار',
                'first_response_minutes' => 480,
                'resolution_minutes' => 4320,
                'priority' => 'low',
                'is_default' => false,
            ],
        ];

        foreach ($policies as $policy) {
            SlaPolicy::query()->updateOrCreate(
                ['name' => $policy['name']],
                $policy + ['business_hours_only' => true, 'escalation_grace_minutes' => 15],
            );
        }

        $tags = [
            ['name' => 'دفع عند الاستلام', 'color' => '#4f6b52'],
            ['name' => 'ضمان', 'color' => '#3f5f7a'],
            ['name' => 'استبدال', 'color' => '#a8792a'],
            ['name' => 'تركيب', 'color' => '#7b5c86'],
            ['name' => 'شكوى', 'color' => '#96382a'],
            ['name' => 'فاتورة', 'color' => '#6f6459'],
        ];

        foreach ($tags as $tag) {
            Tag::query()->updateOrCreate(['name' => $tag['name']], $tag);
        }

        $canned = [
            [
                'title' => 'تأكيد استلام الطلب',
                'shortcut' => '/received',
                'body_ar' => "أهلاً بك،\n\nوصلنا طلبك وهو الآن قيد التجهيز. هيوصلك إشعار على نفس الرقم أول ما الشحنة تخرج من المخزن.\n\nلو محتاج تعديل في العنوان، رد على الرسالة دي قبل خروج الشحنة.",
                'body_en' => "Hello,\n\nWe have your order and it is being prepared. You will get a notification on the same number as soon as it leaves the warehouse.\n\nIf you need to change the address, reply before it ships.",
            ],
            [
                'title' => 'مواعيد التوصيل',
                'shortcut' => '/delivery',
                'body_ar' => "أهلاً بك،\n\nالتوصيل داخل القاهرة والجيزة من يوم إلى يومين عمل، وباقي المحافظات من يومين إلى أربعة أيام عمل. الأحد إلى الخميس من ٩ صباحاً إلى ٥ مساءً.\n\nتحب أراجع لك ميعاد شحنتك بالتحديد؟",
                'body_en' => "Hello,\n\nDelivery inside Cairo and Giza takes one to two working days, other governorates two to four working days, Sunday to Thursday 09:00-17:00.\n\nWould you like me to check the exact date for your shipment?",
            ],
            [
                'title' => 'طلب بيانات الفاتورة',
                'shortcut' => '/invoice',
                'body_ar' => "أهلاً بك،\n\nأرسل لنا الاسم بالكامل ورقم البطاقة الضريبية أو الرقم القومي، وهنطلع لك فاتورة ضريبية بالطلب.\n\nالفاتورة بتوصلك على نفس البريد خلال يوم عمل.",
                'body_en' => "Hello,\n\nSend us the full name and the tax registration number, and we will issue a tax invoice for the order. It reaches the same email within one working day.",
            ],
            [
                'title' => 'تحويل لفرع الصيانة',
                'shortcut' => '/service',
                'body_ar' => "أهلاً بك،\n\nسجلت طلبك وهيتواصل معاك فريق الصيانة خلال ٢٤ ساعة عمل لتحديد ميعاد الزيارة.\n\nرقم المتابعة بتاعك هيوصلك في رسالة.",
                'body_en' => "Hello,\n\nI have logged your request and the service team will contact you within 24 working hours to schedule the visit.\n\nYour reference follows in a separate message.",
            ],
        ];

        foreach ($canned as $reply) {
            CannedReply::query()->updateOrCreate(['shortcut' => $reply['shortcut']], $reply);
        }
    }
}
