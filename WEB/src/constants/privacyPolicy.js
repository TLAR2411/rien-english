/*
 * Privacy policy text (T42), in English and Khmer — shown by pages/privacy.vue.
 * Change the text here and the date below. Have it checked before launch.
 * {email} is replaced by VITE_CONTACT_EMAIL (WEB/.env); the site name comes from utils/brand.js.
 */
import { APP_NAME } from "@/utils/brand";

export const PRIVACY_UPDATED = "2026-12-04";

export const PRIVACY_POLICY = {
  en: {
    title: "Privacy policy",
    intro:
      `${APP_NAME} is a website to learn English. This page tells you what information we keep about you, why we keep it, and what you can ask us to do with it.`,
    sections: [
      {
        title: "What we keep",
        items: [
          "Your account: your name in English and Khmer, your email, and your password (we keep it encrypted — nobody can read it, not even us).",
          "Your learning: your level, the lessons you finished, your quiz answers and scores, your placement test result, your badges and certificates.",
          "What you send us: your writing for writing lessons and the mistakes you report.",
          "Your settings: the screen language you chose (Khmer or English).",
          "Technical information: your internet address (IP) and browser, kept in our logs to keep the website safe.",
        ],
      },
      {
        title: "Why we keep it",
        items: [
          "To run your account and let you log in.",
          "To save your progress and show your scores, streak and certificates.",
          "So a teacher can read your writing and give you feedback.",
          "To stop spam and attacks, and to fix problems.",
          "To make our lessons better.",
        ],
      },
      {
        title: "AI writing check",
        paragraphs: [
          "When the AI writing check is turned on, the text of your writing is sent to Anthropic (the company that makes the Claude AI) to get a first score and corrections. We send only the text and the writing task — never your name or email. A teacher always gives the final score.",
        ],
      },
      {
        title: "Who can see it",
        items: [
          "You can see your own progress, scores and writing.",
          "Our teachers and admins can see your progress, scores and writing, to help you learn.",
          "We never sell your information and we never show it to advertisers.",
          "We use a few services to run the website (web hosting, email to reset your password, and the AI writing check). They use your information only to do that work for us.",
        ],
      },
      {
        title: "Cookies and browser storage",
        paragraphs: [
          "We keep your login and your language in your browser, so you stay logged in. We do not use advertising cookies.",
        ],
      },
      {
        title: "How long we keep it",
        items: [
          "Your account and learning: as long as your account is open.",
          "Logs and backups: about 14 days, then they are deleted.",
        ],
      },
      {
        title: "Your choices",
        paragraphs: [
          "You can ask us to show you, change or delete your information, or to close your account. Write to us and we will answer as soon as we can.",
          "Children under 13 should use this website with a parent's permission.",
        ],
      },
      {
        title: "Changes to this page",
        paragraphs: ["If we change this page, we will update the date below."],
      },
    ],
    contact: "Questions? Write to us: {email}",
    updated: "Last updated: {date}",
  },

  km: {
    title: "គោលការណ៍ឯកជនភាព",
    intro:
      `${APP_NAME} គឺជាគេហទំព័រសម្រាប់រៀនភាសាអង់គ្លេស។ ទំព័រនេះប្រាប់អ្នកថា តើយើងរក្សាទុកព័ត៌មានអ្វីខ្លះអំពីអ្នក ហេតុអ្វីយើងរក្សាទុក និងអ្វីដែលអ្នកអាចស្នើឱ្យយើងធ្វើជាមួយវា។`,
    sections: [
      {
        title: "អ្វីដែលយើងរក្សាទុក",
        items: [
          "គណនីរបស់អ្នក៖ ឈ្មោះជាភាសាអង់គ្លេស និងខ្មែរ អ៊ីមែល និងពាក្យសម្ងាត់ (យើងរក្សាទុកដោយអ៊ិនគ្រីប — គ្មាននរណាអាចអានបានទេ សូម្បីតែយើង)។",
          "ការរៀនរបស់អ្នក៖ កម្រិតរបស់អ្នក មេរៀនដែលបានរៀនចប់ ចម្លើយ និងពិន្ទុតេស្ត លទ្ធផលតេស្តកំណត់កម្រិត ផ្លាកសញ្ញា និងវិញ្ញាបនបត្រ។",
          "អ្វីដែលអ្នកផ្ញើមកយើង៖ ការសរសេររបស់អ្នកសម្រាប់មេរៀនសរសេរ និងកំហុសដែលអ្នករាយការណ៍។",
          "ការកំណត់របស់អ្នក៖ ភាសាអេក្រង់ដែលអ្នកបានជ្រើសរើស (ខ្មែរ ឬអង់គ្លេស)។",
          "ព័ត៌មានបច្ចេកទេស៖ អាសយដ្ឋានអ៊ីនធឺណិត (IP) និងកម្មវិធីរុករករបស់អ្នក ដែលរក្សាទុកក្នុងកំណត់ហេតុ ដើម្បីការពារសុវត្ថិភាពគេហទំព័រ។",
        ],
      },
      {
        title: "ហេតុអ្វីយើងរក្សាទុក",
        items: [
          "ដើម្បីដំណើរការគណនីរបស់អ្នក និងឱ្យអ្នកអាចចូលប្រព័ន្ធបាន។",
          "ដើម្បីរក្សាទុកការរីកចម្រើនរបស់អ្នក និងបង្ហាញពិន្ទុ ថ្ងៃរៀនជាប់គ្នា និងវិញ្ញាបនបត្រ។",
          "ដើម្បីឱ្យគ្រូអាចអានការសរសេររបស់អ្នក និងផ្តល់មតិយោបល់។",
          "ដើម្បីការពារសារឥតបានការ (spam) និងការវាយប្រហារ និងដើម្បីជួសជុលបញ្ហា។",
          "ដើម្បីធ្វើឱ្យមេរៀនរបស់យើងកាន់តែល្អ។",
        ],
      },
      {
        title: "ការពិនិត្យការសរសេរដោយ AI",
        paragraphs: [
          "នៅពេលការពិនិត្យការសរសេរដោយ AI ត្រូវបានបើក អត្ថបទដែលអ្នកសរសេរនឹងត្រូវផ្ញើទៅ Anthropic (ក្រុមហ៊ុនដែលបង្កើត Claude AI) ដើម្បីទទួលបានពិន្ទុដំបូង និងការកែតម្រូវ។ យើងផ្ញើតែអត្ថបទ និងប្រធានបទសរសេរប៉ុណ្ណោះ — មិនដែលផ្ញើឈ្មោះ ឬអ៊ីមែលរបស់អ្នកទេ។ គ្រូជាអ្នកផ្តល់ពិន្ទុចុងក្រោយជានិច្ច។",
        ],
      },
      {
        title: "អ្នកណាអាចមើលឃើញ",
        items: [
          "អ្នកអាចមើលការរីកចម្រើន ពិន្ទុ និងការសរសេររបស់អ្នកផ្ទាល់។",
          "គ្រូ និងអ្នកគ្រប់គ្រងរបស់យើងអាចមើលការរីកចម្រើន ពិន្ទុ និងការសរសេររបស់អ្នក ដើម្បីជួយអ្នករៀន។",
          "យើងមិនដែលលក់ព័ត៌មានរបស់អ្នក ហើយមិនដែលបង្ហាញវាដល់អ្នកផ្សាយពាណិជ្ជកម្មទេ។",
          "យើងប្រើសេវាមួយចំនួនដើម្បីដំណើរការគេហទំព័រ (ម៉ាស៊ីនបម្រើ អ៊ីមែលសម្រាប់កំណត់ពាក្យសម្ងាត់ឡើងវិញ និងការពិនិត្យការសរសេរដោយ AI)។ ពួកគេប្រើព័ត៌មានរបស់អ្នក តែដើម្បីធ្វើការងារនោះឱ្យយើងប៉ុណ្ណោះ។",
        ],
      },
      {
        title: "ខូគី និងការរក្សាទុកក្នុងកម្មវិធីរុករក",
        paragraphs: [
          "យើងរក្សាទុកការចូលប្រព័ន្ធ និងភាសារបស់អ្នកក្នុងកម្មវិធីរុករករបស់អ្នក ដើម្បីឱ្យអ្នកនៅតែចូលប្រព័ន្ធ។ យើងមិនប្រើខូគីសម្រាប់ការផ្សាយពាណិជ្ជកម្មទេ។",
        ],
      },
      {
        title: "រយៈពេលដែលយើងរក្សាទុក",
        items: [
          "គណនី និងការរៀនរបស់អ្នក៖ ដរាបណាគណនីរបស់អ្នកនៅបើក។",
          "កំណត់ហេតុ និងការបម្រុងទុក៖ ប្រហែល ១៤ ថ្ងៃ បន្ទាប់មកត្រូវបានលុប។",
        ],
      },
      {
        title: "ជម្រើសរបស់អ្នក",
        paragraphs: [
          "អ្នកអាចស្នើឱ្យយើងបង្ហាញ កែប្រែ ឬលុបព័ត៌មានរបស់អ្នក ឬបិទគណនីរបស់អ្នក។ សូមសរសេរមកយើង ហើយយើងនឹងឆ្លើយតបឱ្យបានឆាប់តាមដែលអាចធ្វើបាន។",
          "កុមារអាយុក្រោម ១៣ ឆ្នាំ គួរប្រើគេហទំព័រនេះដោយមានការអនុញ្ញាតពីឪពុកម្តាយ។",
        ],
      },
      {
        title: "ការផ្លាស់ប្តូរទំព័រនេះ",
        paragraphs: ["ប្រសិនបើយើងផ្លាស់ប្តូរទំព័រនេះ យើងនឹងធ្វើបច្ចុប្បន្នភាពកាលបរិច្ឆេទខាងក្រោម។"],
      },
    ],
    contact: "មានសំណួរ? សូមសរសេរមកយើង៖ {email}",
    updated: "ធ្វើបច្ចុប្បន្នភាពចុងក្រោយ៖ {date}",
  },
};
