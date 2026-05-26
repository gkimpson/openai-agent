<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;

#[Signature('agent')]
#[Description('Interact with an AI agent.')]
class AgentCommand extends Command
{
    protected array $history = [];

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        while (true) {
            $prompt = text('What is own your mind?', required: true);

            $this->history[] = [
                'role' => 'user',
                'content' => $prompt,
            ];

            while (true) {
                $response = spin(
                    fn () => $this->runModel(),
                    'Hmm...thinking about that.'
                );
                dump($response);

                if ($response['output'][0]['type'] === 'function_call') {
                    $call = $response['output'][0];

                    if ($call['name'] === 'get_current_time') {
                        $this->history[] = [
                            'type' => 'function_call_output',
                            'call_id' => $call['id'],
                            'output' => now()->toTimeString()
                        ];
                    }
                } else {
                    $this->info($response['output'][0]['content'][0]['text']);
                }
            }
        }
    }

    /**
     * @return array|mixed
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws \Illuminate\Http\Client\RequestException
     */
    public function runModel(): mixed
    {
        return Http::withToken(config('services.openai.key'))
            ->post('https://api.openai.com/v1/chat/responses', [
                'model' => 'gpt-5.4-nano',
                'instructions' => 'You are a helpful assistant.',
                'input' => $this->history,
                'tools' => [
                    [
                        'type' => 'function',
                        'name' => 'get_current_time',
                        'description' => 'Get the current time as an ISO 8601 string.',
                    ]
                ]
            ])
            ->throw()
            ->json();
    }
}
