<?php
// FEATURE: SHARED-BASE | Roles, skills, projects, profiles | OWNER: Adiyat Shaik

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $client = User::where('email', 'client@example.com')->first();
        if (! $client) {
            return;
        }

        $skillsByName = Skill::all()->keyBy('name');

        $projects = [
            ['title' => 'Laravel E-Commerce Marketplace', 'category' => 'web_development', 'budget' => 85000, 'days' => 30, 'exp' => 'senior', 'work' => 'remote', 'status' => 'open', 'skills' => ['PHP' => 4, 'Laravel' => 5, 'MySQL' => 4, 'Tailwind CSS' => 3]],
            ['title' => 'Vue 3 Admin Dashboard', 'category' => 'web_development', 'budget' => 45000, 'days' => 21, 'exp' => 'mid', 'work' => 'remote', 'status' => 'open', 'skills' => ['JavaScript' => 4, 'Vue.js' => 4, 'Tailwind CSS' => 3]],
            ['title' => 'React SaaS Landing & Onboarding', 'category' => 'web_development', 'budget' => 38000, 'days' => 14, 'exp' => 'mid', 'work' => 'hybrid', 'status' => 'open', 'skills' => ['React' => 4, 'TypeScript' => 3, 'Tailwind CSS' => 4]],
            ['title' => 'FinTech Mobile App UI/UX', 'category' => 'design', 'budget' => 52000, 'days' => 18, 'exp' => 'senior', 'work' => 'remote', 'status' => 'open', 'skills' => ['Figma' => 5, 'UI/UX Design' => 5]],
            ['title' => 'REST API for Inventory System', 'category' => 'web_development', 'budget' => 60000, 'days' => 25, 'exp' => 'mid', 'work' => 'onsite', 'status' => 'open', 'skills' => ['PHP' => 4, 'Laravel' => 4, 'MySQL' => 4]],
            ['title' => 'Dockerize Legacy PHP App', 'category' => 'devops', 'budget' => 25000, 'days' => 10, 'exp' => 'mid', 'work' => 'remote', 'status' => 'open', 'skills' => ['Docker' => 4, 'Linux / Bash' => 4, 'PHP' => 3]],
            ['title' => 'Python Sales Forecasting Script', 'category' => 'data_science', 'budget' => 32000, 'days' => 15, 'exp' => 'mid', 'work' => 'remote', 'status' => 'open', 'skills' => ['Python' => 4, 'PostgreSQL' => 3]],
            ['title' => 'Responsive Company Website', 'category' => 'web_development', 'budget' => 18000, 'days' => 12, 'exp' => 'junior', 'work' => 'remote', 'status' => 'open', 'skills' => ['HTML & CSS' => 3, 'Tailwind CSS' => 3, 'JavaScript' => 2]],
            ['title' => 'Healthcare Portal Redesign', 'category' => 'design', 'budget' => 70000, 'days' => 28, 'exp' => 'senior', 'work' => 'hybrid', 'status' => 'open', 'skills' => ['Figma' => 4, 'UI/UX Design' => 5, 'React' => 3]],
            ['title' => 'PostgreSQL Query Optimization', 'category' => 'data_science', 'budget' => 22000, 'days' => 7, 'exp' => 'senior', 'work' => 'remote', 'status' => 'open', 'skills' => ['PostgreSQL' => 5]],
            ['title' => 'Mobile Banking Prototype', 'category' => 'mobile_development', 'budget' => 48000, 'days' => 20, 'exp' => 'mid', 'work' => 'onsite', 'status' => 'open', 'skills' => ['Figma' => 4, 'UI/UX Design' => 4, 'React' => 3]],
            ['title' => 'CI/CD Pipeline Setup on Linux', 'category' => 'devops', 'budget' => 35000, 'days' => 10, 'exp' => 'senior', 'work' => 'remote', 'status' => 'open', 'skills' => ['Docker' => 5, 'Linux / Bash' => 5]],
            ['title' => 'Technical Blog Series on Laravel', 'category' => 'writing', 'budget' => 12000, 'days' => 14, 'exp' => 'junior', 'work' => 'remote', 'status' => 'open', 'skills' => ['Laravel' => 3, 'PHP' => 3]],
            ['title' => 'SEO Audit & Landing Page Tweaks', 'category' => 'marketing', 'budget' => 15000, 'days' => 9, 'exp' => 'junior', 'work' => 'remote', 'status' => 'open', 'skills' => ['HTML & CSS' => 3]],
            ['title' => 'Multi-Vendor Booking Backend', 'category' => 'web_development', 'budget' => 120000, 'days' => 45, 'exp' => 'senior', 'work' => 'hybrid', 'status' => 'open', 'skills' => ['PHP' => 5, 'Laravel' => 5, 'MySQL' => 4, 'Docker' => 3]],
            ['title' => 'Analytics Dashboard in React', 'category' => 'data_science', 'budget' => 55000, 'days' => 22, 'exp' => 'mid', 'work' => 'remote', 'status' => 'open', 'skills' => ['React' => 4, 'TypeScript' => 4, 'Python' => 3]],
            ['title' => 'Product Demo Video Editing', 'category' => 'video_audio', 'budget' => 16000, 'days' => 8, 'exp' => 'junior', 'work' => 'remote', 'status' => 'open', 'skills' => ['UI/UX Design' => 2]],
            ['title' => 'EdTech Quiz Module', 'category' => 'web_development', 'budget' => 40000, 'days' => 19, 'exp' => 'mid', 'work' => 'remote', 'status' => 'open', 'skills' => ['Laravel' => 4, 'Vue.js' => 4, 'MySQL' => 3]],
            ['title' => 'Design System in Figma', 'category' => 'design', 'budget' => 42000, 'days' => 16, 'exp' => 'mid', 'work' => 'remote', 'status' => 'open', 'skills' => ['Figma' => 5, 'UI/UX Design' => 4]],
            ['title' => 'Customer Support Chatbot Integration', 'category' => 'other', 'budget' => 28000, 'days' => 14, 'exp' => 'mid', 'work' => 'remote', 'status' => 'open', 'skills' => ['Python' => 4, 'JavaScript' => 3]],
            // Closed projects (should be hidden from discovery)
            ['title' => 'Legacy CRM Migration (Completed)', 'category' => 'web_development', 'budget' => 95000, 'days' => -5, 'exp' => 'senior', 'work' => 'onsite', 'status' => 'closed', 'skills' => ['PHP' => 4, 'MySQL' => 4]],
            ['title' => 'Brand Logo Refresh (Closed)', 'category' => 'design', 'budget' => 14000, 'days' => -2, 'exp' => 'junior', 'work' => 'remote', 'status' => 'closed', 'skills' => ['Figma' => 3]],
            ['title' => 'Server Hardening Audit (Closed)', 'category' => 'devops', 'budget' => 30000, 'days' => -1, 'exp' => 'senior', 'work' => 'remote', 'status' => 'closed', 'skills' => ['Linux / Bash' => 5]],
        ];

        foreach ($projects as $item) {
            $project = Project::firstOrCreate(
                ['client_id' => $client->id, 'title' => $item['title']],
                [
                    'description'      => "Scope for {$item['title']}. Looking for a reliable freelancer to deliver clean, documented work on schedule.",
                    'budget'           => $item['budget'],
                    'deadline'         => now()->addDays($item['days'])->toDateString(),
                    'category'         => $item['category'],
                    'experience_level' => $item['exp'],
                    'work_arrangement' => $item['work'],
                    'status'           => $item['status'],
                ]
            );

            $pivot = [];
            foreach ($item['skills'] as $skillName => $minProf) {
                $skill = $skillsByName->get($skillName);
                if ($skill) {
                    $pivot[$skill->id] = ['min_proficiency' => $minProf];
                }
            }

            if ($pivot !== []) {
                $project->skills()->syncWithoutDetaching($pivot);
            }
        }
    }
}
