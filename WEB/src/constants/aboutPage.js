/*
 * "About" page text (pages/about.vue), in English and Khmer — who made the site.
 * The site name comes from WEB/.env (utils/brand.js).
 * Taken from the owner's CV. Change the text here; the page follows the screen language.
 * Phone number, home address and CV references are left out on purpose (public page).
 */
import photo from "@/assets/images/about/teang-tela.jpg";
import { APP_NAME } from "@/utils/brand";

export const ABOUT_PERSON = {
  name: "Teang Tela",
  photo,
  email: "telateang@gmail.com",
  portfolio: "https://teangtela.vercel.app/",
  skills: ["Vue.js", "Vuetify", "Tailwind CSS", "PHP", "Laravel", "MySQL", "PostgreSQL", "REST API", "Git"],
};

export const ABOUT_PAGE = {
  en: {
    title: `Who made ${APP_NAME}`,
    role: "Web Developer · Battambang, Cambodia",
    intro:
      `Hi, I'm Teang Tela. I designed and built ${APP_NAME} — the lessons, the quizzes and the whole website — to help Cambodian students learn English, from hello to fluent.`,
    sections: {
      why: "Why I built it",
      me: "About me",
      work: "Work",
      education: "Education",
      skills: "Skills",
      contact: "Contact",
    },
    why: `Many students in Cambodia want to learn English, but it is hard to find simple lessons in Khmer and English together. ${APP_NAME} explains every lesson in both languages, checks your answers at once, and shows how you are doing.`,
    me: "I build and look after web applications with PHP, Laravel, MySQL and Vue.js. I enjoy solving problems, learning new technologies, and making systems that make daily work easier.",
    work: [
      {
        dates: "2025 – now",
        role: "Full Stack Web Developer",
        place: "Dewey International Co., Ltd.",
        text: "I build and look after a school management system.",
      },
      {
        dates: "Jan 2025 – Mar 2025",
        role: "Full Stack Web Developer (volunteer)",
        place: "National University of Battambang",
        text: "I built a library management system with Vue.js, Laravel and MySQL.",
      },
      {
        dates: "Jul 2024 – Nov 2024",
        role: "Frontend Developer (internship)",
        place: "Rabbit Technology, Battambang",
        text: "I learned to build user interfaces for web applications.",
      },
    ],
    education: [
      { dates: "2022 – 2026", title: "Bachelor of Information Technology", place: "National University of Battambang" },
      { dates: "2019 – 2022", title: "High school diploma", place: "Samdach Ouv High School" },
    ],
    email: "Email",
    portfolio: "Portfolio",
  },
  km: {
    title: `អ្នកបង្កើត ${APP_NAME}`,
    role: "អ្នកអភិវឌ្ឍន៍គេហទំព័រ · បាត់ដំបង កម្ពុជា",
    intro:
      `សួស្តី ខ្ញុំឈ្មោះ Teang Tela។ ខ្ញុំបានរចនា និងបង្កើត ${APP_NAME} — មេរៀន លំហាត់ និងគេហទំព័រទាំងមូល — ដើម្បីជួយសិស្សកម្ពុជារៀនភាសាអង់គ្លេស ពី «Hello» រហូតដល់និយាយស្ទាត់។`,
    sections: {
      why: "ហេតុអ្វីខ្ញុំបង្កើតវា",
      me: "អំពីខ្ញុំ",
      work: "បទពិសោធន៍ការងារ",
      education: "ការសិក្សា",
      skills: "ជំនាញ",
      contact: "ទំនាក់ទំនង",
    },
    why: `សិស្សជាច្រើននៅកម្ពុជាចង់រៀនភាសាអង់គ្លេស ប៉ុន្តែពិបាករកមេរៀនងាយៗ ដែលពន្យល់ជាភាសាខ្មែរ និងអង់គ្លេសរួមគ្នា។ ${APP_NAME} ពន្យល់មេរៀននីមួយៗជាពីរភាសា ពិនិត្យចម្លើយរបស់អ្នកភ្លាមៗ និងបង្ហាញការរីកចម្រើនរបស់អ្នក។`,
    me: "ខ្ញុំបង្កើត និងថែទាំកម្មវិធីគេហទំព័រ ដោយប្រើ PHP, Laravel, MySQL និង Vue.js។ ខ្ញុំចូលចិត្តដោះស្រាយបញ្ហា រៀនបច្ចេកវិទ្យាថ្មីៗ និងបង្កើតប្រព័ន្ធដែលធ្វើឱ្យការងារប្រចាំថ្ងៃកាន់តែងាយស្រួល។",
    work: [
      {
        dates: "2025 – បច្ចុប្បន្ន",
        role: "Full Stack Web Developer",
        place: "Dewey International Co., Ltd.",
        text: "ខ្ញុំបង្កើត និងថែទាំប្រព័ន្ធគ្រប់គ្រងសាលារៀន។",
      },
      {
        dates: "មករា 2025 – មីនា 2025",
        role: "Full Stack Web Developer (ស្ម័គ្រចិត្ត)",
        place: "សាកលវិទ្យាល័យជាតិបាត់ដំបង",
        text: "ខ្ញុំបានបង្កើតប្រព័ន្ធគ្រប់គ្រងបណ្ណាល័យ ដោយប្រើ Vue.js, Laravel និង MySQL។",
      },
      {
        dates: "កក្កដា 2024 – វិច្ឆិកា 2024",
        role: "Frontend Developer (កម្មសិក្សា)",
        place: "Rabbit Technology, បាត់ដំបង",
        text: "ខ្ញុំបានរៀនបង្កើតផ្ទៃប្រើប្រាស់ (user interface) សម្រាប់កម្មវិធីគេហទំព័រ។",
      },
    ],
    education: [
      { dates: "2022 – 2026", title: "បរិញ្ញាបត្រ ផ្នែកព័ត៌មានវិទ្យា", place: "សាកលវិទ្យាល័យជាតិបាត់ដំបង" },
      { dates: "2019 – 2022", title: "សញ្ញាបត្រមធ្យមសិក្សាទុតិយភូមិ", place: "Samdach Ouv High School" },
    ],
    email: "អ៊ីមែល",
    portfolio: "ស្នាដៃ (Portfolio)",
  },
};
