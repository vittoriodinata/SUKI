<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Data Analytics','Data Science','Capture the Flag (CTF)','Competitive Programming','Machine Learning',
            'Artificial Intelligence','Computer Vision','Natural Language Processing','Web Development','Mobile App Development',
            'Game Development','UI/UX Design','Cybersecurity','Cloud Computing','Internet of Things','Robotics','Hackathon',
            'Software Engineering','Blockchain','IT Business Case',
        ] as $name) {
            $slug = $name === 'UI/UX Design' ? 'ui-ux-design' : str()->slug($name);
            Category::updateOrCreate(['name' => $name], ['slug' => $slug]);
        }
        $this->call(DemoPlatformSeeder::class);
    }
}
