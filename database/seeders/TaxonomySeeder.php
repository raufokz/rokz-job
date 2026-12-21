<?php

namespace Database\Seeders;

use App\Models\ArticleCategory;
use App\Models\City;
use App\Models\Country;
use App\Models\EducationLevel;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Models\Language;
use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TaxonomySeeder extends Seeder
{
    public function run(): void
    {
        // 1. Job Categories (15 Real Ones)
        $categories = [
            ['name' => 'Software & Technology', 'icon' => 'code-bracket', 'is_featured' => true],
            ['name' => 'Data Science & AI', 'icon' => 'cpu-chip', 'is_featured' => true],
            ['name' => 'Design & Creative', 'icon' => 'paint-brush', 'is_featured' => true],
            ['name' => 'Marketing & Sales', 'icon' => 'chart-bar', 'is_featured' => true],
            ['name' => 'Product & Project Management', 'icon' => 'briefcase', 'is_featured' => true],
            ['name' => 'Customer Support & Success', 'icon' => 'chat-bubble-left-right', 'is_featured' => false],
            ['name' => 'Finance & Accounting', 'icon' => 'banknotes', 'is_featured' => false],
            ['name' => 'HR & Recruiting', 'icon' => 'user-group', 'is_featured' => false],
            ['name' => 'Engineering & Architecture', 'icon' => 'wrench-screwdriver', 'is_featured' => false],
            ['name' => 'Healthcare & Medical', 'icon' => 'heart', 'is_featured' => false],
            ['name' => 'Education & Teaching', 'icon' => 'academic-cap', 'is_featured' => false],
            ['name' => 'Legal & Compliance', 'icon' => 'scale', 'is_featured' => false],
            ['name' => 'Operations & Logistics', 'icon' => 'truck', 'is_featured' => false],
            ['name' => 'Hospitality & Tourism', 'icon' => 'building-office', 'is_featured' => false],
            ['name' => 'Media & Content Writing', 'icon' => 'pencil-square', 'is_featured' => false],
        ];

        foreach ($categories as $index => $cat) {
            JobCategory::updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'icon' => $cat['icon'],
                    'is_featured' => $cat['is_featured'],
                    'sort_order' => $index + 1,
                ]
            );
        }

        // 2. Job Types
        $types = [
            'Full-Time',
            'Part-Time',
            'Contract',
            'Freelance',
            'Internship',
            'Temporary',
        ];

        foreach ($types as $type) {
            JobType::updateOrCreate(
                ['slug' => Str::slug($type)],
                ['name' => $type]
            );
        }

        // 3. Experience Levels
        $expLevels = [
            ['name' => 'Fresh / Entry Level', 'min_years' => 0, 'max_years' => 2],
            ['name' => 'Mid Level', 'min_years' => 2, 'max_years' => 5],
            ['name' => 'Senior Level', 'min_years' => 5, 'max_years' => 8],
            ['name' => 'Lead / Principal', 'min_years' => 8, 'max_years' => 12],
            ['name' => 'Executive / Director', 'min_years' => 12, 'max_years' => null],
        ];

        foreach ($expLevels as $level) {
            ExperienceLevel::updateOrCreate(
                ['slug' => Str::slug($level['name'])],
                [
                    'name' => $level['name'],
                    'min_years' => $level['min_years'],
                    'max_years' => $level['max_years'],
                ]
            );
        }

        // 4. Education Levels
        $eduLevels = [
            ['name' => 'Matriculation / O-Level', 'rank' => 1],
            ['name' => 'Intermediate / A-Level', 'rank' => 2],
            ['name' => "Bachelor's Degree", 'rank' => 3],
            ['name' => "Master's Degree", 'rank' => 4],
            ['name' => 'Doctorate / Ph.D', 'rank' => 5],
        ];

        foreach ($eduLevels as $edu) {
            EducationLevel::updateOrCreate(
                ['slug' => Str::slug($edu['name'])],
                [
                    'name' => $edu['name'],
                    'rank' => $edu['rank'],
                ]
            );
        }

        // 5. Countries & Top 20 Pakistani Cities
        $pk = Country::updateOrCreate(
            ['iso2' => 'PK'],
            [
                'name' => 'Pakistan',
                'currency' => 'PKR',
                'phone_code' => '+92',
            ]
        );

        $cities = [
            ['name' => 'Karachi', 'lat' => 24.8607, 'lng' => 67.0011],
            ['name' => 'Lahore', 'lat' => 31.5204, 'lng' => 74.3587],
            ['name' => 'Islamabad', 'lat' => 33.6844, 'lng' => 73.0479],
            ['name' => 'Rawalpindi', 'lat' => 33.5651, 'lng' => 73.0169],
            ['name' => 'Faisalabad', 'lat' => 31.4504, 'lng' => 73.1350],
            ['name' => 'Multan', 'lat' => 30.1575, 'lng' => 71.5249],
            ['name' => 'Peshawar', 'lat' => 34.0151, 'lng' => 71.5249],
            ['name' => 'Quetta', 'lat' => 30.1798, 'lng' => 66.9750],
            ['name' => 'Sialkot', 'lat' => 32.4945, 'lng' => 74.5229],
            ['name' => 'Gujranwala', 'lat' => 32.1877, 'lng' => 74.1945],
            ['name' => 'Hyderabad', 'lat' => 25.3960, 'lng' => 68.3578],
            ['name' => 'Sukkur', 'lat' => 27.7052, 'lng' => 68.8574],
            ['name' => 'Bahawalpur', 'lat' => 29.3544, 'lng' => 71.6911],
            ['name' => 'Abbottabad', 'lat' => 34.1688, 'lng' => 73.2215],
            ['name' => 'Sargodha', 'lat' => 32.0836, 'lng' => 72.6711],
            ['name' => 'Gujrat', 'lat' => 32.5742, 'lng' => 74.0754],
            ['name' => 'Mardan', 'lat' => 34.1986, 'lng' => 72.0404],
            ['name' => 'Larkana', 'lat' => 27.5570, 'lng' => 68.2028],
            ['name' => 'Sheikhupura', 'lat' => 31.7167, 'lng' => 73.9850],
            ['name' => 'Sahiwal', 'lat' => 30.6682, 'lng' => 73.1114],
        ];

        foreach ($cities as $city) {
            City::updateOrCreate(
                [
                    'country_id' => $pk->id,
                    'slug' => Str::slug($city['name']),
                ],
                [
                    'name' => $city['name'],
                    'lat' => $city['lat'],
                    'lng' => $city['lng'],
                ]
            );
        }

        // 6. Industries
        $industries = [
            'Information Technology & Services',
            'Financial Services & Fintech',
            'E-Commerce & Retail',
            'Healthcare & Pharmaceuticals',
            'Education & EdTech',
            'Telecommunications',
            'Textile & Garments',
            'Media & Telecommunications',
            'Logistics & Supply Chain',
            'Real Estate & Construction',
        ];

        foreach ($industries as $ind) {
            Industry::updateOrCreate(
                ['slug' => Str::slug($ind)],
                ['name' => $ind]
            );
        }

        // 7. 100 Real Technical & Professional Skills
        $skills = [
            'Laravel', 'PHP', 'Livewire', 'Vue.js', 'React.js', 'Next.js', 'Node.js', 'JavaScript', 'TypeScript', 'Tailwind CSS',
            'Bootstrap', 'Python', 'Django', 'FastAPI', 'Java', 'Spring Boot', 'C#', '.NET Core', 'Flutter', 'React Native',
            'Swift', 'Kotlin', 'Go (Golang)', 'Rust', 'SQL', 'MySQL', 'PostgreSQL', 'MongoDB', 'Redis', 'Elasticsearch',
            'Docker', 'Kubernetes', 'AWS', 'Google Cloud Platform', 'Azure', 'DevOps', 'CI/CD', 'Git', 'GitHub', 'Linux',
            'REST API', 'GraphQL', 'Microservices', 'System Architecture', 'UI/UX Design', 'Figma', 'Adobe XD', 'Photoshop', 'Illustrator', 'Product Design',
            'SEO', 'Digital Marketing', 'Google Ads', 'Meta Ads', 'Content Marketing', 'Copywriting', 'Social Media Marketing', 'Email Marketing', 'Brand Strategy', 'Public Relations',
            'Salesforce', 'B2B Sales', 'Lead Generation', 'Account Management', 'Cold Calling', 'Business Development', 'CRM Management', 'Strategic Planning', 'Agile Methodology', 'Scrum',
            'Jira', 'Product Roadmap', 'Project Management', 'Financial Analysis', 'Accounting', 'QuickBooks', 'Taxation', 'Financial Modeling', 'Auditing', 'Risk Management',
            'HR Management', 'Talent Acquisition', 'Technical Recruiting', 'Employee Engagement', 'Payroll Processing', 'Performance Management', 'Labor Law', 'Data Analysis', 'Power BI', 'Tableau',
            'Excel', 'Machine Learning', 'Deep Learning', 'PyTorch', 'TensorFlow', 'NLP', 'Computer Vision', 'Data Engineering', 'ETL Pipelines', 'Cybersecurity',
        ];

        foreach ($skills as $skill) {
            Skill::updateOrCreate(
                ['slug' => Str::slug($skill)],
                [
                    'name' => $skill,
                    'is_approved' => true,
                ]
            );
        }

        // Languages for candidate profiles: Pakistan's main languages, then widely used foreign ones.
        $languages = [
            'en' => 'English', 'ur' => 'Urdu', 'pa' => 'Punjabi', 'sd' => 'Sindhi', 'ps' => 'Pashto',
            'bal' => 'Balochi', 'skr' => 'Saraiki', 'hno' => 'Hindko', 'brh' => 'Brahui', 'ar' => 'Arabic',
            'fa' => 'Persian', 'zh' => 'Chinese', 'tr' => 'Turkish', 'fr' => 'French', 'de' => 'German',
            'es' => 'Spanish', 'ja' => 'Japanese', 'ko' => 'Korean', 'ru' => 'Russian', 'it' => 'Italian',
        ];

        foreach ($languages as $code => $name) {
            Language::updateOrCreate(['code' => $code], ['name' => $name]);
        }

        // Career advice topics (/career-advice/topic/{slug}). Admins may rename them later.
        $topics = [
            ['name' => 'CV & resume', 'description' => 'Write a CV that gets past screening software and in front of a recruiter.'],
            ['name' => 'Interviews', 'description' => 'Prepare for interviews, answer common questions and follow up well.'],
            ['name' => 'Job search', 'description' => 'Find the right openings, apply well and keep track of every application.'],
            ['name' => 'Salary & pay', 'description' => 'Understand pay, compare offers and negotiate with confidence.'],
            ['name' => 'Career growth', 'description' => 'Build skills, change careers and grow in the job you have.'],
        ];

        foreach ($topics as $index => $topic) {
            ArticleCategory::updateOrCreate(
                ['slug' => Str::slug($topic['name'])],
                ['name' => $topic['name'], 'description' => $topic['description'], 'sort_order' => $index + 1],
            );
        }
    }
}
