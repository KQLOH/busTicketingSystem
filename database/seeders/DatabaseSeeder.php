<?php

namespace Database\Seeders;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 5 mock engineers
        $engineers = collect([
            ['Aiman Hakim',  'aiman@example.test'],
            ['Bella Tan',    'bella@example.test'],
            ['Chandran R.',  'chandran@example.test'],
            ['Dewi Lestari', 'dewi@example.test'],
            ['Ethan Lim',    'ethan@example.test'],
        ])->map(fn ($u) => User::factory()->create(['name' => $u[0], 'email' => $u[1]]));

        $tickets = [
            ['Login page crashes on Safari',   'The login page throws an error and crashes on Safari 17 after entering the password.', 'in_progress', 0, 'bug'],
            ['Add dark mode to dashboard',     'It would be nice to add a dark mode feature to the main dashboard.',                    'open',        null, 'feature'],
            ['How do I export reports?',       'How can I export monthly reports to CSV? I cannot find the option.',                    'open',        null, 'question'],
            ['Invoice PDF is broken',          'Downloaded invoice PDFs are broken and fail to open in any viewer.',                    'completed',   1, 'bug'],
            ['Support SSO with Google',        'Please add support for Google SSO so staff do not need another password.',              'in_progress', 2, 'feature'],
            ['Which plan includes the API?',   'Which subscription plan includes API access? Is there a rate limit?',                   'completed',   3, 'question'],
        ];

        foreach ($tickets as [$title, $desc, $status, $assignee, $category]) {
            Ticket::create([
                'title'       => $title,
                'description' => $desc,
                'status'      => $status,
                'assigned_to' => $assignee !== null ? $engineers[$assignee]->id : null,
                'category'    => $category,
                'ai_summary'  => rtrim(strtok($desc, '.?!'), ' ') . '.',
                'ai_source'   => 'rules',
            ]);
        }
    }
}
